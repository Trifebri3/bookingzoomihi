<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel — IHI Meet | Institut Hijau Indonesia</title>
    <link rel="icon" type="image/png" href="{{ asset('logo.PNG') }}">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <header class="bg-slate-900 text-white">
        <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('logo.PNG') }}" alt="IHI Meet" class="w-8 h-8 rounded-lg object-contain bg-white p-0.5">
                <div class="font-bold text-sm">IHI Meet &mdash; Admin Management</div>
            </div>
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
        @if(session('error'))
            <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs font-semibold text-red-800">{{ session('error') }}</div>
        @endif

        <section class="grid grid-cols-2 md:grid-cols-6 gap-4">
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
                <div class="text-xs text-slate-500">Dibatalkan</div>
                <div class="text-2xl font-extrabold text-slate-600 mt-1">{{ $stats['cancelled'] }}</div>
            </div>
            <div class="rounded-2xl bg-white border border-slate-200 p-4">
                <div class="text-xs text-slate-500">Total Durasi</div>
                <div class="text-2xl font-extrabold mt-1">{{ $stats['total_hours'] }} Jam</div>
            </div>
            <div class="rounded-2xl bg-white border border-slate-200 p-4">
                <div class="text-xs text-slate-500">Email Terkirim</div>
                <div class="text-2xl font-extrabold text-teal-700 mt-1">{{ $stats['emails_sent'] }}</div>
                <div class="text-[10px] text-amber-700 mt-0.5">{{ $stats['breakout_alerts'] }} alert breakout</div>
            </div>
        </section>

        <!-- Statistik PIC/Host & Pemohon Aktif -->
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-3xl bg-white border border-slate-200 p-6 space-y-3">
                <h2 class="text-sm font-bold">Statistik Penggunaan per PIC / Host</h2>
                <div class="space-y-2 text-xs">
                    @foreach($hostStats as $hs)
                        <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <div>
                                <div class="font-semibold text-slate-900">{{ $hs->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $hs->email }}</div>
                            </div>
                            <div class="text-right">
                                <div class="font-bold text-emerald-800">{{ $hs->bookings_count }} meeting</div>
                                <div class="text-[11px] text-slate-500">{{ round((int) ($hs->bookings_sum_duration_minutes ?? 0) / 60, 1) }} jam</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-3xl bg-white border border-slate-200 p-6 space-y-3">
                <h2 class="text-sm font-bold">Pemohon Teraktif &amp; Aktivitas Terbaru</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach($topRequesters as $req)
                        <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-900">
                            {{ $req->name }} ({{ $req->bookings_count }})
                        </span>
                    @endforeach
                </div>
                <div class="pt-2 border-t border-slate-100 space-y-1.5 max-h-40 overflow-y-auto text-[11px]">
                    @foreach($logs->take(6) as $log)
                        <div class="text-slate-600">
                            <span class="font-semibold text-slate-900">{{ $log->action }}</span>: {{ $log->description }}
                            <span class="text-slate-400">&middot; {{ $log->created_at?->diffForHumans() }}</span>
                        </div>
                    @endforeach
                </div>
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
                            <th class="py-2 pr-3">Meeting Link &amp; Passcode (Manual / Default)</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($bookings as $b)
                            <tr>
                                <td class="py-2.5 pr-3">
                                    <div class="font-semibold">{{ $b->agenda }}</div>
                                    @if(!empty($b->invited_emails))
                                        <div class="text-[10px] text-slate-500">{{ count($b->invited_emails) }} peserta diundang</div>
                                    @endif
                                </td>
                                <td class="py-2.5 pr-3">{{ $b->user?->name }}</td>
                                <td class="py-2.5 pr-3">{{ $b->booking_date->format('d M Y') }} · {{ substr($b->start_time, 0, 5) }}-{{ substr($b->end_time, 0, 5) }}</td>
                                <td class="py-2.5 pr-3">
                                    <form action="{{ route('admin.bookings.zoom-details', $b) }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                                        @csrf
                                        <input type="text" name="zoom_meeting_id" value="{{ $b->zoom_meeting_id }}" placeholder="Meeting ID" class="rounded-lg border border-slate-200 px-2 py-1 text-[11px] w-24 font-mono">
                                        <input type="url" name="zoom_join_url" value="{{ $b->zoom_join_url }}" placeholder="https://zoom.us/j/..." required class="rounded-lg border border-slate-200 px-2 py-1 text-[11px] w-44">
                                        <input type="text" name="zoom_passcode" value="{{ $b->zoom_passcode }}" placeholder="Passcode" class="rounded-lg border border-slate-200 px-2 py-1 text-[11px] w-20 font-mono">
                                        <label class="inline-flex items-center gap-1 text-[10px] text-slate-600"><input type="checkbox" name="notify_participants" value="1"> Kirim Ulang</label>
                                        <button type="submit" class="px-2 py-1 rounded-lg bg-slate-900 text-white text-[10px] font-semibold">Simpan</button>
                                    </form>
                                </td>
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
                <h2 class="text-base font-bold">Zoom Accounts (Default Link &amp; Passcode) &amp; PIC/Hosts</h2>
                <div class="space-y-2">
                    @foreach($accounts as $acc)
                        <form action="{{ route('admin.accounts.update', $acc) }}" method="POST" class="p-3 rounded-2xl bg-slate-50 border border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $acc->name }}" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 font-semibold">
                            <input type="text" name="default_meeting_id" value="{{ $acc->default_meeting_id }}" placeholder="Default Meeting ID" class="rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                            <input type="url" name="default_join_url" value="{{ $acc->default_join_url }}" placeholder="Default Zoom Join URL (https://zoom.us/j/...)" class="rounded-lg border border-slate-300 px-2.5 py-1.5 sm:col-span-2">
                            <input type="text" name="default_passcode" value="{{ $acc->default_passcode }}" placeholder="Default Passcode" class="rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                            <button class="rounded-lg bg-slate-900 text-white font-semibold py-1.5">Simpan Link &amp; Passcode Default</button>
                        </form>
                    @endforeach
                </div>

                <form action="{{ route('admin.accounts.store') }}" method="POST" class="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-slate-100">
                    @csrf
                    <input type="text" name="name" placeholder="Nama Akun Zoom Baru" required class="rounded-xl border border-slate-300 px-3 py-2">
                    <input type="email" name="account_email" placeholder="zoom2@instituthijauindonesia.or.id" required class="rounded-xl border border-slate-300 px-3 py-2">
                    <input type="url" name="default_join_url" placeholder="Default Join URL (opsional)" class="rounded-xl border border-slate-300 px-3 py-2 col-span-2">
                    <input type="text" name="default_meeting_id" placeholder="Meeting ID (opsional)" class="rounded-xl border border-slate-300 px-3 py-2">
                    <input type="text" name="default_passcode" placeholder="Passcode (opsional)" class="rounded-xl border border-slate-300 px-3 py-2">
                    <button class="col-span-2 rounded-xl bg-emerald-700 text-white font-semibold py-2">+ Tambah Akun Zoom</button>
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

                <div class="pt-4 border-t border-slate-100 space-y-2">
                    <div class="text-xs font-bold text-slate-800">Uji Pengiriman Email (Mailer: <span class="font-mono text-emerald-700">{{ config('mail.default') }}</span>)</div>
                    <form action="{{ route('admin.test-email') }}" method="POST" class="flex gap-2 text-xs">
                        @csrf
                        <input type="email" name="test_email" value="{{ auth()->user()->email }}" required class="flex-1 rounded-xl border border-slate-300 px-3 py-2">
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white font-semibold hover:bg-slate-800">Kirim Test Email</button>
                    </form>
                </div>
            </div>
        </section>

        <!-- Pengecekan Log Notifikasi Email -->
        <section class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold">Pengecekan Notifikasi Email</h2>
                    <p class="text-xs text-slate-500">Riwayat pengiriman konfirmasi, undangan peserta (batch 2-2), pengingat, dan alert Breakout Room.</p>
                </div>
                <div class="flex items-center gap-2 text-xs">
                    <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-700 font-semibold">Antrian Queue: {{ $queuedJobsCount }}</span>
                    <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 font-semibold">Terkirim: {{ $stats['emails_sent'] }}</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 text-slate-500">
                        <tr>
                            <th class="py-2 pr-3">Waktu</th>
                            <th class="py-2 pr-3">Penerima</th>
                            <th class="py-2 pr-3">Tipe</th>
                            <th class="py-2 pr-3">Agenda</th>
                            <th class="py-2 pr-3">Info Batch</th>
                            <th class="py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($emailNotifications as $notif)
                            <tr>
                                <td class="py-2 pr-3 text-slate-500 whitespace-nowrap">{{ $notif->sent_at?->format('d/m/Y H:i:s') ?? '-' }}</td>
                                <td class="py-2 pr-3 font-medium">{{ $notif->recipient_email }}</td>
                                <td class="py-2 pr-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">{{ $notif->type }}</span>
                                </td>
                                <td class="py-2 pr-3">{{ $notif->booking?->agenda ?? '-' }}</td>
                                <td class="py-2 pr-3 text-[11px] text-slate-500">
                                    @if(isset($notif->payload['batch_number']))
                                        Batch #{{ $notif->payload['batch_number'] }} (jeda {{ $notif->payload['delay_seconds'] ?? 0 }}d)
                                    @else
                                        Langsung
                                    @endif
                                </td>
                                <td class="py-2">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $notif->status === 'sent' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">
                                        {{ strtoupper($notif->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-400">Belum ada riwayat notifikasi email.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
