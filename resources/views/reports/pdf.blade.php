<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penggunaan Zoom — Institut Hijau Indonesia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 p-4 sm:p-8">
    <div class="max-w-5xl mx-auto bg-white rounded-3xl border border-slate-200 p-6 sm:p-10 space-y-6 shadow-sm">
        <div class="no-print flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
            <form action="{{ route('reports.index') }}" method="GET" class="flex flex-wrap items-center gap-2 text-xs">
                <input type="date" name="start_date" value="{{ $startDate }}" class="rounded-xl border border-slate-300 px-3 py-1.5">
                <span>s/d</span>
                <input type="date" name="end_date" value="{{ $endDate }}" class="rounded-xl border border-slate-300 px-3 py-1.5">
                <select name="host_id" class="rounded-xl border border-slate-300 px-3 py-1.5">
                    <option value="">Semua PIC</option>
                    @foreach($hosts as $h)
                        <option value="{{ $h->id }}" @selected($selectedHostId == $h->id)>{{ $h->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-slate-900 text-white font-semibold">Filter</button>
            </form>
            <div class="flex items-center gap-2 text-xs">
                <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-emerald-800 text-white font-bold hover:bg-emerald-900">
                    Cetak / Simpan PDF
                </button>
                <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-xl border border-slate-200 font-semibold">&larr; Kembali</a>
            </div>
        </div>

        <div class="text-center border-b border-slate-200 pb-4 space-y-2">
            <img src="{{ asset('logo.PNG') }}" alt="IHI Meet" class="h-10 w-auto object-contain mx-auto">
            <h1 class="text-lg font-extrabold tracking-tight text-emerald-950">LAPORAN PENGGUNAAN ZOOM INSTITUT HIJAU INDONESIA</h1>
            <p class="text-xs text-slate-500 mt-1">Periode: {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} &ndash; {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-center">
            <div class="rounded-2xl bg-slate-50 border border-slate-200 p-3">
                <div class="text-[11px] text-slate-500">Total Meeting</div>
                <div class="text-xl font-extrabold">{{ $summary['total'] }}</div>
            </div>
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-3">
                <div class="text-[11px] text-emerald-700">Terkonfirmasi</div>
                <div class="text-xl font-extrabold text-emerald-900">{{ $summary['confirmed'] }}</div>
            </div>
            <div class="rounded-2xl bg-slate-50 border border-slate-200 p-3">
                <div class="text-[11px] text-slate-500">Dibatalkan</div>
                <div class="text-xl font-extrabold">{{ $summary['cancelled'] }}</div>
            </div>
            <div class="rounded-2xl bg-teal-50 border border-teal-200 p-3">
                <div class="text-[11px] text-teal-700">Total Durasi</div>
                <div class="text-xl font-extrabold text-teal-900">{{ $summary['total_hours'] }} Jam</div>
            </div>
        </div>

        <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-2.5 text-xs text-amber-900">
            <em>*Jika ada penggunaan Zoom di waktu/jam yang bersamaan, silakan antar PIC/pihak saling berkoordinasi untuk membuat Breakout Room sesuai kebutuhan.</em>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b-2 border-slate-300 text-slate-700 bg-slate-50">
                        <th class="py-2.5 px-2">No.</th>
                        <th class="py-2.5 px-2">Agenda</th>
                        <th class="py-2.5 px-2">Hari, Tanggal</th>
                        <th class="py-2.5 px-2">Waktu (dalam WIB)</th>
                        <th class="py-2.5 px-2">Durasi (dalam menit)</th>
                        <th class="py-2.5 px-2">PIC/Host Zoom</th>
                        <th class="py-2.5 px-2">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($bookings as $index => $b)
                        <tr>
                            <td class="py-2.5 px-2 font-semibold">{{ $index + 1 }}</td>
                            <td class="py-2.5 px-2 font-semibold text-slate-900">{{ $b->agenda }}</td>
                            <td class="py-2.5 px-2">{{ $b->booking_date->locale('id')->translatedFormat('l, j F Y') }}</td>
                            <td class="py-2.5 px-2 font-mono">{{ str_replace(':', '.', substr($b->start_time, 0, 5)) }} - {{ str_replace(':', '.', substr($b->end_time, 0, 5)) }}</td>
                            <td class="py-2.5 px-2">{{ $b->duration_minutes }}</td>
                            <td class="py-2.5 px-2">{{ $b->host?->name ?? $b->user?->name ?? '-' }}</td>
                            <td class="py-2.5 px-2">
                                <span class="font-semibold">{{ $b->status_label }}</span>
                                @if($b->is_breakout_request)
                                    <span class="text-amber-700">(Breakout Room)</span>
                                @endif
                                @if($b->notes)
                                    <div class="text-[11px] text-slate-500">{{ $b->notes }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-slate-400">Tidak ada data pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
