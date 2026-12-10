<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\SystemSetting;
use App\Services\BookingNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendBookingReminders extends Command
{
    protected $signature = 'meet:send-reminders';
    protected $description = 'Kirim pengingat email otomatis sebelum meeting Zoom dimulai';

    public function handle(BookingNotificationService $notificationService): int
    {
        $minutesBefore = (int) (SystemSetting::getValue('reminder_minutes_before', '30') ?? 30);
        $now = now();
        $windowEnd = $now->copy()->addMinutes($minutesBefore);

        $bookings = Booking::with(['user', 'host', 'account'])
            ->where('status', 'confirmed')
            ->whereNull('reminder_sent_at')
            ->whereDate('booking_date', $now->toDateString())
            ->get();

        $sentCount = 0;
        foreach ($bookings as $booking) {
            $meetingStart = Carbon::parse($booking->booking_date->format('Y-m-d') . ' ' . $booking->start_time);
            if ($meetingStart->between($now, $windowEnd)) {
                $notificationService->sendReminder($booking);
                $booking->update(['reminder_sent_at' => now()]);
                $sentCount++;
            }
        }

        $this->info("Reminders sent: {$sentCount}");
        return self::SUCCESS;
    }
}
