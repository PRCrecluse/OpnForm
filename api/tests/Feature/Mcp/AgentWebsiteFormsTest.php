<?php

use App\Events\Forms\FormSubmitted;
use App\Mcp\Servers\OpnFormServer;
use App\Mcp\Tools\CreateAgentPreviewFeedbackFormTool;
use App\Mcp\Tools\GetAgentFormIntegrationTool;
use App\Mcp\Tools\GetAgentFormTestResultTool;
use App\Mcp\Tools\ListSubmissionsTool;
use App\Models\Forms\Form;
use App\Models\User;
use App\Service\Forms\AgentFormIntegration;
use App\Service\Forms\McpFormManagementService;
use App\Service\Storage\FileUploadPathService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

it('correlates a completed website submission to only its own email history', function () {
    $user = User::factory()->create();
    $workspace = createUserWorkspace($user);
    $field = (string) Str::uuid();
    $form = createForm($user, $workspace, [
        'visibility' => 'public',
        'properties' => [['id' => $field, 'name' => 'Email', 'type' => 'email', 'required' => true]],
    ]);

    $service = app(AgentFormIntegration::class);
    $binding = $service->integration($user, $form->id);
    $testId = (string) Str::uuid();
    expect($binding['fields'])->toBe([['id' => $field, 'label' => 'Email', 'type' => 'email', 'required' => true]])
        ->and($service->testResult($user, $form->id, $testId)['status'])->toBe('awaiting_submission');

    Event::fake([FormSubmitted::class]);
    $this->postJson($binding['submission_url'], [
        $field => 'test@example.com',
        'agent_test_id' => strtoupper($testId),
    ])->assertOk();
    $submission = $form->submissions()->sole();
    expect($submission->meta['agent_test_id'])->toBe($testId);
    expect($submission->data)->not->toHaveKey('agent_test_id');

    $integration = $form->integrations()->createQuietly(['integration_id' => 'email', 'status' => 'active', 'data' => []]);
    $other = $form->submissions()->create(['data' => [$field => 'other@example.com'], 'status' => 'completed']);
    $integration->events()->createQuietly(['status' => 'delivered', 'data' => ['submission_id' => $other->id]]);
    expect($service->testResult($user, $form->id, $testId)['notifications'][0]['status'])->toBe('pending');

    $integration->events()->createQuietly(['status' => 'accepted', 'data' => ['submission_id' => $submission->id]]);
    $result = $service->testResult($user, $form->id, $testId);
    expect($result['status'])->toBe('received')
        ->and($result['submission_id'])->toBe($submission->id)
        ->and($result['notifications'][0]['status'])->toBe('accepted');

    OpnFormServer::actingAs($user, 'oauth')->tool(GetAgentFormTestResultTool::class, [
        'form_id' => $form->id,
        'test_id' => $testId,
    ])->assertOk()->assertSee('accepted')->assertDontSee('test@example.com');
});

it('keeps unpublished forms and cross-workspace receipts private', function () {
    $owner = User::factory()->create();
    $form = createForm($owner, createUserWorkspace($owner), ['visibility' => 'draft']);
    $otherUser = User::factory()->create();
    $service = app(AgentFormIntegration::class);
    expect($service->integration($owner, $form->id)['submission_url'])->toBeNull();

    OpnFormServer::actingAs($otherUser, 'oauth')->tool(GetAgentFormIntegrationTool::class, [
        'form_id' => $form->id,
    ])->assertHasErrors();

    OpnFormServer::actingAs($otherUser, 'oauth')->tool(GetAgentFormTestResultTool::class, [
        'form_id' => $form->id,
        'test_id' => (string) Str::uuid(),
    ])->assertHasErrors();
});

it('creates preview feedback that accepts a screenshot and can be read over MCP', function () {
    Storage::fake();
    $user = User::factory()->create();
    $workspace = createUserWorkspace($user);

    OpnFormServer::actingAs($user, 'oauth')->tool(CreateAgentPreviewFeedbackFormTool::class, [
        'workspace_id' => $workspace->id,
        'title' => 'Feedback for preview',
    ])->assertOk()->assertSee(['unpublished', '/edit']);

    $form = Form::where('workspace_id', $workspace->id)->where('title', 'Feedback for preview')->sole();
    expect($form->visibility)->toBe('draft');
    $fields = collect($form->properties)->keyBy('name');
    expect($fields['Screenshot']['type'])->toBe('files');

    $forms = app(McpFormManagementService::class);
    $forms->publish($user, $form->id, $forms->serializeForm($form)['revision'], true);
    $uuid = (string) Str::uuid();
    $filename = 'feedback_'.$uuid.'.png';
    Storage::put(FileUploadPathService::getTmpFileUploadPath($uuid), UploadedFile::fake()->image('feedback.png')->getContent());

    $this->postJson(route('forms.answer', ['form' => $form->slug]), [
        $fields['Preview page URL']['id'] => 'https://preview.example.com/contact',
        $fields['Preview version or commit']['id'] => 'build-42',
        $fields['What happened? Include steps to reproduce.']['id'] => 'Open Contact and press Send.',
        $fields['Screenshot']['id'] => [$filename],
    ])->assertOk();
    Storage::assertExists(FileUploadPathService::getFileUploadPath($form->id, $filename));

    OpnFormServer::actingAs($user, 'oauth')->tool(ListSubmissionsTool::class, [
        'form_id' => $form->id,
        'search' => 'build-42',
    ])->assertOk()->assertSee('Open Contact and press Send.');
});
