<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\NotificationTemplateRequest;
use App\Models\NotificationTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationTemplateController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $templates = NotificationTemplate::query()
            ->when($request->channel, fn ($q) => $q->where('channel', $request->channel))
            ->orderBy('key')
            ->paginate(50);

        return response()->json([
            'success' => true,
            'data' => $templates,
        ]);
    }

    public function store(NotificationTemplateRequest $request): JsonResponse
    {
        $data = $request->validated();
        $template = NotificationTemplate::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Template notifikasi berhasil dibuat.',
            'data' => $template,
        ], 201);
    }

    public function update(NotificationTemplateRequest $request, NotificationTemplate $notificationTemplate): JsonResponse
    {
        $data = $request->validated();
        $notificationTemplate->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Template notifikasi berhasil diperbarui.',
            'data' => $notificationTemplate->fresh(),
        ]);
    }

    public function destroy(NotificationTemplate $notificationTemplate): JsonResponse
    {
        $notificationTemplate->delete();

        return response()->json([
            'success' => true,
            'message' => 'Template notifikasi berhasil dihapus.',
        ]);
    }
}
