<?php

namespace App\Services\Notifications;

interface WhatsAppSender
{
    public function send(string $recipient, string $message): void;
}
