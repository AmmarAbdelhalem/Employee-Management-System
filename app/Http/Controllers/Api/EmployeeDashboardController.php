<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DashboardStatsResource;
use App\Models\Attendance;
use App\Models\WorkRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeDashboardController extends Controller
{
    public function stats(Request $request): JsonResource
    {
        $user = $request->user();
        $month = now()->month;
        $year = now()->year;

        $attendanceQuery = Attendance::query()
            ->where('user_id', $user->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year);

        $totalDaysPresent = (clone $attendanceQuery)
            ->whereIn('status', ['present', 'late'])
            ->count();

        $totalDaysAbsent = (clone $attendanceQuery)
            ->where('status', 'absent')
            ->count();

        $totalApprovedLeaves = WorkRequest::query()
            ->where('user_id', $user->id)
            ->where('type', 'leave')
            ->where('status', 'approved')
            ->whereMonth('created_at', $month)
            ->whereYear('created_at', $year)
            ->count();

        return new DashboardStatsResource([
            'total_days_present' => $totalDaysPresent,
            'total_days_absent' => $totalDaysAbsent,
            'total_approved_leaves' => $totalApprovedLeaves,
        ]);
    }
}
