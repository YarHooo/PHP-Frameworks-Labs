<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
{
    $query = Project::with('owner')->filter($request)->orderBy('id');

    return $this->paginated($query, $request);
}

    public function show(string $id): JsonResponse
    {
        $project = Project::with(['owner', 'tasks', 'members'])->find($id);

        if (!$project) {
            return response()->json(['error' => 'Project not found by id ' . $id], 404);
        }

        return response()->json(['data' => $project], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date|after_or_equal:start_date',
            'owner_id'    => 'required|exists:users,id',
        ]);

        $project = Project::create($validated);

        return response()->json(['data' => $project], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $project = Project::find($id);

        if (!$project) {
            return response()->json(['error' => 'Project not found by id ' . $id], 404);
        }

        $validated = $request->validate([
            'name'        => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date|after_or_equal:start_date',
            'owner_id'    => 'sometimes|required|exists:users,id',
        ]);

        $project->update($validated);

        return response()->json(['data' => $project], 200);
    }

    public function destroy(string $id): JsonResponse
    {
        $project = Project::find($id);

        if (!$project) {
            return response()->json(['error' => 'Project not found by id ' . $id], 404);
        }

        $project->delete();

        return response()->json(['data' => 'Project deleted'], 200);
    }
}