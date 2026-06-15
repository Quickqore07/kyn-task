<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SocialMedia;
use App\Services\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SocialMediaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'social_media', 'index'), 403);

        $socialMedia = SocialMedia::query()
            ->with(['creator:id,name'])
            ->select(['id', 'name', 'created_by', 'active', 'created_at', 'updated_at'])
            ->filter();

        $socialMedia->getCollection()->transform(function (SocialMedia $item) {
            $item->deletable = true;

            return $item;
        });

        return response()->json([
            'collection' => $socialMedia,
        ]);
    }

    public function create(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'social_media', 'create'), 403);

        return response()->json([
            'form' => $this->formData(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'social_media', 'create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'active' => ['required', 'boolean'],
        ]);

        $socialMedia = SocialMedia::query()->create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'id' => $socialMedia->id,
            'message' => 'Social media created successfully.',
        ], 201);
    }

    public function show(Request $request, $id): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'social_media', 'show'), 403);
        $socialMedia = SocialMedia::query()->findOrFail($id);
        $socialMedia->load(['creator:id,name']);
        return response()->json([
            'model' => $socialMedia->only([
                'id',
                'name',
                'active',
                'created_by',
                'creator',
                'created_at',
                'updated_at',
            ]),
        ]);
    }

    public function edit(Request $request, $id): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'social_media', 'update'), 403);
        $socialMedia = SocialMedia::query()->findOrFail($id);
        return response()->json([
            'form' => [
                ...$this->formData(),
                'name' => $socialMedia->name,
                'active' => (int) $socialMedia->active,
            ],
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'social_media', 'update'), 403);
        $socialMedia = SocialMedia::query()->findOrFail($id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('social_media', 'name')->ignore($socialMedia->id)],
            'active' => ['required', 'boolean'],
        ]);

        $socialMedia->update($validated);
        return response()->json([
            'id' => $socialMedia->id,
            'message' => 'Social media updated successfully.',
        ]);
    }

    public function destroy(Request $request, SocialMedia $socialMedia): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'social_media', 'delete'), 403);

        $socialMedia->delete();

        return response()->json([
            'deleted' => true,
            'message' => 'Social media deleted.',
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $items = SocialMedia::query()
            ->when($request->query('query'), function ($query, $search) {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->where('active', true)
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'name']);

        return response()->json([
            'collection' => $items,
        ]);
    }

    private function formData(): array
    {
        return [
            'name' => '',
            'active' => 1,
        ];
    }
}
