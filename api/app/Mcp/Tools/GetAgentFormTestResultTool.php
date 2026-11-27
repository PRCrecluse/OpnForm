<?php

namespace App\Mcp\Tools;

use App\Service\Forms\AgentFormIntegration;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Name('get_form_test_result')]
#[Description('Check whether this form stored a submission with the exact test UUID. Include agent_test_id in the actual browser submission JSON or add _agent_test_id to the hosted form URL before submitting. Reports recorded email status separately. Never sends a submission or email. Recheck the result while pending instead of resubmitting.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
class GetAgentFormTestResultTool extends AuthenticatedMcpTool
{
    public function handle(Request $request, AgentFormIntegration $forms): ResponseFactory
    {
        $data = $request->validate([
            'form_id' => ['required', 'integer', 'min:1'],
            'test_id' => ['required', 'uuid'],
        ]);

        return Response::structured($forms->testResult($this->user($request), $data['form_id'], $data['test_id']));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'form_id' => $schema->integer()->min(1)->required(),
            'test_id' => $schema->string()->format('uuid')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'test_id' => $schema->string()->format('uuid')->required(),
            'status' => $schema->string()->enum(['received', 'awaiting_submission'])->required(),
            'submission_id' => $schema->integer()->nullable()->required(),
            'received_at' => $schema->string()->format('date-time')->nullable()->required(),
            'notifications' => $schema->array()->items($schema->object([
                'integration_id' => $schema->integer()->required(),
                'status' => $schema->string()->required(),
                'updated_at' => $schema->string()->format('date-time')->nullable()->required(),
            ])->withoutAdditionalProperties())->required(),
        ];
    }
}
