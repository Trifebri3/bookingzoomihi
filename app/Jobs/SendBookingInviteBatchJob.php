<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Services\BookingNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendBookingInviteBatchJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param array<int, string> $emails
     */
    public function __construct(
        public int $bookingId,
        public array $emails,
        public int $batchNumber = 1,
        public int $delaySeconds = 0
    ) {
    }

    public function handle(BookingNotificationService $notificationService): void
    {
        $booking = Booking::with(['user', 'host', 'account'])->find($this->bookingId);
        if (!$booking || $booking->status === 'cancelled') {
            return;
        }

        // Jika queue dijalankan secara sync (tanpa worker terpisah), terapkan jeda antar batch (kecuali saat unit test)
        if ($this->batchNumber > 1 && $this->delaySeconds > 0 && config('queue.default') === 'sync' && !app()->runningUnitTests()) {
            sleep($this->delaySeconds);
        }

        foreach ($this->emails as $email) {
            $notificationService->sendParticipantInvitation($booking, $email, $this->batchNumber, $this->delaySeconds);
        }
    }
}
