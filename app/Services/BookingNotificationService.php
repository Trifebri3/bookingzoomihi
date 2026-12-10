<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingNotification;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BookingNotificationService
{
    public function sendConfirmation(Booking $booking): void
    {
        $subject = "[IHI Meet] Konfirmasi Booking Zoom: {$booking->agenda}";
        $body = $this->formatBookingBody($booking, 'Booking Zoom Anda telah terkonfirmasi.');

        $this->deliverEmail($booking, $booking->user->email, 'confirmation', $subject, $body);
        $this->notifyAdmin($booking, 'Booking Baru', "Booking baru oleh {$booking->user->name} ({$booking->agenda}).");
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

    private function deliverEmail(Booking $booking, string $recipient, string $type, string $subject, string $body): void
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
            'payload' => ['subject' => $subject],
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
