<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\ZoomAccount;
use App\Models\ZoomHost;
use Carbon\Carbon;

class ScheduleConflictService
{
    /**
     * Hitung end_time dari start_time dan durasi (menit).
     */
    public function calculateEndTime(string $startTime, int $durationMinutes): string
    {
        return Carbon::createFromFormat('H:i', substr($startTime, 0, 5))
            ->addMinutes($durationMinutes)
            ->format('H:i:s');
    }

    /**
     * Periksa ketersediaan akun Zoom & jadwal bentrok secara real-time.
     *
     * @return array{available: bool, account: ?ZoomAccount, host: ?ZoomHost, conflicts: \Illuminate\Support\Collection, message: string}
     */
    public function checkAvailability(
        string $date,
        string $startTime,
        int $durationMinutes,
        bool $isBreakoutRequest = false,
        ?int $ignoreBookingId = null
    ): array {
        $startNormalized = Carbon::createFromFormat('H:i', substr($startTime, 0, 5))->format('H:i:s');
        $endNormalized = $this->calculateEndTime($startNormalized, $durationMinutes);

        $overlapping = Booking::with(['account', 'host', 'user'])
            ->whereDate('booking_date', $date)
            ->whereIn('status', ['confirmed', 'pending'])
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->where('start_time', '<', $endNormalized)
            ->where('end_time', '>', $startNormalized)
            ->get();

        $activeAccounts = ZoomAccount::where('is_active', true)->orderBy('id')->get();

        foreach ($activeAccounts as $account) {
            $usedCount = $overlapping->where('zoom_account_id', $account->id)->count();
            if ($usedCount < max(1, (int) $account->max_concurrent)) {
                $host = ZoomHost::where('zoom_account_id', $account->id)
                    ->where('is_active', true)
                    ->first();

                return [
                    'available' => true,
                    'account' => $account,
                    'host' => $host,
                    'conflicts' => $overlapping,
                    'message' => "Jadwal tersedia ({$account->name}).",
                ];
            }
        }

        if ($isBreakoutRequest && $activeAccounts->isNotEmpty()) {
            $primaryAccount = $activeAccounts->first();
            $host = ZoomHost::where('zoom_account_id', $primaryAccount->id)->where('is_active', true)->first();

            return [
                'available' => true,
                'account' => $primaryAccount,
                'host' => $host,
                'conflicts' => $overlapping,
                'message' => 'Jadwal bentrok, namun pengajuan koordinasi Breakout Room dapat diajukan (Pending Approval).',
            ];
        }

        $firstConflict = $overlapping->first();
        $conflictInfo = $firstConflict
            ? "Bentrok dengan \"{$firstConflict->agenda}\" (" . substr($firstConflict->start_time, 0, 5) . ' - ' . substr($firstConflict->end_time, 0, 5) . ').'
            : 'Tidak ada akun Zoom yang tersedia pada jam tersebut.';

        return [
            'available' => false,
            'account' => null,
            'host' => null,
            'conflicts' => $overlapping,
            'message' => $conflictInfo,
        ];
    }
}
