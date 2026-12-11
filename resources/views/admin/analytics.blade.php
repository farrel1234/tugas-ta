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

        <!-- Prodi Chart -->
        <div class="bg-slate-800/40 border border-slate-700/50 rounded-xl overflow-hidden shadow-lg backdrop-blur-sm lg:col-span-2">
            <div class="px-5 py-4 border-b border-slate-700/70 bg-slate-900/30 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold text-white tracking-wide">
                        Statistik Kunjungan per Program Studi (Prodi)
                    </h3>
                    <p class="text-xs text-slate-400 mt-1">
                        Distribusi kunjungan valid berdasarkan pemetaan NIM Polibatam &amp; profil anggota.
                    </p>
                </div>
                <span class="text-xs font-mono px-2.5 py-1 rounded-full bg-cyan-500/20 text-cyan-300 border border-cyan-500/40">
                    {{ count($prodiData ?? []) }} Prodi Terdata
                </span>
            </div>
            <div class="p-5">
                <div class="relative h-64 w-full">
                    <canvas id="prodiChart"></canvas>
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
        const prodiGradient = prodiCtx2D.createLinearGradient(0, 0, 500, 0);
        prodiGradient.addColorStop(0, 'rgba(6, 182, 212, 0.15)');
        prodiGradient.addColorStop(1, '#06b6d4');

        const prodiData = @json($prodiData ?? []);
        new Chart(prodiCtx, {
            type: 'bar',
            data: {
                labels: Object.keys(prodiData),
                datasets: [{
                    label: 'Kunjungan Valid',
                    data: Object.values(prodiData),
                    backgroundColor: prodiGradient,
                    borderRadius: 50,
                    borderSkipped: false,
                    barThickness: 14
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
                    glowPlugin: { color: 'rgba(6, 182, 212, 0.35)', blur: 10 }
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
</script>
@endsection