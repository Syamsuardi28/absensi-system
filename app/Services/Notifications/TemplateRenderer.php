<?php

namespace App\Services\Notifications;

use App\Models\NotificationTemplate;

class TemplateRenderer
{
    private const DEFAULTS = [
        'alpa_alert' => [
            'email' => [
                'subject' => 'Notifikasi Ketidakhadiran - {{student_name}}',
                'body' => 'Putra/putri Anda, {{student_name}}, tercatat tidak hadir (Alpa) pada {{date}}.',
            ],
            'whatsapp' => [
                'subject' => null,
                'body' => 'SIAP: {{student_name}} tercatat Alpa pada {{date}}. Mohon hubungi sekolah.',
            ],
        ],
        'leave_decision' => [
            'email' => [
                'subject' => 'Status Pengajuan {{type}}',
                'body' => 'Pengajuan {{type}} periode {{start_date}} s/d {{end_date}} telah {{status}}.',
            ],
            'whatsapp' => [
                'subject' => null,
                'body' => 'SIAP: Pengajuan {{type}} {{start_date}} s/d {{end_date}} telah {{status}}.',
            ],
        ],
    ];

    public function render(string $key, string $channel, array $payload): array
    {
        $template = NotificationTemplate::where('key', $key)
            ->where('channel', $channel)
            ->where('is_active', true)
            ->first();

        $default = self::DEFAULTS[$key][$channel] ?? ['subject' => null, 'body' => ''];

        $subject = $template?->subject ?? $default['subject'];
        $body = $template?->body ?? $default['body'];

        return [
            'subject' => $this->replace($subject, $payload),
            'body' => $this->replace($body, $payload),
        ];
    }

    private function replace(?string $value, array $payload): ?string
    {
        if ($value === null) {
            return null;
        }

        foreach ($payload as $key => $replacement) {
            if (is_scalar($replacement)) {
                $value = str_replace('{{'.$key.'}}', (string) $replacement, $value);
            }
        }

        return $value;
    }
}
