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
                        <a href="{{ route('admin.analytics') }}" class="flex items-center gap-3 font-medium px-4 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.analytics') ? 'bg-gradient-to-r from-cyan-500/20 to-blue-600/20 text-cyan-300 border border-cyan-500/30' : 'text-blue-200/70 hover:text-white hover:bg-blue-900/40' }}">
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
                <div id="dash-sidebar-hb" class="flex items-center gap-2 {{ ($kioskHeartbeat['is_online'] ?? false) ? 'text-emerald-400' : 'text-rose-400' }} font-semibold">
                    <span class="w-2 h-2 rounded-full {{ ($kioskHeartbeat['is_online'] ?? false) ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400' }}"></span>
                    <span>{{ ($kioskHeartbeat['is_online'] ?? false) ? 'TV Kiosk Online' : 'TV Kiosk Offline' }}</span>
                </div>
            </div>
        </aside>

        <!-- Main Workspace -->
        <main class="flex-1 p-4 sm:p-8 overflow-y-auto space-y-6">

            <!-- Flash Messages -->
            @if(session('success'))
                <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs flex items-center justify-between shadow-lg">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
                        <span class="font-semibold">{{ session('success') }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white">&times;</button>
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs shadow-lg space-y-1">
                    <div class="font-bold flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        Ada kesalahan pada input:
                    </div>
                    <ul class="list-disc list-inside pl-2">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Kiosk Health, Mode Gerbang & Keamanan Cooldown Strip -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div class="bg-[#0B1E3F]/60 border border-blue-500/30 rounded-2xl p-4 flex items-center justify-between gap-3 shadow-lg">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-widest text-cyan-300 block">Status Layar TV Kiosk</span>
                        <div class="flex items-center gap-2 mt-1">
                            <span id="dash-hb-badge" class="px-2.5 py-0.5 rounded-full text-xs font-bold border inline-flex items-center gap-1.5 {{ ($kioskHeartbeat['is_online'] ?? false) ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-rose-500/20 text-rose-300 border-rose-500/40' }}">
                                <span id="dash-hb-dot" class="w-2 h-2 rounded-full {{ ($kioskHeartbeat['is_online'] ?? false) ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400' }}"></span>
                                <span id="dash-hb-label">{{ $kioskHeartbeat['status_label'] ?? 'Offline' }}</span>
                            </span>
                            <span id="dash-hb-pending" class="text-[11px] font-mono text-blue-200/70">{{ $kioskHeartbeat['pending_offline_logs'] ?? 0 }} antrean offline</span>
                        </div>
                        <span id="dash-hb-last-seen" class="text-[10px] text-blue-300/60 block mt-1 font-mono">{{ $kioskHeartbeat['last_seen_text'] ?? 'Belum pernah terhubung' }}</span>
                    </div>
                    <form action="{{ route('admin.settings.remote-refresh') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3 py-2 rounded-xl bg-cyan-500/20 hover:bg-cyan-500/30 text-cyan-200 border border-cyan-400/40 text-xs font-bold cursor-pointer">
                            Refresh TV
                        </button>
                    </form>
                </div>

                <div class="bg-[#0B1E3F]/60 border border-blue-500/30 rounded-2xl p-4 flex items-center justify-between gap-3 shadow-lg">
                    <div class="min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-widest text-indigo-300 block">Mode Gerbang &amp; Remote</span>
                        <div class="flex items-center gap-2 mt-1 flex-wrap">
                            <span id="dash-gate-mode" class="text-sm font-black uppercase text-white font-mono">{{ strtoupper(str_replace('_', ' ', $kioskSetting->gate_mode ?? 'normal')) }}</span>
                            <span id="dash-emergency-badge" class="{{ ($kioskSetting->emergency_active ?? false) ? '' : 'hidden' }} px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/40 animate-pulse">DARURAT AKTIF</span>
                        </div>
                        <span class="text-[10px] text-blue-300/60 block mt-1">Cooldown: {{ $kioskSetting->cooldown_seconds ?? 30 }} dtk | Kapasitas: {{ $kioskSetting->max_tank_capacity ?? 400 }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 flex-shrink-0">
                        <button type="button" id="open-quick-emergency-btn" onclick="openQuickEmergencyModal()" class="px-3 py-2 rounded-xl {{ ($kioskSetting->emergency_active ?? false) ? 'bg-rose-600 hover:bg-rose-500 text-white border-rose-400 animate-pulse' : 'bg-rose-500/20 hover:bg-rose-500/35 text-rose-200 border-rose-500/40' }} border text-xs font-bold cursor-pointer transition">
                            {{ ($kioskSetting->emergency_active ?? false) ? 'Darurat ON' : 'Darurat' }}
                        </button>
                        <a href="{{ route('admin.settings.index') }}" class="px-3 py-2 rounded-xl bg-blue-600/40 hover:bg-blue-500/50 text-white border border-blue-400/40 text-xs font-bold">
                            Kelola
                        </a>
                    </div>
                </div>

                <div class="bg-amber-950/25 border border-amber-500/30 rounded-2xl p-4 flex items-center justify-between gap-3 shadow-lg">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-widest text-amber-300 block">Keamanan Cooldown Hari Ini</span>
                        <div class="flex items-baseline gap-2 mt-1">
                            <span id="dash-cooldown-count" class="text-2xl font-black text-amber-300 font-mono">{{ $securityStatsToday['total_cooldown'] ?? 0 }}</span>
                            <span class="text-xs text-amber-200/70">ditolak</span>
                            <span class="text-amber-500/50">|</span>
                            <span id="dash-cooldown-ratio" class="text-xs font-mono font-bold text-rose-300">{{ $securityStatsToday['anomaly_ratio'] ?? 0 }}% rasio anomali</span>
                        </div>
                        <span class="text-[10px] text-amber-200/60 block mt-1">Dikecualikan dari hitungan kunjungan sah</span>
                    </div>
                    <a href="{{ route('admin.analytics') }}#statistik-keamanan-cooldown" class="px-3 py-2 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-200 border border-amber-400/40 text-xs font-bold">
                        Detail
                    </a>
                </div>
            </div>

            <!-- Summary Stat Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                <div class="bg-[#0B1E3F]/50 backdrop-blur-lg border border-blue-500/30 p-5 rounded-2xl flex items-center justify-between shadow-lg">
                    <div>
                        <span class="text-xs text-cyan-300 font-bold uppercase tracking-wider block mb-1">Total Menu Aktif</span>
                        <h3 class="text-2xl font-black text-white">{{ sprintf('%02d', $totalMenus ?? count($menus)) }} Menu</h3>
                    </div>
                    <div class="w-12 h-12 bg-blue-900/50 rounded-xl border border-blue-500/30 flex items-center justify-center text-cyan-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h7"/></svg>
                    </div>
                </div>

                <div class="bg-[#0B1E3F]/50 backdrop-blur-lg border border-blue-500/30 p-5 rounded-2xl flex items-center justify-between shadow-lg">
                    <div>
                        <span class="text-xs text-cyan-300 font-bold uppercase tracking-wider block mb-1">Total Slide / Langkah</span>
                        <h3 class="text-2xl font-black text-white">{{ sprintf('%02d', $totalSteps ?? 0) }} Slide</h3>
                    </div>
                    <div class="w-12 h-12 bg-blue-900/50 rounded-xl border border-blue-500/30 flex items-center justify-center text-cyan-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    </div>
                </div>

                <div class="bg-[#0B1E3F]/50 backdrop-blur-lg border border-blue-500/30 p-5 rounded-2xl flex items-center justify-between shadow-lg">
                    <div>
                        <span class="text-xs text-amber-300 font-bold uppercase tracking-wider block mb-1">Tempat Sampah</span>
                        <h3 class="text-2xl font-black text-white">{{ sprintf('%02d', $trashedMenus->count()) }} Terhapus</h3>
                    </div>
                    <div class="w-12 h-12 bg-amber-950/50 rounded-xl border border-amber-500/30 flex items-center justify-center text-amber-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </div>
                </div>

                <div class="bg-[#0B1E3F]/50 backdrop-blur-lg border border-blue-500/30 p-5 rounded-2xl flex items-center justify-between shadow-lg">
                    <div>
                        <span class="text-xs text-cyan-300 font-bold uppercase tracking-wider block mb-1">Durasi per Slide</span>
                        <h3 class="text-2xl font-black text-white">8 Detik</h3>
                    </div>
                    <div class="w-12 h-12 bg-blue-900/50 rounded-xl border border-blue-500/30 flex items-center justify-center text-cyan-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </div>
                </div>
            </div>

            <!-- Tabel Daftar Menu Signage -->
            <section class="bg-[#0B1E3F]/50 backdrop-blur-lg border border-blue-500/30 rounded-2xl p-5 sm:p-6 shadow-2xl">
                <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4 mb-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-lg font-black text-white tracking-tight">Daftar Menu Signage Aktif</h2>
                            <span class="bg-blue-900/60 text-cyan-300 border border-blue-500/40 text-[10px] font-bold px-2 py-0.5 rounded-full">{{ count($menus) }} Menu</span>
                        </div>
                        <p class="text-xs text-blue-200/70">Atur urutan menu dan gambar slide yang tampil di layar utama Kiosk.</p>
                    </div>
                    <button type="button" onclick="openTambahMenuModal()" class="bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-white font-bold px-4 py-2.5 rounded-xl text-xs transition shadow-lg shadow-cyan-500/20 flex items-center gap-2 justify-center cursor-pointer border border-cyan-400/30" style="background: linear-gradient(135deg, #06b6d4, #2563eb); color: #ffffff;">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        Tambah Menu Baru
                    </button>
                </div>

                <!-- Data Table with Max Height 520px (10 items) & Smooth Scroll -->
                <div id="menu-table-scroll" class="max-h-[520px] overflow-y-auto overflow-x-auto rounded-xl border border-blue-500/30 custom-table-scrollbar">
                    <table class="w-full text-left text-xs text-blue-100 border-collapse">
                        <thead class="bg-[#091731] uppercase text-[10px] tracking-wider text-cyan-300 border-b border-blue-500/40 sticky top-0 z-10 shadow-md">
                            <tr>
                                <th class="p-3.5 bg-[#091731] rounded-tl-xl">No</th>
                                <th class="p-3.5 bg-[#091731]">Judul Menu Layanan</th>
                                <th class="p-3.5 bg-[#091731]">Deskripsi Singkat</th>
                                <th class="p-3.5 text-center bg-[#091731]">Jumlah Langkah</th>
                                <th class="p-3.5 text-center bg-[#091731] rounded-tr-xl">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-800/40">
                            @forelse($menus as $menu)
                                <tr class="hover:bg-blue-900/30 transition">
                                    <td class="p-3.5 font-extrabold text-cyan-400">{{ $menu->num }}</td>
                                    <td class="p-3.5 font-bold text-white">{{ $menu->title }}</td>
                                    <td class="p-3.5 text-blue-200/80 max-w-xs truncate">{{ $menu->desc ?? '-' }}</td>
                                    <td class="p-3.5 text-center">
                                        <span class="bg-blue-900/80 border border-blue-500/40 px-2.5 py-1 rounded-md text-[10px] font-bold text-cyan-300">
                                            {{ $menu->steps->count() }} Slide
                                        </span>
                                    </td>
                                    <td class="p-3.5">
                                        <div class="flex items-center justify-center gap-2">
                                            <!-- Tombol Edit & Kelola Slide -->
                                            <a href="{{ route('admin.menus.edit', $menu) }}" class="bg-blue-800/60 hover:bg-blue-700 text-cyan-300 px-3 py-1.5 rounded-lg border border-blue-500/30 font-semibold transition cursor-pointer flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                Edit & Slide
                                            </a>

                                            <!-- Tombol Hapus Menu (Pindah ke Sampah) -->
                                            <form action="{{ route('admin.menus.destroy', $menu) }}" method="POST" onsubmit="return confirm('Pindahkan Menu \'{{ $menu->title }}\' ke Tempat Sampah?\n\nCatatan: Menu yang dipindahkan ke Tempat Sampah tidak akan tampil di Kiosk, namun dapat Anda pulihkan kembali sewaktu-waktu.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Pindahkan ke Tempat Sampah" class="bg-rose-500/20 hover:bg-rose-500/40 text-rose-300 px-3 py-1.5 rounded-lg border border-rose-500/30 font-semibold transition cursor-pointer flex items-center gap-1">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-8 text-center text-blue-300/50">Belum ada menu aktif. Silakan pulihkan menu dari Tempat Sampah di bawah atau tambahkan menu baru.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Bagian Tempat Sampah / Menu Terhapus Sementara -->
            <section class="bg-[#121B35]/60 backdrop-blur-lg border border-amber-500/30 rounded-2xl p-5 sm:p-6 shadow-2xl">
                <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4 mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-500/20 border border-amber-500/40 flex items-center justify-center text-amber-300 flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base sm:text-lg font-black text-white tracking-tight">Tempat Sampah Menu (Trash)</h2>
                                <span class="bg-amber-500/20 text-amber-300 border border-amber-500/40 text-[10px] font-bold px-2 py-0.5 rounded-full">{{ $trashedMenus->count() }} Menu</span>
                            </div>
                            <p class="text-xs text-blue-200/70">Menu yang dihapus tersimpan di sini secara aman (Soft Delete) dan tidak tampil di Kiosk. Anda dapat memulihkannya kapan saja atau menghapusnya secara permanen.</p>
                        </div>
                    </div>

                </div>

                @if($trashedMenus->count() > 0)
                    <div id="trash-table-scroll" class="max-h-[520px] overflow-y-auto overflow-x-auto rounded-xl border border-amber-500/30 custom-table-scrollbar mt-4">
                        <table class="w-full text-left text-xs text-blue-100 border-collapse">
                            <thead class="bg-[#121B35] uppercase text-[10px] tracking-wider text-amber-300 border-b border-amber-500/40 sticky top-0 z-10 shadow-md">
                                <tr>
                                    <th class="p-3.5 bg-[#121B35] rounded-tl-xl">No</th>
                                    <th class="p-3.5 bg-[#121B35]">Judul Menu Layanan</th>
                                    <th class="p-3.5 bg-[#121B35]">Waktu Dihapus</th>
                                    <th class="p-3.5 text-center bg-[#121B35]">Jumlah Slide</th>
                                    <th class="p-3.5 text-center bg-[#121B35] rounded-tr-xl">Aksi Pemulihan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-amber-900/30">
                                @foreach($trashedMenus as $trashed)
                                    <tr class="hover:bg-amber-900/20 transition">
                                        <td class="p-3.5 font-extrabold text-amber-400 line-through">{{ $trashed->num }}</td>
                                        <td class="p-3.5 font-bold text-white/90">
                                            <div class="line-through text-slate-300">{{ $trashed->title }}</div>
                                            <div class="text-[10px] text-blue-300/60 mt-0.5 max-w-xs truncate">{{ $trashed->desc ?? '-' }}</div>
                                        </td>
                                        <td class="p-3.5 text-amber-200/80 text-[11px]">
                                            {{ $trashed->deleted_at ? $trashed->deleted_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '-' }}
                                            <span class="block text-[10px] text-amber-400/70">({{ $trashed->deleted_at ? $trashed->deleted_at->diffForHumans() : '' }})</span>
                                        </td>
                                        <td class="p-3.5 text-center">
                                            <span class="bg-blue-950/80 border border-blue-500/30 px-2.5 py-1 rounded-md text-[10px] text-blue-300">
                                                {{ $trashed->steps->count() }} Slide
                                            </span>
                                        </td>
                                        <td class="p-3.5">
                                            <div class="flex items-center justify-center gap-2">
                                                <!-- Tombol Pulihkan -->
                                                <form action="{{ route('admin.menus.restore', $trashed->id) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 border border-emerald-500/40 px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer shadow">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                        Pulihkan
                                                    </button>
                                                </form>

                                                <!-- Tombol Hapus Permanen -->
                                                <form action="{{ route('admin.menus.force-delete', $trashed->id) }}" method="POST" onsubmit="return confirm('PERINGATAN: Menu \'{{ $trashed->title }}\' dan seluruh gambar slidenya akan DIHAPUS PERMANEN dari database dan server.\n\nTindakan ini TIDAK DAPAT DIBATALKAN. Yakin ingin melanjutkan?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="bg-rose-600/20 hover:bg-rose-600/40 text-rose-300 border border-rose-600/40 px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer shadow">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                        Hapus Permanen
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="mt-4 p-4 rounded-xl bg-blue-950/40 border border-blue-500/20 text-center text-xs text-blue-300/60">
                        Tempat sampah kosong. Tidak ada menu yang sudah dihapus.
                    </div>
                @endif
            </section>

            <!-- Bagian Riwayat Kunjungan Pengunjung (Visitor Logs) -->
            <section id="live-traffic-section" class="bg-[#0B1E3F]/50 backdrop-blur-lg border border-blue-500/30 rounded-2xl p-5 sm:p-6 shadow-2xl space-y-5">
                <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4 border-b border-blue-800/50 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-cyan-500/20 border border-cyan-500/40 flex items-center justify-center text-cyan-400 flex-shrink-0 shadow-inner">
                            <!-- Database Icon -->
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                                <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path>
                                <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base sm:text-lg font-black text-white tracking-tight">Live Gate Traffic & Command Center</h2>
                                <span id="telemetry-live-badge" class="bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 text-[10px] font-bold px-2 py-0.5 rounded-full inline-flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                                    LIVE TELEMETRY
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Date Selector & History Navigation Controls -->
                    <div class="flex items-center gap-2 flex-wrap">
                        <button id="btn-prev-day" type="button" class="bg-blue-900/60 hover:bg-blue-800 text-cyan-200 hover:text-white border border-cyan-500/30 px-3 py-1.5 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 transition shadow-sm active:scale-95 cursor-pointer" title="Cek Hari Sebelumnya">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                            <span>Kemarin</span>
                        </button>
                        <input type="date" id="traffic-date-picker" max="{{ date('Y-m-d') }}" value="{{ date('Y-m-d') }}" class="bg-blue-900/60 hover:bg-blue-800 text-cyan-200 hover:text-white border border-cyan-500/30 hover:border-cyan-400 text-xs rounded-xl px-3 py-1.5 focus:outline-none focus:ring-1 focus:ring-cyan-400 font-mono shadow-sm cursor-pointer transition active:scale-95" title="Klik untuk membuka kalender dan melompat ke tanggal langsung" />
                        <button id="btn-today-live" type="button" class="hidden bg-emerald-600/90 hover:bg-emerald-500 text-white border border-emerald-400/40 px-3 py-1.5 rounded-xl text-xs font-bold inline-flex items-center gap-1.5 transition shadow-md active:scale-95 cursor-pointer">
                            <span class="w-2 h-2 rounded-full bg-emerald-300 animate-pulse"></span>
                            <span>Hari Ini (Live)</span>
                        </button>
                    </div>
                </div>

                <!-- 2-Column Layout: Database Cylinder Tank (5 cols) & Terminal Console (7 cols) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

                    <!-- Kolom Kiri: Database Cylinder Traffic Tank -->
                    <div class="lg:col-span-5 flex flex-col justify-between bg-blue-950/40 border border-blue-500/30 rounded-2xl p-5 shadow-inner relative">
                        <div>
                            <div class="w-full flex items-center justify-between mb-4 border-b border-blue-800/40 pb-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-cyan-200">Traffic Tank Silinder</h3>
                                    <span id="tank-mode-badge" class="text-[9px] font-mono font-bold px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                        Live Hari Ini
                                    </span>
                                </div>
                                <span id="tank-capacity-badge" class="text-[10px] font-mono font-bold px-2 py-0.5 rounded-full bg-cyan-500/20 text-cyan-300 border border-cyan-500/40">
                                    0% Kapasitas
                                </span>
                            </div>

                            <!-- 3D Database Cylinder Graphic -->
                            <div class="relative w-[220px] sm:w-[240px] h-[280px] my-3 db-cylinder-container mx-auto">
                                <!-- Cylinder Top Oval Cap -->
                                <div class="db-cylinder-cap"></div>

                                <!-- Cylinder Body -->
                                <div id="tank-cylinder-element" class="db-cylinder-body w-full h-full relative transition-all duration-500">

                                    <!-- Database Horizontal Segment Ribs -->
                                    <div class="db-cylinder-rib db-cylinder-rib-1"></div>
                                    <div class="db-cylinder-rib db-cylinder-rib-2"></div>

                                    <!-- Floating Rising Bubbles -->
                                    <div class="db-bubble" style="left: 20%; width: 6px; height: 6px; animation-delay: 0s; animation-duration: 3.2s;"></div>
                                    <div class="db-bubble" style="left: 45%; width: 8px; height: 8px; animation-delay: 1.2s; animation-duration: 4s;"></div>
                                    <div class="db-bubble" style="left: 70%; width: 5px; height: 5px; animation-delay: 2.1s; animation-duration: 2.8s;"></div>
                                    <div class="db-bubble" style="left: 85%; width: 7px; height: 7px; animation-delay: 0.7s; animation-duration: 3.6s;"></div>

                                    <!-- The Liquid Level Container (anchored to bottom) -->
                                    <div id="traffic-tank-liquid" class="absolute bottom-0 left-0 right-0 transition-all duration-1000 ease-out flex flex-col-reverse overflow-visible" style="height: 0%;">

                                        <!-- Stacked Colored Fluid Layers: Bottom is Red, Middle is Gray, Top is Green -->
                                        <!-- Red Layer (Belum Daftar) -->
                                        <div id="tank-layer-red" class="w-full bg-gradient-to-t from-rose-700 via-rose-600 to-rose-500 transition-all duration-700 relative border-t border-rose-400/30" style="flex: 0 0 0%; min-height: 0px; display: none;"></div>
                                        <!-- Gray Layer (Belum Perpanjang) -->
                                        <div id="tank-layer-gray" class="w-full bg-gradient-to-t from-slate-700 via-slate-600 to-slate-500 transition-all duration-700 relative border-t border-slate-300/30" style="flex: 0 0 0%; min-height: 0px; display: none;"></div>
                                        <!-- Green Layer (Bisa Masuk) -->
                                        <div id="tank-layer-green" class="w-full bg-gradient-to-t from-emerald-700 via-emerald-600 to-emerald-400 transition-all duration-700 relative border-t border-emerald-300/30" style="flex: 0 0 0%; min-height: 0px; display: none;"></div>

                                        <!-- Animated Wave on top of fluid -->
                                        <div class="db-wave-wrapper">
                                            <svg class="w-full h-full text-emerald-400 fill-current opacity-80" viewBox="0 0 1200 120" preserveAspectRatio="none">
                                                <path d="M0,0 C150,90 350,-40 500,45 C650,130 900,10 1200,50 L1200,120 L0,120 Z"></path>
                                            </svg>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            <!-- Total Kunjungan Display (Diletakkan di bawah silinder) -->
                            <div class="flex flex-col items-center justify-center my-2.5 gap-1.5">
                                <div class="bg-[#091731]/85 backdrop-blur-md border border-cyan-500/40 px-5 py-1.5 rounded-xl shadow-xl flex items-center gap-3">
                                    <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                                    <span id="traffic-tank-count-hud" class="text-sm font-bold text-white font-mono tracking-wide">
                                        0 Kunjungan
                                    </span>
                                    <span class="text-cyan-400/40 font-mono">|</span>
                                    <span id="traffic-tank-percent-hud" class="text-xs font-bold text-cyan-300 font-mono">
                                        0% Kapasitas
                                    </span>
                                </div>
                                <div class="bg-emerald-950/50 border border-emerald-500/35 px-3.5 py-1 rounded-full text-[11px] font-mono text-emerald-200 flex items-center gap-2">
                                    <span>Estimasi di Dalam Ruangan:</span>
                                    <strong id="dash-occupancy-count" class="text-white">~{{ $occupancyToday['estimated_count'] ?? 0 }} Orang</strong>
                                    <span id="dash-occupancy-label" class="text-emerald-300/80">({{ $occupancyToday['status_label'] ?? 'Lengang' }})</span>
                                </div>
                            </div>
                        </div>

                        <!-- Breakdown Status Pills Below Cylinder -->
                        <div class="w-full grid grid-cols-3 gap-2 mt-2 pt-3 border-t border-blue-800/40">
                            <!-- Green Stat -->
                            <div class="bg-emerald-950/40 border border-emerald-500/30 rounded-xl p-2.5 text-center">
                                <div class="flex items-center justify-center gap-1 mb-1">
                                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                                    <span class="text-[10px] font-bold text-emerald-300">Bisa Masuk</span>
                                </div>
                                <div id="stat-bisa-masuk-count" class="text-base font-black text-white font-mono leading-none">0</div>
                                <span id="stat-bisa-masuk-pct" class="text-[9px] text-emerald-300/70 font-mono">0%</span>
                            </div>

                            <!-- Gray Stat -->
                            <div class="bg-slate-900/50 border border-slate-500/30 rounded-xl p-2.5 text-center">
                                <div class="flex items-center justify-center gap-1 mb-1">
                                    <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                    <span class="text-[10px] font-bold text-slate-300">Expired</span>
                                </div>
                                <div id="stat-belum-perpanjang-count" class="text-base font-black text-white font-mono leading-none">0</div>
                                <span id="stat-belum-perpanjang-pct" class="text-[9px] text-slate-300/70 font-mono">0%</span>
                            </div>

                            <!-- Red Stat -->
                            <div class="bg-rose-950/40 border border-rose-500/30 rounded-xl p-2.5 text-center">
                                <div class="flex items-center justify-center gap-1 mb-1">
                                    <span class="w-2 h-2 rounded-full bg-rose-400"></span>
                                    <span class="text-[10px] font-bold text-rose-300">Belum Daftar</span>
                                </div>
                                <div id="stat-belum-daftar-count" class="text-base font-black text-white font-mono leading-none">0</div>
                                <span id="stat-belum-daftar-pct" class="text-[9px] text-rose-300/70 font-mono">0%</span>
                            </div>
                        </div>
                    </div>

                    <!-- Kolom Kanan: Command Center Terminal Console -->
                    <div class="lg:col-span-7 flex flex-col justify-between bg-[#030712] border border-cyan-500/30 rounded-2xl shadow-2xl overflow-hidden font-mono h-[490px] max-h-[490px]">

                        <!-- Terminal Title Bar -->
                        <div class="bg-[#0b1426] border-b border-cyan-500/30 px-4 py-2 flex items-center justify-between flex-shrink-0">
                            <div class="flex items-center gap-1.5">
                                <span class="w-3 h-3 rounded-full bg-rose-500/80 inline-block shadow-sm"></span>
                                <span class="w-3 h-3 rounded-full bg-amber-500/80 inline-block shadow-sm"></span>
                                <span class="w-3 h-3 rounded-full bg-emerald-500/80 inline-block shadow-sm"></span>
                                <span class="ml-2 text-[10px] text-cyan-400/60 font-mono hidden sm:inline">TERMINAL CONSOLE</span>
                            </div>

                            <!-- Tombol Navigasi Scroll Bar (Atas & Bawah) -->
                            <div class="flex items-center gap-1.5">
                                <button id="btn-terminal-scroll-top" type="button" class="px-2 py-1 rounded bg-cyan-950/80 hover:bg-cyan-800 text-cyan-300 hover:text-white border border-cyan-500/40 text-[10px] font-bold flex items-center gap-1 transition shadow-sm active:scale-95 cursor-pointer" title="Scroll ke Paling Atas">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
                                    <span>Atas</span>
                                </button>
                                <button id="btn-terminal-scroll-bottom" type="button" class="px-2 py-1 rounded bg-cyan-950/80 hover:bg-cyan-800 text-cyan-300 hover:text-white border border-cyan-500/40 text-[10px] font-bold flex items-center gap-1 transition shadow-sm active:scale-95 cursor-pointer" title="Scroll ke Paling Bawah">
                                    <span>Bawah</span>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                            </div>
                        </div>

                        <!-- Terminal Body Logs -->
                        <div id="terminal-body-container" class="h-[415px] max-h-[415px] p-3 sm:p-4 overflow-y-scroll space-y-1 text-xs terminal-scanlines custom-table-scrollbar">
                            <!-- Real-time log entries inserted here via Blade & updated via JS -->
                            <div id="terminal-log-entries" class="space-y-1">
                                @if(isset($recentLogs) && $recentLogs->count() > 0)
                                    @foreach($recentLogs->take(15)->reverse() as $log)
                                        <div class="py-1 px-2 rounded flex flex-wrap items-center gap-2 hover:bg-cyan-950/40 transition border-b border-cyan-950/30 text-[11px]">
                                            <span class="text-slate-400 font-mono text-[10px]">[{{ $log->created_at ? $log->created_at->timezone('Asia/Jakarta')->format('H:i:s') : '--:--:--' }}]</span>
                                            <span class="text-amber-300 font-mono font-semibold">{{ $log->scanned_code ?? '-' }}</span>
                                            <span class="text-white font-medium">{{ $log->user->name ?? 'Tidak Dikenal' }}</span>
                                            @if(isset($log->user->nim) && $log->user->nim)
                                                 <span class="text-blue-300/60 text-[10px]">(NIM: {{ $log->user->nim }})</span>
                                            @endif
                                            <span class="ml-auto">
                                                @if($log->status === 'Bisa Masuk')
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 inline-flex items-center gap-1">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>BISA MASUK
                                                    </span>
                                                @elseif($log->status === 'Belum Perpanjang')
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-500/20 text-slate-300 border border-slate-500/40 inline-flex items-center gap-1">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>EXPIRED
                                                    </span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/40 inline-flex items-center gap-1">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span>BELUM DAFTAR
                                                    </span>
                                                @endif
                                            </span>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="text-cyan-400/50 text-[11px] italic py-2">
                                        Belum ada aktivitas scan hari ini. Menunggu pemindaian kartu KTP / RFID / NIM...
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Terminal Status Bar / Footer -->
                        <div class="bg-[#070e1c] border-t border-cyan-500/30 px-4 py-2.5 text-[10px] text-cyan-400/70 flex items-center justify-between flex-shrink-0">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span id="terminal-mode-label" class="text-emerald-300 font-medium">Live Stream</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span>Sinkronisasi: <strong id="terminal-last-sync" class="text-white">--:--:--</strong></span>
                            </div>
                        </div>
                    </div>

                </div>
            </section>

            <section class="bg-[#0B1E3F]/50 backdrop-blur-lg border border-blue-500/30 rounded-2xl p-5 sm:p-6 shadow-2xl space-y-4">
                <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4 border-b border-blue-800/50 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-cyan-500/20 border border-cyan-500/40 flex items-center justify-center text-cyan-400 flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base sm:text-lg font-black text-white tracking-tight">Riwayat Scan Kunjungan Gerbang</h2>
                                <span class="bg-cyan-500/20 text-cyan-300 border border-cyan-500/40 text-[10px] font-bold px-2 py-0.5 rounded-full">{{ $totalVisitorsToday ?? 0 }} Kunjungan Hari Ini</span>
                            </div>
                            <p class="text-xs text-blue-200/70">Catatan log pengunjung yang memindai kartu/NIM pada layar Kiosk secara real-time.</p>
                        </div>
                    </div>

                    <div class="self-start sm:self-auto">
                        <!-- Tombol Buka Modal Uji Scanner -->
                        <button type="button" id="open-scanner-modal-btn" class="bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-white font-bold px-4 py-2.5 rounded-xl text-xs transition shadow-lg shadow-cyan-500/20 flex items-center gap-2 justify-center cursor-pointer border border-cyan-400/30" style="background: linear-gradient(135deg, #06b6d4, #2563eb); color: #ffffff;">
                            <svg class="w-4 h-4 text-white animate-pulse" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                            <span>Uji Scanner</span>
                        </button>
                    </div>
                </div>

                @if(isset($recentLogs) && $recentLogs->count() > 0)
                    <!-- Data Table Container with Max Height 520px (10 items) & Smooth Scroll -->
                    <div id="visitor-logs-scroll" class="max-h-[520px] overflow-y-auto overflow-x-auto rounded-xl border border-blue-500/30 custom-table-scrollbar">
                        <table class="w-full text-left text-xs text-blue-100 border-collapse">
                            <thead class="bg-[#091731] uppercase text-[10px] tracking-wider text-cyan-300 border-b border-blue-500/40 sticky top-0 z-10 shadow-md">
                                <tr>
                                    <th class="p-3.5 bg-[#091731] rounded-tl-xl">Waktu Scan</th>
                                    <th class="p-3.5 bg-[#091731]">Nama Pengunjung</th>
                                    <th class="p-3.5 bg-[#091731]">Kode Kartu / NIM</th>
                                    <th class="p-3.5 text-center bg-[#091731] rounded-tr-xl">Status Akses</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-blue-800/40">
                                @foreach($recentLogs as $log)
                                    <tr class="hover:bg-blue-900/30 transition">
                                        <td class="p-3.5 text-blue-200/90 font-mono text-[11px]">
                                            {{ $log->created_at ? $log->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB' : '-' }}
                                            <span class="block text-[10px] text-blue-300/50">({{ $log->created_at ? $log->created_at->diffForHumans() : '' }})</span>
                                        </td>
                                        <td class="p-3.5 font-bold text-white">
                                            {{ $log->user->name ?? 'Tidak Dikenal' }}
                                        </td>
                                        <td class="p-3.5 font-mono text-cyan-300 text-[11px]">
                                            {{ $log->scanned_code ?? '-' }}
                                        </td>
                                        <td class="p-3.5 text-center">
                                            @if($log->status === 'Bisa Masuk')
                                                <span class="bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 px-3 py-1 rounded-full text-[10px] font-bold inline-flex items-center gap-1.5">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                                    Bisa Masuk
                                                </span>
                                            @elseif($log->status === 'Ditunda (Tamu/Alumni)')
                                                <span class="bg-fuchsia-500/20 text-fuchsia-200 border border-fuchsia-400/50 px-3 py-1 rounded-full text-[10px] font-bold inline-flex items-center gap-1.5">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-fuchsia-400"></span>
                                                    Ditunda (Isi Tamu)
                                                </span>
                                            @elseif($log->status === 'Ditolak (Gerbang Terkunci)')
                                                <span class="bg-rose-500/20 text-rose-200 border border-rose-400/50 px-3 py-1 rounded-full text-[10px] font-bold inline-flex items-center gap-1.5">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span>
                                                    Terkunci
                                                </span>
                                            @elseif($log->status === 'Ditolak (Cooldown)')
                                                <span class="bg-amber-500/20 text-amber-300 border border-amber-500/40 px-3 py-1 rounded-full text-[10px] font-bold inline-flex items-center gap-1.5">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                                    Cooldown
                                                </span>
                                            @elseif($log->status === 'Belum Perpanjang')
                                                <span class="bg-slate-500/20 text-slate-300 border border-slate-500/40 px-3 py-1 rounded-full text-[10px] font-bold inline-flex items-center gap-1.5">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                    Belum Perpanjang
                                                </span>
                                            @else
                                                <span class="bg-rose-500/20 text-rose-300 border border-rose-500/40 px-3 py-1 rounded-full text-[10px] font-bold inline-flex items-center gap-1.5">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span>
                                                    Belum Daftar
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-6 rounded-xl bg-blue-950/40 border border-blue-500/20 text-center text-xs text-blue-300/60">
                        Belum ada data scan kunjungan hari ini. Silakan uji coba tap kartu pada halaman Kiosk.
                    </div>
                @endif
            </section>

            <!-- Live Gate Traffic Tank & Command Center Terminal Console -->




        </main>
    </div>
</div>

<!-- Modal Kontrol Darurat & Mode Gerbang Cepat (1-Klik dari Dashboard) -->
<div id="quickEmergencyModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4 hidden">
    <div class="bg-[#091731] border border-rose-500/50 rounded-3xl w-full max-w-xl overflow-hidden shadow-2xl flex flex-col">
        <div class="bg-gradient-to-r from-rose-950/90 to-[#0B1E3F] p-4 sm:p-5 border-b border-rose-500/30 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-rose-500/20 border border-rose-400/40 flex items-center justify-center text-rose-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-black text-white uppercase tracking-wider">Kontrol Darurat &amp; Mode Gerbang Kiosk</h3>
                    <p class="text-[11px] text-rose-200/80">Langsung tayang di layar TV Kiosk dalam &le; 3 detik</p>
                </div>
            </div>
            <button type="button" onclick="closeQuickEmergencyModal()" class="w-8 h-8 rounded-xl bg-blue-950/70 hover:bg-rose-500/20 hover:text-rose-300 text-blue-300 border border-blue-500/30 flex items-center justify-center transition cursor-pointer text-lg font-bold">&times;</button>
        </div>

        <div class="p-5 space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-rose-300">Preset Pesan:</span>
                <button type="button" onclick="setDashEmergencyPreset('Perpustakaan tutup sementara 15 menit untuk istirahat/sterilisasi. Mohon menunggu dengan tertib.')" class="px-2.5 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500/30 border border-rose-400/30 text-[11px] font-semibold text-rose-200 cursor-pointer">Tutup Sementara</button>
                <button type="button" onclick="setDashEmergencyPreset('PERHATIAN DARURAT: Harap seluruh pengunjung segera menuju jalur evakuasi terdekat sesuai arahan petugas.')" class="px-2.5 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500/30 border border-rose-400/30 text-[11px] font-semibold text-rose-200 cursor-pointer">Evakuasi</button>
                <button type="button" onclick="setDashEmergencyPreset('Mohon maaf, gerbang dan sistem layanan perpustakaan sedang dalam pemeliharaan singkat.')" class="px-2.5 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500/30 border border-rose-400/30 text-[11px] font-semibold text-rose-200 cursor-pointer">Maintenance</button>
            </div>

            <div>
                <label class="block text-xs font-bold text-rose-200 uppercase tracking-wider mb-1.5">Pesan Pengumuman Darurat</label>
                <textarea id="dash-emergency-message" rows="3" class="w-full bg-slate-950/80 border border-rose-500/40 rounded-xl px-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-rose-400">{{ $kioskSetting->emergency_message ?: \App\Models\KioskSetting::DEFAULT_EMERGENCY_MESSAGE }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <button type="button" onclick="sendDashQuickRemote({ emergency_active: 1 })" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-500 hover:to-red-500 text-white font-black text-xs uppercase tracking-wider shadow-lg cursor-pointer">
                    Tayangkan Darurat Sekarang
                </button>
                <button type="button" onclick="sendDashQuickRemote({ emergency_active: 0 })" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-500/40 font-bold text-xs uppercase tracking-wider cursor-pointer">
                    Matikan Pengumuman Darurat
                </button>
            </div>

            <div class="pt-3 border-t border-blue-800/50">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-cyan-300 mb-2">Ganti Mode Gerbang Instan</span>
                <div class="grid grid-cols-3 gap-2">
                    <button type="button" onclick="sendDashQuickRemote({ gate_mode: 'normal' })" class="px-3 py-2 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/30 border border-emerald-500/40 text-emerald-200 text-[11px] font-bold cursor-pointer">Normal</button>
                    <button type="button" onclick="sendDashQuickRemote({ gate_mode: 'event_free' })" class="px-3 py-2 rounded-xl bg-amber-500/15 hover:bg-amber-500/30 border border-amber-500/40 text-amber-200 text-[11px] font-bold cursor-pointer">Event Bebas</button>
                    <button type="button" onclick="sendDashQuickRemote({ gate_mode: 'locked' })" class="px-3 py-2 rounded-xl bg-rose-500/15 hover:bg-rose-500/30 border border-rose-500/40 text-rose-200 text-[11px] font-bold cursor-pointer">Kunci Gerbang</button>
                </div>
            </div>

            <div id="dash-remote-feedback" class="hidden text-xs font-semibold px-3.5 py-2 rounded-xl border"></div>
        </div>
    </div>
</div>

<!-- Modal Tambah Menu Baru -->
<div id="tambahMenuModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4 hidden">
    <div class="bg-[#091731] border border-cyan-500/40 rounded-3xl w-full max-w-2xl overflow-hidden shadow-2xl shadow-cyan-950/50 flex flex-col transform transition-all my-auto max-h-[90vh]">
        <!-- Modal Header -->
        <div class="bg-gradient-to-r from-blue-900/80 to-[#0B1E3F] p-4 sm:p-5 border-b border-blue-500/30 flex items-center justify-between flex-shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-cyan-500/20 border border-cyan-400/40 flex items-center justify-center text-cyan-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-black text-white uppercase tracking-wider">Tambah Menu Signage Baru</h3>
                    <p class="text-[11px] text-cyan-300/80 font-normal">Isi formulir di bawah ini untuk menambahkan menu baru dan gambar slide pertamanya</p>
                </div>
            </div>
            <button type="button" onclick="closeTambahMenuModal()" class="w-8 h-8 rounded-xl bg-blue-950/70 hover:bg-rose-500/20 hover:text-rose-300 text-blue-300 border border-blue-500/30 flex items-center justify-center transition cursor-pointer text-lg font-bold">
                &times;
            </button>
        </div>

        <!-- Modal Body & Form -->
        <form id="tambahMenuForm" action="{{ route('admin.menus.store') }}" method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 overflow-hidden">
            @csrf
            <div class="p-5 sm:p-6 space-y-4 overflow-y-auto flex-1 custom-table-scrollbar">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-cyan-300 uppercase tracking-wider mb-2">Nomor Urut Menu *</label>
                        <input type="text" name="num" id="menu-num-input" value="{{ old('num') }}" required placeholder="Contoh: 10 atau 01" class="w-full bg-blue-950/80 border border-blue-500/30 rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-cyan-400">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-cyan-300 uppercase tracking-wider mb-2">Judul Menu Layanan *</label>
                        <input type="text" name="title" id="menu-title-input" value="{{ old('title') }}" required placeholder="Masukkan judul menu layanan" class="w-full bg-blue-950/80 border border-blue-500/30 rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-cyan-400">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-cyan-300 uppercase tracking-wider mb-2">Deskripsi Layanan</label>
                    <textarea name="desc" id="menu-desc-input" rows="2" placeholder="Tuliskan penjelasan singkat mengenai layanan ini..." class="w-full bg-blue-950/80 border border-blue-500/30 rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-cyan-400">{{ old('desc') }}</textarea>
                </div>

                <!-- Upload Gambar Slide Langkah Pertama dengan Live Preview -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-cyan-300 uppercase tracking-wider">Unggah Gambar Slide / Ilustrasi Pertama (Opsional)</label>

                    <label for="menu-image-input" class="group flex flex-col items-center justify-center border-2 border-dashed border-cyan-500/40 hover:border-cyan-400 rounded-2xl p-5 text-center bg-blue-950/40 hover:bg-blue-900/20 transition cursor-pointer">
                        <div id="menu-empty-prompt" class="flex flex-col items-center py-2">
                            <div class="w-12 h-12 rounded-2xl bg-cyan-500/10 text-cyan-400 flex items-center justify-center mb-2 group-hover:scale-110 transition">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 002-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </div>
                            <span class="text-xs font-bold text-white block">Klik di sini untuk memilih gambar slide pertama</span>
                            <span class="text-[10px] text-blue-300/70 block mt-0.5">Format JPG/PNG/WEBP (Rasio landscape 16:9, Max 5MB)</span>
                        </div>

                        <!-- Live Image Preview Box -->
                        <div id="menu-preview-wrapper" class="hidden w-full space-y-2">
                            <div class="relative w-full h-48 bg-blue-950/80 rounded-xl overflow-hidden border border-cyan-500/50 flex items-center justify-center shadow-inner">
                                <img id="menu-image-preview" src="" alt="Pratinjau Gambar Pertama" class="max-w-full max-h-full object-contain">
                            </div>
                            <div class="flex items-center justify-between text-[11px] bg-blue-900/60 px-3 py-1.5 rounded-lg border border-blue-500/30">
                                <span id="menu-file-name" class="font-medium text-cyan-200 truncate max-w-[200px]">nama_file.png</span>
                                <span id="menu-file-size" class="text-blue-300/70 font-mono text-[10px]">0 KB</span>
                            </div>
                            <span class="text-[10px] text-cyan-400 font-semibold block text-center">✓ Gambar berhasil dipilih! Klik kembali jika ingin mengganti gambar.</span>
                        </div>

                        <input type="file" id="menu-image-input" name="image" accept="image/*" class="hidden">
                    </label>
                </div>

                <div>
                    <label class="block text-xs font-bold text-cyan-300 uppercase tracking-wider mb-2">Teks Penjelasan Slide (Opsional)</label>
                    <input type="text" name="text" id="menu-text-input" value="{{ old('text') }}" placeholder="Teks instruksi langkah yang tampil di bawah gambar..." class="w-full bg-blue-950/80 border border-blue-500/30 rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-cyan-400">
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="bg-blue-950/50 p-4 border-t border-blue-500/20 flex items-center justify-end gap-3 flex-shrink-0">
                <button type="button" onclick="closeTambahMenuModal()" class="px-4 py-2.5 rounded-xl border border-blue-500/30 text-xs font-bold text-blue-200 hover:bg-blue-900/50 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-white font-bold text-xs transition shadow-lg shadow-cyan-500/20 border border-cyan-400/30 cursor-pointer flex items-center gap-2" style="background: linear-gradient(135deg, #06b6d4, #2563eb); color: #ffffff;">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
                    Simpan Data Menu
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Uji Coba Scanner Gerbang -->
<div id="scannerTestModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4 hidden">
    <div class="bg-[#091731] border border-cyan-500/40 rounded-3xl w-full max-w-lg overflow-hidden shadow-2xl shadow-cyan-950/50 flex flex-col transform transition-all">
        <!-- Modal Header -->
        <div class="bg-gradient-to-r from-blue-900/80 to-[#0B1E3F] p-4 sm:p-5 border-b border-blue-500/30 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-cyan-500/20 border border-cyan-400/40 flex items-center justify-center text-cyan-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-black text-white uppercase tracking-wider">Uji Coba Scanner Gerbang</h3>
                    <p class="text-[11px] text-cyan-300/80 font-normal">Uji coba pemindaian kartu gerbang & pencatatan riwayat log</p>
                </div>
            </div>
            <button type="button" id="close-scanner-modal-btn" class="w-8 h-8 rounded-xl bg-blue-950/70 hover:bg-rose-500/20 hover:text-rose-300 text-blue-300 border border-blue-500/30 flex items-center justify-center transition cursor-pointer text-lg font-bold">
                &times;
            </button>
        </div>

        <!-- Modal Body -->
        <div class="p-5 sm:p-6 space-y-4 max-h-[80vh] overflow-y-auto">
            <!-- Alert Hasil Scan Live -->
            <div id="adminScanAlert" class="hidden p-4 rounded-2xl border transition-all text-xs">
                <div class="flex items-start gap-3">
                    <div id="adminScanAlertIcon" class="w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5"></div>
                    <div class="flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <h4 id="adminScanAlertTitle" class="font-black text-sm uppercase"></h4>
                            <span id="adminScanAlertBadge" class="text-[10px] font-bold px-2 py-0.5 rounded-full border flex-shrink-0"></span>
                        </div>
                        <p id="adminScanAlertDesc" class="text-xs mt-1 opacity-90"></p>

                        <div class="mt-2.5 pt-2 border-t border-white/10 flex items-center justify-between">
                            <span class="text-[10px] opacity-75">Tersimpan di tabel `visitor_logs`</span>
                            <button type="button" onclick="window.location.reload();" class="text-[10px] font-bold text-cyan-300 hover:text-cyan-200 underline flex items-center gap-1 cursor-pointer">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                Segarkan tabel log sekarang
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Preset Skenario Uji Cepat -->
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-cyan-400 block mb-2.5">Pilih Skenario Uji Cepat:</span>
                <div class="space-y-2">
                    <!-- Skenario Farrel: Kartu Farrel Ariq Nadhil (Hijau - Aktif) -->
                    <button type="button" onclick="adminQuickScan('058945125E9200')" class="w-full text-left p-3 rounded-xl bg-cyan-500/10 hover:bg-cyan-500/20 border border-cyan-500/30 transition flex items-center justify-between cursor-pointer group">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-cyan-400 flex-shrink-0 animate-pulse"></span>
                            <div>
                                <div class="text-xs font-bold text-white group-hover:text-cyan-300 transition">Farrel Ariq Nadhil (NIM: 4342301035)</div>
                                <div class="text-[10px] text-cyan-400/80">Kode: 058945125E9200 | Status: Aktif (Bisa Masuk)</div>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-cyan-500/20 text-cyan-300 text-[10px] font-bold border border-cyan-500/30 group-hover:bg-cyan-500 group-hover:text-slate-950 transition">
                            Uji Farrel
                        </span>
                    </button>

                    <!-- Skenario KTP: Kartu Pengunjung KTP (Hijau - Aktif) -->
                    <button type="button" onclick="adminQuickScan('0452490A926C80')" class="w-full text-left p-3 rounded-xl bg-cyan-500/10 hover:bg-cyan-500/20 border border-cyan-500/30 transition flex items-center justify-between cursor-pointer group">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-cyan-400 flex-shrink-0 animate-pulse"></span>
                            <div>
                                <div class="text-xs font-bold text-white group-hover:text-cyan-300 transition">Pengunjung KTP (0452490A926C80)</div>
                                <div class="text-[10px] text-cyan-400/80">Kode: 0452490A926C80 | Status: Aktif (Bisa Masuk)</div>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-cyan-500/20 text-cyan-300 text-[10px] font-bold border border-cyan-500/30 group-hover:bg-cyan-500 group-hover:text-slate-950 transition">
                            Uji KTP
                        </span>
                    </button>

                    <!-- Skenario 1: Aktif (Hijau) -->
                    <button type="button" onclick="adminQuickScan('3312001001')" class="w-full text-left p-3 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition flex items-center justify-between cursor-pointer group">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-emerald-400 flex-shrink-0 animate-pulse"></span>
                            <div>
                                <div class="text-xs font-bold text-white group-hover:text-emerald-300 transition">Ahmad Farhan (NIM: 3312001001)</div>
                                <div class="text-[10px] text-emerald-400/80">Status: Aktif (Bisa Masuk)</div>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 text-[10px] font-bold border border-emerald-500/30 group-hover:bg-emerald-500 group-hover:text-slate-950 transition">
                            Uji Hijau
                        </span>
                    </button>

                    <!-- Skenario 2: Expired (Abu-abu) -->
                    <button type="button" onclick="adminQuickScan('3312001002')" class="w-full text-left p-3 rounded-xl bg-slate-500/10 hover:bg-slate-500/20 border border-slate-500/30 transition flex items-center justify-between cursor-pointer group">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-slate-400 flex-shrink-0"></span>
                            <div>
                                <div class="text-xs font-bold text-white group-hover:text-slate-300 transition">Budi Santoso (NIM: 3312001002)</div>
                                <div class="text-[10px] text-slate-400/80">Status: Kedaluwarsa (Belum Perpanjang)</div>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-slate-500/20 text-slate-300 text-[10px] font-bold border border-slate-500/30 group-hover:bg-slate-400 group-hover:text-slate-950 transition">
                            Uji Abu-abu
                        </span>
                    </button>

                    <!-- Skenario 3: Belum Daftar (Merah) -->
                    <button type="button" onclick="adminQuickScan('9999999999')" class="w-full text-left p-3 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 transition flex items-center justify-between cursor-pointer group">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-rose-500 flex-shrink-0"></span>
                            <div>
                                <div class="text-xs font-bold text-white group-hover:text-rose-300 transition">Kode Tidak Dikenal (NIM: 9999999999)</div>
                                <div class="text-[10px] text-rose-400/80">Status: Belum Daftar di Sistem</div>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-rose-500/20 text-rose-300 text-[10px] font-bold border border-rose-500/30 group-hover:bg-rose-500 group-hover:text-white transition">
                            Uji Merah
                        </span>
                    </button>
                </div>
            </div>

            <!-- Garis Pembatas -->
            <div class="relative flex py-1 items-center">
                <div class="flex-grow border-t border-blue-800/60"></div>
                <span class="flex-shrink mx-3 text-[10px] text-blue-300/60 uppercase font-bold tracking-wider">Atau Masukkan Manual / Tempel Barcode</span>
                <div class="flex-grow border-t border-blue-800/60"></div>
            </div>

            <!-- Manual Input Form -->
            <form id="adminManualScanForm" onsubmit="event.preventDefault(); adminExecuteScan();" class="space-y-3">
                <div>
                    <label for="adminInputScanner" class="block text-[11px] font-bold text-cyan-300 uppercase tracking-wider mb-1.5">Kode Kartu / NIM / RFID</label>
                    <div class="flex gap-2">
                        <input type="text" id="adminInputScanner" placeholder="Contoh: 3312001001 atau scan kartu..." class="flex-1 bg-blue-950/90 border border-blue-500/40 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-blue-300/40 focus:outline-none focus:border-cyan-400 font-mono">
                        <button type="submit" id="adminScanSubmitBtn" class="bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-white font-bold px-4 py-2.5 rounded-xl text-xs transition shadow-lg shadow-cyan-500/20 border border-cyan-400/30 cursor-pointer flex items-center gap-1.5 flex-shrink-0" style="background: linear-gradient(135deg, #06b6d4, #2563eb); color: #ffffff;">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <span>Kirim Scan</span>
                        </button>
                    </div>
                </div>
            </form>

            <div class="p-3 rounded-xl bg-blue-950/60 border border-blue-500/20 text-[11px] text-blue-200/70 flex items-start gap-2">
                <svg class="w-4 h-4 text-cyan-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span><strong>Info Hardware:</strong> Pada layar Kiosk publik, pengunjung dapat langsung menempelkan kartu KTP / RFID fisik ke scanner tanpa membuka form ini.</span>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="bg-blue-950/50 p-4 border-t border-blue-500/20 flex items-center justify-between">
            <span id="adminScanLoadingText" class="text-[11px] text-cyan-300 hidden flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-cyan-400 animate-ping"></span>
                Memproses scan ke server...
            </span>
            <button type="button" id="close-scanner-modal-footer-btn" class="ml-auto px-4 py-2 rounded-xl border border-blue-500/30 text-xs font-bold text-blue-200 hover:bg-blue-900/50 transition cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    const menuImageInput = document.getElementById('menu-image-input');
    const menuEmptyPrompt = document.getElementById('menu-empty-prompt');
    const menuPreviewWrapper = document.getElementById('menu-preview-wrapper');
    const menuImagePreview = document.getElementById('menu-image-preview');
    const menuFileName = document.getElementById('menu-file-name');
    const menuFileSize = document.getElementById('menu-file-size');

    if (menuImageInput) {
        menuImageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(evt) {
                    menuImagePreview.src = evt.target.result;
                    menuFileName.innerText = file.name;
                    menuFileSize.innerText = (file.size / 1024).toFixed(1) + ' KB';
                    menuEmptyPrompt.classList.add('hidden');
                    menuPreviewWrapper.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // Modal Tambah Menu Baru
    const tambahMenuModal = document.getElementById('tambahMenuModal');
    const tambahMenuForm = document.getElementById('tambahMenuForm');

    function openTambahMenuModal() {
        if (!tambahMenuModal) return;
        tambahMenuModal.classList.remove('hidden');
        const numInput = document.getElementById('menu-num-input');
        if (numInput) setTimeout(() => numInput.focus(), 100);
    }

    function closeTambahMenuModal() {
        if (!tambahMenuModal) return;
        tambahMenuModal.classList.add('hidden');
    }

    if (tambahMenuModal) {
        tambahMenuModal.addEventListener('click', function(e) {
            if (e.target === tambahMenuModal) {
                closeTambahMenuModal();
            }
        });
    }

    // Jika terjadi error validasi dari server (old input ada), buka modal otomatis
    @if($errors->any() && (old('num') || old('title') || old('desc') || old('text')))
        document.addEventListener('DOMContentLoaded', function() {
            openTambahMenuModal();
        });
    @endif

    const scannerModal = document.getElementById('scannerTestModal');
    const openScannerModalBtn = document.getElementById('open-scanner-modal-btn');
    const closeScannerModalBtn = document.getElementById('close-scanner-modal-btn');
    const closeScannerModalFooterBtn = document.getElementById('close-scanner-modal-footer-btn');
    const adminInputScanner = document.getElementById('adminInputScanner');
    const adminScanAlert = document.getElementById('adminScanAlert');
    const adminScanAlertIcon = document.getElementById('adminScanAlertIcon');
    const adminScanAlertTitle = document.getElementById('adminScanAlertTitle');
    const adminScanAlertBadge = document.getElementById('adminScanAlertBadge');
    const adminScanAlertDesc = document.getElementById('adminScanAlertDesc');
    const adminScanLoadingText = document.getElementById('adminScanLoadingText');

    let needReloadOnClose = false;

    function openScannerModal() {
        if (!scannerModal) return;
        scannerModal.classList.remove('hidden');
        if (adminInputScanner) {
            setTimeout(() => adminInputScanner.focus(), 100);
        }
    }

    function closeScannerModal() {
        if (!scannerModal) return;
        scannerModal.classList.add('hidden');
        if (needReloadOnClose) {
            window.location.reload();
        }
    }

    if (openScannerModalBtn) openScannerModalBtn.addEventListener('click', openScannerModal);
    if (closeScannerModalBtn) closeScannerModalBtn.addEventListener('click', closeScannerModal);
    if (closeScannerModalFooterBtn) closeScannerModalFooterBtn.addEventListener('click', closeScannerModal);

    if (scannerModal) {
        scannerModal.addEventListener('click', function(e) {
            if (e.target === scannerModal) {
                closeScannerModal();
            }
        });
    }

    function adminQuickScan(code) {
        if (adminInputScanner) adminInputScanner.value = code;
        adminExecuteScan(code);
    }

    function adminExecuteScan(customCode) {
        const code = (customCode || (adminInputScanner ? adminInputScanner.value : '')).trim();
        if (!code) {
            alert('Silakan masukkan atau pilih kode kartu / NIM terlebih dahulu.');
            return;
        }

        if (adminScanLoadingText) adminScanLoadingText.classList.remove('hidden');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        fetch('/api/scan', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ kode_scan: code })
        })
        .then(res => res.json())
        .then(data => {
            if (adminScanLoadingText) adminScanLoadingText.classList.add('hidden');
            needReloadOnClose = true;
            showAdminScanResult(data, code);
            // Trigger instant update pada live traffic & terminal
            fetchLiveTraffic();
        })
        .catch(err => {
            console.error('Scan error:', err);
            if (adminScanLoadingText) adminScanLoadingText.classList.add('hidden');
            showAdminScanResult({
                color: 'red',
                name: 'Gangguan Server',
                message: 'Gagal memproses pemindaian'
            }, code);
        });
    }

    function showAdminScanResult(data, rawCode) {
        if (!adminScanAlert) return;
        adminScanAlert.classList.remove('hidden');

        // Reset styling dasar
        adminScanAlert.className = 'p-4 rounded-2xl border transition-all text-xs ';

        if (data.color === 'green') {
            adminScanAlert.classList.add('bg-emerald-500/15', 'border-emerald-500/40', 'text-emerald-200');
            adminScanAlertIcon.className = 'w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0 bg-emerald-500/20 text-emerald-400';
            adminScanAlertIcon.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>';
            adminScanAlertTitle.innerText = data.name || 'Pengunjung Aktif';
            adminScanAlertBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full border bg-emerald-500/20 text-emerald-300 border-emerald-500/40';
            adminScanAlertBadge.innerText = 'BISA MASUK (HIJAU)';
            adminScanAlertDesc.innerText = `Kode [${rawCode}]: ${data.message}. Log kunjungan berhasil dicatat ke sistem.`;
        } else if (data.color === 'orange') {
            adminScanAlert.classList.add('bg-amber-500/15', 'border-amber-500/40', 'text-amber-200');
            adminScanAlertIcon.className = 'w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0 bg-amber-500/20 text-amber-400';
            adminScanAlertIcon.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>';
            adminScanAlertTitle.innerText = data.name || 'Jeda Akses';
            adminScanAlertBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full border bg-amber-500/20 text-amber-300 border-amber-500/40';
            adminScanAlertBadge.innerText = 'JEDA AKSES (COOLDOWN)';
            adminScanAlertDesc.innerText = `Kode [${rawCode}]: ${data.message}. Percobaan akses tercatat.`;
        } else if (data.color === 'gray') {
            adminScanAlert.classList.add('bg-slate-500/15', 'border-slate-500/40', 'text-slate-200');
            adminScanAlertIcon.className = 'w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0 bg-slate-500/20 text-slate-400';
            adminScanAlertIcon.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
            adminScanAlertTitle.innerText = data.name || 'Anggota Kedaluwarsa';
            adminScanAlertBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full border bg-slate-500/20 text-slate-300 border-slate-500/40';
            adminScanAlertBadge.innerText = 'BELUM PERPANJANG (ABU-ABU)';
            adminScanAlertDesc.innerText = `Kode [${rawCode}]: ${data.message}. Log kunjungan berhasil dicatat ke sistem.`;
        } else {
            adminScanAlert.classList.add('bg-rose-500/15', 'border-rose-500/40', 'text-rose-200');
            adminScanAlertIcon.className = 'w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0 bg-rose-500/20 text-rose-400';
            adminScanAlertIcon.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>';
            adminScanAlertTitle.innerText = data.name || 'Tidak Dikenal';
            adminScanAlertBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full border bg-rose-500/20 text-rose-300 border-rose-500/40';
            adminScanAlertBadge.innerText = 'BELUM DAFTAR (MERAH)';
            adminScanAlertDesc.innerText = `Kode [${rawCode}]: ${data.message}. Log kunjungan berhasil dicatat ke sistem.`;
        }
    }

    let liveTrafficPollingTimer = null;
    let autoScrollEnabled = true;
    let isUserInteractingScroll = false;
    let lastTerminalLogsSignature = null;
    let selectedHistoryDate = null; // null = Live mode (hari ini)
    const todayStr = '{{ date("Y-m-d") }}';

    // DOM Elements - Tank Controls & Badges
    const btnPrevDay = document.getElementById('btn-prev-day');
    const trafficDatePicker = document.getElementById('traffic-date-picker');
    const btnTodayLive = document.getElementById('btn-today-live');
    const tankModeBadge = document.getElementById('tank-mode-badge');
    const tankCapacityBadge = document.getElementById('tank-capacity-badge');
    const trafficTankLiquid = document.getElementById('traffic-tank-liquid');
    const tankCylinderElement = document.getElementById('tank-cylinder-element');
    const tankLayerGreen = document.getElementById('tank-layer-green');
    const tankLayerGray = document.getElementById('tank-layer-gray');
    const tankLayerRed = document.getElementById('tank-layer-red');
    const trafficTankPercentHud = document.getElementById('traffic-tank-percent-hud');
    const trafficTankCountHud = document.getElementById('traffic-tank-count-hud');

    // Stat counts & percentages
    const statBisaMasukCount = document.getElementById('stat-bisa-masuk-count');
    const statBisaMasukPct = document.getElementById('stat-bisa-masuk-pct');
    const statBelumPerpanjangCount = document.getElementById('stat-belum-perpanjang-count');
    const statBelumPerpanjangPct = document.getElementById('stat-belum-perpanjang-pct');
    const statBelumDaftarCount = document.getElementById('stat-belum-daftar-count');
    const statBelumDaftarPct = document.getElementById('stat-belum-daftar-pct');

    // Terminal elements
    const terminalBodyContainer = document.getElementById('terminal-body-container');
    const terminalLogEntries = document.getElementById('terminal-log-entries');
    const terminalLastSync = document.getElementById('terminal-last-sync');
    const terminalModeLabel = document.getElementById('terminal-mode-label');
    const btnTerminalScrollTop = document.getElementById('btn-terminal-scroll-top');
    const btnTerminalScrollBottom = document.getElementById('btn-terminal-scroll-bottom');

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatDateIndo(dateStr) {
        if (!dateStr) return '';
        const parts = dateStr.split('-');
        if (parts.length !== 3) return dateStr;
        const d = new Date(parts[0], parts[1] - 1, parts[2]);
        return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
    }

    // Polling live telemetry: berjalan di latar belakang setiap 3 detik
    let isDashLiveTrafficInFlight = false;

    function fetchLiveTraffic() {
        // Jika sedang dalam mode histori tanggal lain atau tab tersembunyi/masih in-flight, lewati
        if ((selectedHistoryDate && selectedHistoryDate !== todayStr) || document.hidden || isDashLiveTrafficInFlight) {
            return Promise.resolve();
        }

        isDashLiveTrafficInFlight = true;
        return fetch('/api/live-traffic', {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => {
            if (!res.ok) throw new Error('Status ' + res.status);
            return res.json();
        })
        .then(data => {
            // Jika dalam Live mode (hari ini), update tangki & terminal dengan data live hari ini
            if (!selectedHistoryDate || selectedHistoryDate === todayStr) {
                updateTrafficTank(data);
                updateTerminalLogs(data.recent_logs || []);
                const now = new Date();
                const timeStr = String(now.getHours()).padStart(2, '0') + ':' +
                                String(now.getMinutes()).padStart(2, '0') + ':' +
                                String(now.getSeconds()).padStart(2, '0');
                if (terminalLastSync) terminalLastSync.innerText = timeStr;
            }
        })
        .catch(err => {
            console.warn('Gagal sinkronisasi live traffic:', err);
        })
        .finally(() => {
            isDashLiveTrafficInFlight = false;
        });
    }

    // Mengambil data histori lengkap (tangki silinder + data log terminal console) sesuai tanggal
    function fetchHistoryTank(dateStr) {
        fetch(`/api/live-traffic?date=${encodeURIComponent(dateStr)}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => {
            if (!res.ok) throw new Error('Status ' + res.status);
            return res.json();
        })
        .then(data => {
            // Update tangki silinder & stat card sesuai data histori tanggal tersebut
            updateTrafficTank(data);

            // Update log data yang masuk ke command center terminal sesuai dengan tanggal histori!
            updateTerminalLogs(data.recent_logs || [], dateStr);

            if (terminalLastSync) {
                terminalLastSync.innerText = formatDateIndo(dateStr);
            }
        })
        .catch(err => {
            console.warn('Gagal memuat histori data trafik:', err);
        });
    }

    // Pergantian mode tanggal (Live vs Histori)
    function switchDateMode(newDateStr) {
        lastTerminalLogsSignature = null;
        autoScrollEnabled = true;
        if (!newDateStr || newDateStr === todayStr) {
            selectedHistoryDate = null;
            if (trafficDatePicker) trafficDatePicker.value = todayStr;
            if (btnTodayLive) btnTodayLive.classList.add('hidden');
            if (tankModeBadge) {
                tankModeBadge.innerText = 'Live Hari Ini';
                tankModeBadge.className = 'text-[9px] font-mono font-bold px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30';
            }
            if (terminalModeLabel) {
                terminalModeLabel.innerText = 'Live Stream';
                terminalModeLabel.className = 'text-emerald-300 font-medium';
            }
            fetchLiveTraffic();
        } else {
            selectedHistoryDate = newDateStr;
            if (trafficDatePicker) trafficDatePicker.value = newDateStr;
            if (btnTodayLive) btnTodayLive.classList.remove('hidden');
            const formatted = formatDateIndo(newDateStr);
            if (tankModeBadge) {
                tankModeBadge.innerText = 'Histori: ' + formatted;
                tankModeBadge.className = 'text-[9px] font-mono font-bold px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/30';
            }
            if (terminalModeLabel) {
                terminalModeLabel.innerText = 'Histori: ' + formatted;
                terminalModeLabel.className = 'text-amber-300 font-medium';
            }
            fetchHistoryTank(newDateStr);
        }
    }

    // Event listener navigasi histori
    if (btnPrevDay) {
        btnPrevDay.addEventListener('click', () => {
            const current = selectedHistoryDate || todayStr;
            const parts = current.split('-');
            const d = new Date(parts[0], parts[1] - 1, parts[2]);
            d.setDate(d.getDate() - 1);
            const yyyy = d.getFullYear();
            const mm = String(d.getMonth() + 1).padStart(2, '0');
            const dd = String(d.getDate()).padStart(2, '0');
            switchDateMode(`${yyyy}-${mm}-${dd}`);
        });
    }

    if (trafficDatePicker) {
        // Klik di mana saja pada kotak tanggal langsung membuka kalender pemilih tanggal
        trafficDatePicker.addEventListener('click', function() {
            try {
                if (typeof this.showPicker === 'function') {
                    this.showPicker();
                }
            } catch (err) {
                // Abaikan jika picker sudah terbuka
            }
        });

        // Dukungan aksesibilitas keyboard: tekan Enter atau Spasi untuk membuka kalender
        trafficDatePicker.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                try {
                    if (typeof this.showPicker === 'function') {
                        this.showPicker();
                    }
                } catch (err) {}
            }
        });

        trafficDatePicker.addEventListener('change', (e) => {
            if (e.target.value) {
                switchDateMode(e.target.value);
            }
        });
    }

    if (btnTodayLive) {
        btnTodayLive.addEventListener('click', () => {
            switchDateMode(todayStr);
        });
    }

    function updateTrafficTank(data) {
        const total = Number(data.total || 0);
        const capacityPct = Number(data.capacity_percentage || 0);

        if (tankCapacityBadge) tankCapacityBadge.innerText = capacityPct + '% Kapasitas';
        if (trafficTankPercentHud) trafficTankPercentHud.innerText = capacityPct + '% Kapasitas';
        if (trafficTankCountHud) trafficTankCountHud.innerText = `${total} Kunjungan`;

        // Atur proporsi layer warna di dalam liquid
        const pctGreen = Number(data.status_percentages?.bisa_masuk || 0);
        const pctGray = Number(data.status_percentages?.belum_perpanjang || 0);
        const pctRed = Number(data.status_percentages?.belum_daftar || 0);

        // Atur ketinggian silinder liquid menyesuaikan data secara dinamis
        if (trafficTankLiquid) {
            const waveWrapper = trafficTankLiquid.querySelector('.db-wave-wrapper');
            if (total === 0) {
                trafficTankLiquid.style.height = '0%';
                if (waveWrapper) waveWrapper.style.opacity = '0';
            } else {
                // Skala Ketinggian Tangki:
                // Base 14% agar cairan tampak di atas lengkungan kaca dasar silinder (36px pada silinder 280px).
                // 200 mahasiswa (50% kapasitas) pas mengisi 50% ketinggian silinder (14 + 50 * 0.72 = 50%).
                // 250 mahasiswa (62.5% kapasitas) mengisi ~60% ketinggian silinder (14 + 62.5 * 0.72 = ~59%).
                const visualHeight = Math.min(100, Math.round(14 + (capacityPct * 0.72)));
                trafficTankLiquid.style.height = visualHeight + '%';
                if (waveWrapper) waveWrapper.style.opacity = '1';
            }
        }

        // Atur proporsi layer warna di dalam liquid menggunakan flexbox
        if (tankLayerGreen) {
            if (pctGreen > 0) {
                tankLayerGreen.style.display = 'block';
                tankLayerGreen.style.flex = `${pctGreen} 1 0%`;
                tankLayerGreen.style.minHeight = '4px';
            } else {
                tankLayerGreen.style.display = 'none';
                tankLayerGreen.style.flex = '0 0 0%';
                tankLayerGreen.style.minHeight = '0px';
            }
        }

        if (tankLayerGray) {
            if (pctGray > 0) {
                tankLayerGray.style.display = 'block';
                tankLayerGray.style.flex = `${pctGray} 1 0%`;
                tankLayerGray.style.minHeight = '4px';
            } else {
                tankLayerGray.style.display = 'none';
                tankLayerGray.style.flex = '0 0 0%';
                tankLayerGray.style.minHeight = '0px';
            }
        }

        if (tankLayerRed) {
            if (pctRed > 0) {
                tankLayerRed.style.display = 'block';
                tankLayerRed.style.flex = `${pctRed} 1 0%`;
                tankLayerRed.style.minHeight = '4px';
            } else {
                tankLayerRed.style.display = 'none';
                tankLayerRed.style.flex = '0 0 0%';
                tankLayerRed.style.minHeight = '0px';
            }
        }

        // Sesuaikan warna gelombang (wave SVG) dengan layer status teratas yang aktif
        // Urutan tumpukan dari bawah ke atas: Red (bawah) -> Gray (tengah) -> Green (atas)
        const waveSvg = trafficTankLiquid ? trafficTankLiquid.querySelector('.db-wave-wrapper svg') : null;
        if (waveSvg) {
            if (pctGreen > 0) {
                waveSvg.setAttribute('class', 'w-full h-full text-emerald-400 fill-current opacity-85');
            } else if (pctGray > 0) {
                waveSvg.setAttribute('class', 'w-full h-full text-slate-400 fill-current opacity-85');
            } else if (pctRed > 0) {
                waveSvg.setAttribute('class', 'w-full h-full text-rose-500 fill-current opacity-85');
            }
        }

        // Efek Aura Berpendar jika kapasitas mencapai atau melebihi 100%
        if (tankCylinderElement) {
            if (capacityPct >= 100) {
                tankCylinderElement.classList.add('tank-full-aura');
            } else {
                tankCylinderElement.classList.remove('tank-full-aura');
            }
        }

        // Update Pill Statistik Angka & Persentase
        if (statBisaMasukCount) statBisaMasukCount.innerText = data.status_counts?.bisa_masuk ?? 0;
        if (statBisaMasukPct) statBisaMasukPct.innerText = pctGreen + '%';

        if (statBelumPerpanjangCount) statBelumPerpanjangCount.innerText = data.status_counts?.belum_perpanjang ?? 0;
        if (statBelumPerpanjangPct) statBelumPerpanjangPct.innerText = pctGray + '%';

        if (statBelumDaftarCount) statBelumDaftarCount.innerText = data.status_counts?.belum_daftar ?? 0;
        if (statBelumDaftarPct) statBelumDaftarPct.innerText = pctRed + '%';

        // Update kartu Keamanan Cooldown Hari Ini secara live (terpisah dari kunjungan valid)
        if (data.security_stats && data.is_today) {
            const cdCount = document.getElementById('dash-cooldown-count');
            const cdRatio = document.getElementById('dash-cooldown-ratio');
            if (cdCount) cdCount.innerText = data.security_stats.total_cooldown ?? 0;
            if (cdRatio) cdRatio.innerText = `${data.security_stats.anomaly_ratio ?? 0}% rasio anomali`;
        }

        // Update estimasi okupansi ruangan saat ini (Dwell-Time Decay)
        if (data.occupancy && data.is_today) {
            const occCount = document.getElementById('dash-occupancy-count');
            const occLabel = document.getElementById('dash-occupancy-label');
            if (occCount) occCount.innerText = `~${data.occupancy.estimated_count ?? 0} Orang`;
            if (occLabel) occLabel.innerText = `(${data.occupancy.status_label ?? 'Lengang'})`;
        }
    }

    function pollAdminHeartbeatStatus() {
        fetch('{{ route('admin.settings.heartbeat-status') }}', { headers: { 'Accept': 'application/json' } })
            .then(res => res.ok ? res.json() : null)
            .then(data => {
                if (!data || !data.heartbeat) return;
                const hb = data.heartbeat;
                const badge = document.getElementById('dash-hb-badge');
                const dot = document.getElementById('dash-hb-dot');
                const label = document.getElementById('dash-hb-label');
                const pending = document.getElementById('dash-hb-pending');
                const lastSeen = document.getElementById('dash-hb-last-seen');
                const sidebarHb = document.getElementById('dash-sidebar-hb');
                const gateModeEl = document.getElementById('dash-gate-mode');

                if (hb.is_online) {
                    if (badge) badge.className = 'px-2.5 py-0.5 rounded-full text-xs font-bold border inline-flex items-center gap-1.5 bg-emerald-500/20 text-emerald-300 border-emerald-500/40';
                    if (dot) dot.className = 'w-2 h-2 rounded-full bg-emerald-400 animate-pulse';
                    if (label) label.innerText = 'Online';
                    if (sidebarHb) sidebarHb.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span><span>TV Kiosk Online</span>';
                } else {
                    if (badge) badge.className = 'px-2.5 py-0.5 rounded-full text-xs font-bold border inline-flex items-center gap-1.5 bg-rose-500/20 text-rose-300 border-rose-500/40';
                    if (dot) dot.className = 'w-2 h-2 rounded-full bg-rose-400';
                    if (label) label.innerText = 'Offline';
                    if (sidebarHb) sidebarHb.innerHTML = '<span class="w-2 h-2 rounded-full bg-rose-400"></span><span>TV Kiosk Offline</span>';
                }

                if (pending) pending.innerText = `${hb.pending_offline_logs ?? 0} antrean offline`;
                if (lastSeen) lastSeen.innerText = hb.last_seen_text || 'Belum pernah terhubung';
                if (gateModeEl && data.settings) {
                    gateModeEl.innerText = String(data.settings.gate_mode || 'normal').replace('_', ' ').toUpperCase();
                    syncDashboardEmergencyBadge(data.settings);
                }
            })
            .catch(() => {});
    }

    function openQuickEmergencyModal() {
        const m = document.getElementById('quickEmergencyModal');
        if (m) m.classList.remove('hidden');
    }

    function closeQuickEmergencyModal() {
        const m = document.getElementById('quickEmergencyModal');
        if (m) m.classList.add('hidden');
    }

    function setDashEmergencyPreset(text) {
        const input = document.getElementById('dash-emergency-message');
        if (input) {
            input.value = text;
            input.focus();
        }
    }

    function syncDashboardEmergencyBadge(settings) {
        if (!settings) return;
        const badge = document.getElementById('dash-emergency-badge');
        const btn = document.getElementById('open-quick-emergency-btn');
        const gateModeEl = document.getElementById('dash-gate-mode');
        const isActive = !!settings.emergency_active;

        if (badge) {
            badge.classList.toggle('hidden', !isActive);
        }
        if (btn) {
            btn.innerText = isActive ? 'Darurat ON' : 'Darurat';
            btn.className = 'px-3 py-2 rounded-xl border text-xs font-bold cursor-pointer transition ' +
                (isActive ? 'bg-rose-600 hover:bg-rose-500 text-white border-rose-400 animate-pulse' : 'bg-rose-500/20 hover:bg-rose-500/35 text-rose-200 border-rose-500/40');
        }
        if (gateModeEl && settings.gate_mode) {
            gateModeEl.innerText = String(settings.gate_mode).replace('_', ' ').toUpperCase();
        }
    }

    async function sendDashQuickRemote(payload) {
        const msgInput = document.getElementById('dash-emergency-message');
        const feedback = document.getElementById('dash-remote-feedback');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const body = Object.assign({}, payload);
        if (Object.prototype.hasOwnProperty.call(body, 'emergency_active')) {
            body.emergency_message = (msgInput?.value || '').trim();
        }

        try {
            const res = await fetch('{{ route('admin.settings.quick-remote') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(body)
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal memperbarui status remote Kiosk.');
            }

            if (msgInput && data.settings?.emergency_message) {
                msgInput.value = data.settings.emergency_message;
            }
            syncDashboardEmergencyBadge(data.settings);

            if (typeof BroadcastChannel !== 'undefined') {
                try {
                    const ch = new BroadcastChannel('polibatam-kiosk-remote');
                    ch.postMessage({ settings: data.settings });
                    ch.close();
                } catch (e) {}
            }

            if (feedback) {
                feedback.classList.remove('hidden');
                if (Object.prototype.hasOwnProperty.call(body, 'emergency_active')) {
                    if (data.settings.emergency_active) {
                        feedback.className = 'text-xs font-semibold px-3.5 py-2 rounded-xl border bg-rose-500/20 border-rose-400/50 text-rose-200';
                        feedback.innerText = 'Pengumuman darurat AKTIF! Layar Kiosk langsung menampilkan pesan darurat.';
                    } else {
                        feedback.className = 'text-xs font-semibold px-3.5 py-2 rounded-xl border bg-emerald-500/20 border-emerald-400/50 text-emerald-200';
                        feedback.innerText = 'Pengumuman darurat DIMATIKAN.';
                    }
                } else {
                    feedback.className = 'text-xs font-semibold px-3.5 py-2 rounded-xl border bg-cyan-500/20 border-cyan-400/50 text-cyan-200';
                    feedback.innerText = `Mode gerbang berhasil diubah ke: ${String(data.settings.gate_mode).replace('_', ' ').toUpperCase()}.`;
                }
            }
        } catch (err) {
            if (feedback) {
                feedback.classList.remove('hidden');
                feedback.className = 'text-xs font-semibold px-3.5 py-2 rounded-xl border bg-amber-500/20 border-amber-400/50 text-amber-200';
                feedback.innerText = err.message || 'Terjadi kesalahan jaringan.';
            }
        }
    }

    setInterval(pollAdminHeartbeatStatus, 15000);

    let lastLatestLogId = null;

    // Pasang listener interaksi scroll agar scrollbar bisa ditekan tahan dan tidak lari-larian
    if (terminalBodyContainer) {
        terminalBodyContainer.addEventListener('scroll', () => {
            const distanceFromBottom = terminalBodyContainer.scrollHeight - terminalBodyContainer.scrollTop - terminalBodyContainer.clientHeight;
            // Jika user berada di posisi paling bawah (jarak <= 35px), aktifkan auto-scroll saat ada log baru.
            // Jika user sengaja scroll ke atas untuk membaca log sebelumnya, matikan auto-scroll agar tidak tersentak ke bawah.
            autoScrollEnabled = (distanceFromBottom <= 35);
        }, { passive: true });

        // Deteksi saat user menekan / menahan scrollbar atau area terminal
        terminalBodyContainer.addEventListener('mousedown', () => {
            isUserInteractingScroll = true;
        });

        terminalBodyContainer.addEventListener('touchstart', () => {
            isUserInteractingScroll = true;
        }, { passive: true });
    }

    window.addEventListener('mouseup', () => {
        setTimeout(() => {
            isUserInteractingScroll = false;
        }, 150);
    });

    window.addEventListener('touchend', () => {
        setTimeout(() => {
            isUserInteractingScroll = false;
        }, 150);
    });

    // Tombol Navigasi Scroll Cepat ke Atas & Bawah
    if (btnTerminalScrollTop && terminalBodyContainer) {
        btnTerminalScrollTop.addEventListener('click', () => {
            terminalBodyContainer.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    if (btnTerminalScrollBottom && terminalBodyContainer) {
        btnTerminalScrollBottom.addEventListener('click', () => {
            terminalBodyContainer.scrollTo({ top: terminalBodyContainer.scrollHeight, behavior: 'smooth' });
        });
    }

    function updateTerminalLogs(logs, historyDateStr = null) {
        if (!terminalLogEntries || !Array.isArray(logs)) return;

        // Signature unik untuk mendeteksi apakah data log benar-benar berubah
        const currentSignature = (historyDateStr || 'live') + ':' + logs.map(l => `${l.id || ''}_${l.time || ''}_${l.status || ''}`).join('|');
        if (currentSignature === lastTerminalLogsSignature) {
            // Data tidak berubah: jangan render ulang DOM dan jangan ubah posisi scroll sama sekali
            return;
        }
        lastTerminalLogsSignature = currentSignature;

        if (logs.length === 0) {
            const emptyMsg = historyDateStr
                ? `Tidak ada catatan scan pengunjung pada tanggal ${escapeHtml(formatDateIndo(historyDateStr))}.`
                : 'Belum ada aktivitas scan hari ini. Menunggu pemindaian kartu KTP / RFID / NIM...';
            terminalLogEntries.innerHTML = `
                <div class="text-cyan-400/50 text-[11px] italic py-6 text-center flex flex-col items-center justify-center gap-1.5">
                    <svg class="w-6 h-6 text-cyan-400/30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>${emptyMsg}</span>
                </div>
            `;
            return;
        }

        const newestLogId = logs[0]?.id;
        lastLatestLogId = newestLogId;

        // Urutkan dari terlama ke terbaru agar data mengalir ke bawah
        const sortedLogs = [...logs].reverse();

        let html = '';
        sortedLogs.forEach(log => {
            let statusBadge = '';
            if (log.status === 'Bisa Masuk') {
                statusBadge = `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 inline-flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>BISA MASUK</span>`;
            } else if (log.status === 'Ditunda (Tamu/Alumni)') {
                statusBadge = `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-fuchsia-500/20 text-fuchsia-200 border border-fuchsia-400/40 inline-flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-fuchsia-400"></span>DITUNDA (TAMU)</span>`;
            } else if (log.status === 'Ditolak (Gerbang Terkunci)') {
                statusBadge = `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/20 text-rose-200 border border-rose-400/40 inline-flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span>TERKUNCI</span>`;
            } else if (log.status === 'Ditolak (Cooldown)') {
                statusBadge = `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40 inline-flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>COOLDOWN</span>`;
            } else if (log.status === 'Belum Perpanjang') {
                statusBadge = `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-500/20 text-slate-300 border border-slate-500/40 inline-flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>EXPIRED</span>`;
            } else {
                statusBadge = `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/40 inline-flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span>BELUM DAFTAR</span>`;
            }

            html += `
                <div class="py-1 px-2 rounded flex flex-wrap items-center gap-2 hover:bg-cyan-950/40 transition border-b border-cyan-950/30 text-[11px]">
                    <span class="text-slate-400 font-mono text-[10px]">[${escapeHtml(log.time)}]</span>
                    <span class="text-amber-300 font-mono font-semibold">${escapeHtml(log.scanned_code)}</span>
                    <span class="text-white font-medium">${escapeHtml(log.name)}</span>
                    ${log.nim && log.nim !== '-' ? `<span class="text-blue-300/60 text-[10px]">(NIM: ${escapeHtml(log.nim)})</span>` : ''}
                    <span class="ml-auto">${statusBadge}</span>
                </div>
            `;
        });

        terminalLogEntries.innerHTML = html;

        // Hanya auto-scroll ke bawah jika diizinkan dan pengguna sedang tidak menahan scrollbar
        if (autoScrollEnabled && !isUserInteractingScroll && terminalBodyContainer) {
            terminalBodyContainer.scrollTop = terminalBodyContainer.scrollHeight;
        }
    }

    // Auto-scroll awal saat halaman dimuat
    if (terminalBodyContainer) {
        terminalBodyContainer.scrollTop = terminalBodyContainer.scrollHeight;
    }

    // Polling adaptif non-tumpang-tindih setiap 5 detik saat tab aktif
    function scheduleDashboardTrafficPoll(delayMs = 5000) {
        if (liveTrafficPollingTimer) clearTimeout(liveTrafficPollingTimer);
        liveTrafficPollingTimer = setTimeout(async () => {
            await fetchLiveTraffic();
            scheduleDashboardTrafficPoll(5000);
        }, delayMs);
    }

    fetchLiveTraffic();
    scheduleDashboardTrafficPoll(5000);
</script>
@endsection
