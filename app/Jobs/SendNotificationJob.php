<?php

namespace App\Jobs;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Notification;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Notifications\AlpaNotification;
use App\Notifications\LeaveStatusNotification;
use App\Notifications\TemplatedNotification;
use App\Services\Notifications\TemplateRenderer;
use App\Services\Notifications\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private User $user,
        private string $channel,
        private string $type,
        private array $payload,
    ) {}

    public function handle(TemplateRenderer $renderer, WhatsAppService $whatsApp): void
    {
        $notification = Notification::create([
            'user_id' => $this->user->id,
            'type' => $this->type,
            'channel' => $this->channel,
            'payload' => $this->payload,
            'status' => 'pending',
        ]);

        try {
            if ($this->channel === 'email') {
                $this->sendEmail($notification, $renderer);
            } elseif ($this->channel === 'whatsapp') {
                $this->sendWhatsApp($notification, $renderer, $whatsApp);
            } else {
                throw new \RuntimeException('Channel notifikasi tidak dikenal.');
            }

            $notification->markAsSent();
        } catch (\Throwable $exception) {
            $notification->markAsFailed();
            $this->fail($exception);
        }
    }

    private function sendEmail(Notification $notification, TemplateRenderer $renderer): void
    {
        $recipient = $this->emailRecipient();

        if (! $recipient) {
            throw new \RuntimeException('Email penerima tidak tersedia.');
        }

        $template = NotificationTemplate::where('key', $this->type)
            ->where('channel', 'email')
            ->where('is_active', true)
            ->first();

        if ($template) {
            $rendered = $renderer->render($this->type, 'email', $this->payload);
            NotificationFacade::route('mail', $recipient)
                ->notify(new TemplatedNotification($rendered['subject'] ?? 'Notifikasi SIAP', $rendered['body'] ?? ''));

            return;
        }

        if ($this->type === 'alpa_alert' && ! empty($this->payload['attendance_id'])) {
            $attendance = Attendance::with('user.student')->find($this->payload['attendance_id']);
            if ($attendance) {
                NotificationFacade::route('mail', $recipient)->notify(new AlpaNotification($attendance));
            }

            return;
        }

        if ($this->type === 'leave_decision' && ! empty($this->payload['leave_request_id'])) {
            $leaveRequest = LeaveRequest::find($this->payload['leave_request_id']);
            if ($leaveRequest) {
                $this->user->notify(new LeaveStatusNotification($leaveRequest));
            }
        }
    }

    private function sendWhatsApp(Notification $notification, TemplateRenderer $renderer, WhatsAppService $whatsApp): void
    {
        $recipient = $this->whatsappRecipient();

        if (! $recipient) {
            throw new \RuntimeException('Nomor WhatsApp penerima tidak tersedia.');
        }

        $rendered = $renderer->render($this->type, 'whatsapp', $this->payload);
        $whatsApp->send($recipient, (string) ($rendered['body'] ?? ''));
    }

    private function emailRecipient(): ?string
    {
        if ($this->type === 'alpa_alert' && ! empty($this->payload['attendance_id'])) {
            $attendance = Attendance::with('user.student')->find($this->payload['attendance_id']);

            return $attendance?->user?->student?->parent_email ?: $this->user->email;
        }

        return $this->user->email;
    }

    private function whatsappRecipient(): ?string
    {
        if ($this->type === 'alpa_alert' && ! empty($this->payload['attendance_id'])) {
            $attendance = Attendance::with('user.student')->find($this->payload['attendance_id']);

            return $attendance?->user?->student?->parent_phone ?: $this->user->phone;
        }

        return $this->user->phone;
    }
}
