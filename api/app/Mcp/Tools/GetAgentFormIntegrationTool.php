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

#[Name('get_form_integration')]
#[Description('Get the public JSON submission URL and field identifiers to connect an existing website form while preserving its UI. A null submission URL means publish first or use the hosted form or embed for protected forms, payment, uploads, and signatures. Never put an account token in the website.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
class GetAgentFormIntegrationTool extends AuthenticatedMcpTool
{
    public function handle(Request $request, AgentFormIntegration $forms): ResponseFactory
    {
        $data = $request->validate(['form_id' => ['required', 'integer', 'min:1']]);

        return Response::structured($forms->integration($this->user($request), $data['form_id']));
    }

    public function schema(JsonSchema $schema): array
    {
        return ['form_id' => $schema->integer()->min(1)->required()];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'form_id' => $schema->integer()->required(),
            'title' => $schema->string()->required(),
            'visibility' => $schema->string()->required(),
            'share_url' => $schema->string()->format('uri')->nullable()->required(),
            'submission_url' => $schema->string()->format('uri')->nullable()->required(),
            'fields' => $schema->array()->items($schema->object([
                'id' => $schema->string()->required(),
                'label' => $schema->string()->required(),
                'type' => $schema->string()->required(),
                'required' => $schema->boolean()->required(),
            ])->withoutAdditionalProperties())->required(),
        ];
    }
}
