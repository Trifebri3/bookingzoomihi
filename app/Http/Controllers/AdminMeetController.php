<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\BookingNotification;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\ZoomAccount;
use App\Models\ZoomHost;
use App\Services\BookingNotificationService;
use App\Services\ZoomApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class AdminMeetController extends Controller
{
    public function __construct(
        private ZoomApiService $zoomApiService,
        private BookingNotificationService $notificationService
    ) {
    }

    public function index()
    {
        $stats = [
            'total_bookings' => Booking::count(),
            'confirmed' => Booking::where('status', 'confirmed')->count(),
            'pending' => Booking::where('status', 'pending')->count(),
            'cancelled' => Booking::where('status', 'cancelled')->count(),
            'total_hours' => round((int) Booking::whereIn('status', ['confirmed', 'completed'])->sum('duration_minutes') / 60, 1),
            'emails_sent' => \App\Models\BookingNotification::where('status', 'sent')->count(),
            'breakout_alerts' => \App\Models\BookingNotification::where('type', 'breakout_coordination')->count(),
        ];

        $hostStats = ZoomHost::withCount(['bookings' => fn ($q) => $q->whereIn('status', ['confirmed', 'completed'])])
            ->withSum(['bookings' => fn ($q) => $q->whereIn('status', ['confirmed', 'completed'])], 'duration_minutes')
            ->get();

        $topRequesters = User::withCount('bookings')
            ->orderByDesc('bookings_count')
            ->limit(6)
            ->get();

        $emailNotifications = BookingNotification::with('booking')
            ->latest()
            ->limit(40)
            ->get();

        $queuedJobsCount = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;

        return view('admin.index', [
            'stats' => $stats,
            'hostStats' => $hostStats,
            'topRequesters' => $topRequesters,
            'emailNotifications' => $emailNotifications,
            'queuedJobsCount' => $queuedJobsCount,
            'bookings' => Booking::with(['user', 'host', 'account'])->latest('booking_date')->latest('start_time')->limit(50)->get(),
            'accounts' => ZoomAccount::withCount('bookings')->get(),
            'hosts' => ZoomHost::with('account')->get(),
            'users' => User::orderBy('name')->get(),
            'logs' => BookingLog::with(['booking', 'user'])->latest('created_at')->limit(25)->get(),
            'settings' => SystemSetting::pluck('value', 'key'),
        ]);
    }

    public function approve(Booking $booking)
    {
        if ($booking->status === 'confirmed') {
            return back()->with('success', 'Booking sudah dikonfirmasi.');
        }

        $zoomData = $this->zoomApiService->createMeeting($booking->load('account'));

        $booking->update([
            'status' => 'confirmed',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'zoom_meeting_id' => $booking->zoom_meeting_id ?: $zoomData['meeting_id'],
            'zoom_join_url' => $booking->zoom_join_url ?: $zoomData['join_url'],
            'zoom_start_url' => $booking->zoom_start_url ?: $zoomData['start_url'],
            'zoom_passcode' => $booking->zoom_passcode ?: $zoomData['passcode'],
        ]);

        BookingLog::create([
            'booking_id' => $booking->id,
            'user_id' => Auth::id(),
            'action' => 'approved',
            'description' => 'Disetujui oleh ' . Auth::user()->name,
        ]);

        $this->notificationService->sendConfirmation($booking->fresh(['user', 'host', 'account']));

        return back()->with('success', "Booking \"{$booking->agenda}\" disetujui & link Zoom dibuat.");
    }

    public function reject(Request $request, Booking $booking)
    {
        $reason = trim((string) $request->input('reason', 'Ditolak oleh admin'));
        $booking->update([
            'status' => 'rejected',
            'cancellation_reason' => $reason,
        ]);

        BookingLog::create([
            'booking_id' => $booking->id,
            'user_id' => Auth::id(),
            'action' => 'rejected',
            'description' => "Ditolak oleh " . Auth::user()->name . ": {$reason}",
        ]);

        $this->notificationService->sendStatusUpdate($booking->fresh(['user', 'host', 'account']), $reason);

        return back()->with('success', 'Booking ditolak.');
    }

    public function storeAccount(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'account_email' => ['required', 'email', 'unique:zoom_accounts,account_email'],
            'zoom_user_id' => ['nullable', 'string', 'max:120'],
            'default_meeting_id' => ['nullable', 'string', 'max:80'],
            'default_join_url' => ['nullable', 'url', 'max:500'],
            'default_passcode' => ['nullable', 'string', 'max:60'],
            'max_concurrent' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $data['zoom_user_id'] = $data['zoom_user_id'] ?: 'me';
        $data['max_concurrent'] = $data['max_concurrent'] ?? 1;
        $data['is_active'] = true;

        ZoomAccount::create($data);

        return back()->with('success', 'Akun Zoom & link default berhasil ditambahkan.');
    }

    public function updateAccount(Request $request, ZoomAccount $account)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'default_meeting_id' => ['nullable', 'string', 'max:80'],
            'default_join_url' => ['nullable', 'url', 'max:500'],
            'default_passcode' => ['nullable', 'string', 'max:60'],
            'max_concurrent' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $account->update($data);

        return back()->with('success', "Link & Passcode default untuk {$account->name} disimpan.");
    }

    public function updateBookingZoomDetails(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'zoom_meeting_id' => ['nullable', 'string', 'max:80'],
            'zoom_join_url' => ['required', 'url', 'max:500'],
            'zoom_passcode' => ['nullable', 'string', 'max:60'],
        ]);

        $booking->update($data);

        BookingLog::create([
            'booking_id' => $booking->id,
            'user_id' => Auth::id(),
            'action' => 'zoom_updated',
            'description' => 'Meeting Link & Passcode diperbarui oleh ' . Auth::user()->name,
        ]);

        if ($request->boolean('notify_participants')) {
            $this->notificationService->sendConfirmation($booking->fresh(['user', 'host', 'account']));
        }

        return back()->with('success', "Meeting Link & Passcode untuk \"{$booking->agenda}\" diperbarui.");
    }

    public function storeHost(Request $request)
    {
        $data = $request->validate([
            'zoom_account_id' => ['required', 'exists:zoom_accounts,id'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:zoom_hosts,email'],
            'unit_name' => ['nullable', 'string', 'max:120'],
        ]);
        $data['is_active'] = true;

        ZoomHost::create($data);

        return back()->with('success', 'PIC / Host Zoom berhasil ditambahkan.');
    }

    public function updateUserRole(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['required', 'in:super_admin,admin,user'],
            'unit_name' => ['nullable', 'string', 'max:120'],
        ]);

        $user->update($data);

        return back()->with('success', "Role {$user->name} diperbarui.");
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'approval_mode' => ['required', 'in:auto,always_manual,breakout_only'],
            'reminder_minutes_before' => ['required', 'integer', 'min:5', 'max:120'],
            'admin_notification_email' => ['nullable', 'email'],
            'default_duration_minutes' => ['required', 'integer', 'min:15', 'max:240'],
        ]);

        foreach ($data as $key => $value) {
            SystemSetting::setValue($key, (string) ($value ?? ''));
        }

        return back()->with('success', 'Pengaturan sistem IHI Meet disimpan.');
    }

    public function sendTestEmail(Request $request)
    {
        $data = $request->validate([
            'test_email' => ['required', 'email'],
        ]);

        try {
            Mail::raw(
                "Ini adalah email uji coba dari IHI Meet (meet.instituthijauindonesia.or.id).\nMailer: " . config('mail.default') . "\nWaktu: " . now()->toDateTimeString(),
                function ($message) use ($data) {
                    $message->to($data['test_email'])->subject('[IHI Meet] Test Konfigurasi Email');
                }
            );

            return back()->with('success', "Test email berhasil dikirim ke {$data['test_email']} (mailer: " . config('mail.default') . ').');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengirim test email: ' . $e->getMessage());
        }
    }
}
