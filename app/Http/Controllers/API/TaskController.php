<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Task;
use Illuminate\Http\JsonResponse;

class TaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Task::with(['assignedToUser', 'assignedByUser'])->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority'));
        }
        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', $request->integer('assigned_to'));
        }

        if (!$user->isAdmin()) {
            $query->where(function($q) use ($user) {
                $q->where('assigned_to', $user->id)
                  ->orWhere('assigned_by', $user->id);
            });
        }

        return response()->json($query->paginate($request->integer('per_page', 10)));
    }

    public function myTasks(Request $request): JsonResponse
    {
        $query = Task::with(['assignedToUser', 'assignedByUser'])
            ->where('assigned_to', $request->user()->id)
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority'));
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            abort(403, 'Only admins can create tasks.');
        }

        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
            'priority' => ['required', 'string', 'in:low,medium,high'],
            'status' => ['required', 'string', 'in:pending,in_progress,completed'],
            'due_date' => ['nullable', 'date'],
        ]);

        $task = Task::create([
            'title' => $request->string('title'),
            'description' => $request->string('description'),
            'assigned_by' => $request->user()->id,
            'assigned_to' => $request->integer('assigned_to'),
            'priority' => $request->string('priority'),
            'status' => $request->string('status'),
            'due_date' => $request->string('due_date'),
        ]);

        return response()->json($task->load(['assignedToUser', 'assignedByUser']), 201);
    }

    public function show(Request $request, Task $task): JsonResponse
    {
        return response()->json($task->load(['assignedToUser', 'assignedByUser']));
    }

    public function update(Request $request, Task $task): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            abort(403, 'Only admins can edit tasks.');
        }

        $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['sometimes', 'integer', 'exists:users,id'],
            'priority' => ['sometimes', 'string', 'in:low,medium,high'],
            'status' => ['sometimes', 'string', 'in:pending,in_progress,completed'],
            'due_date' => ['nullable', 'date'],
        ]);

        $task->update($request->all());

        return response()->json($task->load(['assignedToUser', 'assignedByUser']));
    }

    public function updateStatus(Request $request, Task $task): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'string', 'in:pending,in_progress,completed'],
        ]);

        $task->update(['status' => $request->string('status')]);

        return response()->json($task->load(['assignedToUser', 'assignedByUser']));
    }

    public function destroy(Request $request, Task $task): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            abort(403, 'Only admins can delete tasks.');
        }

        $task->delete();
        return response()->json(['message' => 'Task deleted']);
    }
}
