<?php

namespace App\Http\Controllers\Forms;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateClientCollectionRequest;
use App\Models\Forms\ClientCollection;
use App\Models\Forms\Form;
use App\Models\Workspace;
use App\Service\Forms\ClientCollectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientCollectionController extends Controller
{
    public function __construct(private ClientCollectionService $collections)
    {
    }

    public function store(CreateClientCollectionRequest $request, Workspace $workspace): JsonResponse
    {
        $this->authorize('ownsWorkspace', $workspace);
        $this->authorize('create', [Form::class, $workspace]);
        $collection = $this->collections->create($workspace, $request->user(), $request->validated());

        return $this->success([
            'slug' => $collection->form->slug,
            'collection' => $this->collections->status($collection, true),
        ])->header('Cache-Control', 'no-store');
    }

    public function dashboard(Form $form): JsonResponse
    {
        $this->authorize('view', $form);
        $collection = $form->clientCollection()->with('submission')->first();
        $collection?->setRelation('form', $form);

        return $this->success([
            'collection' => $collection ? $this->collections->status($collection, true) : null,
        ])->header('Cache-Control', 'no-store');
    }

    public function show(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'uuid']]);
        $collection = ClientCollection::where('token', $data['token'])
            ->whereHas('form.workspace')->with(['form.workspace', 'submission'])->firstOrFail();

        return $this->respond($collection);
    }

    public function save(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'revision' => ['required', 'integer', 'min:0'],
            'answers' => ['sometimes', 'array', 'max:24'],
            'uploads' => ['sometimes', 'array', 'max:24'],
        ]);
        $collection = $this->collections->save(
            $data['token'],
            (int) $data['revision'],
            $data['answers'] ?? [],
            $data['uploads'] ?? [],
        );

        return $this->respond($collection);
    }

    private function respond(ClientCollection $collection): JsonResponse
    {
        return $this->success([
            'collection' => $this->collections->status($collection),
        ])->header('Cache-Control', 'no-store');
    }
}
