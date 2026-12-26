<?php

namespace App\Http\Controllers\Forms;

use App\Http\Controllers\Controller;
use App\Service\Forms\AgentFormIntegration;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AgentFormsController extends Controller
{
    public function integration(Request $request, int $formId, AgentFormIntegration $forms): array
    {
        return $forms->integration($request->user(), $formId);
    }

    public function test(Request $request, int $formId, string $testId, AgentFormIntegration $forms): array
    {
        abort_unless(Str::isUuid($testId), 404);

        return $forms->testResult($request->user(), $formId, $testId);
    }

    public function createFeedback(Request $request, AgentFormIntegration $forms): array
    {
        $data = $request->validate([
            'workspace_id' => ['required', 'integer', 'min:1'],
            'title' => ['nullable', 'string', 'max:180'],
        ]);

        return $forms->createFeedbackDraft($request->user(), $data['workspace_id'], $data['title'] ?? 'Preview feedback');
    }
}
