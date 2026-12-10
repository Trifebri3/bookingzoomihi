<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\ZoomHost;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $startDate = (string) $request->query('start_date', now()->startOfMonth()->toDateString());
        $endDate = (string) $request->query('end_date', now()->endOfMonth()->toDateString());
        $hostId = $request->query('host_id');
        $unit = trim((string) $request->query('unit', ''));

        $bookings = Booking::with(['user', 'host', 'account'])
            ->whereBetween('booking_date', [$startDate, $endDate])
            ->when($hostId, fn ($q) => $q->where('zoom_host_id', $hostId))
            ->when($unit !== '', fn ($q) => $q->where('unit_name', 'like', "%{$unit}%"))
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->get();

        $totalMinutes = $bookings->whereIn('status', ['confirmed', 'completed'])->sum('duration_minutes');
        $byHost = $bookings->groupBy(fn ($b) => $b->host?->name ?? 'PIC Zoom IHI')
            ->map(fn ($group) => [
                'count' => $group->count(),
                'minutes' => $group->whereIn('status', ['confirmed', 'completed'])->sum('duration_minutes'),
            ]);

        return view('reports.pdf', [
            'bookings' => $bookings,
            'hosts' => ZoomHost::orderBy('name')->get(),
            'startDate' => $startDate,
            'endDate' => $endDate,
            'selectedHostId' => $hostId,
            'unit' => $unit,
            'summary' => [
                'total' => $bookings->count(),
                'confirmed' => $bookings->whereIn('status', ['confirmed', 'completed'])->count(),
                'cancelled' => $bookings->where('status', 'cancelled')->count(),
                'total_hours' => round($totalMinutes / 60, 1),
            ],
            'byHost' => $byHost,
        ]);
    }
}
