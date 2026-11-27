<?php

namespace App\Service\Forms;

use App\Events\Forms\FormSubmitted;
use App\Jobs\Form\StoreFormSubmissionJob;
use App\Models\Forms\ClientCollection;
use App\Models\User;
use App\Models\Workspace;
use App\Rules\StorageFile;
use App\Rules\ValidUrl;
use App\Service\Storage\StorageFileNameParser;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ClientCollectionService
{
    public const MAX_FILES_PER_FIELD = 12;

    public function __construct(private FormCreationService $forms)
    {
    }

    public static function emailRemindersAvailable(): bool
    {
        $transport = config('mail.mailers.' . config('mail.default') . '.transport');

        return is_string($transport) && !in_array($transport, ['array', 'log'], true);
    }

    public function create(Workspace $workspace, User $user, array $data): ClientCollection
    {
        return DB::transaction(function () use ($workspace, $user, $data) {
            Workspace::query()->lockForUpdate()->findOrFail($workspace->id);
            $existing = ClientCollection::query()
                ->where('request_id', $data['request_id'])
                ->whereHas('form', fn ($form) => $form->where('workspace_id', $workspace->id))
                ->first();

            if ($existing) {
                return $existing;
            }

            $properties = array_map(fn (array $field) => [
                'id' => (string) Str::uuid(),
                'name' => $field['name'],
                'type' => $field['type'] === 'paragraph' ? 'text' : $field['type'],
                'multi_lines' => $field['type'] === 'paragraph',
                'required' => (bool) $field['required'],
                'help' => $field['help'] ?? null,
            ], $data['fields']);

            $form = $this->forms->create([
                'title' => $data['title'],
                'properties' => $properties,
                'visibility' => 'draft',
                'can_be_indexed' => false,
            ], $user, $workspace)['form'];

            return $form->clientCollection()->create([
                'request_id' => $data['request_id'],
                'token' => (string) Str::uuid(),
                'recipient_email' => $data['recipient_email'] ?? null,
                'due_at' => isset($data['due_at']) ? Carbon::parse($data['due_at'])->utc() : null,
            ]);
        });
    }

    public function status(ClientCollection $collection, bool $forOwner = false): array
    {
        $form = $collection->form;
        $saved = $collection->submission?->data ?? [];
        $fields = [];

        foreach (!$forOwner && $collection->completed_at ? [] : $form->properties as $field) {
            $value = $saved[$field['id']] ?? null;
            $item = Arr::only($field, ['id', 'name', 'type', 'multi_lines', 'required', 'help']);
            $item['received'] = $this->hasValue($value);

            if ($field['type'] === 'files') {
                $item['files'] = array_map($this->displayFilename(...), $value ?? []);
            } elseif (!$forOwner && !$collection->completed_at) {
                $item['value'] = $value;
            }

            $fields[] = $item;
        }

        $status = [
            'title' => $form->title,
            'fields' => $fields,
            'due_at' => $collection->due_at?->toIso8601String(),
            'completed_at' => $collection->completed_at?->toIso8601String(),
            'revision' => $collection->revision,
            'max_file_bytes' => min($form->workspace->max_file_size, config('opnform.public_uploads.max_file_size')),
            'max_files_per_field' => self::MAX_FILES_PER_FIELD,
        ];

        return $forOwner ? $status + [
            'share_url' => $collection->shareUrl(),
            'reminded_at' => $collection->reminded_at?->toIso8601String(),
            'brief' => $collection->submission?->meta['kickoff_brief'] ?? null,
        ] : $status;
    }

    public function save(string $token, int $revision, array $answers, array $uploads): ClientCollection
    {
        return DB::transaction(function () use ($token, $revision, $answers, $uploads) {
            $collection = ClientCollection::where('token', $token)
                ->whereHas('form.workspace')->lockForUpdate()->firstOrFail();
            if ($collection->revision !== $revision || $collection->completed_at) {
                abort(409, 'The collection has changed. Reopen the link to see the latest progress.');
            }

            $form = $collection->form;
            $previous = $collection->submission?->data ?? [];
            $properties = collect($form->properties)->keyBy('id');
            $rules = [];
            $attributes = [];

            foreach ($answers as $id => $answer) {
                $field = $properties->get($id);
                if (!$field || $field['type'] === 'files') {
                    throw ValidationException::withMessages(['answers' => 'The submitted question is unavailable.']);
                }
                $rules[$id] = $field['type'] === 'url'
                    ? ['nullable', 'string', 'max:2000', new ValidUrl()]
                    : ['nullable', 'string', 'max:8000'];
                $attributes[$id] = $field['name'];
            }

            $saved = array_replace($previous, Validator::make($answers, $rules, [], $attributes)->validate());
            $usedFiles = [];
            foreach ($uploads as $id => $files) {
                $field = $properties->get($id);
                if (!$field || $field['type'] !== 'files') {
                    throw ValidationException::withMessages(['uploads' => 'This question cannot accept files.']);
                }
                $maxBytes = min($form->workspace->max_file_size, config('opnform.public_uploads.max_file_size'));
                $remaining = self::MAX_FILES_PER_FIELD - count($saved[$id] ?? []);
                Validator::validate(['files' => $files], [
                    'files' => ['array', 'list', 'max:' . $remaining],
                    'files.*' => ['required', 'string', 'max:300', new StorageFile($maxBytes)],
                ], [], ['files' => $field['name']]);

                foreach ($files as $file) {
                    $parsed = StorageFileNameParser::parse($file);
                    if (!$parsed->getMovedFileName() || isset($usedFiles[$parsed->uuid])) {
                        throw ValidationException::withMessages(['uploads' => 'Each uploaded file must be used only once.']);
                    }
                    $usedFiles[$parsed->uuid] = true;
                }
                $saved[$id] = array_merge($saved[$id] ?? [], $files);
            }

            $hasMaterial = $properties->contains(fn ($field) => $this->hasValue($saved[$field['id']] ?? null));
            if ($saved === $previous || (!$collection->submission_id && !$hasMaterial)) {
                return $collection;
            }

            // Stage saves stay partial until all required questions have an answer.
            $complete = $hasMaterial && $this->missingLabels($collection, $saved) === [];

            $job = new StoreFormSubmissionJob($form, $saved + [
                'submission_id' => $collection->submission_id,
                'is_partial' => !$complete,
            ]);
            $job->dispatchSubmissionEvent = false;
            $job->preserveTemporaryFiles = true;
            $job->handle();

            $collection->submission_id = $job->getSubmissionId();
            $collection->revision++;
            if ($complete) {
                $submission = $form->submissions()->findOrFail($collection->submission_id);
                // Attachment storage may fail independently of other fields.
                abort_if($this->missingLabels($collection, $submission->data) !== [], 422, 'A required attachment could not be saved.');
                $collection->completed_at = now();
                $meta = array_merge($submission->meta ?? [], [
                    'kickoff_brief' => $this->brief($collection, $submission->data),
                ]);
                $submission->update(['meta' => $meta]);

                DB::afterCommit(fn () => FormSubmitted::dispatch($form, $job->getProcessedData(), $meta));
            }
            $collection->save();
            $collection->unsetRelation('submission');

            return $collection;
        });
    }

    public function missingLabels(ClientCollection $collection, array $saved): array
    {
        return collect($collection->form->properties)
            ->filter(fn ($field) => $field['required'] && !$this->hasValue($saved[$field['id']] ?? null))
            ->pluck('name')->all();
    }

    private function brief(ClientCollection $collection, array $saved): array
    {
        $form = $collection->form;
        $answers = [];
        foreach ($form->properties as $field) {
            $value = $saved[$field['id']] ?? null;
            if (!$this->hasValue($value)) {
                continue;
            }
            $answers[] = [
                'label' => $field['name'],
                'type' => $field['type'],
                'value' => $field['type'] === 'files'
                    ? array_map($this->displayFilename(...), $value)
                    : $value,
            ];
        }

        return [
            'project' => $form->title,
            'completed_at' => $collection->completed_at->toIso8601String(),
            'dashboard_url' => front_url('forms/' . $form->slug . '/show/share'),
            'answers' => $answers,
        ];
    }

    private function displayFilename(string $filename): string
    {
        $file = StorageFileNameParser::parse($filename);

        return $file->fileName && $file->extension
            ? $file->fileName . '.' . $file->extension
            : 'Uploaded file';
    }

    private function hasValue(mixed $value): bool
    {
        return is_array($value) ? $value !== [] : trim((string) $value) !== '';
    }
}
