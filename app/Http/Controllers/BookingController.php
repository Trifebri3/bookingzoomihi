<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\SystemSetting;
use App\Models\ZoomAccount;
use App\Models\ZoomHost;
use App\Services\BookingNotificationService;
use App\Services\ScheduleConflictService;
use App\Services\ZoomApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function __construct(
        private ScheduleConflictService $conflictService,
        private ZoomApiService $zoomApiService,
        private BookingNotificationService $notificationService
    ) {
    }

    public function index()
    {
        $user = Auth::user();

        $upcomingBookings = Booking::with(['host', 'account', 'user'])
            ->whereDate('booking_date', '>=', now()->toDateString())
            ->whereIn('status', ['confirmed', 'pending'])
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->limit(6)
            ->get();

        $myBookings = Booking::with(['host', 'account'])
            ->where('user_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('booking_date')
            ->orderByDesc('start_time')
            ->limit(10)
            ->get();

        $hosts = ZoomHost::where('is_active', true)->orderBy('name')->get();
        $activeAccountsCount = ZoomAccount::where('is_active', true)->count();

        return view('dashboard', [
            'user' => $user,
            'upcomingBookings' => $upcomingBookings,
            'myBookings' => $myBookings,
            'hosts' => $hosts,
            'activeAccountsCount' => $activeAccountsCount,
            'defaultDuration' => (int) (SystemSetting::getValue('default_duration_minutes', '60') ?? 60),
        ]);
    }

    public function calendarEvents(Request $request)
    {
        $status = (string) $request->query('status', '');
        $hostId = $request->query('host_id');
        $search = trim((string) $request->query('search', ''));

        $bookings = Booking::with(['user', 'host', 'account'])
            ->where('status', '!=', 'cancelled')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($hostId, fn ($q) => $q->where('zoom_host_id', $hostId))
            ->when($search !== '', fn ($q) => $q->where('agenda', 'like', "%{$search}%"))
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->get();

        return response()->json($bookings->map(function (Booking $b) {
            return [
                'id' => $b->id,
                'title' => $b->agenda,
                'start' => $b->booking_date->format('Y-m-d') . 'T' . substr($b->start_time, 0, 8),
                'end' => $b->booking_date->format('Y-m-d') . 'T' . substr($b->end_time, 0, 8),
                'backgroundColor' => $b->status_color,
                'borderColor' => $b->status_color,
                'extendedProps' => [
                    'status' => $b->status,
                    'status_label' => $b->status_label,
                    'requester' => $b->user?->name ?? '-',
                    'requester_email' => $b->user?->email ?? '-',
                    'host' => $b->host?->name ?? 'PIC Zoom IHI',
                    'account' => $b->account?->name ?? '-',
                    'booking_date' => $b->booking_date->format('Y-m-d'),
                    'start_time' => substr($b->start_time, 0, 5),
                    'duration' => $b->duration_minutes,
                    'meeting_id' => $b->zoom_meeting_id,
                    'join_url' => $b->zoom_join_url,
                    'passcode' => $b->zoom_passcode,
                    'invited_count' => count($b->invited_emails ?? []),
                    'notes' => $b->notes,
                    'is_breakout' => $b->is_breakout_request,
                    'can_cancel' => $b->user_id === Auth::id() || Auth::user()->isAdmin(),
                ],
            ];
        }));
    }

    public function checkAvailability(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration' => ['required', 'integer', 'min:15', 'max:480'],
            'is_breakout_request' => ['nullable', 'boolean'],
        ]);

        $check = $this->conflictService->checkAvailability(
            $data['date'],
            $data['start_time'],
            (int) $data['duration'],
            (bool) ($data['is_breakout_request'] ?? false)
        );

        return response()->json([
            'available' => $check['available'],
            'message' => $check['message'],
            'end_time' => substr($this->conflictService->calculateEndTime($data['start_time'], (int) $data['duration']), 0, 5),
            'host' => $check['host']?->name,
            'account' => $check['account']?->name,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'agenda' => ['required', 'string', 'max:180'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'invited_emails_raw' => ['nullable', 'string', 'max:5000'],
            'is_breakout_request' => ['nullable', 'boolean'],
        ]);

        $invitedEmails = collect(preg_split('/[\s,;]+/', (string) ($data['invited_emails_raw'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($email) => strtolower(trim($email)))
            ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->values()
            ->all();

        $isBreakout = $request->boolean('is_breakout_request');
        $check = $this->conflictService->checkAvailability(
            $data['booking_date'],
            $data['start_time'],
            (int) $data['duration_minutes'],
            $isBreakout
        );

        if (!$check['available']) {
            return back()
                ->withErrors(['start_time' => $check['message']])
                ->withInput();
        }

        $approvalMode = SystemSetting::getValue('approval_mode', 'auto');
        $needsApproval = $approvalMode === 'always_manual'
            || ($approvalMode === 'breakout_only' && $isBreakout)
            || ($isBreakout && $check['conflicts']->isNotEmpty());

        $status = $needsApproval ? 'pending' : 'confirmed';
        $endTime = $this->conflictService->calculateEndTime($data['start_time'], (int) $data['duration_minutes']);
        $user = Auth::user();

        $booking = DB::transaction(function () use ($data, $user, $check, $endTime, $status, $isBreakout, $invitedEmails) {
            $created = Booking::create([
                'user_id' => $user->id,
                'zoom_account_id' => $check['account']?->id,
                'zoom_host_id' => $check['host']?->id,
                'agenda' => $data['agenda'],
                'booking_date' => $data['booking_date'],
                'start_time' => $data['start_time'] . ':00',
                'end_time' => $endTime,
                'duration_minutes' => (int) $data['duration_minutes'],
                'unit_name' => $user->unit_name,
                'notes' => $data['notes'] ?? null,
                'invited_emails' => $invitedEmails,
                'is_breakout_request' => $isBreakout,
                'status' => $status,
                'approved_by' => $status === 'confirmed' ? $user->id : null,
                'approved_at' => $status === 'confirmed' ? now() : null,
            ]);

            BookingLog::create([
                'booking_id' => $created->id,
                'user_id' => $user->id,
                'action' => 'created',
                'description' => "Booking dibuat oleh {$user->name} dengan status {$status}.",
            ]);

            return $created;
        });

        if ($status === 'confirmed') {
            $zoomData = $this->zoomApiService->createMeeting($booking->load('account'));
            $booking->update([
                'zoom_meeting_id' => $zoomData['meeting_id'],
                'zoom_join_url' => $zoomData['join_url'],
                'zoom_start_url' => $zoomData['start_url'],
                'zoom_passcode' => $zoomData['passcode'],
            ]);
            $this->notificationService->sendConfirmation($booking->fresh(['user', 'host', 'account']));
        } else {
            $this->notificationService->sendStatusUpdate($booking->fresh(['user', 'host', 'account']), 'Menunggu persetujuan admin / koordinasi Breakout Room.');
        }

        if ($check['conflicts']->isNotEmpty()) {
            $this->notificationService->sendBreakoutCoordinationAlert(
                $booking->fresh(['user', 'host', 'account']),
                $check['conflicts']
            );
        }

        return redirect()->route('dashboard')->with(
            'success',
            $status === 'confirmed'
                ? 'Booking Zoom berhasil dikonfirmasi! Link meeting & konfirmasi telah dikirim ke email Anda.'
                : 'Pengajuan booking tersimpan (Pending Approval). Admin akan meninjau koordinasi jadwal Anda.'
        );
    }

    public function update(Request $request, Booking $booking)
    {
        $user = Auth::user();
        if ($booking->user_id !== $user->id && !$user->isAdmin()) {
            abort(403, 'Anda tidak berhak mengubah jadwal booking ini.');
        }

        $data = $request->validate([
            'agenda' => ['required', 'string', 'max:180'],
            'booking_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_breakout_request' => ['nullable', 'boolean'],
        ]);

        $isBreakout = $request->boolean('is_breakout_request');
        $check = $this->conflictService->checkAvailability(
            $data['booking_date'],
            $data['start_time'],
            (int) $data['duration_minutes'],
            $isBreakout,
            $booking->id
        );

        if (!$check['available']) {
            return back()
                ->withErrors(['start_time' => $check['message']])
                ->withInput();
        }

        $endTime = $this->conflictService->calculateEndTime($data['start_time'], (int) $data['duration_minutes']);

        $booking->update([
            'zoom_account_id' => $check['account']?->id ?? $booking->zoom_account_id,
            'zoom_host_id' => $check['host']?->id ?? $booking->zoom_host_id,
            'agenda' => $data['agenda'],
            'booking_date' => $data['booking_date'],
            'start_time' => $data['start_time'] . ':00',
            'end_time' => $endTime,
            'duration_minutes' => (int) $data['duration_minutes'],
            'notes' => $data['notes'] ?? null,
            'is_breakout_request' => $isBreakout,
        ]);

        BookingLog::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'action' => 'updated',
            'description' => "Jadwal diperbarui oleh {$user->name} ({$data['booking_date']} {$data['start_time']}).",
        ]);

        $this->notificationService->sendStatusUpdate(
            $booking->fresh(['user', 'host', 'account']),
            'Jadwal meeting telah diperbarui.'
        );

        return redirect()->route('dashboard')->with('success', 'Jadwal booking Zoom berhasil diperbarui.');
    }

    public function cancel(Request $request, Booking $booking)
    {
        $user = Auth::user();
        if ($booking->user_id !== $user->id && !$user->isAdmin()) {
            abort(403, 'Anda tidak berhak membatalkan booking ini.');
        }

        $reason = trim((string) $request->input('reason', 'Dibatalkan dan dihapus oleh pengguna'));

        $this->zoomApiService->deleteMeeting($booking->zoom_meeting_id);

        $booking->status = 'cancelled';
        $this->notificationService->sendStatusUpdate($booking->loadMissing(['user', 'host', 'account']), $reason);

        // Hapus permanen dari jadwal agar tidak tampil abu-abu di kalender
        $booking->delete();

        return redirect()->route('dashboard')->with('success', 'Booking dibatalkan dan dihapus dari jadwal.');
    }

    /**
     * Tambahkan peserta ke jadwal yang sudah ada dan kirim email undangan batch 2-2.
     */
    public function invite(Request $request, Booking $booking)
    {
        $user = Auth::user();
        if ($booking->user_id !== $user->id && !$user->isAdmin()) {
            abort(403, 'Anda tidak berhak mengundang peserta pada booking ini.');
        }

        if ($booking->status !== 'confirmed') {
            return back()->with('error', 'Undangan hanya dapat dikirim untuk jadwal yang sudah Confirmed.');
        }

        $data = $request->validate([
            'invited_emails_raw' => ['required', 'string', 'max:5000'],
        ]);

        $newEmails = collect(preg_split('/[\s,;]+/', (string) $data['invited_emails_raw'], -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($email) => strtolower(trim($email)))
            ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->values()
            ->all();

        if (empty($newEmails)) {
            return back()->with('error', 'Tidak ada alamat email valid yang ditemukan.');
        }

        $existing = collect($booking->invited_emails ?? [])
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->all();

        $merged = collect(array_merge($existing, $newEmails))
            ->unique()
            ->values()
            ->all();

        $booking->update(['invited_emails' => $merged]);

        BookingLog::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'action' => 'invited',
            'description' => 'Mengundang ' . count($newEmails) . ' peserta: ' . implode(', ', $newEmails),
        ]);

        $this->notificationService->dispatchParticipantInvitations(
            $booking->fresh(['user', 'host', 'account']),
            $newEmails
        );

        return back()->with('success', count($newEmails) . ' email undangan dijadwalkan untuk dikirim (2 email/batch, jeda 5-10 detik).');
    }
}
