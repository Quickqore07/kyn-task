<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\AuthorizedCompanies;
use App\Services\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    use AuthorizedCompanies;

    public function index(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'company', 'index'), 403);

        $companies = Company::query()
            ->with(['creator:id,name'])
            ->select(['id', 'name', 'created_by', 'active', 'created_at', 'updated_at'])
            ->when($request->user()->role?->name !== 'Super Admin', function ($query) use ($request) {
                $this->scopeAuthorizedCompanies($query, $request->user(), 'id');
            })
            ->filter();

        $companies->getCollection()->transform(function (Company $company) {
            $company->deletable = ! $company->tasks()->exists();

            return $company;
        });

        return response()->json([
            'collection' => $companies,
        ]);
    }

    public function create(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'company', 'create'), 403);

        return response()->json([
            'form' => $this->formData(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'company', 'create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'active' => ['required', 'boolean'],
        ]);

        $company = Company::query()->create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'id' => $company->id,
            'message' => 'Company created successfully.',
        ], 201);
    }

    public function show(Request $request, Company $company): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'company', 'show'), 403);
        abort_unless($this->canAccessCompany($request->user(), $company->id), 403);

        $company->load(['creator:id,name']);
        $company->not_deletable = $company->tasks()->exists();

        return response()->json([
            'model' => $company->only([
                'id',
                'name',
                'active',
                'created_by',
                'creator',
                'created_at',
                'updated_at',
                'not_deletable',
            ]),
        ]);
    }

    public function edit(Request $request, Company $company): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'company', 'update'), 403);
        abort_unless($this->canAccessCompany($request->user(), $company->id), 403);

        return response()->json([
            'form' => [
                ...$this->formData(),
                'name' => $company->name,
                'active' => (int) $company->active,
            ],
        ]);
    }

    public function update(Request $request, Company $company): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'company', 'update'), 403);
        abort_unless($this->canAccessCompany($request->user(), $company->id), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('companies', 'name')->ignore($company->id)],
            'active' => ['required', 'boolean'],
        ]);

        $company->update($validated);

        return response()->json([
            'id' => $company->id,
            'message' => 'Company updated successfully.',
        ]);
    }

    public function destroy(Request $request, Company $company): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'company', 'delete'), 403);
        abort_unless($this->canAccessCompany($request->user(), $company->id), 403);

        if ($company->tasks()->exists()) {
            return response()->json(['message' => 'Cannot delete a company that has tasks assigned.'], 422);
        }

        $company->delete();

        return response()->json([
            'deleted' => true,
            'message' => 'Company deleted.',
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $companies = Company::query()
            ->when($request->user()->role?->name !== 'Super Admin', function ($query) use ($request) {
                $this->scopeAuthorizedCompanies($query, $request->user(), 'id');
            })
            ->when($request->query('query'), function ($query, $search) {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->where('active', true)
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'name']);

        return response()->json([
            'collection' => $companies,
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
