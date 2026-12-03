<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\QrCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QrController extends Controller
{
    public function __construct(private QrCodeService $qrService) {}

    public function my(Request $request): JsonResponse
    {
        $user = $request->user();
        $generated = ! $user->qr_token;
        $token = $user->qr_token ?: $this->qrService->generate($user);

        if ($generated) {
            AuditLogService::log('qr_generate', User::class, $user->id, $user);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'qr_token' => $token,
                'qr_image' => $this->qrService->renderQrImage($token),
            ],
        ]);
    }

    public function show(Request $request, int $userId): JsonResponse
    {
        $user = User::findOrFail($userId);
        $generated = ! $user->qr_token;
        $token = $user->qr_token ?: $this->qrService->generate($user);

        if ($generated) {
            AuditLogService::log('qr_generate', User::class, $user->id, $request->user());
        }

        return response()->json([
            'success' => true,
            'data' => [
                'qr_token' => $token,
                'qr_image' => $this->qrService->renderQrImage($token),
            ],
        ]);
    }

    public function regenerate(Request $request, int $userId): JsonResponse
    {
        $user = User::findOrFail($userId);
        $token = $this->qrService->regenerate($user);

        AuditLogService::log('qr_regenerate', User::class, $user->id, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'QR Code berhasil diregenerasi.',
            'data' => [
                'qr_token' => $token,
                'qr_image' => $this->qrService->renderQrImage($token),
            ],
        ]);
    }
}
