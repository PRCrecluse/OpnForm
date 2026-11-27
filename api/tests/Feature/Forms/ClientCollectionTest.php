<?php

use App\Events\Forms\FormSubmitted;
use App\Integrations\Handlers\AbstractIntegrationHandler;
use App\Integrations\Handlers\SlackIntegration;
use App\Models\Forms\ClientCollection;
use App\Models\Forms\FormSubmission;
use App\Models\Integration\FormIntegration;
use App\Service\Storage\FileUploadPathService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function clientCollectionDefinition(array $overrides = []): array
{
    return array_replace([
        'request_id' => (string) Str::uuid(),
        'title' => 'Northstar website',
        'fields' => [
            ['name' => 'Website goals', 'type' => 'paragraph', 'required' => true],
            ['name' => 'Logo files', 'type' => 'files', 'required' => true],
            ['name' => 'Existing site', 'type' => 'url', 'required' => false],
        ],
    ], $overrides);
}

it('reuses the same client link when creation is retried and requires workspace access for the dashboard', function () {
    $user = $this->actingAsUser();
    $workspace = $this->createUserWorkspace($user);
    $definition = clientCollectionDefinition();

    $createUrl = route('open.workspaces.client-collections.store', $workspace);
    $created = $this->postJson($createUrl, $definition)->assertOk();
    $this->postJson($createUrl, $definition)->assertOk()
        ->assertJsonPath('collection.share_url', $created->json('collection.share_url'));
    $collection = ClientCollection::sole();
    $form = $collection->form;
    $dashboardUrl = route('open.forms.client-collection.show', $form->slug);

    $this->getJson($dashboardUrl)->assertOk()
        ->assertJsonPath('collection.fields.0.name', 'Website goals')
        ->assertJsonMissingPath('collection.recipient_email');
    $this->getJson(route('forms.show', $form->slug))->assertNotFound();

    $this->actingAsGuest();
    $this->actingAsUser();
    $this->getJson($dashboardUrl)->assertForbidden();
    $this->postJson($createUrl, $definition)->assertForbidden();
});

it('resumes named files and answers with the same link and completes the kickoff only once', function () {
    Storage::fake(config('filesystems.default'));
    Event::fake([FormSubmitted::class]);
    $user = $this->actingAsUser();
    $workspace = $this->createUserWorkspace($user);

    $this->postJson(route('open.workspaces.client-collections.store', $workspace), clientCollectionDefinition())->assertOk();
    $collection = ClientCollection::sole();
    $this->actingAsGuest();
    $statusUrl = route('client-collection.status');
    $saveUrl = route('client-collection.save');
    $token = ['token' => $collection->token];
    $fields = $this->postJson($statusUrl, $token)->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonMissingPath('collection.share_url')
        ->json('collection.fields');
    [$goals, $logo] = array_column($fields, 'id');

    $this->postJson($statusUrl, ['token' => (string) Str::uuid()])->assertNotFound();

    // Save the attachment while a required text answer is still missing.
    $upload = (string) Str::uuid();
    Storage::put(FileUploadPathService::getTmpFileUploadPath($upload), 'fake logo');
    $this->postJson($saveUrl, $token + [
        'revision' => 0,
        'uploads' => [$logo => ["northstar_{$upload}.png"]],
    ])->assertOk()->assertJsonPath('collection.fields.1.files', ['northstar.png'])
        ->assertJsonPath('collection.completed_at', null);

    $this->postJson($statusUrl, $token)->assertOk()
        ->assertJsonPath('collection.fields.1.received', true)
        ->assertJsonPath('collection.fields.0.received', false)
        ->assertJsonPath('collection.revision', 1);
    expect(FormSubmission::sole()->status)->toBe(FormSubmission::STATUS_PARTIAL);
    Event::assertNotDispatched(FormSubmitted::class);

    $answer = ['answers' => [$goals => 'Book more design consultations']];
    $this->postJson($saveUrl, $token + ['revision' => 0] + $answer)->assertConflict();
    $this->postJson($saveUrl, $token + ['revision' => 1] + $answer)->assertOk()
        ->assertJsonPath('collection.fields', [])
        ->assertJsonPath('collection.revision', 2);
    $this->postJson($saveUrl, $token + ['revision' => 1] + $answer)->assertConflict();

    $submission = FormSubmission::sole();
    expect($submission->status)->toBe(FormSubmission::STATUS_COMPLETED)
        ->and($submission->meta['kickoff_brief']['project'])->toBe('Northstar website')
        ->and($submission->meta['kickoff_brief']['answers'][1]['value'])->toBe(['northstar.png']);
    Event::assertDispatchedTimes(FormSubmitted::class, 1);
    $payload = AbstractIntegrationHandler::formatWebhookData(
        $collection->form, $submission->data, $submission->meta
    );
    expect($payload['kickoff_brief'])->toBe($submission->meta['kickoff_brief'])
        ->and($payload['data'][$logo]['value'][0])->toHaveKey('file_url');

    $slack = new class (
        new FormSubmitted($collection->form, $submission->data, $submission->meta),
        new FormIntegration(['data' => ['include_submission_data' => true]]),
        ['name' => 'Slack'],
    ) extends SlackIntegration {
        public function payload(): array
        {
            return $this->getWebhookData();
        }
    };
    $message = $slack->payload()['blocks'][0];
    expect($message['text']['type'])->toBe('plain_text')
        ->and($message['text']['text'])->toContain('northstar.png', 'Book more design consultations')
        ->and($message['accessory']['url'])->toBe($submission->meta['kickoff_brief']['dashboard_url']);
});

it('rejects scheduling a deadline when the mailer only captures messages locally', function () {
    config(['mail.default' => 'array']);
    $user = $this->actingAsUser();
    $workspace = $this->createUserWorkspace($user);

    $this->postJson(route('open.workspaces.client-collections.store', $workspace), clientCollectionDefinition([
        'recipient_email' => 'client@example.test',
        'due_at' => now()->addHour()->toIso8601String(),
    ]))->assertUnprocessable()->assertJsonValidationErrors(['recipient_email', 'due_at']);
    expect(ClientCollection::count())->toBe(0);
});

it('sends one deadline reminder that names only missing required items', function () {
    Mail::fake();
    config(['mail.default' => 'smtp']);
    $user = $this->actingAsUser();
    $workspace = $this->createUserWorkspace($user);
    $this->postJson(route('open.workspaces.client-collections.store', $workspace), clientCollectionDefinition([
        'recipient_email' => 'client@example.test',
        'due_at' => now()->addHour()->toIso8601String(),
    ]))->assertOk();

    $collection = ClientCollection::sole();
    $goals = $collection->form->properties[0]['id'];
    $this->postJson(route('client-collection.save'), [
        'token' => $collection->token,
        'revision' => 0,
        'answers' => [$goals => 'Already provided'],
    ])->assertOk();

    $this->travel(2)->hours();
    Mail::shouldReceive('raw')->once()->withArgs(function ($body, $callback) use ($collection) {
        expect($body)->toContain('Logo files', $collection->shareUrl())
            ->not->toContain('Website goals', 'Existing site', 'Already provided');

        return is_callable($callback);
    });

    $this->artisan('forms:send-client-collection-reminders')->assertSuccessful();
    $this->artisan('forms:send-client-collection-reminders')->assertSuccessful();
    expect($collection->refresh()->reminded_at)->not->toBeNull();
});
