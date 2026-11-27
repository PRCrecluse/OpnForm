<?php

namespace App\Console\Commands;

use App\Models\Forms\ClientCollection;
use App\Service\Forms\ClientCollectionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendClientCollectionReminders extends Command
{
    protected $signature = 'forms:send-client-collection-reminders';

    protected $description = 'Remind clients once about required materials missing at the deadline';

    public function handle(ClientCollectionService $collections): int
    {
        if (!ClientCollectionService::emailRemindersAvailable()) {
            return self::SUCCESS;
        }

        $hasFailures = false;
        ClientCollection::query()->whereNull('completed_at')->whereNull('reminded_at')
            ->where('due_at', '<=', now())->whereNotNull('recipient_email')
            ->whereHas('form.workspace')->chunkById(50, function ($batch) use ($collections, &$hasFailures) {
                foreach ($batch as $candidate) {
                    try {
                        DB::transaction(function () use ($candidate, $collections) {
                            $collection = ClientCollection::query()->lockForUpdate()->find($candidate->id);
                            if (!$collection || $collection->completed_at || $collection->reminded_at || !$collection->form) {
                                return;
                            }

                            $missing = $collections->missingLabels($collection, $collection->submission?->data ?? []);
                            if ($missing === []) {
                                return;
                            }

                            $title = str_replace(["\r", "\n"], ' ', $collection->form->title);
                            $body = "These items are still needed for {$title}:\n\n- "
                                . implode("\n- ", $missing)
                                . "\n\nContinue where you left off:\n" . $collection->shareUrl();

                            Mail::raw($body, fn ($message) => $message
                                ->to($collection->recipient_email)->subject('Materials still needed for ' . $title));
                            $collection->update(['reminded_at' => now()]);
                        });
                    } catch (Throwable $exception) {
                        report($exception);
                        $hasFailures = true;
                    }
                }
            });

        return $hasFailures ? self::FAILURE : self::SUCCESS;
    }
}
