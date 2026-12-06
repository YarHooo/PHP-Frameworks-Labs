<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Comment::with(['task', 'user']);

        if ($request->filled('task_id')) {
            $query->where('task_id', $request->query('task_id'));
        }

        return response()->json(['data' => $query->get()], 200);
    }

    public function show(string $id): JsonResponse
    {
        $comment = Comment::with(['task', 'user'])->find($id);

        if (!$comment) {
            return response()->json(['error' => 'Comment not found by id ' . $id], 404);
        }

        return response()->json(['data' => $comment], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'task_id' => 'required|exists:tasks,id',
            'user_id' => 'required|exists:users,id',
            'body'    => 'required|string',
        ]);

        $comment = Comment::create($validated);

        return response()->json(['data' => $comment->load(['task', 'user'])], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $comment = Comment::find($id);

        if (!$comment) {
            return response()->json(['error' => 'Comment not found by id ' . $id], 404);
        }

        $validated = $request->validate([
            'body' => 'required|string',
        ]);

        $comment->update($validated);

        return response()->json(['data' => $comment->load(['task', 'user'])], 200);
    }

    public function destroy(string $id): JsonResponse
    {
        $comment = Comment::find($id);

        if (!$comment) {
            return response()->json(['error' => 'Comment not found by id ' . $id], 404);
        }

        $comment->delete();

        return response()->json(['data' => 'Comment deleted'], 200);
    }
}