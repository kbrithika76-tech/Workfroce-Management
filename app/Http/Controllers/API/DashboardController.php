<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function getStats(Request $request): JsonResponse
    {
        $user = $request->user();
        $date = now()->toDateString();

        if ($user->isAdmin()) {
            $totalEmployees = User::where('role', 'employee')->count();
            
            // Attendance
            $attendanceToday = AttendanceRecord::where('attendance_date', $date)->get();
            $presentToday = $attendanceToday->whereIn('status', ['present', 'half_day'])->count();
            $absentToday = $totalEmployees - $presentToday;
            
            // Active right now (check_in not null, check_out null)
            $onlineEmployees = $attendanceToday->whereNotNull('check_in')->whereNull('check_out')->count();

            // Tasks
            $pendingTasks = Task::where('status', 'pending')->count();
            $completedTasks = Task::where('status', 'completed')->count();

            return response()->json([
                'data' => [
                    'totalEmployees' => $totalEmployees,
                    'presentToday' => $presentToday,
                    'absentToday' => $absentToday,
                    'onlineEmployees' => $onlineEmployees,
                    'pendingTasks' => $pendingTasks,
                    'completedTasks' => $completedTasks,
                ]
            ]);
        } else {
            // Employee stats
            $myTasks = Task::where('assigned_to', $user->id);
            $pendingTasks = (clone $myTasks)->where('status', 'pending')->count();
            $completedTasks = (clone $myTasks)->where('status', 'completed')->count();

            // Attendance
            $myAttendance = AttendanceRecord::where('user_id', $user->id)
                ->where('attendance_date', $date)
                ->first();

            $isOnline = $myAttendance && $myAttendance->check_in && !$myAttendance->check_out ? 1 : 0;

            return response()->json([
                'data' => [
                    'totalEmployees' => 0,
                    'presentToday' => $myAttendance ? 1 : 0,
                    'absentToday' => $myAttendance ? 0 : 1,
                    'onlineEmployees' => $isOnline,
                    'pendingTasks' => $pendingTasks,
                    'completedTasks' => $completedTasks,
                ]
            ]);
        }
    }
}
