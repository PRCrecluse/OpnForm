<?php

namespace App\Mcp\Tools;

use App\Mcp\Support\McpOutputSchema;
use App\Service\Forms\AgentFormIntegration;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Name('create_preview_feedback_form')]
#[Description('When asked, save an unpublished preview feedback form in a writable workspace. It collects page URL, build version, reproduction steps and a screenshot. Confirm before calling publish_form, then share the link. Later use list_submissions to read tester feedback for this form.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
class CreateAgentPreviewFeedbackFormTool extends AuthenticatedMcpTool
{
    public function handle(Request $request, AgentFormIntegration $forms): ResponseFactory
    {
        $data = $request->validate([
            'workspace_id' => ['nullable', 'integer', 'min:1'],
            'title' => ['nullable', 'string', 'max:180'],
        ]);

        return Response::structured($forms->createFeedbackDraft(
            $this->user($request),
            $data['workspace_id'] ?? null,
            $data['title'] ?? 'Preview feedback',
        ));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'workspace_id' => $schema->integer()->min(1)->description('Required if the account has more than one workspace.'),
            'title' => $schema->string()->max(180),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'message' => $schema->string()->required(),
            'form' => McpOutputSchema::form($schema)->required(),
            'disabled_features' => $schema->union(['object', 'array'])->required(),
            'next_step' => $schema->string()->required(),
            'editor_url' => $schema->string()->format('uri')->required(),
        ];
    }
}
