<?php

namespace App\Services\Notifications;

use RuntimeException;

class WhatsAppService
{
    public function send(string $recipient, string $message): void
    {
        $driver = config('whatsapp.driver', 'log');

        $sender = match ($driver) {
            'log' => app(LogWhatsAppSender::class),
            default => throw new RuntimeException("Driver WhatsApp [{$driver}] belum dikonfigurasi."),
        };

        $sender->send($recipient, $message);
    }
}
