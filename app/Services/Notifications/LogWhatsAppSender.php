<?php

namespace App\Services\Notifications;

use Illuminate\Support\Facades\Log;

class LogWhatsAppSender implements WhatsAppSender
{
    public function send(string $recipient, string $message): void
    {
        Log::info('WhatsApp notification', [
            'recipient' => $recipient,
            'message' => $message,
        ]);
    }
}
