<?php

namespace App\Http\Controllers\Api;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ScanAttendanceRequest;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Models\Schedule;
use App\Services\AttendanceService;
use App\Services\QrCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function __construct(
        private AttendanceService $attendanceService,
        private QrCodeService $qrService,
    ) {}

    public function scan(ScanAttendanceRequest $request): JsonResponse
    {
        try {
            $user = $this->qrService->validate($request->qr_token);

            if (! $user) {
                return response()->json([
                    'success' => false,
                    'message' => 'QR Code tidak valid atau pengguna tidak aktif.',
                ], 404);
            }

            $schedule = $request->filled('schedule_id')
                ? Schedule::findOrFail($request->integer('schedule_id'))
                : null;

            $attendance = $this->attendanceService->recordScan($user, $schedule);

            return response()->json([
                'success' => true,
                'message' => 'Absensi berhasil dicatat.',
                'data' => new AttendanceResource($attendance),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 409);
        }
    }

    public function history(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);

        $data = $this->attendanceService->getHistory(
            $request->user(),
            $request->input('month'),
            $request->input('year'),
            $perPage,
        );

        return response()->json([
            'success' => true,
            'data' => AttendanceResource::collection($data)->response()->getData(),
        ]);
    }

    public function session(Request $request): JsonResponse
    {
        $this->authorize('recordSession', Attendance::class);

        $validated = $request->validate([
            'schedule_id' => ['required', 'exists:schedules,id'],
            'date' => ['required', 'date'],
            'attendances' => ['required', 'array', 'min:1'],
            'attendances.*.user_id' => ['required', 'exists:users,id'],
            'attendances.*.status' => ['required', 'string', Rule::in(array_column(AttendanceStatus::cases(), 'value'))],
            'attendances.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        $results = $this->attendanceService->recordSession(
            (int) $validated['schedule_id'],
            $validated['attendances'],
            $request->user(),
            $validated['date'],
        );

        return response()->json([
            'success' => true,
            'message' => 'Absensi sesi berhasil disimpan.',
            'data' => AttendanceResource::collection(collect($results)),
        ]);
    }

    public function report(Request $request): JsonResponse
    {
        $this->authorize('report', Attendance::class);

        $data = $this->attendanceService->getReport($request->only([
            'class_id', 'schedule_id', 'date', 'start_date', 'end_date', 'status', 'per_page',
        ]));

        return response()->json([
            'success' => true,
            'data' => AttendanceResource::collection($data)->response()->getData(),
        ]);
    }
}
