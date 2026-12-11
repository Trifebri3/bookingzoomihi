<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IHI Meet — Zoom Booking System | Institut Hijau Indonesia</title>
    <link rel="icon" type="image/png" href="{{ asset('logo.PNG') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        .fc .fc-button-primary { background-color: #064e3b; border-color: #064e3b; font-size: 0.72rem; font-weight: 600; border-radius: 0.65rem; padding: 0.35rem 0.6rem; }
        .fc .fc-button-primary:hover, .fc .fc-button-primary.fc-button-active { background-color: #047857; border-color: #047857; }
        .fc .fc-toolbar { flex-wrap: wrap; gap: 0.5rem; }
        .fc .fc-toolbar-title { font-size: 0.98rem; font-weight: 800; color: #064e3b; }
        @media (max-width: 640px) {
            .fc .fc-toolbar-title { font-size: 0.9rem; }
            .fc .fc-button { padding: 0.3rem 0.5rem; font-size: 0.7rem; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#f2f7f4] text-slate-900 pb-20 lg:pb-8">
    <!-- Sticky Header -->
    <header class="sticky top-0 z-30 bg-white/90 backdrop-blur-md border-b border-emerald-900/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-14 sm:h-16 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <img src="{{ asset('logo.PNG') }}" alt="IHI Meet" class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl object-contain bg-emerald-50 p-0.5 border border-emerald-200/70 shrink-0">
                <div class="min-w-0">
                    <div class="font-extrabold text-sm text-emerald-950 leading-tight truncate">IHI Meet</div>
                    <div class="hidden sm:block text-[11px] text-emerald-700">One Login. One Booking. Done.</div>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                <button type="button" onclick="openBookingModal()"
                    class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-xs font-bold shadow-xs transition">
                    <span>+ Booking Zoom</span>
                </button>
                <a href="{{ route('reports.index') }}" class="px-2.5 sm:px-3 py-1.5 sm:py-2 rounded-xl border border-slate-200 bg-white text-[11px] sm:text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Laporan
                </a>
                @if($user->isAdmin())
                    <a href="{{ route('admin.index') }}" class="px-2.5 sm:px-3 py-1.5 sm:py-2 rounded-xl bg-slate-900 text-white text-[11px] sm:text-xs font-semibold hover:bg-slate-800">
                        Admin
                    </a>
                @endif
                <a href="{{ config('services.in_portal.url', 'https://in.instituthijauindonesia.or.id') }}" class="hidden md:inline-flex px-3 py-2 rounded-xl border border-emerald-200 bg-emerald-50 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                    IN Portal
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-2.5 sm:px-3 py-1.5 sm:py-2 rounded-xl border border-slate-200 text-[11px] sm:text-xs font-semibold text-slate-600 hover:bg-red-50 hover:text-red-700">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-4 sm:py-6 space-y-4 sm:space-y-6">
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

        <!-- Welcome & Quick Booking Banner -->
        <section class="rounded-3xl bg-gradient-to-r from-[#053b2c] to-[#0f766e] text-white p-4 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-md">
            <div class="min-w-0">
                <div class="text-[10px] sm:text-[11px] font-semibold text-emerald-200 uppercase tracking-wider truncate">Zoom Booking · {{ $user->email }}</div>
                <h1 class="text-lg sm:text-2xl font-extrabold mt-0.5 truncate">Halo, {{ $user->name }}</h1>
                <p class="text-xs text-emerald-100/90 mt-1">Pesan jadwal Zoom dalam hitungan detik, cek bentrok otomatis.</p>
            </div>
            <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                <div class="rounded-2xl bg-white/15 backdrop-blur-xs px-3.5 py-2 text-center">
                    <div class="text-base sm:text-lg font-extrabold">{{ $activeAccountsCount }}</div>
                    <div class="text-[10px] text-emerald-100 uppercase">Akun Aktif</div>
                </div>
                <button type="button" onclick="openBookingModal()" class="flex-1 sm:flex-initial px-4 py-3 rounded-2xl bg-white text-emerald-950 font-extrabold text-xs hover:bg-emerald-50 transition shadow-sm text-center">
                    + Booking Sekarang
                </button>
            </div>
        </section>

        <!-- Mobile Tab Switcher (Super easy navigation on HP) -->
        <div class="lg:hidden grid grid-cols-3 gap-1.5 bg-white p-1.5 rounded-2xl border border-emerald-900/10 shadow-2xs">
            <button type="button" onclick="switchMobileTab('calendar')" id="tab-btn-calendar"
                class="py-2 rounded-xl text-xs font-bold bg-emerald-900 text-white transition">
                Kalender
            </button>
            <button type="button" onclick="switchMobileTab('upcoming')" id="tab-btn-upcoming"
                class="py-2 rounded-xl text-xs font-semibold text-slate-600 transition">
                Terdekat ({{ $upcomingBookings->count() }})
            </button>
            <button type="button" onclick="switchMobileTab('mine')" id="tab-btn-mine"
                class="py-2 rounded-xl text-xs font-semibold text-slate-600 transition">
                Saya ({{ $myBookings->count() }})
            </button>
        </div>

        <!-- Main Grid: Calendar (Left) + Upcoming & My Bookings (Right) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6">
            <!-- FullCalendar Panel -->
            <section id="panel-calendar" class="lg:col-span-8 rounded-3xl bg-white border border-emerald-900/10 p-4 sm:p-5 space-y-4 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <h2 class="text-sm font-extrabold text-emerald-950">Kalender Penggunaan Zoom</h2>
                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 text-xs">
                        <input type="text" id="filter-search" placeholder="Cari agenda..." class="col-span-2 rounded-xl border border-slate-200 px-3 py-2 sm:py-1.5 text-xs sm:w-40">
                        <select id="filter-host" class="rounded-xl border border-slate-200 px-2.5 py-2 sm:py-1.5 text-xs">
                            <option value="">Semua PIC</option>
                            @foreach($hosts as $h)
                                <option value="{{ $h->id }}">{{ $h->name }}</option>
                            @endforeach
                        </select>
                        <select id="filter-status" class="rounded-xl border border-slate-200 px-2.5 py-2 sm:py-1.5 text-xs">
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

                <div id="zoom-calendar" class="min-h-[420px]"></div>
            </section>

            <!-- Right Sidebar: Jadwal Terdekat & Booking Saya -->
            <aside class="lg:col-span-4 space-y-5">
                <div id="panel-upcoming" class="hidden lg:block rounded-3xl bg-white border border-emerald-900/10 p-4 sm:p-5 space-y-3 shadow-xs">
                    <h2 class="text-sm font-extrabold text-emerald-950">Jadwal Terdekat</h2>
                    @forelse($upcomingBookings as $b)
                        <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-3.5 text-xs space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900 truncate">{{ $b->agenda }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold text-white shrink-0" style="background-color: {{ $b->status_color }}">{{ $b->status_label }}</span>
                            </div>
                            <div class="text-slate-600 font-medium">
                                {{ $b->booking_date->format('d M Y') }} &middot; {{ substr($b->start_time, 0, 5) }} - {{ substr($b->end_time, 0, 5) }} WIB
                            </div>
                            <div class="text-[11px] text-emerald-700 font-medium">PIC: {{ $b->host?->name ?? 'PIC Zoom IHI' }}</div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada jadwal terdekat.</p>
                    @endforelse
                </div>

                <div id="panel-mine" class="hidden lg:block rounded-3xl bg-white border border-emerald-900/10 p-4 sm:p-5 space-y-3 shadow-xs">
                    <h2 class="text-sm font-extrabold text-emerald-950">Booking Saya</h2>
                    @forelse($myBookings as $mb)
                        <div class="rounded-2xl border border-slate-100 p-3.5 text-xs space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900 truncate">{{ $mb->agenda }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold text-white shrink-0" style="background-color: {{ $mb->status_color }}">{{ $mb->status_label }}</span>
                            </div>
                            <div class="text-slate-500">
                                {{ $mb->booking_date->format('d M Y') }} &middot; {{ substr($mb->start_time, 0, 5) }} - {{ substr($mb->end_time, 0, 5) }} WIB
                            </div>
                            @if($mb->zoom_join_url && $mb->status === 'confirmed')
                                <div class="rounded-xl bg-emerald-50/70 border border-emerald-200/70 p-2.5 space-y-1.5">
                                    <a href="{{ $mb->zoom_join_url }}" target="_blank" class="inline-flex items-center gap-1 text-emerald-800 font-bold hover:underline">
                                        Buka Link Zoom (ID: {{ $mb->zoom_meeting_id }}) &rarr;
                                    </a>
                                    @if($mb->zoom_passcode)
                                        <div class="text-[11px] text-slate-700">Passcode: <span class="font-mono font-bold">{{ $mb->zoom_passcode }}</span></div>
                                    @endif
                                    <div class="flex flex-wrap gap-1.5 pt-0.5">
                                        <button type="button" onclick="copyZoomInfo(@js($mb->agenda), @js($mb->zoom_join_url), @js($mb->zoom_meeting_id), @js($mb->zoom_passcode))"
                                            class="inline-flex items-center px-2.5 py-1 rounded-lg bg-white border border-emerald-300 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100">
                                            Salin Link &amp; Passcode
                                        </button>
                                        <button type="button" onclick="document.getElementById('invite-form-{{ $mb->id }}').classList.toggle('hidden')"
                                            class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-800 text-white text-[11px] font-semibold hover:bg-emerald-900">
                                            + Undang &amp; Kirim Email
                                        </button>
                                    </div>
                                    <form id="invite-form-{{ $mb->id }}" action="{{ route('bookings.invite', $mb) }}" method="POST" class="hidden pt-2 space-y-2 border-t border-emerald-200/70">
                                        @csrf
                                        <textarea name="invited_emails_raw" rows="2" required placeholder="peserta1@gmail.com, mitra@yahoo.com..."
                                            class="w-full rounded-lg border border-emerald-300 bg-white px-2.5 py-1.5 text-[11px] focus:outline-none focus:ring-2 focus:ring-emerald-600"></textarea>
                                        <button type="submit" class="w-full py-1.5 rounded-lg bg-emerald-900 text-white text-[11px] font-bold hover:bg-emerald-800">
                                            Kirim Undangan (2/batch)
                                        </button>
                                    </form>
                                </div>
                            @endif
                            @if(!empty($mb->invited_emails))
                                <div class="text-[11px] text-slate-500">Undangan: {{ count($mb->invited_emails) }} peserta</div>
                            @endif
                            @if(in_array($mb->status, ['confirmed', 'pending'], true))
                                <div class="pt-1 flex items-center gap-3">
                                    <button type="button"
                                        onclick="openEditModal({{ $mb->id }}, @js($mb->agenda), @js($mb->booking_date->format('Y-m-d')), @js(substr($mb->start_time, 0, 5)), {{ (int) $mb->duration_minutes }}, @js($mb->notes ?? ''), {{ $mb->is_breakout_request ? 'true' : 'false' }})"
                                        class="text-[11px] font-semibold text-emerald-800 hover:underline py-1">
                                        Edit Jadwal
                                    </button>
                                    <form action="{{ route('bookings.cancel', $mb) }}" method="POST" onsubmit="return confirm('Batalkan dan hapus booking ini dari jadwal?')">
                                        @csrf
                                        <button type="submit" class="text-[11px] font-semibold text-red-600 hover:underline py-1">Batalkan &amp; Hapus</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Anda belum memiliki booking Zoom.</p>
                    @endforelse
                </div>
            </aside>
        </div>
    </main>

    <!-- Floating Bottom-Right CTA on Mobile -->
    <button type="button" onclick="openBookingModal()"
        class="lg:hidden fixed bottom-5 right-5 z-40 inline-flex items-center gap-2 px-5 py-3.5 rounded-full bg-emerald-800 text-white font-extrabold text-xs shadow-xl active:scale-95 transition">
        <span>+ Booking Zoom</span>
    </button>

    <!-- Simple 4-Input Booking Modal (Bottom-Sheet on Mobile, Centered on Desktop) -->
    <div id="booking-modal" class="hidden fixed inset-0 z-50 bg-slate-900/55 backdrop-blur-xs flex items-end sm:items-center justify-center sm:p-4">
        <div class="w-full max-w-lg rounded-t-3xl sm:rounded-3xl bg-white p-5 sm:p-7 shadow-2xl space-y-4 max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between sticky top-0 bg-white pb-2 border-b border-slate-100">
                <div>
                    <h3 class="text-base sm:text-lg font-extrabold text-emerald-950">New Zoom Booking</h3>
                    <p class="text-[11px] sm:text-xs text-slate-500">Identitas diisi otomatis dari akun SSO Anda.</p>
                </div>
                <button type="button" onclick="closeBookingModal()" class="w-9 h-9 rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200 font-bold text-lg">&times;</button>
            </div>

            <form action="{{ route('bookings.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 rounded-2xl bg-emerald-50/80 border border-emerald-200/70 p-3 text-xs">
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
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-3 sm:py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal *</label>
                        <input type="date" id="booking_date" name="booking_date" value="{{ old('booking_date', now()->toDateString()) }}" min="{{ now()->toDateString() }}" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-3 sm:py-2 text-sm sm:text-xs focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    </div>
                    <div class="grid grid-cols-2 sm:contents gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Jam Mulai *</label>
                            <input type="time" id="start_time" name="start_time" value="{{ old('start_time', '09:00') }}" required
                                class="w-full rounded-xl border border-slate-300 px-3 py-3 sm:py-2 text-sm sm:text-xs focus:outline-none focus:ring-2 focus:ring-emerald-600">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Durasi *</label>
                            <select id="duration_minutes" name="duration_minutes" class="w-full rounded-xl border border-slate-300 px-3 py-3 sm:py-2 text-sm sm:text-xs focus:outline-none focus:ring-2 focus:ring-emerald-600">
                                @foreach([30 => '30 Menit', 60 => '60 Menit', 90 => '90 Menit', 120 => '2 Jam', 180 => '3 Jam', 240 => '4 Jam'] as $mins => $label)
                                    <option value="{{ $mins }}" @selected((int) old('duration_minutes', $defaultDuration) === $mins)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Real-time Availability Status -->
                <div id="availability-box" class="rounded-2xl border px-3.5 py-2.5 text-xs bg-slate-50 border-slate-200 text-slate-600">
                    Memeriksa ketersediaan jadwal...
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Email Peserta yang Diundang (Opsional &middot; Bisa Email Umum)</label>
                    <textarea name="invited_emails_raw" rows="2" placeholder="peserta1@gmail.com, mitra@yahoo.com, tim@instituthijauindonesia.or.id"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-600">{{ old('invited_emails_raw') }}</textarea>
                    <p class="text-[10px] text-slate-500 mt-1">Pisahkan dengan koma atau baris baru. Dikirim otomatis 2 email per batch (jeda acak 5&ndash;10 detik).</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan (Opsional)</label>
                    <textarea name="notes" rows="2" placeholder="Informasi tambahan atau catatan teknis..."
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-600">{{ old('notes') }}</textarea>
                </div>

                <label class="flex items-center gap-2.5 text-xs text-slate-600 py-1">
                    <input type="checkbox" id="is_breakout_request" name="is_breakout_request" value="1" class="w-4 h-4 rounded border-slate-300 text-emerald-700">
                    <span>Ajukan koordinasi Breakout Room (jika jam bersamaan terpakai)</span>
                </label>

                <button type="submit" id="submit-booking-btn"
                    class="w-full py-3.5 rounded-2xl bg-emerald-800 hover:bg-emerald-900 text-white font-extrabold text-xs tracking-wide transition shadow-sm">
                    BOOK ZOOM NOW
                </button>
            </form>
        </div>
    </div>

    <!-- Event Detail Modal -->
    <div id="event-modal" class="hidden fixed inset-0 z-50 bg-slate-900/55 backdrop-blur-xs flex items-end sm:items-center justify-center sm:p-4">
        <div class="w-full max-w-md rounded-t-3xl sm:rounded-3xl bg-white p-6 shadow-2xl space-y-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <span id="ev-status" class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold text-white mb-1"></span>
                    <h3 id="ev-title" class="text-base font-extrabold text-slate-900"></h3>
                </div>
                <button type="button" onclick="document.getElementById('event-modal').classList.add('hidden')" class="w-9 h-9 rounded-xl bg-slate-100 text-slate-600 font-bold text-lg">&times;</button>
            </div>
            <div class="space-y-1.5 text-xs text-slate-600">
                <div><strong>Pemohon:</strong> <span id="ev-requester"></span></div>
                <div><strong>Waktu:</strong> <span id="ev-time"></span></div>
                <div><strong>PIC / Host:</strong> <span id="ev-host"></span></div>
                <div><strong>Meeting ID:</strong> <span id="ev-meeting-id" class="font-mono"></span></div>
                <div><strong>Passcode:</strong> <span id="ev-passcode" class="font-mono"></span></div>
            </div>
            <div id="ev-join-wrap" class="hidden pt-2 space-y-2">
                <a id="ev-join-url" href="#" target="_blank" class="w-full inline-flex items-center justify-center px-4 py-3 rounded-xl bg-emerald-800 text-white text-xs font-bold hover:bg-emerald-900">
                    Buka Link Zoom &rarr;
                </a>
                <button type="button" id="ev-copy-btn" class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-emerald-300 bg-emerald-50 text-emerald-900 text-xs font-semibold">
                    Salin Link &amp; Passcode
                </button>
                <form id="ev-invite-form" method="POST" class="hidden pt-2 border-t border-slate-100 space-y-2">
                    @csrf
                    <label class="block text-[11px] font-bold text-slate-700">Undang Peserta &amp; Kirim Email (Bisa Email Umum)</label>
                    <textarea name="invited_emails_raw" rows="2" required placeholder="peserta1@gmail.com, mitra@yahoo.com..."
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-600"></textarea>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800">
                        Kirim Undangan (2 Email/Batch)
                    </button>
                </form>
            </div>
            <div id="ev-owner-actions" class="hidden pt-2 border-t border-slate-100 flex items-center gap-2">
                <button type="button" id="ev-edit-btn" class="flex-1 py-2 rounded-xl border border-emerald-300 bg-emerald-50 text-emerald-900 text-xs font-bold hover:bg-emerald-100">
                    Edit Jadwal
                </button>
                <form id="ev-cancel-form" method="POST" class="flex-1" onsubmit="return confirm('Batalkan dan hapus booking ini dari jadwal?')">
                    @csrf
                    <button type="submit" class="w-full py-2 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-bold hover:bg-red-100">
                        Hapus Jadwal
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Jadwal -->
    <div id="edit-booking-modal" class="hidden fixed inset-0 z-50 bg-slate-900/55 backdrop-blur-xs flex items-end sm:items-center justify-center sm:p-4">
        <div class="w-full max-w-lg rounded-t-3xl sm:rounded-3xl bg-white p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Edit Jadwal Zoom</h3>
                    <p class="text-xs text-slate-500">Perbarui agenda, tanggal, jam mulai, atau durasi.</p>
                </div>
                <button type="button" onclick="document.getElementById('edit-booking-modal').classList.add('hidden')" class="w-9 h-9 rounded-xl bg-slate-100 text-slate-600 font-bold text-lg">&times;</button>
            </div>
            <form id="edit-booking-form" method="POST" class="space-y-3 text-xs">
                @csrf
                @method('PUT')
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Agenda / Nama Kegiatan</label>
                    <input type="text" id="edit-agenda" name="agenda" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tanggal</label>
                        <input type="date" id="edit-date" name="booking_date" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jam Mulai</label>
                        <input type="time" id="edit-time" name="start_time" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Durasi (Menit)</label>
                        <select id="edit-duration" name="duration_minutes" class="w-full rounded-xl border border-slate-300 px-3 py-2.5">
                            @foreach([30, 45, 60, 90, 120, 150, 180, 240] as $dur)
                                <option value="{{ $dur }}">{{ $dur }} menit</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Keterangan (Opsional)</label>
                    <textarea id="edit-notes" name="notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
                </div>
                <label class="inline-flex items-center gap-2 text-slate-700">
                    <input type="checkbox" id="edit-breakout" name="is_breakout_request" value="1">
                    <span>Koordinasi Breakout Room jika bentrok</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('edit-booking-modal').classList.add('hidden')" class="px-4 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-700">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-800 text-white font-bold hover:bg-emerald-900">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

<script>
function switchMobileTab(tab) {
    const panels = {
        calendar: document.getElementById('panel-calendar'),
        upcoming: document.getElementById('panel-upcoming'),
        mine: document.getElementById('panel-mine'),
    };
    const btns = {
        calendar: document.getElementById('tab-btn-calendar'),
        upcoming: document.getElementById('tab-btn-upcoming'),
        mine: document.getElementById('tab-btn-mine'),
    };
    Object.keys(panels).forEach(k => {
        if (!panels[k] || !btns[k]) return;
        if (k === tab) {
            panels[k].classList.remove('hidden');
            btns[k].classList.add('bg-emerald-900', 'text-white', 'font-bold');
            btns[k].classList.remove('text-slate-600');
        } else {
            panels[k].classList.add('hidden');
            btns[k].classList.remove('bg-emerald-900', 'text-white', 'font-bold');
            btns[k].classList.add('text-slate-600');
        }
    });
}

function copyZoomInfo(agenda, url, meetingId, passcode) {
    const text = `Undangan Zoom: ${agenda}\nLink: ${url}\nMeeting ID: ${meetingId || '-'}\nPasscode: ${passcode || '-'}`;
    navigator.clipboard?.writeText(text).then(() => alert('Link & Passcode Zoom berhasil disalin!'));
}

const modal = document.getElementById('booking-modal');
function openEditModal(id, agenda, dateStr, startTime, duration, notes, isBreakout) {
    document.getElementById('edit-booking-form').action = `/bookings/${id}`;
    document.getElementById('edit-agenda').value = agenda;
    document.getElementById('edit-date').value = dateStr;
    document.getElementById('edit-time').value = startTime;
    document.getElementById('edit-duration').value = String(duration);
    document.getElementById('edit-notes').value = notes || '';
    document.getElementById('edit-breakout').checked = !!isBreakout;
    document.getElementById('edit-booking-modal').classList.remove('hidden');
}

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
    const isMobile = window.innerWidth < 640;
    const calendarEl = document.getElementById('zoom-calendar');
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: isMobile ? 'listWeek' : 'dayGridMonth',
        locale: 'id',
        height: 'auto',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: isMobile ? 'listWeek,dayGridMonth' : 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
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
            const inviteForm = document.getElementById('ev-invite-form');
            const ownerActions = document.getElementById('ev-owner-actions');
            const editBtn = document.getElementById('ev-edit-btn');
            const cancelForm = document.getElementById('ev-cancel-form');

            if (p.join_url && p.status === 'confirmed') {
                document.getElementById('ev-join-url').href = p.join_url;
                document.getElementById('ev-copy-btn').onclick = () => copyZoomInfo(info.event.title, p.join_url, p.meeting_id, p.passcode);
                if (p.can_cancel && inviteForm) {
                    inviteForm.action = `/bookings/${info.event.id}/invite`;
                    inviteForm.classList.remove('hidden');
                } else if (inviteForm) {
                    inviteForm.classList.add('hidden');
                }
                joinWrap.classList.remove('hidden');
            } else {
                joinWrap.classList.add('hidden');
            }

            if (p.can_cancel && ownerActions && editBtn && cancelForm) {
                cancelForm.action = `/bookings/${info.event.id}/cancel`;
                editBtn.onclick = () => {
                    document.getElementById('event-modal').classList.add('hidden');
                    openEditModal(info.event.id, info.event.title, p.booking_date, p.start_time, p.duration, p.notes || '', !!p.is_breakout);
                };
                ownerActions.classList.remove('hidden');
            } else if (ownerActions) {
                ownerActions.classList.add('hidden');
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
