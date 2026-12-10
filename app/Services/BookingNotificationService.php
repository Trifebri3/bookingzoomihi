<?php

namespace App\Services;

use App\Jobs\SendBookingInviteBatchJob;
use App\Models\Booking;
use App\Models\BookingNotification;
use App\Models\SystemSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BookingNotificationService
{
    public function sendBreakoutCoordinationAlert(Booking $newBooking, Collection $conflicts): void
    {
        if ($conflicts->isEmpty()) {
            return;
        }

        $conflictLines = $conflicts->map(function (Booking $c, int $idx) {
            $num = $idx + 1;
            $time = substr($c->start_time, 0, 5) . ' - ' . substr($c->end_time, 0, 5) . ' WIB';
            $pic = $c->host?->name ?? 'PIC Zoom IHI';
            $requester = $c->user ? "{$c->user->name} ({$c->user->email})" : '-';
            return "{$num}. {$c->agenda} | {$time} | Pemohon: {$requester} | PIC: {$pic}";
        })->implode("\n");

        $subject = "[IHI Meet - Koordinasi Breakout Room] Jadwal Bersamaan: {$newBooking->agenda}";
        $intro = implode("\n", [
            'PERHATIAN: Terdeteksi penggunaan Zoom pada waktu/jam yang bersamaan.',
            'Silakan antar PIC/pihak saling berkoordinasi untuk membuat Breakout Room sesuai kebutuhan.',
            '',
            'Jadwal yang bersamaan pada tanggal ' . $newBooking->booking_date->format('d M Y') . ':',
            $conflictLines,
        ]);

        $body = $this->formatBookingBody($newBooking, $intro);

        $recipients = collect([$newBooking->user?->email, SystemSetting::getValue('admin_notification_email')]);
        foreach ($conflicts as $conflict) {
            $recipients->push($conflict->user?->email);
            $recipients->push($conflict->host?->email);
        }

        $recipients
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->each(function (string $email) use ($newBooking, $subject, $body) {
                $this->deliverEmail($newBooking, $email, 'breakout_coordination', $subject, $body);
            });
    }
    public function sendConfirmation(Booking $booking): void
    {
        $subject = "[IHI Meet] Konfirmasi Booking Zoom: {$booking->agenda}";
        $body = $this->formatBookingBody($booking, 'Booking Zoom Anda telah terkonfirmasi.');

        $this->deliverEmail($booking, $booking->user->email, 'confirmation', $subject, $body);
        $this->notifyAdmin($booking, 'Booking Baru', "Booking baru oleh {$booking->user->name} ({$booking->agenda}).");
        $this->dispatchParticipantInvitations($booking);
    }

    /**
     * Kirim undangan meeting ke seluruh email peserta (termasuk email umum)
     * secara bertahap: 2 email per batch dengan jeda acak 5-10 detik antar batch.
     *
     * @param array<int, string>|null $onlyEmails
     */
    public function dispatchParticipantInvitations(Booking $booking, ?array $onlyEmails = null): void
    {
        $source = $onlyEmails ?? ($booking->invited_emails ?? []);
        $emails = collect($source)
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false && $e !== strtolower((string) $booking->user?->email))
            ->unique()
            ->values()
            ->all();

        if (empty($emails)) {
            return;
        }

        $chunks = array_chunk($emails, 2);
        $cumulativeDelay = 0;

        foreach ($chunks as $index => $batch) {
            $batchNumber = $index + 1;
            $batchGap = $batchNumber === 1 ? 0 : random_int(5, 10);
            $cumulativeDelay += $batchGap;

            $job = SendBookingInviteBatchJob::dispatch($booking->id, $batch, $batchNumber, $batchGap);
            if ($cumulativeDelay > 0 && config('queue.default') !== 'sync') {
                $job->delay(now()->addSeconds($cumulativeDelay));
            }
        }
    }

    public function sendParticipantInvitation(Booking $booking, string $email, int $batchNumber = 1, int $delaySeconds = 0): void
    {
        $subject = "[IHI Meet] Undangan Meeting Zoom: {$booking->agenda}";
        $body = $this->formatBookingBody(
            $booking,
            "Anda diundang oleh {$booking->user->name} untuk menghadiri meeting Zoom berikut:"
        );

        $this->deliverEmail($booking, $email, 'invitation', $subject, $body, [
            'batch_number' => $batchNumber,
            'delay_seconds' => $delaySeconds,
        ]);
    }

    public function sendReminder(Booking $booking): void
    {
        $subject = "[IHI Meet] Pengingat Meeting (30 Menit Lagi): {$booking->agenda}";
        $body = $this->formatBookingBody($booking, 'Meeting Zoom Anda akan dimulai sebentar lagi.');

        $this->deliverEmail($booking, $booking->user->email, 'reminder', $subject, $body);
    }

    public function sendStatusUpdate(Booking $booking, string $reason = ''): void
    {
        $subject = "[IHI Meet] Pembaruan Status Booking ({$booking->status_label}): {$booking->agenda}";
        $intro = "Status booking Anda diperbarui menjadi: {$booking->status_label}.";
        if ($reason !== '') {
            $intro .= "\nKeterangan: {$reason}";
        }
        $body = $this->formatBookingBody($booking, $intro);

        $this->deliverEmail($booking, $booking->user->email, 'update', $subject, $body);
        $this->notifyAdmin($booking, 'Perubahan Status Booking', "Booking {$booking->agenda} berubah status menjadi {$booking->status_label}.");
    }

    private function notifyAdmin(Booking $booking, string $eventTitle, string $summary): void
    {
        $adminEmail = SystemSetting::getValue('admin_notification_email');
        if (empty($adminEmail) || $adminEmail === $booking->user->email) {
            return;
        }

        $subject = "[IHI Meet Admin] {$eventTitle}: {$booking->agenda}";
        $body = $this->formatBookingBody($booking, $summary);

        $this->deliverEmail($booking, $adminEmail, 'admin_alert', $subject, $body);
    }

    private function deliverEmail(Booking $booking, string $recipient, string $type, string $subject, string $body, array $extraPayload = []): void
    {
        $status = 'sent';

        try {
            Mail::raw($body, function ($message) use ($recipient, $subject) {
                $message->to($recipient)->subject($subject);
            });
        } catch (\Throwable $e) {
            $status = 'failed';
            Log::warning("Meet notification ({$type}) failed for {$recipient}: " . $e->getMessage());
        }

        BookingNotification::create([
            'booking_id' => $booking->id,
            'recipient_email' => $recipient,
            'type' => $type,
            'status' => $status,
            'payload' => array_merge(['subject' => $subject], $extraPayload),
            'sent_at' => now(),
        ]);
    }

    private function formatBookingBody(Booking $booking, string $intro): string
    {
        $date = $booking->booking_date->format('d M Y');
        $start = substr($booking->start_time, 0, 5);
        $end = substr($booking->end_time, 0, 5);
        $joinUrl = $booking->zoom_join_url ?: '-';
        $meetingId = $booking->zoom_meeting_id ?: '-';
        $passcode = $booking->zoom_passcode ?: '-';
        $hostName = $booking->host?->name ?: 'PIC Zoom IHI';

        return implode("\n", [
            $intro,
            '',
            "Agenda     : {$booking->agenda}",
            "Pemohon    : {$booking->user->name} ({$booking->user->email})",
            "Tanggal    : {$date}",
            "Waktu      : {$start} - {$end} WIB ({$booking->duration_minutes} menit)",
            "PIC / Host : {$hostName}",
            "Status     : {$booking->status_label}",
            "Meeting ID : {$meetingId}",
            "Passcode   : {$passcode}",
            "Join URL   : {$joinUrl}",
            '',
            'Terima kasih,',
            'IHI Meet — Institut Hijau Indonesia',
        ]);
    }
}
