<?php

namespace App\Service\Forms;

use App\Models\Forms\FormSubmission;
use App\Models\Integration\FormIntegration;
use App\Models\User;
use Illuminate\Support\Str;

class AgentFormIntegration
{
    public function __construct(private readonly McpFormManagementService $forms)
    {
    }

    public function integration(User $user, int $formId): array
    {
        $form = $this->forms->form($user, $formId);
        $isPublic = $form->visibility === 'public' && !$form->is_closed;
        $useHosted = $form->use_captcha || $form->has_password
            || collect($form->properties)->contains(fn (array $field) => in_array($field['type'], ['files', 'signature', 'payment'], true)
                || !empty($field['file_upload']));

        return [
            'form_id' => $form->id,
            'title' => $form->title,
            'visibility' => $form->visibility,
            'share_url' => $isPublic ? $form->share_url : null,
            'submission_url' => $isPublic && !$useHosted ? route('forms.answer', ['form' => $form->slug]) : null,
            'fields' => collect($form->properties)
                ->reject(fn (array $field) => str_starts_with($field['type'], 'nf-') || !empty($field['hidden']))
                ->map(fn (array $field) => [
                    'id' => $field['id'],
                    'label' => $field['name'],
                    'type' => $field['type'],
                    'required' => (bool) ($field['required'] ?? false),
                ])->values()->all(),
        ];
    }

    public function testResult(User $user, int $formId, string $testId): array
    {
        $form = $this->forms->form($user, $formId);
        $submission = $form->submissions()
            ->where('status', FormSubmission::STATUS_COMPLETED)
            ->where('meta->agent_test_id', strtolower($testId))
            ->latest('id')->first();

        $notifications = [];
        if ($submission) {
            $eventsForSubmission = fn ($query) => $query->where('data->submission_id', $submission->id);
            $integrations = $form->integrations()
                ->where('integration_id', 'email')
                ->where(fn ($query) => $query->where('status', FormIntegration::STATUS_ACTIVE)
                    ->orWhereHas('events', $eventsForSubmission))
                ->orderBy('id')->get();
            foreach ($integrations as $integration) {
                $event = $eventsForSubmission($integration->events())->latest('id')->first();
                $notifications[] = [
                    'integration_id' => $integration->id,
                    'status' => $event?->status ?? 'pending',
                    'updated_at' => $event?->updated_at?->toISOString(),
                ];
            }
        }

        return [
            'test_id' => strtolower($testId),
            'status' => $submission ? 'received' : 'awaiting_submission',
            'submission_id' => $submission?->id,
            'received_at' => $submission?->created_at?->toISOString(),
            'notifications' => $notifications,
        ];
    }

    public function createFeedbackDraft(User $user, ?int $workspaceId, string $title): array
    {
        $fields = [
            ['id' => 'preview_url', 'name' => 'Preview page URL', 'type' => 'text', 'required' => true],
            ['id' => 'revision', 'name' => 'Preview version or commit', 'type' => 'text'],
            ['id' => 'expected', 'name' => 'What did you expect?', 'type' => 'text'],
            ['id' => 'steps', 'name' => 'What happened? Include steps to reproduce.', 'type' => 'text', 'multi_lines' => true, 'required' => true],
            ['id' => 'screenshot', 'name' => 'Screenshot', 'type' => 'files', 'allowed_file_types' => '.png,.jpg,.jpeg,.webp', 'max_file_size' => 5],
        ];

        $draft = $this->forms->create($user, $workspaceId, [
            'schema_version' => 1,
            'title' => $title,
            'properties' => $fields,
        ]);

        return $draft + ['editor_url' => Str::beforeLast($draft['form']['edit_url'], '/show').'/edit'];
    }
}
