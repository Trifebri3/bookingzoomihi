<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ZoomApiService
{
    public function isConfigured(): bool
    {
        return filled(config('services.zoom.account_id'))
            && filled(config('services.zoom.client_id'))
            && filled(config('services.zoom.client_secret'));
    }

    private function httpClient()
    {
        $needsLocalBypass = app()->isLocal() || (PHP_OS_FAMILY === 'Windows' && empty(ini_get('curl.cainfo')) && empty(ini_get('openssl.cafile')));

        return Http::when($needsLocalBypass, fn ($http) => $http->withoutVerifying());
    }

    public function getAccessToken(): ?string
    {
        if (!$this->isConfigured()) {
            return null;
        }

        return Cache::remember('zoom_s2s_access_token', now()->addMinutes(50), function () {
            try {
                $resp = $this->httpClient()
                    ->asForm()
                    ->withBasicAuth(config('services.zoom.client_id'), config('services.zoom.client_secret'))
                    ->timeout(15)
                    ->post('https://zoom.us/oauth/token', [
                        'grant_type' => 'account_credentials',
                        'account_id' => config('services.zoom.account_id'),
                    ]);

                if (!$resp->successful()) {
                    Log::error('Zoom OAuth token error', ['status' => $resp->status(), 'body' => $resp->body()]);
                    return null;
                }

                return $resp->json('access_token');
            } catch (\Throwable $e) {
                Log::error('Zoom OAuth token exception: ' . $e->getMessage());
                return null;
            }
        });
    }

    /**
     * Buat meeting Zoom via Zoom REST API (Server-to-Server OAuth).
     * Jika kredensial Zoom belum diisi di .env, kembalikan detail meeting terjadwal lokal
     * agar alur booking tetap berjalan tanpa error.
     */
    public function createMeeting(Booking $booking): array
    {
        $token = $this->getAccessToken();
        $zoomUserId = $booking->account?->zoom_user_id ?: 'me';
        $startIso = $booking->booking_date->format('Y-m-d') . 'T' . substr($booking->start_time, 0, 8);
        $passcode = (string) random_int(100000, 999999);

        if ($token) {
            try {
                $resp = $this->httpClient()
                    ->withToken($token)
                    ->timeout(15)
                    ->post("https://api.zoom.us/v2/users/{$zoomUserId}/meetings", [
                        'topic' => $booking->agenda,
                        'type' => 2, // Scheduled meeting
                        'start_time' => $startIso,
                        'duration' => $booking->duration_minutes,
                        'timezone' => 'Asia/Jakarta',
                        'password' => $passcode,
                        'agenda' => $booking->notes ?: $booking->agenda,
                        'settings' => [
                            'host_video' => true,
                            'participant_video' => true,
                            'join_before_host' => true,
                            'waiting_room' => false,
                        ],
                    ]);

                if ($resp->successful()) {
                    $data = $resp->json();
                    return [
                        'meeting_id' => (string) ($data['id'] ?? ''),
                        'join_url' => (string) ($data['join_url'] ?? ''),
                        'start_url' => (string) ($data['start_url'] ?? ''),
                        'passcode' => (string) ($data['password'] ?? $passcode),
                        'synced' => true,
                    ];
                }

                Log::warning('Zoom API create meeting failed', ['status' => $resp->status(), 'body' => $resp->body()]);
            } catch (\Throwable $e) {
                Log::error('Zoom API exception: ' . $e->getMessage());
            }
        }

        if ($booking->account && filled($booking->account->default_join_url)) {
            return [
                'meeting_id' => (string) ($booking->account->default_meeting_id ?: '-'),
                'join_url' => (string) $booking->account->default_join_url,
                'start_url' => null,
                'passcode' => (string) ($booking->account->default_passcode ?: '-'),
                'synced' => true,
            ];
        }

        $fallbackId = (string) random_int(81000000000, 89999999999);

        return [
            'meeting_id' => $fallbackId,
            'join_url' => "https://zoom.us/j/{$fallbackId}?pwd=" . Str::random(16),
            'start_url' => null,
            'passcode' => $passcode,
            'synced' => false,
        ];
    }

    public function deleteMeeting(?string $meetingId): void
    {
        if (empty($meetingId)) {
            return;
        }

        $token = $this->getAccessToken();
        if (!$token) {
            return;
        }

        try {
            $this->httpClient()
                ->withToken($token)
                ->timeout(10)
                ->delete("https://api.zoom.us/v2/meetings/{$meetingId}");
        } catch (\Throwable $e) {
            Log::warning('Zoom API delete meeting failed: ' . $e->getMessage());
        }
    }
}
