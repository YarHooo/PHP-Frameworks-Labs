<?php

namespace App\Http\Controllers;

use App\Models\ProjectMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectMemberController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ProjectMember::with(['project', 'user']);

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->query('project_id'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->query('user_id'));
        }

        return response()->json(['data' => $query->get()], 200);
    }

    public function show(string $id): JsonResponse
    {
        $member = ProjectMember::with(['project', 'user'])->find($id);

        if (!$member) {
            return response()->json(['error' => 'Project member not found by id ' . $id], 404);
        }

        return response()->json(['data' => $member], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'user_id'    => 'required|exists:users,id',
            'team_role'  => 'nullable|string|max:50',
            'joined_at'  => 'nullable|date',
        ]);

        $alreadyMember = ProjectMember::where('project_id', $validated['project_id'])
            ->where('user_id', $validated['user_id'])
            ->exists();

        if ($alreadyMember) {
            return response()->json(['error' => 'User is already a member of this project'], 409);
        }

        $validated['joined_at'] = $validated['joined_at'] ?? now();

        $member = ProjectMember::create($validated);

        return response()->json(['data' => $member->load(['project', 'user'])], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $member = ProjectMember::find($id);

        if (!$member) {
            return response()->json(['error' => 'Project member not found by id ' . $id], 404);
        }

        $validated = $request->validate([
            'team_role' => 'sometimes|required|string|max:50',
            'joined_at' => 'nullable|date',
        ]);

        $member->update($validated);

        return response()->json(['data' => $member->load(['project', 'user'])], 200);
    }

    public function destroy(string $id): JsonResponse
    {
        $member = ProjectMember::find($id);

        if (!$member) {
            return response()->json(['error' => 'Project member not found by id ' . $id], 404);
        }

        $member->delete();

        return response()->json(['data' => 'Project member deleted'], 200);
    }
}