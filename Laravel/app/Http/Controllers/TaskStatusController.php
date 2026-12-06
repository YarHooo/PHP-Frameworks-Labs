<?php

namespace App\Http\Controllers;

use App\Models\TaskStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskStatusController extends Controller
{
    public function index(Request $request): JsonResponse
{
    $query = TaskStatus::filter($request)->orderBy('sort_order')->orderBy('id');

    return $this->paginated($query, $request);
}

    public function show(string $id): JsonResponse
    {
        $status = TaskStatus::with('tasks')->find($id);

        if (!$status) {
            return response()->json(['error' => 'Task status not found by id ' . $id], 404);
        }

        return response()->json(['data' => $status], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:100|unique:task_statuses,name',
            'sort_order' => 'nullable|integer|min:0|max:255',
        ]);

        $status = TaskStatus::create($validated);

        return response()->json(['data' => $status], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $status = TaskStatus::find($id);

        if (!$status) {
            return response()->json(['error' => 'Task status not found by id ' . $id], 404);
        }

        $validated = $request->validate([
            'name'       => 'sometimes|required|string|max:100|unique:task_statuses,name,' . $status->id,
            'sort_order' => 'nullable|integer|min:0|max:255',
        ]);

        $status->update($validated);

        return response()->json(['data' => $status], 200);
    }

    public function destroy(string $id): JsonResponse
    {
        $status = TaskStatus::find($id);

        if (!$status) {
            return response()->json(['error' => 'Task status not found by id ' . $id], 404);
        }

        if ($status->tasks()->exists()) {
            return response()->json(['error' => 'Cannot delete status that is used by tasks'], 409);
        }

        $status->delete();

        return response()->json(['data' => 'Task status deleted'], 200);
    }
}