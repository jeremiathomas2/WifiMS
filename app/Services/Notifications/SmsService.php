<?php

namespace App\Services\Notifications;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    public function send(string $to, string $message): bool
    {
        $provider = Setting::get('sms.provider', 'log');

        return match ($provider) {
            'africastalking' => $this->sendAfricasTalking($to, $message),
            'beem' => $this->sendBeem($to, $message),
            default => $this->sendLog($to, $message),
        };
    }

    private function sendLog(string $to, string $message): bool
    {
        Log::info('SMS dispatch', ['to' => $to, 'message' => $message]);

        return true;
    }

    private function sendAfricasTalking(string $to, string $message): bool
    {
        $username = Setting::get('sms.username', 'onlink');
        $apiKey = (string) Setting::get('sms.api_key');
        $senderId = (string) Setting::get('sms.sender_id', 'ONLINK');

        if ($apiKey === '') {
            Log::warning('SMS skipped: missing Africa\'s Talking API key.');

            return false;
        }

        try {
            $response = Http::withHeaders(['apiKey' => $apiKey, 'Accept' => 'application/json'])
                ->asForm()
                ->post('https://api.africastalking.com/version1/messaging', [
                    'username' => $username,
                    'to' => $this->normalizePhone($to),
                    'message' => $message,
                    'from' => $senderId,
                ]);

            $ok = $response->successful();

            if (! $ok) {
                Log::warning('Africa\'s Talking SMS failed', ['to' => $to, 'status' => $response->status(), 'body' => $response->body()]);
            }

            return $ok;
        } catch (ConnectionException $e) {
            Log::warning('Africa\'s Talking SMS unreachable', ['error' => $e->getMessage()]);

            return false;
        }
    }

    private function sendBeem(string $to, string $message): bool
    {
        $apiKey = (string) Setting::get('sms.api_key');
        $apiSecret = (string) Setting::get('sms.api_secret');
        $senderId = (string) Setting::get('sms.sender_id', 'ONLINK');

        if ($apiKey === '' || $apiSecret === '') {
            Log::warning('SMS skipped: missing Beem credentials.');

            return false;
        }

        try {
            $response = Http::withBasicAuth($apiKey, $apiSecret)
                ->asJson()
                ->post('https://apisms.beem.africa/public/v1/send', [
                    'source_addr' => $senderId,
                    'schedule_time' => '',
                    'encoding' => 0,
                    'message' => $message,
                    'recipients' => [
                        ['recipient_id' => '1', 'dest_addr' => $this->normalizePhone($to)],
                    ],
                ]);

            $ok = $response->successful();

            if (! $ok) {
                Log::warning('Beem SMS failed', ['to' => $to, 'status' => $response->status(), 'body' => $response->body()]);
            }

            return $ok;
        } catch (ConnectionException $e) {
            Log::warning('Beem SMS unreachable', ['error' => $e->getMessage()]);

            return false;
        }
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) === 9 && str_starts_with($digits, '7')) {
            return '255'.$digits;
        }

        if (strlen($digits) === 12 && str_starts_with($digits, '2557')) {
            return $digits;
        }

        if (strlen($digits) === 13 && str_starts_with($digits, '2557')) {
            return $digits;
        }

        return $digits;
    }
}
