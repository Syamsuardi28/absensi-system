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
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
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

            $this->authorize('scan', [$user, $schedule]);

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
        $validated = $request->validate([
            'schedule_id' => ['required', 'exists:schedules,id'],
            'date' => ['required', 'date'],
            'attendances' => ['required', 'array', 'min:1'],
            'attendances.*.user_id' => ['required', 'exists:users,id'],
            'attendances.*.status' => ['required', 'string', Rule::in(array_column(AttendanceStatus::cases(), 'value'))],
            'attendances.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        $schedule = Schedule::findOrFail($validated['schedule_id']);
        $this->authorize('recordSession', $schedule);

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

    public function export(Request $request): Response
    {
        $this->authorize('report', Attendance::class);

        $validated = $request->validate([
            'format' => ['required', 'in:excel,pdf'],
            'class_id' => ['nullable', 'integer'],
            'schedule_id' => ['nullable', 'integer'],
            'date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', 'in:hadir,terlambat,izin,sakit,alpa'],
        ]);

        $filters = $request->only([
            'class_id', 'schedule_id', 'date', 'start_date', 'end_date', 'status',
        ]);

        $rows = $this->attendanceService->getReportRows($filters, $request->user());
        $filename = 'laporan-absensi-'.now()->format('Ymd-His');

        if ($validated['format'] === 'pdf') {
            return Pdf::loadView('reports.attendance-pdf', [
                'rows' => $rows,
                'filters' => $filters,
            ])->setPaper('a4', 'landscape')->download($filename.'.pdf');
        }

        return response()
            ->view('reports.attendance-excel', ['rows' => $rows])
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'.xls"');
    }

    public function report(Request $request): JsonResponse
    {
        $this->authorize('report', Attendance::class);

        $data = $this->attendanceService->getReport($request->only([
            'class_id', 'schedule_id', 'date', 'start_date', 'end_date', 'status', 'per_page',
        ]), $request->user());

        return response()->json([
            'success' => true,
            'data' => AttendanceResource::collection($data)->response()->getData(),
        ]);
    }
}
