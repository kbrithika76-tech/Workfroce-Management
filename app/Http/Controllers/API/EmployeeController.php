<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class EmployeeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::query();
        
        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }
        
        // Both admin and employee can view the directory (or you can restrict it here)
        return response()->json($query->paginate($request->integer('per_page', 10)));
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'employee_code' => ['nullable', 'string', 'max:50', 'unique:users,employee_code'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:50'],
            'role' => ['required', 'string', 'in:'.User::ROLE_EMPLOYEE.','.User::ROLE_ADMIN],
            'department' => ['nullable', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'string', 'in:active,inactive'],
        ]);

        $employee = User::create([
            'employee_code' => $request->string('employee_code'),
            'name' => $request->string('name'),
            'email' => $request->string('email'),
            'password' => Hash::make($request->string('password')),
            'phone' => $request->string('phone'),
            'role' => $request->string('role'),
            'department' => $request->string('department'),
            'designation' => $request->string('designation'),
            'status' => $request->string('status'),
        ]);

        return response()->json($employee, 201);
    }

    public function show(Request $request, User $employee): JsonResponse
    {
        $user = $request->user();

        if (! $user->isAdmin() && $user->id !== $employee->id) {
            abort(403, 'Unauthorized to view this employee.');
        }

        return response()->json($employee);
    }

    public function update(Request $request, User $employee): JsonResponse
    {
        $user = $request->user();

        if (! $user->isAdmin() && $user->id !== $employee->id) {
            abort(403, 'Unauthorized to edit this employee.');
        }

        $request->validate([
            'employee_code' => ['sometimes', 'string', 'max:50', 'unique:users,employee_code,'.$employee->id],
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', 'unique:users,email,'.$employee->id],
            'password' => ['nullable', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:50'],
            'role' => ['sometimes', 'string', 'in:'.User::ROLE_EMPLOYEE.','.User::ROLE_ADMIN],
            'department' => ['nullable', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'string', 'in:active,inactive'],
        ]);

        $employee->fill($request->only(['employee_code', 'name', 'email', 'phone', 'role', 'department', 'designation', 'status']));

        if ($request->filled('password')) {
            $employee->password = Hash::make($request->string('password'));
        }

        $employee->save();

        return response()->json($employee);
    }

    public function destroy(Request $request, User $employee): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Unauthorized to delete employee.');
        }

        $employee->delete();

        return response()->json(['message' => 'Employee deleted.']);
    }

    public function tasks(Request $request, User $employee): JsonResponse
    {
        $user = $request->user();

        if (! $user->isAdmin() && $user->id !== $employee->id) {
            abort(403, 'Unauthorized to view tasks for this employee.');
        }

        return response()->json($employee->tasks()->get());
    }
}
