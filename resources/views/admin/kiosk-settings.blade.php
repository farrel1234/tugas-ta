@extends('layouts.main')

@section('title', 'Pengaturan Kiosk & Remote Control - Panel Admin')

@section('content')
<div class="min-h-screen bg-[#071124] text-white flex flex-col font-sans select-none">

    <header class="bg-[#0B1E3F]/80 backdrop-blur-md border-b border-blue-500/20 px-4 sm:px-8 py-4 flex items-center justify-between sticky top-0 z-30 shadow-lg">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-blue-900/60 rounded-xl border border-blue-500/30 flex items-center justify-center p-1.5 shadow-inner">
                <img src="{{ asset('templating/img/polibatam.png') }}" alt="Logo" class="w-full h-full object-contain">
            </div>
            <div>
                <h1 class="text-base sm:text-lg font-black tracking-tight text-white uppercase">Panel Admin Signage</h1>
                <span class="text-[10px] text-cyan-400 font-semibold tracking-wider block">UPA Perpustakaan Polibatam</span>
            </div>
        </div>

        <div class="flex items-center gap-4">
            <div class="hidden sm:flex items-center gap-2 bg-blue-950/60 px-3 py-1.5 rounded-xl border border-blue-500/30 text-xs">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span class="text-blue-200">{{ Auth::user()->name ?? 'Administrator' }}</span>
            </div>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/40 px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    Logout
                </button>
            </form>
        </div>
    </header>

    <div class="flex flex-1 overflow-hidden">

        <aside class="w-64 bg-[#091731] border-r border-blue-500/20 p-5 hidden lg:flex flex-col justify-between flex-shrink-0">
            <div class="space-y-6">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-cyan-400 block mb-3">Navigasi Utama</span>
                    <nav class="space-y-1.5">
                        <a href="{{ url('/') }}" class="flex items-center gap-3 text-blue-200/70 hover:text-white hover:bg-blue-900/40 font-medium px-4 py-2.5 rounded-xl text-sm transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                            Lihat Tampilan Signage
                        </a>
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 {{ request()->routeIs('admin.dashboard') ? 'bg-gradient-to-r from-cyan-500/20 to-blue-600/20 text-cyan-300 border border-cyan-500/30 font-semibold' : 'text-blue-200/70 hover:text-white hover:bg-blue-900/40 font-medium' }} px-4 py-2.5 rounded-xl text-sm transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                            Kelola Signage
                        </a>
                        <a href="{{ route('admin.analytics') }}" class="flex items-center gap-3 font-medium px-4 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.analytics') ? 'bg-gradient-to-r from-cyan-500/20 to-blue-600/20 text-cyan-300 border border-cyan-500/30 font-semibold' : 'text-blue-200/70 hover:text-white hover:bg-blue-900/40' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                            Analitik Pengunjung
                        </a>
                        <a href="{{ route('admin.members.index') }}" class="flex items-center gap-3 font-medium px-4 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.members.*') ? 'bg-gradient-to-r from-cyan-500/20 to-blue-600/20 text-cyan-300 border border-cyan-500/30 font-semibold' : 'text-blue-200/70 hover:text-white hover:bg-blue-900/40' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                            Data Anggota
                        </a>
                        <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-3 font-medium px-4 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.settings.*') ? 'bg-gradient-to-r from-cyan-500/20 to-blue-600/20 text-cyan-300 border border-cyan-500/30 font-semibold' : 'text-blue-200/70 hover:text-white hover:bg-blue-900/40' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/></svg>
                            Pengaturan & Remote Kiosk
                        </a>
                    </nav>
                </div>
            </div>

            <div class="bg-blue-950/60 border border-blue-500/20 p-3.5 rounded-xl text-xs text-blue-200/60">
                <span class="block font-bold text-white mb-1">Status Kiosk</span>
                <div id="sidebar-heartbeat-indicator" class="flex items-center gap-2 {{ ($heartbeat['is_online'] ?? false) ? 'text-emerald-400' : 'text-rose-400' }} font-semibold">
                    <span class="w-2 h-2 rounded-full {{ ($heartbeat['is_online'] ?? false) ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400' }}"></span>
                    <span>{{ ($heartbeat['is_online'] ?? false) ? 'TV Kiosk Online' : 'TV Kiosk Offline' }}</span>
                </div>
            </div>
        </aside>

        <main class="flex-1 overflow-y-auto p-4 sm:p-8 space-y-6">

            @if(session('success'))
                <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs flex items-center justify-between shadow-lg">
                    <span class="font-semibold">{{ session('success') }}</span>
                    <button onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white">&times;</button>
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs shadow-lg">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-white tracking-tight">Pengaturan Dinamis & Remote Control Kiosk</h1>
                    <p class="text-xs text-blue-200/70 mt-1">Atur siaran darurat instan, pengumuman berjalan, kapasitas tangki, durasi cooldown, mode gerbang, serta pantau kesehatan layar TV Kiosk secara real-time.</p>
                </div>
            </div>

            <!-- Panel Khusus Siaran Pengumuman Darurat Instan (1-Klik Langsung Tayang tanpa Scroll) -->
            <section class="bg-gradient-to-br from-rose-950/60 via-[#1b0b18] to-[#0B1E3F]/80 border {{ ($setting->emergency_active ?? false) ? 'border-rose-400 shadow-[0_0_30px_rgba(244,63,94,0.25)]' : 'border-rose-500/30' }} rounded-2xl p-5 shadow-xl space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-rose-500/20 pb-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-rose-500/20 border border-rose-400/40 flex items-center justify-center text-rose-300 flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-black uppercase tracking-wider text-rose-200">Siaran Pengumuman Darurat Instan (Layar Penuh TV Kiosk)</h2>
                            <p class="text-[11px] text-rose-200/75">Pilih preset atau ketik pesan lalu klik <strong>Tayangkan Sekarang</strong>. Overlay muncul otomatis di TV Kiosk dalam &le; 3 detik.</p>
                        </div>
                    </div>
                    <span id="emergency-live-badge" class="px-3 py-1.5 rounded-full text-[11px] font-black uppercase tracking-wider border inline-flex items-center gap-2 self-start sm:self-auto {{ ($setting->emergency_active ?? false) ? 'bg-rose-500/30 text-rose-200 border-rose-400 animate-pulse' : 'bg-slate-800/70 text-slate-300 border-slate-600/50' }}">
                        <span id="emergency-live-dot" class="w-2 h-2 rounded-full {{ ($setting->emergency_active ?? false) ? 'bg-rose-400' : 'bg-slate-400' }}"></span>
                        <span id="emergency-live-label">{{ ($setting->emergency_active ?? false) ? 'Sedang Tayang di Kiosk' : 'Tidak Aktif' }}</span>
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-300/80 mr-1">Template Cepat:</span>
                    <button type="button" onclick="applyEmergencyPreset('Perpustakaan tutup sementara 15 menit untuk istirahat/sterilisasi. Mohon menunggu dengan tertib.')" class="px-3 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500/30 border border-rose-400/30 text-[11px] font-semibold text-rose-200 transition cursor-pointer">
                        Tutup Sementara
                    </button>
                    <button type="button" onclick="applyEmergencyPreset('PERHATIAN DARURAT: Harap seluruh pengunjung segera menuju jalur evakuasi terdekat sesuai arahan petugas.')" class="px-3 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500/30 border border-rose-400/30 text-[11px] font-semibold text-rose-200 transition cursor-pointer">
                        Evakuasi / Keadaan Darurat
                    </button>
                    <button type="button" onclick="applyEmergencyPreset('Mohon maaf, gerbang dan sistem layanan perpustakaan sedang dalam pemeliharaan singkat.')" class="px-3 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500/30 border border-rose-400/30 text-[11px] font-semibold text-rose-200 transition cursor-pointer">
                        Maintenance Sistem
                    </button>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-stretch">
                    <div class="lg:col-span-8">
                        <textarea id="quick-emergency-message" rows="2" placeholder="Ketik pesan pengumuman darurat yang akan tampil di layar TV Kiosk..." class="w-full h-full bg-slate-950/80 border border-rose-500/40 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-rose-300/40 focus:outline-none focus:border-rose-400">{{ $setting->emergency_message ?: \App\Models\KioskSetting::DEFAULT_EMERGENCY_MESSAGE }}</textarea>
                    </div>
                    <div class="lg:col-span-4 flex flex-col sm:flex-row lg:flex-col gap-2 justify-center">
                        <button type="button" id="btn-emergency-on" onclick="submitQuickEmergency(true)" class="flex-1 px-4 py-2.5 rounded-xl bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-500 hover:to-red-500 text-white font-black text-xs uppercase tracking-wider shadow-lg shadow-rose-900/40 transition cursor-pointer">
                            Tayangkan Darurat Sekarang
                        </button>
                        <button type="button" id="btn-emergency-off" onclick="submitQuickEmergency(false)" class="flex-1 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-500/40 font-bold text-xs uppercase tracking-wider transition cursor-pointer {{ ($setting->emergency_active ?? false) ? '' : 'opacity-60' }}">
                            Matikan Pengumuman Darurat
                        </button>
                    </div>
                </div>

                <div id="quick-emergency-feedback" class="hidden text-xs font-semibold px-3.5 py-2 rounded-xl border"></div>
            </section>

            <!-- Panel Kiosk Health Heartbeat & Remote Control Cepat -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                <!-- Kesehatan Layar TV Kiosk -->
                <div class="lg:col-span-5 bg-[#0B1E3F]/60 border border-blue-500/30 rounded-2xl p-5 shadow-xl flex flex-col justify-between space-y-4">
                    <div class="flex items-center justify-between border-b border-blue-800/50 pb-3">
                        <div>
                            <h2 class="text-sm font-black uppercase tracking-wider text-cyan-300">Kiosk Health Heartbeat</h2>
                            <span class="text-[11px] text-blue-200/70">Sinyal rutin setiap 20 detik (batas online 60 detik)</span>
                        </div>
                        <span id="hb-status-badge" class="px-3 py-1 rounded-full text-xs font-bold border inline-flex items-center gap-1.5 {{ ($heartbeat['is_online'] ?? false) ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-rose-500/20 text-rose-300 border-rose-500/40' }}">
                            <span id="hb-status-dot" class="w-2 h-2 rounded-full {{ ($heartbeat['is_online'] ?? false) ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400' }}"></span>
                            <span id="hb-status-label">{{ $heartbeat['status_label'] ?? 'Offline' }}</span>
                        </span>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between bg-blue-950/60 px-3.5 py-2.5 rounded-xl border border-blue-500/20">
                            <span class="text-blue-200/70">Terakhir Terlihat</span>
                            <span id="hb-last-seen" class="font-mono text-white font-semibold">{{ $heartbeat['last_seen_text'] ?? 'Belum pernah terhubung' }}</span>
                        </div>
                        <div class="flex justify-between bg-blue-950/60 px-3.5 py-2.5 rounded-xl border border-blue-500/20">
                            <span class="text-blue-200/70">Antrean Log Offline Klien</span>
                            <span id="hb-pending-logs" class="font-mono text-cyan-300 font-bold">{{ $heartbeat['pending_offline_logs'] ?? 0 }} log</span>
                        </div>
                        <div class="flex justify-between bg-blue-950/60 px-3.5 py-2.5 rounded-xl border border-blue-500/20">
                            <span class="text-blue-200/70">Mode Gerbang Aktif</span>
                            <span id="hb-gate-mode" class="font-mono font-bold uppercase text-amber-300">{{ strtoupper(str_replace('_', ' ', $setting->gate_mode ?? 'normal')) }}</span>
                        </div>
                    </div>

                    <form action="{{ route('admin.settings.remote-refresh') }}" method="POST" class="pt-1">
                        @csrf
                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-white font-bold text-xs uppercase tracking-wider shadow-lg transition cursor-pointer flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            Remote Refresh Layar TV Kiosk (1x)
                        </button>
                    </form>
                </div>

                <!-- Pengaturan Parameter Utama, Mode Gerbang, & Pengumuman Darurat -->
                <div class="lg:col-span-7 bg-[#0B1E3F]/60 border border-blue-500/30 rounded-2xl p-5 shadow-xl">
                    <form action="{{ route('admin.settings.update') }}" method="POST" id="kiosk-settings-form" class="space-y-5">
                        @csrf
                        @method('PUT')

                        <div class="border-b border-blue-800/50 pb-3">
                            <h2 class="text-sm font-black uppercase tracking-wider text-cyan-300">Parameter Operasional & Running Text</h2>
                            <span class="text-[11px] text-blue-200/70">Semua perubahan otomatis tersinkron ke Kiosk saat polling berikutnya</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-[11px] font-bold text-cyan-300 uppercase tracking-wider mb-1.5">Kapasitas Maks Tangki</label>
                                <input type="number" name="max_tank_capacity" min="10" max="10000" value="{{ old('max_tank_capacity', $setting->max_tank_capacity ?? 400) }}" required class="w-full bg-blue-950/80 border border-blue-500/30 rounded-xl px-3.5 py-2.5 text-xs text-white font-mono focus:outline-none focus:border-cyan-400">
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-cyan-300 uppercase tracking-wider mb-1.5">Durasi Cooldown (Detik)</label>
                                <input type="number" name="cooldown_seconds" min="0" max="3600" value="{{ old('cooldown_seconds', $setting->cooldown_seconds ?? 30) }}" required class="w-full bg-blue-950/80 border border-blue-500/30 rounded-xl px-3.5 py-2.5 text-xs text-white font-mono focus:outline-none focus:border-cyan-400">
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-cyan-300 uppercase tracking-wider mb-1.5">Mode Gerbang</label>
                                <select name="gate_mode" class="w-full bg-blue-950/80 border border-blue-500/30 rounded-xl px-3.5 py-2.5 text-xs text-white font-semibold focus:outline-none focus:border-cyan-400">
                                    <option value="normal" {{ ($setting->gate_mode ?? 'normal') === 'normal' ? 'selected' : '' }}>Normal (Validasi + Cooldown)</option>
                                    <option value="event_free" {{ ($setting->gate_mode ?? 'normal') === 'event_free' ? 'selected' : '' }}>Event Bebas Masuk</option>
                                    <option value="locked" {{ ($setting->gate_mode ?? 'normal') === 'locked' ? 'selected' : '' }}>Terkunci oleh Admin</option>
                                </select>
                            </div>
                        </div>

                        <!-- Kelola Super Loop Ticker Dinamis -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-cyan-300">Daftar Pengumuman Running Text (Super Loop Ticker)</h3>
                                    <p class="text-[11px] text-blue-200/70">Tambah, edit, aktif/nonaktifkan, atau hapus teks berjalan di Kiosk tanpa edit kode.</p>
                                </div>
                                <button type="button" id="btn-add-ticker" class="px-3 py-1.5 rounded-lg bg-cyan-500/20 hover:bg-cyan-500/30 text-cyan-300 border border-cyan-500/40 text-xs font-bold cursor-pointer">
                                    + Tambah Baris
                                </button>
                            </div>

                            <div id="ticker-items-container" class="space-y-2.5">
                                @php
                                    $tickerRows = is_array($setting->ticker_messages) && !empty($setting->ticker_messages)
                                        ? $setting->ticker_messages
                                        : \App\Models\KioskSetting::defaultTickerMessages();
                                @endphp
                                @foreach($tickerRows as $idx => $item)
                                    <div class="ticker-row flex flex-col sm:flex-row items-stretch sm:items-center gap-2 bg-blue-950/50 border border-blue-500/25 rounded-xl p-2.5">
                                        <input type="text" name="ticker_texts[{{ $idx }}]" value="{{ is_array($item) ? ($item['text'] ?? '') : $item }}" placeholder="Isi pengumuman running text..." class="flex-1 bg-slate-950/60 border border-blue-500/30 rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:border-cyan-400">
                                        <div class="flex items-center justify-between sm:justify-end gap-2">
                                            <label class="inline-flex items-center gap-1.5 text-xs text-cyan-200 cursor-pointer px-2">
                                                <input type="hidden" name="ticker_actives[{{ $idx }}]" value="0">
                                                <input type="checkbox" name="ticker_actives[{{ $idx }}]" value="1" {{ (is_array($item) ? ($item['active'] ?? true) : true) ? 'checked' : '' }} class="w-4 h-4 rounded">
                                                <span>Aktif</span>
                                            </label>
                                            <button type="button" onclick="removeTickerRow(this)" class="px-2.5 py-1.5 rounded-lg bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 text-xs font-bold cursor-pointer">Hapus</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="pt-2 flex justify-end">
                            <button type="submit" class="px-6 py-3 rounded-xl bg-gradient-to-r from-emerald-500 to-cyan-600 hover:from-emerald-400 hover:to-cyan-500 text-white font-extrabold text-xs uppercase tracking-wider shadow-lg cursor-pointer">
                                Simpan Seluruh Pengaturan Kiosk
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
    let tickerIdx = {{ count($tickerRows ?? []) }};

    const btnAddTicker = document.getElementById('btn-add-ticker');
    const tickerContainer = document.getElementById('ticker-items-container');

    if (btnAddTicker && tickerContainer) {
        btnAddTicker.addEventListener('click', () => {
            const idx = tickerIdx++;
            const row = document.createElement('div');
            row.className = 'ticker-row flex flex-col sm:flex-row items-stretch sm:items-center gap-2 bg-blue-950/50 border border-blue-500/25 rounded-xl p-2.5';
            row.innerHTML = `
                <input type="text" name="ticker_texts[${idx}]" value="" placeholder="Isi pengumuman running text..." class="flex-1 bg-slate-950/60 border border-blue-500/30 rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:border-cyan-400">
                <div class="flex items-center justify-between sm:justify-end gap-2">
                    <label class="inline-flex items-center gap-1.5 text-xs text-cyan-200 cursor-pointer px-2">
                        <input type="hidden" name="ticker_actives[${idx}]" value="0">
                        <input type="checkbox" name="ticker_actives[${idx}]" value="1" checked class="w-4 h-4 rounded">
                        <span>Aktif</span>
                    </label>
                    <button type="button" onclick="removeTickerRow(this)" class="px-2.5 py-1.5 rounded-lg bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 text-xs font-bold cursor-pointer">Hapus</button>
                </div>
            `;
            tickerContainer.appendChild(row);
        });
    }

    function removeTickerRow(btn) {
        const rows = document.querySelectorAll('.ticker-row');
        if (rows.length <= 1) {
            const input = btn.closest('.ticker-row')?.querySelector('input[type="text"]');
            if (input) input.value = '';
            return;
        }
        btn.closest('.ticker-row')?.remove();
    }

    function refreshHeartbeatStatus() {
        fetch('{{ route('admin.settings.heartbeat-status') }}', { headers: { 'Accept': 'application/json' } })
            .then(r => r.ok ? r.json() : null)
            .then(data => {
                if (!data || !data.heartbeat) return;
                const hb = data.heartbeat;
                const badge = document.getElementById('hb-status-badge');
                const dot = document.getElementById('hb-status-dot');
                const label = document.getElementById('hb-status-label');
                const lastSeen = document.getElementById('hb-last-seen');
                const pending = document.getElementById('hb-pending-logs');
                const gateMode = document.getElementById('hb-gate-mode');
                const sidebarInd = document.getElementById('sidebar-heartbeat-indicator');

                if (hb.is_online) {
                    if (badge) badge.className = 'px-3 py-1 rounded-full text-xs font-bold border inline-flex items-center gap-1.5 bg-emerald-500/20 text-emerald-300 border-emerald-500/40';
                    if (dot) dot.className = 'w-2 h-2 rounded-full bg-emerald-400 animate-pulse';
                    if (label) label.innerText = 'Online';
                    if (sidebarInd) sidebarInd.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span><span>TV Kiosk Online</span>';
                } else {
                    if (badge) badge.className = 'px-3 py-1 rounded-full text-xs font-bold border inline-flex items-center gap-1.5 bg-rose-500/20 text-rose-300 border-rose-500/40';
                    if (dot) dot.className = 'w-2 h-2 rounded-full bg-rose-400';
                    if (label) label.innerText = 'Offline';
                    if (sidebarInd) sidebarInd.innerHTML = '<span class="w-2 h-2 rounded-full bg-rose-400"></span><span>TV Kiosk Offline</span>';
                }

                if (lastSeen) lastSeen.innerText = hb.last_seen_text || '-';
                if (pending) pending.innerText = `${hb.pending_offline_logs || 0} log`;
                if (gateMode && data.settings) {
                    gateMode.innerText = String(data.settings.gate_mode || 'normal').replace('_', ' ').toUpperCase();
                }
            })
            .catch(() => {});
    }

    function applyEmergencyPreset(text) {
        const input = document.getElementById('quick-emergency-message');
        if (input) {
            input.value = text;
            input.focus();
        }
    }

    function updateEmergencyStatusUI(settings) {
        if (!settings) return;
        const active = !!settings.emergency_active;
        const badge = document.getElementById('emergency-live-badge');
        const dot = document.getElementById('emergency-live-dot');
        const label = document.getElementById('emergency-live-label');
        const btnOff = document.getElementById('btn-emergency-off');

        if (badge) {
            badge.className = 'px-3 py-1.5 rounded-full text-[11px] font-black uppercase tracking-wider border inline-flex items-center gap-2 self-start sm:self-auto ' +
                (active ? 'bg-rose-500/30 text-rose-200 border-rose-400 animate-pulse' : 'bg-slate-800/70 text-slate-300 border-slate-600/50');
        }
        if (dot) {
            dot.className = 'w-2 h-2 rounded-full ' + (active ? 'bg-rose-400' : 'bg-slate-400');
        }
        if (label) {
            label.innerText = active ? 'Sedang Tayang di Kiosk' : 'Tidak Aktif';
        }
        if (btnOff) {
            btnOff.classList.toggle('opacity-60', !active);
        }
    }

    async function submitQuickEmergency(active) {
        const msgInput = document.getElementById('quick-emergency-message');
        const feedback = document.getElementById('quick-emergency-feedback');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const message = (msgInput?.value || '').trim();

        try {
            const res = await fetch('{{ route('admin.settings.quick-remote') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    emergency_active: active ? 1 : 0,
                    emergency_message: message
                })
            });

            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal memperbarui pengumuman darurat.');
            }

            if (msgInput && data.settings?.emergency_message) {
                msgInput.value = data.settings.emergency_message;
            }
            updateEmergencyStatusUI(data.settings);

            if (typeof BroadcastChannel !== 'undefined') {
                try {
                    const ch = new BroadcastChannel('polibatam-kiosk-remote');
                    ch.postMessage({ settings: data.settings });
                    ch.close();
                } catch (e) {}
            }

            if (feedback) {
                feedback.classList.remove('hidden');
                if (active) {
                    feedback.className = 'text-xs font-semibold px-3.5 py-2 rounded-xl border bg-rose-500/20 border-rose-400/50 text-rose-200';
                    feedback.innerText = 'Pengumuman darurat AKTIF! Layar TV Kiosk otomatis menampilkan overlay darurat (langsung / maksimal 3 detik).';
                } else {
                    feedback.className = 'text-xs font-semibold px-3.5 py-2 rounded-xl border bg-emerald-500/20 border-emerald-400/50 text-emerald-200';
                    feedback.innerText = 'Pengumuman darurat DIMATIKAN. Layar TV Kiosk kembali ke tampilan normal.';
                }
            }
        } catch (err) {
            if (feedback) {
                feedback.classList.remove('hidden');
                feedback.className = 'text-xs font-semibold px-3.5 py-2 rounded-xl border bg-amber-500/20 border-amber-400/50 text-amber-200';
                feedback.innerText = err.message || 'Terjadi kesalahan saat menghubungi server.';
            }
        }
    }

    setInterval(refreshHeartbeatStatus, 10000);
</script>
@endsection
