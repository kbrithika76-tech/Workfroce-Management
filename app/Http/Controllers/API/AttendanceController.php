<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AttendanceController extends Controller
{
    public function checkIn(Request $request): JsonResponse
    {
        $user = $request->user();
        $date = now()->toDateString();

        $record = AttendanceRecord::firstOrCreate(
            ['user_id' => $user->id, 'attendance_date' => $date],
            ['check_in' => now()->toTimeString(), 'status' => 'present']
        );

        return response()->json($record, 201);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $user = $request->user();
        $date = now()->toDateString();

        $record = AttendanceRecord::where('user_id', $user->id)
            ->where('attendance_date', $date)
            ->firstOrFail();

        $checkIn = Carbon::parse($record->attendance_date . ' ' . $record->check_in);
        $checkOut = now();
        $hours = $checkIn->diffInMinutes($checkOut) / 60;

        $record->update([
            'check_out' => $checkOut->toTimeString(),
            'total_hours' => round($hours, 2),
        ]);

        return response()->json($record);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = AttendanceRecord::with('user')->orderByDesc('attendance_date');

        if (!$user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('date')) {
            $query->where('attendance_date', $request->string('date'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        return response()->json($query->paginate($request->integer('per_page', 10)));
    }

    public function show(Request $request, AttendanceRecord $session): JsonResponse
    {
        $user = $request->user();

        if (! $user->isAdmin() && $session->user_id !== $user->id) {
            abort(403, 'Unauthorized to view this session.');
        }

        return response()->json($session->load('user'));
    }

    public function report(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = AttendanceRecord::with('user')->orderByDesc('attendance_date');

        if (!$user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('attendance_date', [$request->string('start_date'), $request->string('end_date')]);
        }

        if ($request->filled('month')) {
            $query->whereMonth('attendance_date', Carbon::parse($request->string('month'))->month);
        }

        if ($request->filled('employee_id') && $user->isAdmin()) {
            $query->where('user_id', $request->integer('employee_id'));
        }

        $records = $query->get();

        $summary = [
            'total_present' => $records->where('status', 'present')->count(),
            'total_absent' => $records->where('status', 'absent')->count(),
            'total_half_day' => $records->where('status', 'half_day')->count(),
        ];

        return response()->json([
            'summary' => $summary,
            'data' => $records,
        ]);
    }
}
