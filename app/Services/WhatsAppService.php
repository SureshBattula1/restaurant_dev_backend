<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public function __construct()
    {
        //
    }

    public function sendTextMessage(string $to, string $message): bool
    {
        $phone = $this->normalizePhone($to);
        if (!$phone) {
            Log::warning("WhatsApp: Invalid phone number: {$to}");
            return false;
        }

        if ($this->isTwilioConfigured()) {
            return $this->sendViaTwilio($phone, $message);
        }

        if ($this->isMetaConfigured()) {
            return $this->sendViaMeta($phone, $message);
        }

        Log::warning('WhatsApp not configured: Set Twilio (TWILIO_SID, TWILIO_TOKEN, TWILIO_WHATSAPP_FROM) or Meta (WHATSAPP_ACCESS_TOKEN, WHATSAPP_PHONE_NUMBER_ID) credentials in .env');
        return false;
    }

    private function isTwilioConfigured(): bool
    {
        return config('twilio.sid') && config('twilio.token') && config('twilio.whatsapp_from');
    }

    private function isMetaConfigured(): bool
    {
        return config('whatsapp.access_token') && config('whatsapp.phone_number_id');
    }

    private function sendViaTwilio(string $phone, string $message): bool
    {
        $sid = config('twilio.sid');
        $token = config('twilio.token');
        $from = config('twilio.whatsapp_from');
        if (!str_starts_with($from, 'whatsapp:')) {
            $from = 'whatsapp:' . (str_starts_with($from, '+') ? $from : '+' . $from);
        }
        $to = str_starts_with($phone, '+') ? 'whatsapp:' . $phone : 'whatsapp:+' . $phone;

        $url = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json";

        $response = Http::withBasicAuth($sid, $token)
            ->asForm()
            ->post($url, [
                'From' => $from,
                'To' => $to,
                'Body' => $message,
            ]);

        if (!$response->successful()) {
            Log::error('Twilio WhatsApp API error', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);
            return false;
        }

        Log::info('WhatsApp message sent via Twilio', ['to' => $to]);
        return true;
    }

    private function sendViaMeta(string $phone, string $message): bool
    {
        $accessToken = config('whatsapp.access_token');
        $phoneNumberId = config('whatsapp.phone_number_id');
        $url = config('whatsapp.api_url') . '/' . $phoneNumberId . '/messages';
        $to = ltrim($phone, '+'); // Meta API expects digits only

        $response = Http::withToken($accessToken)
            ->post($url, [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $to,
                'type' => 'text',
                'text' => ['body' => $message],
            ]);

        if (!$response->successful()) {
            Log::error('WhatsApp API error', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);
            return false;
        }

        return true;
    }

    private function normalizePhone(string $phone): ?string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (strlen($phone) < 10) {
            return null;
        }
        if (substr($phone, 0, 1) === '0') {
            $phone = substr($phone, 1);
        }
        if (strlen($phone) === 10 && in_array(substr($phone, 0, 1), ['6', '7', '8', '9'])) {
            $phone = '91' . $phone;
        }
        // Twilio expects E.164 format with + (e.g. +919876543210)
        return '+' . $phone;
    }
}
