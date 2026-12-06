<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Task::with(['project', 'assignee', 'status']);

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->query('project_id'));
        }

        if ($request->filled('status_id')) {
            $query->where('status_id', $request->query('status_id'));
        }

        return response()->json(['data' => $query->get()], 200);
    }

    public function show(string $id): JsonResponse
    {
        $task = Task::with(['project', 'assignee', 'status', 'comments'])->find($id);

        if (!$task) {
            return response()->json(['error' => 'Task not found by id ' . $id], 404);
        }

        return response()->json(['data' => $task], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_id'  => 'required|exists:projects,id',
            'assignee_id' => 'nullable|exists:users,id',
            'status_id'   => 'required|exists:task_statuses,id',
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority'    => 'nullable|integer|min:1|max:5',
            'due_date'    => 'nullable|date',
        ]);

        $task = Task::create($validated);

        return response()->json(['data' => $task->load(['project', 'assignee', 'status'])], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $task = Task::find($id);

        if (!$task) {
            return response()->json(['error' => 'Task not found by id ' . $id], 404);
        }

        $validated = $request->validate([
            'project_id'  => 'sometimes|required|exists:projects,id',
            'assignee_id' => 'nullable|exists:users,id',
            'status_id'   => 'sometimes|required|exists:task_statuses,id',
            'title'       => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'priority'    => 'nullable|integer|min:1|max:5',
            'due_date'    => 'nullable|date',
        ]);

        $task->update($validated);

        return response()->json(['data' => $task->load(['project', 'assignee', 'status'])], 200);
    }

    public function destroy(string $id): JsonResponse
    {
        $task = Task::find($id);

        if (!$task) {
            return response()->json(['error' => 'Task not found by id ' . $id], 404);
        }

        $task->delete();

        return response()->json(['data' => 'Task deleted'], 200);
    }
}