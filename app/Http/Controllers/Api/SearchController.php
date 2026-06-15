<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function search(Request $request, string $resource): JsonResponse
    {
        if ($resource !== 'roles') {
            abort(404);
        }

        $roles = Role::query()
            ->where('name', '!=', 'Super Admin')
            ->when($request->query('query'), function ($query, $search) {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'name']);

        return response()->json([
            'collection' => $roles,
        ]);
    }
}
