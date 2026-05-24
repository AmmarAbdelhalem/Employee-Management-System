<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\CheckInRequest;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AttendanceController extends Controller
{
    public function checkIn(CheckInRequest $request): JsonResponse
    {
        $user = $request->user();
        $today = now()->toDateString();

        $existing = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if ($existing !== null && $existing->check_in_time !== null) {
            return response()->json([
                'message' => 'You have already checked in for today.',
            ], 422);
        }

        $now = now();
        $status = $this->resolveCheckInStatus($now);

        if ($existing !== null) {
            $existing->update([
                'check_in_time' => $now->format('H:i:s'),
                'status' => $status,
            ]);

            $attendance = $existing->fresh();
        } else {
            $attendance = Attendance::query()->create([
                'user_id' => $user->id,
                'date' => $today,
                'check_in_time' => $now->format('H:i:s'),
                'status' => $status,
            ]);
        }

        return response()->json([
            'message' => 'Checked in successfully.',
            'attendance' => new AttendanceResource($attendance),
        ], 201);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = now()->toDateString();

        $attendance = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if ($attendance === null || $attendance->check_in_time === null) {
            return response()->json([
                'message' => 'You must check in before checking out.',
            ], 422);
        }

        if ($attendance->check_out_time !== null) {
            return response()->json([
                'message' => 'You have already checked out for today.',
            ], 422);
        }

        $attendance->update([
            'check_out_time' => now()->format('H:i:s'),
        ]);

        return response()->json([
            'message' => 'Checked out successfully.',
            'attendance' => new AttendanceResource($attendance->fresh()),
        ]);
    }

    private function resolveCheckInStatus(Carbon $checkInTime): string
    {
        $cutoff = config('attendance.check_in_cutoff', '09:00');
        $cutoffToday = $checkInTime->copy()->setTimeFromTimeString($cutoff);

        return $checkInTime->greaterThan($cutoffToday) ? 'late' : 'present';
    }
}
