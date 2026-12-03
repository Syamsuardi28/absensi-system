<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeaveRequest;
use App\Http\Resources\LeaveRequestResource;
use App\Models\LeaveRequest;
use App\Services\LeaveRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeaveRequestController extends Controller
{
    public function __construct(private LeaveRequestService $leaveService) {}

    public function store(StoreLeaveRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('leave-attachments', 'local');
        }

        $leaveRequest = $this->leaveService->submit($data, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan izin berhasil dikirim.',
            'data' => new LeaveRequestResource($leaveRequest->load('user')),
        ], 201);
    }

    public function myRequests(Request $request): JsonResponse
    {
        $requests = $this->leaveService->getUserRequests($request->user());

        return response()->json([
            'success' => true,
            'data' => LeaveRequestResource::collection($requests)->response()->getData(),
        ]);
    }

    public function attachment(LeaveRequest $leaveRequest): StreamedResponse
    {
        $this->authorize('view', $leaveRequest);

        abort_unless(
            $leaveRequest->attachment_path && Storage::disk('local')->exists($leaveRequest->attachment_path),
            404,
            'Lampiran tidak ditemukan.',
        );

        return Storage::disk('local')->download(
            $leaveRequest->attachment_path,
            basename($leaveRequest->attachment_path),
        );
    }

    public function pending(Request $request): JsonResponse
    {
        $requests = $this->leaveService->getPending($request->user());

        return response()->json([
            'success' => true,
            'data' => LeaveRequestResource::collection($requests)->response()->getData(),
        ]);
    }

    public function approve(int $id, Request $request): JsonResponse
    {
        $leave = LeaveRequest::findOrFail($id);

        $this->authorize('approve', $leave);

        $this->leaveService->approve($leave, $request->user(), $request->input('note'));

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan izin disetujui.',
            'data' => new LeaveRequestResource($leave->fresh()->load(['user', 'approvedBy'])),
        ]);
    }

    public function reject(int $id, Request $request): JsonResponse
    {
        $leave = LeaveRequest::findOrFail($id);

        $this->authorize('reject', $leave);

        $request->validate(['rejection_note' => ['required', 'string']]);

        $this->leaveService->reject($leave, $request->user(), $request->input('rejection_note'));

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan izin ditolak.',
            'data' => new LeaveRequestResource($leave->fresh()->load(['user', 'approvedBy'])),
        ]);
    }
}
