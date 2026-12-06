<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
{
    $query = User::filter($request)->orderBy('id');

    return $this->paginated($query, $request);
}

    public function show(string $id): JsonResponse
    {
        $user = User::with(['ownedProjects', 'projects', 'assignedTasks'])->find($id);

        if (!$user) {
            return response()->json(['error' => 'User not found by id ' . $id], 404);
        }

        return response()->json(['data' => $user], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role'     => 'nullable|string|max:50',
        ]);

        $user = User::create($validated);

        return response()->json(['data' => $user], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json(['error' => 'User not found by id ' . $id], 404);
        }

        $validated = $request->validate([
            'name'     => 'sometimes|required|string|max:255',
            'email'    => 'sometimes|required|email|unique:users,email,' . $user->id,
            'password' => 'sometimes|required|string|min:6',
            'role'     => 'nullable|string|max:50',
        ]);

        $user->update($validated);

        return response()->json(['data' => $user], 200);
    }

    public function destroy(string $id): JsonResponse
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json(['error' => 'User not found by id ' . $id], 404);
        }

        $user->delete();

        return response()->json(['data' => 'User deleted'], 200);
    }
}