@extends('layouts.main')

@section('title', 'Dashboard Admin Digital Signage')

@section('content')
<style>
    .custom-table-scrollbar {
        scrollbar-width: thin;
        scrollbar-color: rgba(6, 182, 212, 0.8) rgba(9, 23, 49, 0.95);
    }
    .custom-table-scrollbar::-webkit-scrollbar {
        width: 10px;
        height: 10px;
    }
    .custom-table-scrollbar::-webkit-scrollbar-track {
        background: rgba(9, 23, 49, 0.95);
        border-radius: 8px;
        border-left: 1px solid rgba(6, 182, 212, 0.2);
    }
    .custom-table-scrollbar::-webkit-scrollbar-thumb {
        background: linear-gradient(180deg, #06b6d4, #2563eb);
        border-radius: 8px;
        border: 1px solid rgba(6, 182, 212, 0.5);
        cursor: grab;
    }
    .custom-table-scrollbar::-webkit-scrollbar-thumb:hover {
        background: linear-gradient(180deg, #22d3ee, #3b82f6);
    }
    .custom-table-scrollbar::-webkit-scrollbar-thumb:active {
        background: #38bdf8;
        cursor: grabbing;
    }
    .custom-table-scrollbar::-webkit-scrollbar-button:single-button:vertical:decrement {
        height: 14px;
        width: 10px;
        background-color: rgba(11, 30, 63, 0.95);
        background-position: center 3px;
        background-repeat: no-repeat;
        background-size: 8px;
        background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2306b6d4' viewBox='0 0 16 16'><path d='M8 4l6 8H2z'/></svg>");
        border-radius: 4px 4px 0 0;
        cursor: pointer;
    }
    .custom-table-scrollbar::-webkit-scrollbar-button:single-button:vertical:decrement:hover {
        background-color: rgba(6, 182, 212, 0.3);
    }
    .custom-table-scrollbar::-webkit-scrollbar-button:single-button:vertical:increment {
        height: 14px;
        width: 10px;
        background-color: rgba(11, 30, 63, 0.95);
        background-position: center 3px;
        background-repeat: no-repeat;
        background-size: 8px;
        background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2306b6d4' viewBox='0 0 16 16'><path d='M8 12L2 4h12z'/></svg>");
        border-radius: 0 0 4px 4px;
        cursor: pointer;
    }
    .custom-table-scrollbar::-webkit-scrollbar-button:single-button:vertical:increment:hover {
        background-color: rgba(6, 182, 212, 0.3);
    }

    /* Database Cylinder Styles & Animations */
    .db-cylinder-container {
        perspective: 900px;
    }
    .db-cylinder-body {
        position: relative;
        background: linear-gradient(180deg, rgba(6, 182, 212, 0.08) 0%, rgba(11, 30, 63, 0.6) 100%);
        border-left: 2px solid rgba(6, 182, 212, 0.5);
        border-right: 2px solid rgba(6, 182, 212, 0.5);
        border-bottom: 2px solid rgba(6, 182, 212, 0.5);
        border-radius: 0 0 36px 36px;
        box-shadow: inset 0 0 25px rgba(6, 182, 212, 0.15), 0 10px 30px rgba(0, 0, 0, 0.5);
        overflow: hidden;
    }
    .db-cylinder-cap {
        position: absolute;
        top: -14px;
        left: 0;
        right: 0;
        height: 28px;
        border-radius: 50%;
        background: radial-gradient(ellipse at center, rgba(34, 211, 238, 0.35) 0%, rgba(6, 182, 212, 0.15) 60%, rgba(11, 30, 63, 0.95) 100%);
        border: 2px solid rgba(6, 182, 212, 0.7);
        box-shadow: 0 2px 12px rgba(6, 182, 212, 0.35), inset 0 0 8px rgba(34, 211, 238, 0.5);
        z-index: 10;
    }
    .db-cylinder-rib {
        position: absolute;
        left: 0;
        right: 0;
        height: 18px;
        border-radius: 50%;
        border-bottom: 2px solid rgba(6, 182, 212, 0.3);
        pointer-events: none;
        z-index: 8;
    }
    .db-cylinder-rib-1 { top: 32%; }
    .db-cylinder-rib-2 { top: 64%; }

    /* Animated Wave */
    .db-wave-wrapper {
        position: absolute;
        top: -8px;
        left: 0;
        width: 200%;
        height: 12px;
        overflow: hidden;
        animation: waveHorizontal 6s linear infinite;
        z-index: 6;
        pointer-events: none;
    }
    @keyframes waveHorizontal {
        0% { transform: translateX(0); }
        100% { transform: translateX(-50%); }
    }

    /* Floating Bubbles */
    .db-bubble {
        position: absolute;
        bottom: 0;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.7) 0%, rgba(255, 255, 255, 0) 70%);
        border-radius: 50%;
        pointer-events: none;
        animation: bubbleRise 3.5s infinite ease-in;
    }
    @keyframes bubbleRise {
        0% { transform: translateY(0) scale(0.4); opacity: 0; }
        20% { opacity: 0.7; }
        80% { opacity: 0.6; }
        100% { transform: translateY(-240px) scale(1.1); opacity: 0; }
    }

    /* Full Capacity Aura */
    .tank-full-aura {
        animation: pulseFullAura 2s infinite ease-in-out;
    }
    @keyframes pulseFullAura {
        0%, 100% {
            box-shadow: 0 0 25px rgba(6, 182, 212, 0.4), inset 0 0 15px rgba(6, 182, 212, 0.2);
            border-color: rgba(6, 182, 212, 0.8);
        }
        50% {
            box-shadow: 0 0 50px rgba(16, 185, 129, 0.7), 0 0 80px rgba(6, 182, 212, 0.5), inset 0 0 30px rgba(16, 185, 129, 0.4);
            border-color: rgba(52, 211, 153, 1);
        }
    }

    /* Terminal Styling */
    .terminal-scanlines {
        background-image: repeating-linear-gradient(
            0deg,
            rgba(0, 0, 0, 0.3) 0px,
            rgba(0, 0, 0, 0.3) 1px,
            transparent 1px,
            transparent 2px
        );
    }

    /* Traffic Date Picker Styling */
    #traffic-date-picker {
        color-scheme: dark;
    }
    #traffic-date-picker::-webkit-calendar-picker-indicator {
        cursor: pointer;
        filter: invert(0.8) sepia(100%) saturate(300%) hue-rotate(150deg);
        opacity: 0.85;
        transition: opacity 0.2s, transform 0.2s;
    }
    #traffic-date-picker:hover::-webkit-calendar-picker-indicator {
        opacity: 1;
        transform: scale(1.1);
    }
