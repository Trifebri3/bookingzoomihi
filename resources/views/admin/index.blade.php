<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel — IHI Meet | Institut Hijau Indonesia</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <header class="bg-slate-900 text-white">
        <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
            <div class="font-bold text-sm">IHI Meet &mdash; Admin Management</div>
            <div class="flex items-center gap-2 text-xs">
                <a href="{{ route('reports.index') }}" class="px-3 py-1.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 font-semibold">Laporan PDF</a>
                <a href="{{ route('dashboard') }}" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 font-semibold">&larr; Kalender Booking</a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-8 space-y-8">
        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-semibold text-emerald-900">{{ session('success') }}</div>
        @endif

        <section class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-white border border-slate-200 p-4">
                <div class="text-xs text-slate-500">Total Booking</div>
                <div class="text-2xl font-extrabold mt-1">{{ $stats['total_bookings'] }}</div>
            </div>
            <div class="rounded-2xl bg-white border border-slate-200 p-4">
                <div class="text-xs text-slate-500">Confirmed</div>
                <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['confirmed'] }}</div>
            </div>
            <div class="rounded-2xl bg-white border border-slate-200 p-4">
                <div class="text-xs text-slate-500">Pending Approval</div>
                <div class="text-2xl font-extrabold text-amber-600 mt-1">{{ $stats['pending'] }}</div>
            </div>
            <div class="rounded-2xl bg-white border border-slate-200 p-4">
                <div class="text-xs text-slate-500">Total Durasi</div>
                <div class="text-2xl font-extrabold mt-1">{{ $stats['total_hours'] }} Jam</div>
            </div>
        </section>

        <!-- Booking Management -->
        <section class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4">
            <h2 class="text-base font-bold">Booking Management</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 text-slate-500">
                        <tr>
                            <th class="py-2 pr-3">Agenda</th>
                            <th class="py-2 pr-3">Pemohon</th>
                            <th class="py-2 pr-3">Jadwal</th>
                            <th class="py-2 pr-3">Host / Akun</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($bookings as $b)
                            <tr>
                                <td class="py-2.5 pr-3 font-semibold">{{ $b->agenda }}</td>
                                <td class="py-2.5 pr-3">{{ $b->user?->name }}</td>
                                <td class="py-2.5 pr-3">{{ $b->booking_date->format('d M Y') }} · {{ substr($b->start_time, 0, 5) }}-{{ substr($b->end_time, 0, 5) }}</td>
                                <td class="py-2.5 pr-3">{{ $b->host?->name ?? '-' }}</td>
                                <td class="py-2.5 pr-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold text-white" style="background-color: {{ $b->status_color }}">{{ $b->status_label }}</span></td>
                                <td class="py-2.5 text-right space-x-1">
                                    @if($b->status === 'pending')
                                        <form action="{{ route('admin.bookings.approve', $b) }}" method="POST" class="inline">@csrf<button class="px-2.5 py-1 rounded-lg bg-emerald-700 text-white font-semibold">Approve</button></form>
                                        <form action="{{ route('admin.bookings.reject', $b) }}" method="POST" class="inline">@csrf<button class="px-2.5 py-1 rounded-lg bg-red-600 text-white font-semibold">Reject</button></form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Zoom Accounts, Hosts, & System Settings -->
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4">
                <h2 class="text-base font-bold">Zoom Accounts &amp; PIC/Hosts</h2>
                <form action="{{ route('admin.accounts.store') }}" method="POST" class="grid grid-cols-2 gap-2 text-xs">
                    @csrf
                    <input type="text" name="name" placeholder="Nama Akun Zoom" required class="rounded-xl border border-slate-300 px-3 py-2">
                    <input type="email" name="account_email" placeholder="zoom2@instituthijauindonesia.or.id" required class="rounded-xl border border-slate-300 px-3 py-2">
                    <input type="text" name="zoom_user_id" placeholder="Zoom User ID (default: me)" class="rounded-xl border border-slate-300 px-3 py-2">
                    <button class="rounded-xl bg-emerald-700 text-white font-semibold py-2">+ Tambah Akun Zoom</button>
                </form>

                <form action="{{ route('admin.hosts.store') }}" method="POST" class="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-slate-100">
                    @csrf
                    <select name="zoom_account_id" class="rounded-xl border border-slate-300 px-3 py-2">
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="name" placeholder="Nama PIC / Host" required class="rounded-xl border border-slate-300 px-3 py-2">
                    <input type="email" name="email" placeholder="Email PIC" required class="rounded-xl border border-slate-300 px-3 py-2">
                    <button class="rounded-xl bg-slate-900 text-white font-semibold py-2">+ Tambah PIC / Host</button>
                </form>
            </div>

            <div class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4">
                <h2 class="text-base font-bold">Pengaturan Sistem &amp; Notifikasi</h2>
                <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold mb-1">Mekanisme Persetujuan</label>
                        <select name="approval_mode" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                            <option value="auto" @selected(($settings['approval_mode'] ?? 'auto') === 'auto')>Otomatis disetujui jika jadwal tersedia</option>
                            <option value="breakout_only" @selected(($settings['approval_mode'] ?? '') === 'breakout_only')>Otomatis kecuali Breakout Room</option>
                            <option value="always_manual" @selected(($settings['approval_mode'] ?? '') === 'always_manual')>Semua booking disetujui admin</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold mb-1">Reminder (Menit Sebelum)</label>
                            <input type="number" name="reminder_minutes_before" value="{{ $settings['reminder_minutes_before'] ?? 30 }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Durasi Default (Menit)</label>
                            <input type="number" name="default_duration_minutes" value="{{ $settings['default_duration_minutes'] ?? 60 }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Email Notifikasi Admin</label>
                        <input type="email" name="admin_notification_email" value="{{ $settings['admin_notification_email'] ?? '' }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <button class="px-4 py-2 rounded-xl bg-emerald-800 text-white font-semibold">Simpan Pengaturan</button>
                </form>
            </div>
        </section>
    </main>
</body>
</html>
