<?php

namespace App\Console\Commands;

use App\Services\WhatsAppService;
use Illuminate\Console\Command;

class TestWhatsAppCommand extends Command
{
    protected $signature = 'whatsapp:test {phone} {message?}';
    protected $description = 'Send a test WhatsApp message';

    public function handle(WhatsAppService $service): int
    {
        $phone = $this->argument('phone');
        $message = $this->argument('message') ?? 'Test message from Restaurant Management - WhatsApp is working!';

        $this->info("Sending to {$phone}...");
        $result = $service->sendTextMessage($phone, $message);

        if ($result) {
            $this->info('SUCCESS: Message sent.');
            return 0;
        }

        $this->error('FAILED: Check storage/logs/laravel.log');
        return 1;
    }
}
