<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IHI Meet — Zoom Booking System | Institut Hijau Indonesia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        .fc .fc-button-primary { background-color: #064e3b; border-color: #064e3b; font-size: 0.75rem; font-weight: 600; border-radius: 0.65rem; }
        .fc .fc-button-primary:hover, .fc .fc-button-primary.fc-button-active { background-color: #047857; border-color: #047857; }
        .fc .fc-toolbar-title { font-size: 1.05rem; font-weight: 800; color: #064e3b; }
    </style>
</head>
<body class="min-h-screen bg-[#f2f7f4] text-slate-900">
    <!-- Minimalist Top Navigation -->
    <header class="sticky top-0 z-30 bg-white/90 backdrop-blur-md border-b border-emerald-900/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-900 text-white flex items-center justify-center font-extrabold text-sm">ZM</div>
                <div>
                    <div class="font-extrabold text-sm text-emerald-950 leading-tight">IHI Meet</div>
                    <div class="text-[11px] text-emerald-700">One Login. One Booking. Done.</div>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <button type="button" onclick="openBookingModal()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-xs font-bold shadow-xs transition">
                    <span>+ Booking Zoom</span>
                </button>
                <a href="{{ route('reports.index') }}" class="hidden sm:inline-flex px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Laporan PDF
                </a>
                @if($user->isAdmin())
                    <a href="{{ route('admin.index') }}" class="px-3 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800">
                        Admin
                    </a>
                @endif
                <a href="{{ config('services.in_portal.url', 'https://in.instituthijauindonesia.or.id') }}" class="hidden md:inline-flex px-3 py-2 rounded-xl border border-emerald-200 bg-emerald-50 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                    IN Portal
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-red-50 hover:text-red-700">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-semibold text-emerald-900">
                {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs font-semibold text-red-800">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- Top Welcome & Availability Strip -->
        <section class="rounded-3xl bg-gradient-to-r from-[#053b2c] to-[#0f766e] text-white p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-md">
            <div>
                <div class="text-[11px] font-semibold text-emerald-200 uppercase tracking-wider">Zoom Booking System · {{ $user->email }}</div>
                <h1 class="text-xl sm:text-2xl font-extrabold mt-0.5">Halo, {{ $user->name }}</h1>
                <p class="text-xs text-emerald-100/90 mt-1">Pilih tanggal pada kalender atau klik <strong>+ Booking Zoom</strong> untuk memesan jadwal otomatis.</p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <div class="rounded-2xl bg-white/15 backdrop-blur-xs px-4 py-2.5 text-center">
                    <div class="text-lg font-extrabold">{{ $activeAccountsCount }}</div>
                    <div class="text-[10px] text-emerald-100 uppercase">Akun Zoom Aktif</div>
                </div>
                <button type="button" onclick="openBookingModal()" class="px-4 py-3 rounded-2xl bg-white text-emerald-950 font-extrabold text-xs hover:bg-emerald-50 transition shadow-sm">
                    + Booking Sekarang
                </button>
            </div>
        </section>

        <!-- Main Grid: Calendar (Left) + Upcoming & My Bookings (Right) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- FullCalendar Panel -->
            <section class="lg:col-span-8 rounded-3xl bg-white border border-emerald-900/10 p-5 space-y-4 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-extrabold text-emerald-950">Kalender Penggunaan Zoom</h2>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <input type="text" id="filter-search" placeholder="Cari agenda..." class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs w-40">
                        <select id="filter-host" class="rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs">
                            <option value="">Semua PIC/Host</option>
                            @foreach($hosts as $h)
                                <option value="{{ $h->id }}">{{ $h->name }}</option>
                            @endforeach
                        </select>
                        <select id="filter-status" class="rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs">
                            <option value="">Semua Status</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="pending">Pending</option>
                            <option value="cancelled">Cancelled</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                </div>

                <!-- Status Legend -->
                <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-600">
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span> Confirmed</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-amber-600"></span> Pending</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-sky-600"></span> Completed</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-slate-500"></span> Cancelled</span>
                </div>

                <div id="zoom-calendar" class="min-h-[480px]"></div>
            </section>

            <!-- Right Sidebar: Jadwal Terdekat & Booking Saya -->
            <aside class="lg:col-span-4 space-y-6">
                <div class="rounded-3xl bg-white border border-emerald-900/10 p-5 space-y-3 shadow-xs">
                    <h2 class="text-sm font-extrabold text-emerald-950">Jadwal Terdekat</h2>
                    @forelse($upcomingBookings as $b)
                        <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-3 text-xs space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900 truncate">{{ $b->agenda }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold text-white" style="background-color: {{ $b->status_color }}">{{ $b->status_label }}</span>
                            </div>
                            <div class="text-slate-500">
                                {{ $b->booking_date->format('d M Y') }} &middot; {{ substr($b->start_time, 0, 5) }} - {{ substr($b->end_time, 0, 5) }} WIB
                            </div>
                            <div class="text-[11px] text-emerald-700 font-medium">PIC: {{ $b->host?->name ?? 'PIC Zoom IHI' }}</div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada jadwal terdekat.</p>
                    @endforelse
                </div>

                <div class="rounded-3xl bg-white border border-emerald-900/10 p-5 space-y-3 shadow-xs">
                    <h2 class="text-sm font-extrabold text-emerald-950">Booking Saya</h2>
                    @forelse($myBookings as $mb)
                        <div class="rounded-2xl border border-slate-100 p-3 text-xs space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900 truncate">{{ $mb->agenda }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold text-white shrink-0" style="background-color: {{ $mb->status_color }}">{{ $mb->status_label }}</span>
                            </div>
                            <div class="text-slate-500">
                                {{ $mb->booking_date->format('d M Y') }} &middot; {{ substr($mb->start_time, 0, 5) }} - {{ substr($mb->end_time, 0, 5) }}
                            </div>
                            @if($mb->zoom_join_url && $mb->status === 'confirmed')
                                <div class="pt-1 space-y-0.5">
                                    <a href="{{ $mb->zoom_join_url }}" target="_blank" class="inline-flex items-center gap-1 text-emerald-700 font-bold hover:underline">
                                        Buka Link Zoom (ID: {{ $mb->zoom_meeting_id }}) &rarr;
                                    </a>
                                    @if($mb->zoom_passcode)
                                        <div class="text-[11px] text-slate-600">Passcode: <span class="font-mono font-bold">{{ $mb->zoom_passcode }}</span></div>
                                    @endif
                                </div>
                            @endif
                            @if(!empty($mb->invited_emails))
                                <div class="text-[11px] text-slate-500">Undangan: {{ count($mb->invited_emails) }} peserta</div>
                            @endif
                            @if(in_array($mb->status, ['confirmed', 'pending'], true))
                                <form action="{{ route('bookings.cancel', $mb) }}" method="POST" onsubmit="return confirm('Batalkan booking ini?')" class="pt-1">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-semibold text-red-600 hover:underline">Batalkan Booking</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Anda belum memiliki booking Zoom.</p>
                    @endforelse
                </div>
            </aside>
        </div>
    </main>

    <!-- Simple 4-Input Booking Modal -->
    <div id="booking-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="w-full max-w-lg rounded-3xl bg-white p-6 sm:p-7 shadow-2xl space-y-5">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-extrabold text-emerald-950">New Zoom Booking</h3>
                    <p class="text-xs text-slate-500">Identitas diisi otomatis dari akun SSO Anda.</p>
                </div>
                <button type="button" onclick="closeBookingModal()" class="w-8 h-8 rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200 font-bold">&times;</button>
            </div>

            <form action="{{ route('bookings.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-3 rounded-2xl bg-emerald-50/80 border border-emerald-200/70 p-3 text-xs">
                    <div>
                        <div class="text-[10px] text-emerald-700 font-semibold uppercase">Nama Pemohon</div>
                        <div class="font-bold text-slate-900 truncate">{{ $user->name }}</div>
                    </div>
                    <div>
                        <div class="text-[10px] text-emerald-700 font-semibold uppercase">Email Institusi</div>
                        <div class="font-semibold text-slate-700 truncate">{{ $user->email }}</div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Agenda / Nama Kegiatan *</label>
                    <input type="text" name="agenda" value="{{ old('agenda') }}" required placeholder="Contoh: Rapat Koordinasi Program"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal *</label>
                        <input type="date" id="booking_date" name="booking_date" value="{{ old('booking_date', now()->toDateString()) }}" min="{{ now()->toDateString() }}" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jam Mulai *</label>
                        <input type="time" id="start_time" name="start_time" value="{{ old('start_time', '09:00') }}" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Durasi *</label>
                        <select id="duration_minutes" name="duration_minutes" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-600">
                            @foreach([30 => '30 Menit', 60 => '60 Menit', 90 => '90 Menit', 120 => '2 Jam', 180 => '3 Jam', 240 => '4 Jam'] as $mins => $label)
                                <option value="{{ $mins }}" @selected((int) old('duration_minutes', $defaultDuration) === $mins)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Real-time Availability Status -->
                <div id="availability-box" class="rounded-2xl border px-3.5 py-2.5 text-xs bg-slate-50 border-slate-200 text-slate-600">
                    Memeriksa ketersediaan jadwal...
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Email Peserta yang Diundang (Opsional &middot; Bisa Email Umum)</label>
                    <textarea name="invited_emails_raw" rows="2" placeholder="peserta1@gmail.com, mitra@yahoo.com, tim@instituthijauindonesia.or.id"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-600">{{ old('invited_emails_raw') }}</textarea>
                    <p class="text-[10px] text-slate-500 mt-1">Pisahkan dengan koma atau baris baru. Dikirim otomatis 2 email per batch (jeda acak 5&ndash;10 detik).</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan (Opsional)</label>
                    <textarea name="notes" rows="2" placeholder="Informasi tambahan atau catatan teknis..."
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-600">{{ old('notes') }}</textarea>
                </div>

                <label class="flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" id="is_breakout_request" name="is_breakout_request" value="1" class="rounded border-slate-300 text-emerald-700">
                    <span>Ajukan koordinasi Breakout Room (jika jam bersamaan terpakai)</span>
                </label>

                <button type="submit" id="submit-booking-btn"
                    class="w-full py-3 rounded-2xl bg-emerald-800 hover:bg-emerald-900 text-white font-extrabold text-xs tracking-wide transition shadow-sm">
                    BOOK ZOOM NOW
                </button>
            </form>
        </div>
    </div>

    <!-- Event Detail Modal -->
    <div id="event-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl space-y-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <span id="ev-status" class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold text-white mb-1"></span>
                    <h3 id="ev-title" class="text-base font-extrabold text-slate-900"></h3>
                </div>
                <button type="button" onclick="document.getElementById('event-modal').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-slate-100 text-slate-600 font-bold">&times;</button>
            </div>
            <div class="space-y-1.5 text-xs text-slate-600">
                <div><strong>Pemohon:</strong> <span id="ev-requester"></span></div>
                <div><strong>Waktu:</strong> <span id="ev-time"></span></div>
                <div><strong>PIC / Host:</strong> <span id="ev-host"></span></div>
                <div><strong>Meeting ID:</strong> <span id="ev-meeting-id" class="font-mono"></span></div>
                <div><strong>Passcode:</strong> <span id="ev-passcode" class="font-mono"></span></div>
            </div>
            <div id="ev-join-wrap" class="hidden pt-2">
                <a id="ev-join-url" href="#" target="_blank" class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-emerald-800 text-white text-xs font-bold hover:bg-emerald-900">
                    Buka Link Zoom &rarr;
                </a>
            </div>
        </div>
    </div>

<script>
const modal = document.getElementById('booking-modal');
function openBookingModal(dateStr = null) {
    if (dateStr) document.getElementById('booking_date').value = dateStr;
    modal.classList.remove('hidden');
    checkAvailability();
}
function closeBookingModal() {
    modal.classList.add('hidden');
}

async function checkAvailability() {
    const date = document.getElementById('booking_date').value;
    const start = document.getElementById('start_time').value;
    const duration = document.getElementById('duration_minutes').value;
    const breakout = document.getElementById('is_breakout_request').checked ? 1 : 0;
    const box = document.getElementById('availability-box');
    const btn = document.getElementById('submit-booking-btn');

    if (!date || !start || !duration) return;

    try {
        const params = new URLSearchParams({ date, start_time: start, duration, is_breakout_request: breakout });
        const res = await fetch(`{{ route('bookings.availability') }}?${params.toString()}`);
        const data = await res.json();

        if (data.available) {
            box.className = 'rounded-2xl border px-3.5 py-2.5 text-xs bg-emerald-50 border-emerald-200 text-emerald-900 font-semibold';
            box.textContent = `${data.message} (Selesai pukul ${data.end_time} WIB · Host: ${data.host || 'PIC Zoom IHI'})`;
            btn.disabled = false;
            btn.classList.remove('opacity-50', 'cursor-not-allowed');
        } else {
            box.className = 'rounded-2xl border px-3.5 py-2.5 text-xs bg-red-50 border-red-200 text-red-800 font-semibold';
            box.textContent = data.message;
            btn.disabled = true;
            btn.classList.add('opacity-50', 'cursor-not-allowed');
        }
    } catch (e) {
        box.textContent = 'Gagal memeriksa jadwal.';
    }
}

['booking_date', 'start_time', 'duration_minutes', 'is_breakout_request'].forEach(id => {
    document.getElementById(id)?.addEventListener('change', checkAvailability);
});

document.addEventListener('DOMContentLoaded', function () {
    const calendarEl = document.getElementById('zoom-calendar');
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'id',
        height: 'auto',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: function (info, successCallback, failureCallback) {
            const params = new URLSearchParams({
                search: document.getElementById('filter-search').value,
                host_id: document.getElementById('filter-host').value,
                status: document.getElementById('filter-status').value,
            });
            fetch(`{{ route('calendar.events') }}?${params.toString()}`)
                .then(r => r.json())
                .then(successCallback)
                .catch(failureCallback);
        },
        dateClick: function (info) {
            openBookingModal(info.dateStr);
        },
        eventClick: function (info) {
            const p = info.event.extendedProps;
            document.getElementById('ev-title').textContent = info.event.title;
            const badge = document.getElementById('ev-status');
            badge.textContent = p.status_label;
            badge.style.backgroundColor = info.event.backgroundColor;
            document.getElementById('ev-requester').textContent = `${p.requester} (${p.requester_email})`;
            document.getElementById('ev-time').textContent = `${info.event.start.toLocaleString('id-ID')} (${p.duration} menit)`;
            document.getElementById('ev-host').textContent = p.host;
            document.getElementById('ev-meeting-id').textContent = p.meeting_id || '-';
            document.getElementById('ev-passcode').textContent = p.passcode || '-';

            const joinWrap = document.getElementById('ev-join-wrap');
            if (p.join_url && p.status === 'confirmed') {
                document.getElementById('ev-join-url').href = p.join_url;
                joinWrap.classList.remove('hidden');
            } else {
                joinWrap.classList.add('hidden');
            }
            document.getElementById('event-modal').classList.remove('hidden');
        }
    });
    calendar.render();

    ['filter-search', 'filter-host', 'filter-status'].forEach(id => {
        document.getElementById(id)?.addEventListener('change', () => calendar.refetchEvents());
        if (id === 'filter-search') {
            document.getElementById(id)?.addEventListener('input', () => calendar.refetchEvents());
        }
    });
});
</script>
</body>
</html>
