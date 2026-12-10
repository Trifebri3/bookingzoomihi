<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SsoController extends Controller
{
    public function redirectToInPortal()
    {
        if (!config('services.in_portal.sso_enabled', true) && app()->isLocal()) {
            $user = User::where('role', 'super_admin')->first() ?? User::first();
            if ($user) {
                Auth::login($user, true);
                return redirect()->route('dashboard');
            }
        }

        $inUrl = rtrim((string) config('services.in_portal.url', 'https://in.instituthijauindonesia.or.id'), '/');
        $slug = (string) config('services.in_portal.app_slug', 'meet');

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (in_array($appHost, ['127.0.0.1', 'localhost'], true)) {
            return redirect()->away($inUrl . '/sso/authorize?redirect=' . urlencode(url('/sso/callback')));
        }

        return redirect()->away($inUrl . '/sso/launch/' . $slug);
    }

    public function callback(Request $request)
    {
        $token = trim((string) $request->query('token', ''));
        if (strlen($token) !== 64) {
            return redirect()->route('sso.in')->with('error', 'Token SSO tidak valid.');
        }

        $apiUrl = rtrim((string) config('services.in_portal.api_url', 'https://in.instituthijauindonesia.or.id/api'), '/');
        $apiKey = (string) config('services.in_portal.api_key', '');

        try {
            $resp = Http::when(app()->isLocal(), fn ($http) => $http->withoutVerifying())
                ->timeout(10)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-IN-API-KEY' => $apiKey,
                ])
                ->post($apiUrl . '/sso/validate', ['token' => $token]);

            if (!$resp->successful()) {
                abort(403, 'Token SSO IN Portal tidak valid atau sudah kedaluwarsa.');
            }

            $data = $resp->json();
            $portalUser = $data['data']['user'] ?? $data['user'] ?? null;

            if (empty($portalUser['email']) || empty($portalUser['is_internal'])) {
                abort(403, 'Akses khusus akun internal @instituthijauindonesia.or.id.');
            }

            $email = Str::lower(trim((string) $portalUser['email']));
            $officialAdmins = ['dti@instituthijauindonesia.or.id', 'admin@instituthijauindonesia.or.id'];
            $portalRole = (string) ($portalUser['portal_role'] ?? $portalUser['role'] ?? 'user');
            $mappedRole = in_array($email, $officialAdmins, true)
                ? 'super_admin'
                : match ($portalRole) {
                    'super_admin' => 'super_admin',
                    'internal_admin', 'admin_program', 'admin' => 'admin',
                    default => null,
                };

            $existing = User::where('email', $email)->first();
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => (string) ($portalUser['name'] ?? 'Civitas IHI'),
                    'password' => $existing?->password ?: Hash::make(Str::random(32)),
                    'role' => $mappedRole ?? ($existing?->role ?: 'user'),
                    'email_verified_at' => now(),
                ]
            );

            Auth::login($user, true);
            $request->session()->regenerate();
            $request->session()->put('in_portal_user', $portalUser);

            return redirect()->route('dashboard');
        } catch (\Throwable $e) {
            abort(500, 'Gagal memverifikasi SSO IN Portal: ' . $e->getMessage());
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->away(rtrim((string) config('services.in_portal.url', 'https://in.instituthijauindonesia.or.id'), '/'));
    }
}