</style>
<div class="min-h-screen bg-[#071124] text-white flex flex-col font-sans select-none">

    <!-- Top Navigation Bar -->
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

            <!-- Tombol Logout -->
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/40 px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    Logout
                </button>
            </form>
        </div>
    </header>

    <!-- Content Layout -->
    <div class="flex flex-1 overflow-hidden">

        <!-- Sidebar Navigation -->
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
                <div class="flex items-center gap-2 text-emerald-400 font-semibold">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span> Live Display Active
                </div>
            </div>
        </aside>

        <!-- Main Workspace -->
        <main id="analytics-main-workspace" class="flex-1 p-4 sm:p-8 overflow-y-auto space-y-6">
    <!-- Header Filter -->
    <div class="flex flex-col xl:flex-row xl:items-center justify-between bg-blue-950/40 p-5 rounded-2xl border border-blue-500/20 backdrop-blur-md shadow-xl gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Analitik Pengunjung</h1>
            <p class="text-sm text-blue-200/70 mt-1">Data statistik kunjungan valid (mengecualikan penolakan cooldown) &amp; keamanan gerbang.</p>
        </div>
        <form method="GET" action="{{ route('admin.analytics') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-semibold text-blue-300 uppercase tracking-widest mb-1">Program Studi</label>
                <select name="prodi" class="bg-blue-900/50 border border-blue-500/30 text-white text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-52 p-2.5">
                    <option value="all" {{ ($selectedProdi ?? 'all') === 'all' ? 'selected' : '' }}>Semua Prodi</option>
                    @foreach($prodiList ?? [] as $prodiOpt)
                        <option value="{{ $prodiOpt }}" {{ ($selectedProdi ?? 'all') === $prodiOpt ? 'selected' : '' }}>{{ $prodiOpt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-blue-300 uppercase tracking-widest mb-1">Bulan</label>
                <select name="month" class="bg-blue-900/50 border border-blue-500/30 text-white text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-32 p-2.5">
                    @for($m=1; $m<=12; $m++)
                        <option value="{{ sprintf('%02d', $m) }}" {{ $selectedMonth == sprintf('%02d', $m) ? 'selected' : '' }}>
                            {{ date('F', mktime(0, 0, 0, $m, 1)) }}
                        </option>
                    @endfor
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-blue-300 uppercase tracking-widest mb-1">Tahun</label>
                <select name="year" class="bg-blue-900/50 border border-blue-500/30 text-white text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-28 p-2.5">
                    @for($y=date('Y')-2; $y<=date('Y'); $y++)
                        <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <button type="submit" class="bg-gradient-to-r from-cyan-500 to-blue-600 text-white font-bold px-5 py-2.5 rounded-lg shadow-lg hover:from-cyan-400 hover:to-blue-500 transition-all border border-cyan-400/50 cursor-pointer">
                Terapkan
            </button>
        </form>
    </div>

    <!-- Asisten Tanya-Jawab Data Kunjungan (Natural Language Query Bahasa Indonesia) -->
    <div id="nlq-assistant-panel" class="bg-gradient-to-br from-[#0B1E3F]/90 via-indigo-950/50 to-slate-900/70 border border-cyan-500/35 rounded-2xl p-5 backdrop-blur-md shadow-xl space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-blue-500/20 pb-3">
            <div>
                <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-cyan-300 flex items-center gap-2">
                    <span>💬</span> Asisten Tanya-Jawab Data Kunjungan (NLQ Bahasa Indonesia)
                </h2>
                <p class="text-xs text-blue-200/75 mt-0.5">Tanyakan data kunjungan, prodi, domisili, cooldown, atau jam ramai secara instan tanpa perlu mengklik banyak filter.</p>
            </div>
            <span class="text-[10px] font-mono px-2.5 py-1 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 self-start sm:self-auto">
                Parser PHP Native &bull; Bebas SQL Injection
            </span>
        </div>

        <form id="nlq-ask-form" class="flex flex-col sm:flex-row gap-2.5">
            <input type="text" id="nlq-question-input" required maxlength="300" placeholder="Contoh: Berapa pengunjung perempuan dari Batam Kota bulan ini?" class="flex-1 bg-slate-950/75 border border-cyan-500/35 rounded-xl px-4 py-2.5 text-xs sm:text-sm text-white placeholder-blue-300/40 focus:outline-none focus:border-cyan-400">
            <button type="submit" id="nlq-submit-btn" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-white font-black text-xs uppercase tracking-wider shadow-lg cursor-pointer flex-shrink-0">
                Tanya Data
            </button>
        </form>

        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[10px] font-bold uppercase tracking-wider text-cyan-300/80">Contoh Cepat:</span>
            @foreach($nlqExamples ?? [] as $exampleQuestion)
                <button type="button" data-question="{{ $exampleQuestion }}" onclick="askNlqPreset(this.dataset.question)" class="px-2.5 py-1 rounded-lg bg-blue-950/70 hover:bg-cyan-500/20 border border-blue-500/30 hover:border-cyan-400/50 text-[11px] text-cyan-100 transition cursor-pointer">
                    {{ $exampleQuestion }}
                </button>
            @endforeach
        </div>

        <div id="nlq-result-card" class="hidden bg-slate-950/70 border border-cyan-500/40 rounded-2xl p-4 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 id="nlq-res-headline" class="text-sm font-black text-white"></h3>
                    <p id="nlq-res-summary" class="text-xs text-blue-100/85 mt-1"></p>
                    <div id="nlq-res-filters" class="flex flex-wrap gap-1.5 mt-2"></div>
                </div>
                <div class="bg-cyan-500/15 border border-cyan-400/40 rounded-xl px-4 py-2.5 text-center flex-shrink-0 min-w-[140px]">
                    <div id="nlq-res-value" class="text-2xl font-black text-cyan-300 font-mono leading-tight"></div>
                    <div id="nlq-res-unit" class="text-[10px] font-bold text-cyan-100/80 uppercase tracking-wider mt-0.5"></div>
                </div>
            </div>
            <div id="nlq-res-table-wrap" class="hidden overflow-x-auto border-t border-blue-800/40 pt-3">
                <table class="w-full text-xs text-left text-blue-100">
                    <thead id="nlq-res-thead" class="text-[10px] uppercase text-cyan-300 bg-blue-950/60"></thead>
                    <tbody id="nlq-res-tbody" class="divide-y divide-blue-900/40"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- KPI Ringkasan Kunjungan Valid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-blue-950/40 border border-blue-500/20 p-4 rounded-2xl shadow-lg">
            <span class="text-xs text-cyan-300 font-bold uppercase tracking-wider block">Total Kunjungan Valid</span>
            <span class="text-2xl font-black text-white font-mono mt-1 block">{{ $kpiTotal }}</span>
        </div>
        <div class="bg-blue-950/40 border border-blue-500/20 p-4 rounded-2xl shadow-lg">
            <span class="text-xs text-blue-300 font-bold uppercase tracking-wider block">Rata-rata / Hari Aktif</span>
            <span class="text-2xl font-black text-cyan-300 font-mono mt-1 block">{{ $kpiAvg }}</span>
        </div>
        <div class="bg-blue-950/40 border border-blue-500/20 p-4 rounded-2xl shadow-lg">
            <span class="text-xs text-emerald-300 font-bold uppercase tracking-wider block">Jam Puncak</span>
            <span class="text-2xl font-black text-emerald-400 font-mono mt-1 block">{{ $kpiPeakTime }}</span>
        </div>
        <div class="bg-blue-950/40 border border-blue-500/20 p-4 rounded-2xl shadow-lg">
            <span class="text-xs text-indigo-300 font-bold uppercase tracking-wider block">Wilayah Dominan</span>
            <span class="text-lg font-black text-white mt-1 block truncate">{{ $kpiDominant }}</span>
        </div>
    </div>

    <!-- Charts Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        
        <!-- Daily Trend -->
        <div class="bg-slate-800/40 border border-slate-700/50 rounded-xl overflow-hidden shadow-lg backdrop-blur-sm">
            <div class="px-5 py-4 border-b border-slate-700/70 bg-slate-900/30">
                <h3 class="text-lg font-bold text-white tracking-wide">
                    Grafik Kunjungan Harian
                </h3>
                <p class="text-xs text-slate-400 mt-1">
                    Fluktuasi jumlah kedatangan pemustaka per tanggal dalam bulan ini.
                </p>
            </div>
            <div class="p-5">
                <div class="relative h-64 w-full">
                    <canvas id="dailyChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Gender Ratio -->
        <div class="bg-slate-800/40 border border-slate-700/50 rounded-xl overflow-hidden shadow-lg backdrop-blur-sm">
            <div class="px-5 py-4 border-b border-slate-700/70 bg-slate-900/30">
                <h3 class="text-lg font-bold text-white tracking-wide">
                    Rasio Gender
                </h3>
                <p class="text-xs text-slate-400 mt-1">
                    Perbandingan rasio pemustaka laki-laki dan perempuan.
                </p>
            </div>
            <div class="p-5">
                <div class="relative h-64 w-full flex justify-center">
                    <canvas id="genderChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Age Distribution -->
        <div class="bg-slate-800/40 border border-slate-700/50 rounded-xl overflow-hidden shadow-lg backdrop-blur-sm">
            <div class="px-5 py-4 border-b border-slate-700/70 bg-slate-900/30">
                <h3 class="text-lg font-bold text-white tracking-wide">
                    Range Usia
                </h3>
                <p class="text-xs text-slate-400 mt-1">
                    Segmentasi pengunjung perpustakaan berdasarkan rentang umur.
                </p>
            </div>
            <div class="p-5">
                <div class="relative h-64 w-full">
                    <canvas id="ageChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Region Mapping -->
        <div class="bg-slate-800/40 border border-slate-700/50 rounded-xl overflow-hidden shadow-lg backdrop-blur-sm">
            <div class="px-5 py-4 border-b border-slate-700/70 bg-slate-900/30">
                <h3 class="text-lg font-bold text-white tracking-wide">
                    Pemetaan Wilayah
                </h3>
                <p class="text-xs text-slate-400 mt-1">
                    Pemetaan area tempat tinggal pemustaka yang paling sering berkunjung.
                </p>
            </div>
            <div class="p-5">
                <div class="relative h-64 w-full">
                    <canvas id="regionChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Prodi Chart & Leaderboard -->
        @php
            $prodiCollection = collect($prodiData ?? []);
            $prodiTotalVisits = (int) $prodiCollection->sum();
            $prodiMaxVisits = max(1, (int) ($prodiCollection->max() ?? 1));
            $prodiTopName = $prodiCollection->keys()->first();
            $prodiTopCount = (int) ($prodiCollection->first() ?? 0);
            $prodiTopShare = $prodiTotalVisits > 0 ? round(($prodiTopCount / $prodiTotalVisits) * 100, 1) : 0;
            $prodiCanvasHeight = max(250, min(440, $prodiCollection->count() * 42 + 48));
            $prodiPalettes = [
                ['bar' => 'linear-gradient(90deg, #f59e0b 0%, #fbbf24 45%, #22d3ee 100%)', 'badge' => 'bg-amber-400/20 text-amber-300 border-amber-400/40', 'text' => 'text-amber-300'],
                ['bar' => 'linear-gradient(90deg, #06b6d4 0%, #34d399 100%)', 'badge' => 'bg-cyan-400/20 text-cyan-300 border-cyan-400/40', 'text' => 'text-cyan-300'],
                ['bar' => 'linear-gradient(90deg, #6366f1 0%, #38bdf8 100%)', 'badge' => 'bg-indigo-400/20 text-indigo-300 border-indigo-400/40', 'text' => 'text-indigo-300'],
                ['bar' => 'linear-gradient(90deg, #8b5cf6 0%, #ec4899 100%)', 'badge' => 'bg-violet-400/20 text-violet-300 border-violet-400/40', 'text' => 'text-violet-300'],
                ['bar' => 'linear-gradient(90deg, #10b981 0%, #2dd4bf 100%)', 'badge' => 'bg-emerald-400/20 text-emerald-300 border-emerald-400/40', 'text' => 'text-emerald-300'],
                ['bar' => 'linear-gradient(90deg, #3b82f6 0%, #60a5fa 100%)', 'badge' => 'bg-blue-400/20 text-blue-300 border-blue-400/40', 'text' => 'text-blue-300'],
            ];
        @endphp
        <div class="bg-slate-800/40 border border-slate-700/50 rounded-xl overflow-hidden shadow-lg backdrop-blur-sm lg:col-span-2">
            <div class="px-5 py-4 border-b border-slate-700/70 bg-slate-900/35 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-lg font-bold text-white tracking-wide flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-gradient-to-r from-amber-400 to-cyan-400 shadow-[0_0_10px_rgba(34,211,238,0.6)]"></span>
                        Statistik Kunjungan per Program Studi (Prodi)
                    </h3>
                    <p class="text-xs text-slate-400 mt-1">
                        Distribusi kunjungan valid &amp; peringkat keaktifan prodi berdasarkan pemetaan NIM Polibatam dan profil anggota.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-mono px-2.5 py-1 rounded-full bg-slate-800/80 text-slate-300 border border-slate-600/60 tabular-nums">
                        Total {{ number_format($prodiTotalVisits) }} Tap
                    </span>
                    <span class="text-xs font-mono px-2.5 py-1 rounded-full bg-cyan-500/20 text-cyan-300 border border-cyan-500/40 tabular-nums">
                        {{ count($prodiData ?? []) }} Prodi Terdata
                    </span>
                </div>
            </div>

            <div class="p-5 grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                <!-- Grafik Batang Gradien -->
                <div class="lg:col-span-7 bg-slate-900/45 border border-slate-700/50 rounded-xl p-4 flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-300">Perbandingan Volume Kunjungan</span>
                        <span class="text-[11px] font-mono text-cyan-300/80">Skala Horizontal</span>
                    </div>
                    <div class="relative w-full" style="height: {{ $prodiCanvasHeight }}px;">
                        <canvas id="prodiChart"></canvas>
                    </div>
                </div>

                <!-- Podium & Breakdown Proporsi -->
                <div class="lg:col-span-5 bg-slate-900/45 border border-slate-700/50 rounded-xl p-4 flex flex-col justify-between">
                    @if($prodiCollection->isNotEmpty())
                        <div>
                            <!-- Spotlight #1 -->
                            <div class="rounded-xl p-3.5 mb-3.5 bg-gradient-to-br from-amber-500/15 via-cyan-500/10 to-slate-900/90 border border-amber-400/35 shadow-[0_0_20px_rgba(245,158,11,0.12)]">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <span class="text-[10px] font-black uppercase tracking-widest px-2 py-0.5 rounded-full bg-amber-400/20 text-amber-300 border border-amber-400/40">
                                        #1 Prodi Paling Aktif
                                    </span>
                                    <span class="text-xs font-mono font-bold text-cyan-300 tabular-nums">{{ $prodiTopShare }}% porsi</span>
                                </div>
                                <div class="flex items-baseline justify-between gap-3">
                                    <p class="text-sm font-extrabold text-white leading-snug">{{ $prodiTopName }}</p>
                                    <div class="text-right flex-shrink-0 font-mono">
                                        <span class="text-xl font-black text-amber-300 tabular-nums">{{ number_format($prodiTopCount) }}</span>
                                        <span class="text-[10px] text-slate-400 block -mt-1">kunjungan</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Daftar Peringkat & Progress Bar -->
                            <div class="space-y-2.5 max-h-64 overflow-y-auto pr-1">
                                @foreach($prodiCollection as $pName => $pCount)
                                    @php
                                        $pIndex = $loop->index;
                                        $pal = $prodiPalettes[$pIndex % count($prodiPalettes)];
                                        $pPct = $prodiTotalVisits > 0 ? round(((int) $pCount / $prodiTotalVisits) * 100, 1) : 0;
                                        $pBarW = max(8, round(((int) $pCount / $prodiMaxVisits) * 100));
                                    @endphp
                                    <div class="rounded-lg bg-slate-800/50 border border-slate-700/50 px-3 py-2">
                                        <div class="flex items-center justify-between gap-2 mb-1.5">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-5 h-5 rounded-md border flex items-center justify-center text-[10px] font-black font-mono flex-shrink-0 {{ $pal['badge'] }}">
                                                    {{ $pIndex + 1 }}
                                                </span>
                                                <span class="text-xs font-semibold text-slate-100 truncate" title="{{ $pName }}">{{ $pName }}</span>
                                            </div>
                                            <div class="flex items-center gap-2 flex-shrink-0 font-mono text-xs tabular-nums">
                                                <span class="text-[11px] text-slate-400">{{ $pPct }}%</span>
                                                <span class="font-bold {{ $pal['text'] }}">{{ number_format((int) $pCount) }}</span>
                                            </div>
                                        </div>
                                        <div class="w-full h-1.5 bg-slate-950/80 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full" style="width: {{ $pBarW }}%; background: {{ $pal['bar'] }};"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="flex-1 flex flex-col items-center justify-center text-center py-8 text-slate-400">
                            <p class="text-sm font-semibold text-slate-300">Belum ada data kunjungan Prodi</p>
                            <p class="text-xs text-slate-500 mt-1">Data akan muncul otomatis saat mahasiswa melakukan tap gerbang pada rentang filter ini.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        
    </div>

    <!-- Estimasi Okupansi Saat Ini (Dwell-Time Decay) & Peta Jam Ramai (Busy-Hour Heatmap 60 Hari) -->
    <div id="occupancy-heatmap-section" class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <!-- Dwell-Time Decay Card -->
        <div class="xl:col-span-4 bg-emerald-950/20 border border-emerald-500/30 rounded-2xl p-5 backdrop-blur-md shadow-xl flex flex-col justify-between space-y-4">
            <div class="border-b border-emerald-500/20 pb-3">
                <h3 class="text-sm font-bold text-emerald-300 uppercase tracking-widest flex items-center gap-2">
                    <span>📡</span> Estimasi Okupansi Saat Ini
                </h3>
                <p class="text-xs text-emerald-100/70 mt-1">
                    Model matematis <em>Piecewise Linear Dwell-Time Decay</em> (penuh 0–90 mnt, meluruh 91–180 mnt).
                </p>
            </div>

            <div class="bg-slate-900/65 border border-emerald-500/30 rounded-2xl p-5 text-center space-y-1">
                <span class="text-xs uppercase tracking-wider text-emerald-200/75 font-bold block">Sedang di Dalam Ruangan</span>
                <div class="text-4xl font-black text-white font-mono">~{{ $occupancy['estimated_count'] ?? 0 }} <span class="text-base font-bold text-emerald-300">Orang</span></div>
                <span class="inline-block px-3 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-200 border border-emerald-400/40 mt-1">
                    {{ $occupancy['status_label'] ?? 'Lengang' }} ({{ $occupancy['occupancy_pct'] ?? 0 }}% kapasitas)
                </span>
            </div>

            <div class="space-y-2 text-xs">
                <div class="flex justify-between bg-slate-900/50 px-3.5 py-2 rounded-xl border border-emerald-500/20">
                    <span class="text-blue-200/75">Tap Baru (&le; 90 menit)</span>
                    <span class="font-mono font-bold text-emerald-300">{{ $occupancy['active_recent_taps'] ?? 0 }} org</span>
                </div>
                <div class="flex justify-between bg-slate-900/50 px-3.5 py-2 rounded-xl border border-emerald-500/20">
                    <span class="text-blue-200/75">Tap Meluruh (91–179 menit)</span>
                    <span class="font-mono font-bold text-amber-300">{{ $occupancy['decaying_taps'] ?? 0 }} org</span>
                </div>
                <div class="flex justify-between bg-slate-900/50 px-3.5 py-2 rounded-xl border border-emerald-500/20">
                    <span class="text-blue-200/75">Perkiraan Puncak Hari Ini ({{ $heatmap['today_day_name'] ?? 'Hari Ini' }})</span>
                    <span class="font-mono font-bold text-cyan-300">{{ $heatmap['today_peak_hours'] ?? '-' }}</span>
                </div>
            </div>
        </div>

        <!-- Busy-Hour Heatmap Matrix (60 Hari Terakhir) -->
        <div class="xl:col-span-8 bg-blue-950/35 border border-cyan-500/30 rounded-2xl p-5 backdrop-blur-md shadow-xl space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-cyan-500/20 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-cyan-300 uppercase tracking-widest flex items-center gap-2">
                        <span>🔥</span> Peta Jam Ramai &amp; Sepi ({{ $heatmap['days_window'] ?? 60 }} Hari Terakhir)
                    </h3>
                    <p class="text-xs text-blue-200/70 mt-1">
                        Pola kepadatan kedatangan sah berdasarkan hari dan jam operasional (08.00–21.00 WIB).
                    </p>
                </div>
                <div class="text-right text-[11px] font-mono text-cyan-200">
                    @if(!empty($heatmap['peak_slot']))
                        <span class="px-2.5 py-1 rounded-full bg-rose-500/20 border border-rose-400/40 text-rose-200">
                            Puncak: {{ $heatmap['peak_slot']['day'] }} {{ $heatmap['peak_slot']['hour_label'] }} ({{ $heatmap['peak_slot']['total'] }})
                        </span>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-[10px] font-mono text-center border-collapse">
                    <thead>
                        <tr class="text-cyan-300/90 border-b border-blue-800/60">
                            <th class="py-2 px-2 text-left uppercase">Hari</th>
                            @foreach($heatmap['hours'] ?? [] as $hourLabel)
                                <th class="py-2 px-1">{{ substr($hourLabel, 0, 2) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-900/40">
                        @foreach($heatmap['rows'] ?? [] as $row)
                            <tr>
                                <td class="py-1.5 px-2 text-left font-bold text-white whitespace-nowrap">{{ $row['day_name'] }}</td>
                                @foreach($row['cells'] as $cell)
                                    @php
                                        $cellClass = match ($cell['level']) {
                                            4 => 'bg-rose-500/80 text-white border-rose-400',
                                            3 => 'bg-amber-500/70 text-white border-amber-400/60',
                                            2 => 'bg-cyan-500/55 text-white border-cyan-400/50',
                                            1 => 'bg-blue-600/40 text-cyan-100 border-blue-400/30',
                                            default => 'bg-slate-900/60 text-slate-500 border-slate-800',
                                        };
                                    @endphp
                                    <td class="p-0.5">
                                        <div title="{{ $row['day_name'] }} {{ $cell['hour_label'] }} WIB: {{ $cell['total'] }} kunjungan (rata-rata {{ $cell['avg'] }}/hari)"
                                             class="h-7 min-w-[24px] rounded border flex items-center justify-center font-bold {{ $cellClass }}">
                                            {{ $cell['total'] > 0 ? $cell['total'] : '·' }}
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-blue-200/75 pt-1">
                <span>Total sampel valid dianalisis: <strong class="text-white">{{ $heatmap['total_samples'] ?? 0 }} kunjungan</strong></span>
                <div class="flex items-center gap-1.5 text-[10px]">
                    <span>Sepi</span>
                    <span class="w-4 h-3 rounded bg-slate-900/60 border border-slate-700 inline-block"></span>
                    <span class="w-4 h-3 rounded bg-blue-600/40 inline-block"></span>
                    <span class="w-4 h-3 rounded bg-cyan-500/55 inline-block"></span>
                    <span class="w-4 h-3 rounded bg-amber-500/70 inline-block"></span>
                    <span class="w-4 h-3 rounded bg-rose-500/80 inline-block"></span>
                    <span>Sangat Ramai</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistik Keamanan & Cooldown Terpisah -->
    <div id="statistik-keamanan-cooldown" class="bg-amber-950/20 border border-amber-500/30 rounded-2xl p-5 backdrop-blur-md shadow-xl space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-amber-500/20 pb-3">
            <div>
                <h3 class="text-sm font-bold text-amber-300 uppercase tracking-widest flex items-center gap-2">
                    <span>🛡️</span> Statistik Keamanan &amp; Cooldown (Terpisah dari Kunjungan Valid)
                </h3>
                <p class="text-xs text-amber-100/70 mt-1">
                    Log penolakan Anti-Passback tidak dihitung ke grafik kunjungan agar statistik kedatangan tetap akurat.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-slate-900/60 border border-amber-500/30 rounded-xl p-4">
                <span class="text-xs text-amber-200/70 font-semibold block">Total Penolakan Cooldown</span>
                <span class="text-2xl font-black text-amber-400 font-mono mt-1 block">{{ $securityStats['total_cooldown'] ?? 0 }}</span>
            </div>
            <div class="bg-slate-900/60 border border-amber-500/30 rounded-xl p-4">
                <span class="text-xs text-amber-200/70 font-semibold block">Rasio Anomali Tap</span>
                <span class="text-2xl font-black text-rose-400 font-mono mt-1 block">{{ $securityStats['anomaly_ratio'] ?? 0 }}%</span>
                <span class="text-[10px] text-slate-400">dari {{ $securityStats['total_attempts'] ?? 0 }} total percobaan tap</span>
            </div>
            <div class="bg-slate-900/60 border border-amber-500/30 rounded-xl p-4">
                <span class="text-xs text-amber-200/70 font-semibold block">Kartu Unik Pemicu</span>
                <span class="text-2xl font-black text-white font-mono mt-1 block">{{ count($securityStats['top_triggers'] ?? []) }}</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left text-amber-50">
                <thead class="text-[11px] text-amber-300 uppercase bg-amber-950/50 border-b border-amber-500/30">
                    <tr>
                        <th class="px-4 py-2.5">No</th>
                        <th class="px-4 py-2.5">Kode Kartu / ID</th>
                        <th class="px-4 py-2.5">Nama Pemilik</th>
                        <th class="px-4 py-2.5">Prodi</th>
                        <th class="px-4 py-2.5 text-center">Jumlah Cooldown</th>
                        <th class="px-4 py-2.5">Kejadian Terakhir</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($securityStats['top_triggers'] ?? [] as $idx => $trig)
                        <tr class="border-b border-amber-500/10 hover:bg-amber-900/20">
                            <td class="px-4 py-2.5">{{ $idx + 1 }}</td>
                            <td class="px-4 py-2.5 font-mono text-amber-300 font-bold">{{ $trig['scanned_code'] }}</td>
                            <td class="px-4 py-2.5 font-semibold">{{ $trig['name'] }}</td>
                            <td class="px-4 py-2.5">{{ $trig['prodi'] }}</td>
                            <td class="px-4 py-2.5 text-center font-mono font-bold text-rose-300">{{ $trig['total'] }}x</td>
                            <td class="px-4 py-2.5 font-mono text-slate-300">{{ $trig['last_incident_at'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-4 text-center text-amber-200/60">Tidak ada insiden penolakan cooldown pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Data Table -->
    <div id="log-kunjungan-detail" class="bg-blue-950/40 p-5 rounded-2xl border border-blue-500/20 backdrop-blur-md shadow-xl overflow-hidden scroll-mt-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <h3 class="text-sm font-bold text-cyan-300 uppercase tracking-widest">📋 Log Kunjungan Detail (Valid)</h3>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.analytics.export', ['type' => 'excel', 'month' => $selectedMonth, 'year' => $selectedYear, 'prodi' => $selectedProdi ?? 'all']) }}" class="flex items-center gap-1.5 bg-emerald-600/90 hover:bg-emerald-500 text-white text-xs font-bold px-3.5 py-2 rounded-lg transition border border-emerald-400/50 shadow cursor-pointer">
                    <span>Export Excel</span>
                </a>
                <a href="{{ route('admin.analytics.export', ['type' => 'csv', 'month' => $selectedMonth, 'year' => $selectedYear, 'prodi' => $selectedProdi ?? 'all']) }}" class="flex items-center gap-1.5 bg-cyan-600/90 hover:bg-cyan-500 text-white text-xs font-bold px-3.5 py-2 rounded-lg transition border border-cyan-400/50 shadow cursor-pointer">
                    <span>Export CSV</span>
                </a>
                <a href="{{ route('admin.analytics.export', ['type' => 'pdf', 'month' => $selectedMonth, 'year' => $selectedYear, 'prodi' => $selectedProdi ?? 'all']) }}" class="flex items-center gap-1.5 bg-rose-600/90 hover:bg-rose-500 text-white text-xs font-bold px-3.5 py-2 rounded-lg transition border border-rose-400/50 shadow cursor-pointer">
                    <span>Cetak PDF</span>
                </a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-blue-100">
                <thead class="text-xs text-cyan-300 uppercase bg-blue-900/50 border-b border-blue-500/30">
                    <tr>
                        <th class="px-4 py-3 rounded-tl-lg">No</th>
                        <th class="px-4 py-3">Waktu Masuk</th>
                        <th class="px-4 py-3">Nama Pengunjung</th>
                        <th class="px-4 py-3">Prodi</th>
                        <th class="px-4 py-3">Gender</th>
                        <th class="px-4 py-3">Umur</th>
                        <th class="px-4 py-3 rounded-tr-lg">Wilayah</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($paginatedLogs as $index => $log)
                        @php
                            $age = $log->user && $log->user->tanggal_lahir ? \Carbon\Carbon::parse($log->user->tanggal_lahir)->age : '-';
                            $prodi = $log->prodi ?: ($log->user?->prodi ?? \App\Services\NimProdiMapper::resolve($log->user?->nim ?? $log->scanned_code));
                        @endphp
                        <tr class="border-b border-blue-500/10 hover:bg-blue-800/30 transition-colors">
                            <td class="px-4 py-3">{{ $paginatedLogs->firstItem() + $index }}</td>
                            <td class="px-4 py-3 font-mono text-cyan-200">{{ \Carbon\Carbon::parse($log->created_at)->format('d M Y, H:i') }}</td>
                            <td class="px-4 py-3 font-semibold text-white">{{ $log->user->name ?? 'Unknown / Guest' }}</td>
                            <td class="px-4 py-3 text-xs text-cyan-100/90">{{ $prodi }}</td>
                            <td class="px-4 py-3">{{ $log->user ? ($log->user->gender == 'L' ? 'Laki-laki' : 'Perempuan') : '-' }}</td>
                            <td class="px-4 py-3">{{ $age }} Thn</td>
                            <td class="px-4 py-3">{{ $log->user->kecamatan_domisili ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-slate-400">Tidak ada data kunjungan di bulan ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            {{ $paginatedLogs->links() }}
        </div>
    </div>
</main>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    Chart.defaults.color = '#94a3b8';
    Chart.defaults.font.family = 'Inter, sans-serif';

    const glowPlugin = {
        id: 'glowPlugin',
        beforeDatasetsDraw(chart) {
            const ctx = chart.ctx;
            ctx.save();
            ctx.shadowColor = chart.config.options.plugins.glowPlugin?.color || 'transparent';
            ctx.shadowBlur = chart.config.options.plugins.glowPlugin?.blur || 0;
            ctx.shadowOffsetX = 0;
            ctx.shadowOffsetY = 0;
        },
        afterDatasetsDraw(chart) {
            chart.ctx.restore();
        }
    };
    Chart.register(glowPlugin);

    // Premium Tooltip Config
    const tooltipConfig = {
        backgroundColor: 'rgba(0, 0, 0, 0.75)',
        padding: 12,
        cornerRadius: 8,
        titleFont: { size: 14, family: 'Inter, sans-serif', weight: 'bold' },
        bodyFont: { size: 13, family: 'Inter, sans-serif' },
        displayColors: false,
    };

    const dailyCtx = document.getElementById('dailyChart');
    const dailyCtx2D = dailyCtx.getContext('2d');
    
    const dailyGradient = dailyCtx2D.createLinearGradient(0, 0, 0, 300);
    dailyGradient.addColorStop(0, 'rgba(6, 182, 212, 0.5)');
    dailyGradient.addColorStop(1, 'rgba(6, 182, 212, 0.01)');

    const dailyData = @json($dailyTrend);
    new Chart(dailyCtx, {
        type: 'line',
        data: {
            labels: Object.keys(dailyData),
            datasets: [{
                label: 'Kunjungan',
                data: Object.values(dailyData),
                borderColor: '#06b6d4',
                backgroundColor: dailyGradient,
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                pointRadius: 0,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, grid: { display: false }, ticks: { precision: 0 } },
                x: { grid: { display: false } }
            },
            plugins: { 
                legend: { display: false },
                tooltip: tooltipConfig,
                glowPlugin: { color: 'rgba(6, 182, 212, 0.8)', blur: 15 }
            }
        }
    });

    const genderCtx = document.getElementById('genderChart');
    const genderCtx2D = genderCtx.getContext('2d');
    
    const gradL = genderCtx2D.createLinearGradient(0, 0, 0, 200);
    gradL.addColorStop(0, '#3b82f6');
    gradL.addColorStop(1, '#1e3a8a');
    
    const gradP = genderCtx2D.createLinearGradient(0, 0, 0, 200);
    gradP.addColorStop(0, '#f43f5e');
    gradP.addColorStop(1, '#881337');

    const genderData = @json($genderData);
    
    const centerTextPlugin = {
        id: 'centerTextPlugin',
        beforeDraw(chart) {
            const { ctx, width, height } = chart;
            ctx.save();
            
            // Get exact center of the doughnut ring
            const meta = chart.getDatasetMeta(0);
            const centerX = meta.data[0]?.x || width / 2;
            const centerY = meta.data[0]?.y || height / 2;
            
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            
            // Text 1: "TOTAL"
            ctx.font = 'bold 12px "Inter", Arial, sans-serif';
            ctx.fillStyle = '#94a3b8';
            ctx.fillText('TOTAL', centerX, centerY - 15);
            
            // Text 2: Angka total
            ctx.font = 'bold 36px "Inter", Arial, sans-serif';
            ctx.fillStyle = '#ffffff';
            ctx.fillText('{{ $kpiTotal }}', centerX, centerY + 15);
            
            ctx.restore();
        }
    };

    new Chart(genderCtx, {
        type: 'doughnut',
        data: {
            labels: ['Laki-laki', 'Perempuan'],
            datasets: [{
                data: [genderData['L'] || 0, genderData['P'] || 0],
                backgroundColor: [gradL, gradP],
                borderWidth: 8,
                borderColor: '#1e293b', 
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '80%', 
            plugins: {
                legend: { position: 'bottom', labels: { color: '#cbd5e1', padding: 20 } },
                tooltip: tooltipConfig,
                glowPlugin: { color: 'rgba(255, 255, 255, 0.05)', blur: 10 }
            }
        },
        plugins: [centerTextPlugin]
    });

    const ageCtx = document.getElementById('ageChart');
    const ageCtx2D = ageCtx.getContext('2d');
    
    const ageColors = [
        { top: '#06b6d4', bottom: 'rgba(6, 182, 212, 0.05)' },
        { top: '#8b5cf6', bottom: 'rgba(139, 92, 246, 0.05)' },
        { top: '#eab308', bottom: 'rgba(234, 179, 8, 0.05)' },
        { top: '#f97316', bottom: 'rgba(249, 115, 22, 0.05)' }
    ];
    
    const ageGradients = ageColors.map(c => {
        const g = ageCtx2D.createLinearGradient(0, 0, 0, 250);
        g.addColorStop(0, c.top);
        g.addColorStop(1, c.bottom);
        return g;
    });

    const ageData = @json($ageGroups);
    new Chart(ageCtx, {
        type: 'bar',
        data: {
            labels: Object.keys(ageData),
            datasets: [{
                label: 'Pengunjung',
                data: Object.values(ageData),
                backgroundColor: ageGradients,
                borderRadius: 50,
                borderSkipped: false,
                barThickness: 15
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, grid: { display: false }, ticks: { precision: 0 } },
                x: { grid: { display: false } }
            },
            plugins: { 
                legend: { display: false },
                tooltip: tooltipConfig,
                glowPlugin: { color: 'rgba(139, 92, 246, 0.3)', blur: 10 }
            }
        }
    });

    const regionCtx = document.getElementById('regionChart');
    const regionCtx2D = regionCtx.getContext('2d');
    
    const regionGradient = regionCtx2D.createLinearGradient(0, 0, 400, 0);
    regionGradient.addColorStop(1, '#10b981');
    regionGradient.addColorStop(0, 'rgba(16, 185, 129, 0.05)');

    const regionData = @json($regionData);
    new Chart(regionCtx, {
        type: 'bar',
        data: {
            labels: Object.keys(regionData),
            datasets: [{
                label: 'Kunjungan',
                data: Object.values(regionData),
                backgroundColor: regionGradient,
                borderRadius: 50,
                borderSkipped: false,
                barThickness: 12
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            scales: {
                x: { beginAtZero: true, grid: { display: false }, ticks: { precision: 0 } },
                y: { grid: { display: false } }
            },
            plugins: { 
                legend: { display: false },
                tooltip: tooltipConfig,
                glowPlugin: { color: 'rgba(16, 185, 129, 0.4)', blur: 10 }
            }
        }
    });

    const prodiCtx = document.getElementById('prodiChart');
    if (prodiCtx) {
        const prodiCtx2D = prodiCtx.getContext('2d');
        const prodiData = @json($prodiData ?? []);
        const prodiLabels = Object.keys(prodiData);
        const prodiValues = Object.values(prodiData).map(v => Number(v) || 0);
        const prodiTotalSum = prodiValues.reduce((acc, v) => acc + v, 0);

        const rankColorPairs = [
            ['rgba(245, 158, 11, 0.35)', '#fbbf24'],
            ['rgba(6, 182, 212, 0.30)', '#22d3ee'],
            ['rgba(99, 102, 241, 0.30)', '#38bdf8'],
            ['rgba(139, 92, 246, 0.30)', '#ec4899'],
            ['rgba(16, 185, 129, 0.30)', '#2dd4bf'],
            ['rgba(59, 130, 246, 0.30)', '#60a5fa'],
        ];

        const prodiGradients = prodiLabels.map((_, idx) => {
            const pair = rankColorPairs[idx % rankColorPairs.length];
            const grad = prodiCtx2D.createLinearGradient(0, 0, 520, 0);
            grad.addColorStop(0, pair[0]);
            grad.addColorStop(1, pair[1]);
            return grad;
        });

        new Chart(prodiCtx, {
            type: 'bar',
            data: {
                labels: prodiLabels,
                datasets: [{
                    label: 'Kunjungan Valid',
                    data: prodiValues,
                    backgroundColor: prodiGradients,
                    borderColor: prodiLabels.map((_, idx) => rankColorPairs[idx % rankColorPairs.length][1]),
                    borderWidth: 1,
                    borderRadius: 999,
                    borderSkipped: false,
                    barThickness: 18
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: { color: 'rgba(148, 163, 184, 0.12)' },
                        ticks: { precision: 0, color: '#94a3b8' }
                    },
                    y: {
                        grid: { display: false },
                        ticks: { color: '#e2e8f0', font: { weight: '600', size: 11 } }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...(typeof tooltipConfig === 'object' ? tooltipConfig : {}),
                        callbacks: {
                            label: function (context) {
                                const val = Number(context.raw) || 0;
                                const pct = prodiTotalSum > 0 ? ((val / prodiTotalSum) * 100).toFixed(1) : '0.0';
                                return ` ${val.toLocaleString('id-ID')} kunjungan (${pct}%)`;
                            }
                        }
                    },
                    glowPlugin: { color: 'rgba(34, 211, 238, 0.32)', blur: 12 }
                }
            }
        });
    }
</script>

<script>
    // Pastikan posisi scroll langsung tetap di bagian Log Kunjungan Detail saat klik nomor halaman
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const hasPage = urlParams.has('page');
        const hasHash = window.location.hash === '#log-kunjungan-detail';

        if (hasPage || hasHash) {
            const tableSection = document.getElementById('log-kunjungan-detail');
            const mainWorkspace = document.getElementById('analytics-main-workspace');

            if (tableSection) {
                // Berikan jeda kecil agar rendering chart dan layout selesai sempurna
                setTimeout(() => {
                    tableSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 100);
            }
        }
    });

    function escapeNlqHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function askNlqPreset(questionText) {
        const input = document.getElementById('nlq-question-input');
        if (input && questionText) {
            input.value = questionText;
            submitNlqQuestion(questionText);
        }
    }

    async function submitNlqQuestion(questionText) {
        const submitBtn = document.getElementById('nlq-submit-btn');
        const resultCard = document.getElementById('nlq-result-card');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerText = 'Memproses...';
        }

        try {
            const res = await fetch('{{ route('admin.analytics.ask') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ question: questionText })
            });

            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal memproses pertanyaan analitik.');
            }

            if (resultCard) resultCard.classList.remove('hidden');

            const headline = document.getElementById('nlq-res-headline');
            const summary = document.getElementById('nlq-res-summary');
            const valueEl = document.getElementById('nlq-res-value');
            const unitEl = document.getElementById('nlq-res-unit');
            const filtersEl = document.getElementById('nlq-res-filters');
            const tableWrap = document.getElementById('nlq-res-table-wrap');
            const theadEl = document.getElementById('nlq-res-thead');
            const tbodyEl = document.getElementById('nlq-res-tbody');

            if (headline) headline.innerText = data.headline || 'Hasil Kueri';
            if (summary) summary.innerText = data.summary || '';
            if (valueEl) valueEl.innerText = data.primary_value ?? '-';
            if (unitEl) unitEl.innerText = data.primary_unit || '';

            if (filtersEl) {
                filtersEl.innerHTML = (data.filters_applied || [])
                    .map(f => `<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-900/60 border border-blue-500/30 text-cyan-200">${escapeNlqHtml(f)}</span>`)
                    .join('');
            }

            if (tableWrap && theadEl && tbodyEl && Array.isArray(data.rows) && data.rows.length > 0) {
                theadEl.innerHTML = '<tr>' + (data.columns || []).map(c => `<th class="px-3 py-2">${escapeNlqHtml(c)}</th>`).join('') + '</tr>';
                tbodyEl.innerHTML = data.rows.map(row => '<tr>' + row.map(cell => `<td class="px-3 py-2">${escapeNlqHtml(cell)}</td>`).join('') + '</tr>').join('');
                tableWrap.classList.remove('hidden');
            } else if (tableWrap) {
                tableWrap.classList.add('hidden');
            }
        } catch (err) {
            if (resultCard) resultCard.classList.remove('hidden');
            const headline = document.getElementById('nlq-res-headline');
            const summary = document.getElementById('nlq-res-summary');
            if (headline) headline.innerText = 'Gagal Memproses Pertanyaan';
            if (summary) summary.innerText = err.message || 'Terjadi kesalahan saat menganalisis data.';
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerText = 'Tanya Data';
            }
        }
    }

    const nlqForm = document.getElementById('nlq-ask-form');
    if (nlqForm) {
        nlqForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const q = (document.getElementById('nlq-question-input')?.value || '').trim();
            if (q) submitNlqQuestion(q);
        });
    }
</script>
@endsection