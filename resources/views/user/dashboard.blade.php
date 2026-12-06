<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SITANI.ID - Panel Petani Kopi</title>
    <link rel="icon" type="image/png" href="{{ asset('images/sitani.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        *, ::before, ::after {
            box-sizing: border-box;
        }
        input, select, textarea {
            box-sizing: border-box !important;
            max-width: 100% !important;
        }
        input[type="time"] {
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            appearance: none !important;
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
            background-color: #ffffff !important;
            min-height: 48px;
        }
        input[type="time"]::-webkit-date-and-time-value {
            text-align: left !important;
            min-height: 1.5em;
        }
    </style>
</head>
<body class="bg-stone-100 text-slate-800 antialiased">
    <div class="min-h-screen md:flex">
        <!-- Backdrop Mobile -->
        <div id="sidebarBackdrop" onclick="toggleSidebar()" class="fixed inset-0 z-30 hidden bg-slate-950/40 md:hidden"></div>

        <!-- SIDEBAR SEDERHANA -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col justify-between bg-emerald-950 text-emerald-50 shadow-2xl transition-transform duration-300 md:translate-x-0">
            <div>
                <!-- Header Sidebar -->
                <div class="flex items-center gap-3 border-b border-emerald-900/80 px-6 py-5">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-500 text-2xl text-white shadow-md">
                        <i class="fa-solid fa-seedling"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-black tracking-wide text-white">SITANI.ID</h1>
                        <p class="text-xs text-emerald-300 font-semibold">Panel Petani Kopi</p>
                    </div>
                    <button onclick="toggleSidebar()" class="ml-auto text-emerald-200 hover:text-white md:hidden" aria-label="Tutup menu">
                        <i class="fa-solid fa-xmark text-xl"></i>
                    </button>
                </div>

                <!-- Info Kebun Ringkas -->
                <div class="mx-4 mt-5 rounded-2xl bg-emerald-900/50 p-4 border border-emerald-800/60 text-xs">
                    <p class="text-emerald-300 font-medium">Lokasi Lahan:</p>
                    <p class="text-sm font-extrabold text-white mt-0.5">Kebun Kopi Air Naningan</p>
                    <div class="mt-2.5 flex items-center gap-2 text-emerald-200">
                        <span class="inline-block h-2 w-2 rounded-full {{ $device?->isOnline() ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400' }}"></span>
                        <span>Alat: <strong>{{ $deviceCode }}</strong> ({{ $device?->isOnline() ? 'Aktif' : 'Mati' }})</span>
                    </div>
                </div>

                <!-- Navigasi Menu Ramah Petani -->
                <nav class="space-y-2 p-4 mt-2">
                    <button id="nav-dashboard" onclick="switchTab('dashboard')" class="sidebar-btn flex w-full items-center gap-3 rounded-2xl bg-emerald-700 px-4 py-3.5 text-left font-bold text-white shadow-sm transition">
                        <i class="fa-solid fa-house w-6 text-center text-lg"></i>
                        <span class="text-sm">Kondisi Kebun & Pompa</span>
                    </button>
                    <button id="nav-jadwal" onclick="switchTab('jadwal')" class="sidebar-btn flex w-full items-center gap-3 rounded-2xl px-4 py-3.5 text-left font-semibold text-emerald-100 hover:bg-emerald-900 transition">
                        <i class="fa-regular fa-clock w-6 text-center text-lg"></i>
                        <span class="text-sm">Jadwal Siram Otomatis</span>
                    </button>
                    <button id="nav-cuaca" onclick="switchTab('cuaca')" class="sidebar-btn flex w-full items-center gap-3 rounded-2xl px-4 py-3.5 text-left font-semibold text-emerald-100 hover:bg-emerald-900 transition">
                        <i class="fa-solid fa-cloud-sun w-6 text-center text-lg"></i>
                        <span class="text-sm">Perkiraan Cuaca</span>
                    </button>
                </nav>
            </div>

            <!-- Bagian Bawah: Profil & Tombol Keluar -->
            <div class="border-t border-emerald-900/80 p-4">
                <div class="flex items-center gap-3 rounded-2xl bg-emerald-900/40 p-3 mb-2">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/20 text-emerald-300 font-black text-sm">
                        {{ strtoupper(substr(auth()->user()->name ?? 'P', 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-bold text-white">{{ auth()->user()->name ?? 'Pak Petani' }}</p>
                        <p class="text-[10px] text-emerald-300 font-medium">Pengelola Lahan</p>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl py-2.5 text-xs font-bold text-rose-300 hover:bg-rose-950/40 hover:text-rose-100 transition">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span>Keluar Akun</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- KONTEN UTAMA -->
        <main class="min-w-0 flex-1 md:ml-72 pb-24 md:pb-10">
            <!-- Header Atas Bersih -->
            <header class="sticky top-0 z-20 flex items-center justify-between border-b border-stone-200 bg-white/95 px-4 py-3.5 shadow-sm backdrop-blur md:px-8">
                <div class="flex items-center gap-3">
                    <button onclick="toggleSidebar()" class="rounded-xl border border-stone-200 p-2 text-slate-700 hover:bg-stone-50 md:hidden" aria-label="Buka menu">
                        <i class="fa-solid fa-bars text-lg"></i>
                    </button>
                    <div>
                        <h2 class="text-base font-black text-slate-900 md:text-lg">Kebun Kopi Air Naningan</h2>
                        <div class="flex items-center gap-2 text-xs text-slate-500">
                            <span id="badge-esp-status" class="inline-flex items-center gap-1.5 font-bold {{ $device?->isOnline() ? 'text-emerald-700' : 'text-rose-700' }}">
                                <span class="h-2.5 w-2.5 rounded-full {{ $device?->isOnline() ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500' }}"></span>
                                <span id="badge-esp-text">{{ $device?->isOnline() ? 'Sensor Terhubung' : 'Sensor Terputus (Offline)' }}</span>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <!-- Jam WIB Sederhana -->
                    <div class="rounded-xl bg-stone-100 px-3 py-1.5 text-xs font-bold text-slate-700">
                        <i class="fa-regular fa-clock text-emerald-700 mr-1.5"></i>
                        <span id="realtimeClock">{{ now()->timezone('Asia/Jakarta')->format('H:i:s') }} WIB</span>
                    </div>

                    <!-- Tombol Unduh Data Sederhana -->
                    <a href="{{ route('petani.exportCsv', ['device_code' => $deviceCode]) }}" class="hidden sm:inline-flex items-center gap-1.5 rounded-xl bg-stone-100 border border-stone-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-stone-200 transition">
                        <i class="fa-solid fa-file-arrow-down text-emerald-700"></i>
                        <span>Simpan Catatan</span>
                    </a>
                </div>
            </header>

            <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6 lg:p-8">

                @if (session('success'))
                    <div class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900 text-sm font-bold shadow-sm">
                        <i class="fa-solid fa-circle-check text-emerald-600 text-lg"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                <!-- ========================================================= -->
                <!-- TAB 1: KONDISI KEBUN & POMPA (HALAMAN UTAMA PETANI)       -->
                <!-- ========================================================= -->
                <section id="tab-dashboard" class="tab-content space-y-5">

                    <!-- 1. KARTU STATUS KONDISI TANAH UTAMA (TRAFFIC LIGHT BESAR) -->
                    <div id="heroStatusCard" class="rounded-3xl bg-emerald-600 p-6 text-white shadow-md transition-all">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <span class="rounded-full bg-white/20 px-3 py-1 text-xs font-black uppercase tracking-wider text-emerald-100">
                                    Status Lahan Saat Ini
                                </span>
                                <h3 id="soilSummaryTitle" class="mt-2 text-2xl sm:text-3xl font-black">
                                    Tanah Cukup Lembap
                                </h3>
                                <p id="soilSummaryDesc" class="mt-1 text-sm text-emerald-100 leading-relaxed max-w-xl">
                                    Kadar air tanah optimal untuk pohon kopi Robusta. Tanaman tidak kekurangan air.
                                </p>
                            </div>

                            <!-- Angka Kelembapan Besar -->
                            <div class="flex shrink-0 items-baseline gap-1 rounded-2xl bg-white/10 px-5 py-3 border border-white/15">
                                <span class="text-4xl sm:text-5xl font-black" id="hero-moisture-val">{{ $latestReading ? number_format($latestReading->moisture ?? 0, 1) : '25.0' }}</span>
                                <span class="text-lg font-bold text-emerald-200">% Air</span>
                            </div>
                        </div>
                    </div>

                    @php
                        $isPumpActiveInitial = (int) ($device->pump_status ?? 0) === 1;
                        $initRemainingSec = ($isPumpActiveInitial && $device->pump_turn_off_at) 
                            ? max(0, (int) now()->diffInSeconds($device->pump_turn_off_at, false)) 
                            : 0;
                        $initRemMin = ceil($initRemainingSec / 60);
                    @endphp

                    <!-- 2. KENDALI POMPA AIR (BESAR, JELAS, MUDAH DITEKAN) -->
                    <div class="rounded-3xl border border-stone-200 bg-white p-5 sm:p-6 shadow-sm">
                        <div class="flex items-center justify-between border-b border-stone-100 pb-4">
                            <div class="flex items-center gap-3">
                                <div id="pumpIconBox" class="flex h-12 w-12 items-center justify-center rounded-2xl {{ $isPumpActiveInitial ? 'bg-emerald-500 text-white animate-bounce' : 'bg-stone-100 text-slate-600' }} text-xl transition">
                                    <i class="fa-solid fa-faucet-drip"></i>
                                </div>
                                <div>
                                    <h4 class="text-base sm:text-lg font-extrabold text-slate-900">Kendali Pompa Siram</h4>
                                    <p id="pumpStatusSubtitle" class="text-xs text-slate-500">{{ $isPumpActiveInitial ? 'Pompa air sedang menyala dan mengalirkan air ke tanaman.' : 'Pompa saat ini dalam kondisi mati.' }}</p>
                                </div>
                            </div>
                            <span id="pumpStatusBadge" class="rounded-full {{ $isPumpActiveInitial ? 'bg-emerald-100 px-3 py-1.5 text-xs font-black text-emerald-800 animate-pulse' : 'bg-stone-100 px-3 py-1.5 text-xs font-black text-slate-600' }}">
                                {{ $isPumpActiveInitial ? 'SEDANG MENYIRAM' : 'MATI' }}
                            </span>
                        </div>

                        <!-- Tombol Siram Instan -->
                        <div class="mt-5 space-y-3">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold text-slate-600 uppercase tracking-wider">Pilih Waktu Siram Cepat:</p>
                                <span id="presetNotice" class="text-[11px] font-medium text-emerald-700">Durasi: 15 Menit terpilih</span>
                            </div>
                            <div class="grid grid-cols-3 gap-2.5">
                                <button type="button" id="btnPreset15" onclick="selectPresetDuration(15)" class="preset-btn flex flex-col items-center justify-center rounded-2xl p-3 transition active:scale-95 border-2 border-emerald-600 bg-emerald-700 text-white shadow-sm font-black">
                                    <span class="text-lg font-black">15</span>
                                    <span class="preset-label-sub text-[11px] font-bold text-emerald-100">Menit</span>
                                </button>
                                <button type="button" id="btnPreset30" onclick="selectPresetDuration(30)" class="preset-btn flex flex-col items-center justify-center rounded-2xl p-3 transition active:scale-95 border border-emerald-200/80 bg-emerald-50 text-emerald-900 hover:bg-emerald-100">
                                    <span class="text-lg font-black">30</span>
                                    <span class="preset-label-sub text-[11px] font-bold text-emerald-700">Menit</span>
                                </button>
                                <button type="button" id="btnPreset60" onclick="selectPresetDuration(60)" class="preset-btn flex flex-col items-center justify-center rounded-2xl p-3 transition active:scale-95 border border-emerald-200/80 bg-emerald-50 text-emerald-900 hover:bg-emerald-100">
                                    <span class="text-lg font-black">60</span>
                                    <span class="preset-label-sub text-[11px] font-bold text-emerald-700">Menit</span>
                                </button>
                            </div>

                            <!-- Live Countdown Box saat Pompa Nyala -->
                            <div id="pumpCountdownBox" class="{{ $isPumpActiveInitial ? '' : 'hidden' }} rounded-2xl bg-amber-50 border border-amber-200/80 p-3.5 flex items-center justify-between text-amber-900">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-500 text-white font-black text-sm animate-pulse">
                                        <i class="fa-solid fa-hourglass-half"></i>
                                    </div>
                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Sisa Waktu Siram:</p>
                                        <p class="text-xs font-medium text-amber-800">Mati otomatis saat waktu habis</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span id="pumpCountdownTimer" class="font-mono text-xl sm:text-2xl font-black text-amber-700 tracking-wider">
                                        {{ sprintf('%02d:%02d', floor($initRemainingSec / 60), $initRemainingSec % 60) }}
                                    </span>
                                </div>
                            </div>

                            <!-- Tombol Utama Stop / Start -->
                            <button id="mainPumpButton" onclick="toggleMainPump()" class="w-full flex items-center justify-center gap-2.5 rounded-2xl {{ $isPumpActiveInitial ? 'bg-rose-600 hover:bg-rose-700 shadow-rose-600/25' : 'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-600/20' }} py-4 text-white font-black text-base shadow-lg transition active:scale-[0.98]">
                                <i id="mainPumpIcon" class="fa-solid {{ $isPumpActiveInitial ? 'fa-stop' : 'fa-play' }}"></i>
                                <span id="mainPumpButtonText">{{ $isPumpActiveInitial ? 'HENTIKAN PENYIRAMAN (' . sprintf('%02d:%02d', floor($initRemainingSec / 60), $initRemainingSec % 60) . ')' : 'Nyalakan Pompa (15 Menit)' }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- 3. KARTU INDIKATOR KONDISI TANAH (BAHASA INDONESIA MUDAH) -->
                    <div>
                        <h4 class="text-sm font-extrabold text-slate-900 mb-3 px-1">Pemeriksaan Sensor Tanah (Soil 7-in-1):</h4>
                        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <!-- Kelembapan -->
                            <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center justify-between text-xs font-bold text-slate-500">
                                    <span>Air di Tanah</span>
                                    <i class="fa-solid fa-droplet text-blue-500"></i>
                                </div>
                                <p class="mt-2 text-2xl font-black text-slate-900">
                                    <span id="val-moisture">{{ $latestReading ? number_format($latestReading->moisture ?? 0, 1) : '25.0' }}</span>%
                                </p>
                                <p id="badge-moisture" class="mt-2 text-[11px] font-bold text-emerald-600">Cukup Air</p>
                            </div>

                            <!-- Suhu -->
                            <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center justify-between text-xs font-bold text-slate-500">
                                    <span>Suhu Tanah</span>
                                    <i class="fa-solid fa-temperature-half text-orange-500"></i>
                                </div>
                                <p class="mt-2 text-2xl font-black text-slate-900">
                                    <span id="val-temperature">{{ $latestReading ? number_format($latestReading->temperature ?? 0, 1) : '24.9' }}</span>°C
                                </p>
                                <p class="mt-2 text-[11px] font-bold text-emerald-600">Sejuk & Aman</p>
                            </div>

                            <!-- Kesuburan Pupuk (EC) -->
                            <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center justify-between text-xs font-bold text-slate-500">
                                    <span>Kadar Pupuk</span>
                                    <i class="fa-solid fa-bolt text-amber-500"></i>
                                </div>
                                <p class="mt-2 text-2xl font-black text-slate-900">
                                    <span id="val-ec">{{ $latestReading ? round($latestReading->ec ?? 0) : '136' }}</span>
                                    <span class="text-xs font-medium text-slate-400">µS</span>
                                </p>
                                <p class="mt-2 text-[11px] font-bold text-emerald-600">Hara Tersedia</p>
                            </div>

                            <!-- Keasaman Tanah (pH) -->
                            <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center justify-between text-xs font-bold text-slate-500">
                                    <span>Keasaman (pH)</span>
                                    <i class="fa-solid fa-flask text-purple-500"></i>
                                </div>
                                <p class="mt-2 text-2xl font-black text-slate-900">
                                    <span id="val-ph">{{ $latestReading ? number_format($latestReading->ph ?? 0, 1) : '5.2' }}</span>
                                </p>
                                <p class="mt-2 text-[11px] font-bold text-slate-600">pH Kopi Normal</p>
                            </div>
                        </div>
                    </div>

                    <!-- 4. RINCIAN UNSUR HARA NPK (BISA DILIPAT / ACCORDION SEDERHANA) -->
                    <div class="rounded-2xl border border-stone-200 bg-white p-4 sm:p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-extrabold text-slate-900 text-sm">Kandungan Pupuk Utama (N - P - K)</h4>
                                <p class="text-xs text-slate-500">Nutrisi pembentukan daun, bunga, dan buah kopi</p>
                            </div>
                            <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-800">mg/kg</span>
                        </div>
                        <div class="grid grid-cols-3 gap-3 mt-4 text-center">
                            <div class="rounded-xl bg-stone-50 p-3 border border-stone-200/60">
                                <p class="text-[11px] font-semibold text-slate-500">Nitrogen (N)</p>
                                <p class="text-xl font-black text-emerald-700 mt-1"><span id="val-nitrogen">{{ $latestReading ? round($latestReading->nitrogen ?? 0) : '0' }}</span></p>
                                <p class="text-[10px] text-slate-400 mt-0.5">Subur Daun</p>
                            </div>
                            <div class="rounded-xl bg-stone-50 p-3 border border-stone-200/60">
                                <p class="text-[11px] font-semibold text-slate-500">Fosfor (P)</p>
                                <p class="text-xl font-black text-teal-700 mt-1"><span id="val-phosphorus">{{ $latestReading ? round($latestReading->phosphorus ?? 0) : '22' }}</span></p>
                                <p class="text-[10px] text-slate-400 mt-0.5">Bunga & Akar</p>
                            </div>
                            <div class="rounded-xl bg-stone-50 p-3 border border-stone-200/60">
                                <p class="text-[11px] font-semibold text-slate-500">Kalium (K)</p>
                                <p class="text-xl font-black text-amber-700 mt-1"><span id="val-potassium">{{ $latestReading ? round($latestReading->potassium ?? 0) : '14' }}</span></p>
                                <p class="text-[10px] text-slate-400 mt-0.5">Bobot Biji</p>
                            </div>
                        </div>
                    </div>

                    <!-- 5. TENAGA SURYA & BATERAI KEBUN (DEYE PLTS) -->
                    <div class="rounded-3xl border border-amber-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-stone-100 pb-3">
                            <div class="flex items-center gap-2.5">
                                <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-amber-100 text-amber-600 text-base">
                                    <i class="fa-solid fa-solar-panel"></i>
                                </div>
                                <div>
                                    <h4 class="font-extrabold text-slate-900 text-sm">Tenaga Surya &amp; Baterai Kebun</h4>
                                    <p id="petani-plts-desc" class="text-xs text-slate-500">
                                        @if($latestPower)
                                            Daya inverter Deye 3.6kW • Update {{ ($latestPower->source_collected_at ?? $latestPower->created_at)->copy()->timezone('Asia/Jakarta')->format('H:i') }} WIB
                                        @else
                                            Menunggu sinkronisasi inverter PLTS Deye dari Admin.
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <span id="petani-plts-status" class="self-start sm:self-auto rounded-full bg-amber-50 px-3 py-1 text-xs font-black text-amber-800 border border-amber-200">
                                {{ $latestPower ? ($latestPower->battery_status === 'Charging' ? 'Sedang Mengisi' : ($latestPower->battery_status === 'Discharging' ? 'Sedang Dipakai' : 'Standby')) : 'Belum Terhubung' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-4">
                            <!-- Sisa Baterai -->
                            <div class="rounded-2xl bg-stone-50 p-3.5 border border-stone-200/70">
                                <div class="flex items-center justify-between text-xs font-bold text-slate-500">
                                    <span>Sisa Baterai</span>
                                    <i class="fa-solid fa-battery-three-quarters text-emerald-600"></i>
                                </div>
                                <p class="mt-1.5 text-2xl font-black text-slate-900">
                                    <span id="petani-plts-soc">{{ $latestPower?->battery_soc !== null ? round($latestPower->battery_soc) : '--' }}</span>%
                                </p>
                                <div class="mt-2 h-2 w-full rounded-full bg-stone-200 overflow-hidden">
                                    <div id="petani-plts-soc-bar" class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $latestPower?->battery_soc !== null ? min(100, max(0, $latestPower->battery_soc)) : 0 }}%;"></div>
                                </div>
                                <p class="mt-1.5 text-[11px] text-slate-500">Tegangan: <strong id="petani-plts-volt">{{ $latestPower?->battery_voltage !== null ? number_format($latestPower->battery_voltage, 1) : '--' }}</strong> V</p>
                            </div>

                            <!-- Pemasukan Baterai & Surya -->
                            <div class="rounded-2xl bg-emerald-50/60 p-3.5 border border-emerald-200/70">
                                <div class="flex items-center justify-between text-xs font-bold text-emerald-800">
                                    <span>Pemasukan Listrik</span>
                                    <i class="fa-solid fa-sun text-amber-500"></i>
                                </div>
                                <p class="mt-1.5 text-2xl font-black text-emerald-900">
                                    +<span id="petani-plts-charge">{{ $latestPower?->battery_charge_power !== null ? round($latestPower->battery_charge_power) : '--' }}</span> <span class="text-xs font-bold text-emerald-700">W</span>
                                </p>
                                <p class="mt-2 text-[11px] text-emerald-800">Panel Surya: <strong id="petani-plts-pv">{{ $latestPower?->pv_power !== null ? round($latestPower->pv_power) : '--' }}</strong> W</p>
                            </div>

                            <!-- Penggunaan Baterai & Pompa -->
                            <div class="rounded-2xl bg-amber-50/60 p-3.5 border border-amber-200/70">
                                <div class="flex items-center justify-between text-xs font-bold text-amber-800">
                                    <span>Pemakaian Listrik</span>
                                    <i class="fa-solid fa-bolt text-amber-600"></i>
                                </div>
                                <p class="mt-1.5 text-2xl font-black text-amber-900">
                                    -<span id="petani-plts-discharge">{{ $latestPower?->battery_discharge_power !== null ? round($latestPower->battery_discharge_power) : '--' }}</span> <span class="text-xs font-bold text-amber-700">W</span>
                                </p>
                                <p class="mt-2 text-[11px] text-amber-900">Beban/Pompa: <strong id="petani-plts-load">{{ $latestPower?->load_power !== null ? round($latestPower->load_power) : '--' }}</strong> W</p>
                            </div>
                        </div>
                    </div>

                    <!-- 6. GRAFIK KELEMBAPAN TANAH (SEDERHANA 24 JAM) -->
                    <div class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                            <div>
                                <h4 class="font-extrabold text-slate-900 text-sm">Riwayat Kelembapan Tanah (24 Jam Terakhir)</h4>
                                <p class="text-xs text-slate-500">Melihat kapan tanah mulai kering setelah disiram</p>
                            </div>
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700">
                                24 Jam
                            </span>
                        </div>
                        <div class="mt-4 h-56 w-full">
                            <canvas id="moistureChart"></canvas>
                        </div>
                    </div>
                </section>

                <!-- ========================================================= -->
                <!-- TAB 2: JADWAL SIRAM (SEDERHANA & RAMAH HP PETANI)         -->
                <!-- ========================================================= -->
                <section id="tab-jadwal" class="tab-content hidden space-y-4">

                    <!-- 1. KOTAK ATUR JAM SIRAM (SEDERHANA & CEPAT) -->
                    <div class="rounded-2xl border border-stone-200 bg-white p-4 sm:p-6 shadow-sm">
                        <div class="border-b border-stone-100 pb-3 mb-4">
                            <h3 class="text-base sm:text-lg font-black text-slate-900">Atur Jam Siram Otomatis</h3>
                            <p class="text-xs text-slate-600 mt-0.5">Pompa air akan menyala sendiri sesuai jam yang Anda atur tanpa perlu repot ke kebun.</p>
                        </div>

                        <!-- Pilihan Cepat Jam Siram (Tombol Besar Mudah Ditekan di HP) -->
                        <div class="mb-4">
                            <p class="text-xs font-bold text-slate-700 mb-2">Pilihan Cepat Waktu Siram:</p>
                            <div class="grid grid-cols-2 gap-2.5">
                                <button type="button" onclick="setSchedulePreset('06:30', '15')" class="p-3 rounded-xl bg-stone-50 hover:bg-emerald-50 active:bg-emerald-100 border border-stone-200 hover:border-emerald-300 text-left transition">
                                    <p class="text-xs font-black text-slate-900">Siram Pagi (06:30)</p>
                                    <p class="text-[11px] text-slate-600 mt-0.5">Durasi: 15 Menit</p>
                                </button>
                                <button type="button" onclick="setSchedulePreset('16:30', '15')" class="p-3 rounded-xl bg-stone-50 hover:bg-emerald-50 active:bg-emerald-100 border border-stone-200 hover:border-emerald-300 text-left transition">
                                    <p class="text-xs font-black text-slate-900">Siram Sore (16:30)</p>
                                    <p class="text-[11px] text-slate-600 mt-0.5">Durasi: 15 Menit</p>
                                </button>
                            </div>
                        </div>

                        <!-- Form Input Jam & Durasi -->
                        <form action="{{ route('petani.schedules.store') }}" method="POST" class="space-y-3.5">
                            @csrf
                            <input type="hidden" name="device_code" value="{{ $deviceCode ?? 'SITANI-01' }}">

                            <div class="space-y-3 sm:space-y-0 sm:grid sm:grid-cols-2 sm:gap-3">
                                <div class="w-full min-w-0">
                                    <label class="block text-xs font-bold text-slate-800 mb-1">
                                        Jam Siram (WIB):
                                    </label>
                                    <input type="time" id="inputScheduleTime" name="time" value="06:30" required
                                        class="w-full min-w-0 block rounded-xl border border-stone-300 bg-white px-3.5 py-3 text-base font-bold text-slate-900 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 focus:outline-none"
                                        style="box-sizing: border-box !important; width: 100% !important; max-width: 100% !important; min-width: 0 !important; display: block !important;">
                                    <p class="text-[11px] text-slate-500 mt-1">Contoh: 06:30 pagi atau 16:30 sore</p>
                                </div>

                                <div class="w-full min-w-0">
                                    <label class="block text-xs font-bold text-slate-800 mb-1">
                                        Berapa Lama Siram:
                                    </label>
                                    <select id="selectScheduleDuration" name="duration_minutes"
                                        class="w-full min-w-0 block rounded-xl border border-stone-300 bg-white px-3.5 py-3.5 text-base font-bold text-slate-900 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 focus:outline-none"
                                        style="box-sizing: border-box !important; width: 100% !important; max-width: 100% !important;">
                                        <option value="15" selected>15 Menit (Cukup / Disarankan)</option>
                                        <option value="20">20 Menit</option>
                                        <option value="30">30 Menit</option>
                                        <option value="45">45 Menit</option>
                                        <option value="60">60 Menit (1 Jam)</option>
                                    </select>
                                    <p class="text-[11px] text-slate-500 mt-1">Pompa mati sendiri jika waktu habis</p>
                                </div>
                            </div>

                            <button type="submit" class="w-full py-3.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 active:bg-emerald-900 text-white font-black text-sm shadow-sm transition active:scale-[0.99] text-center">
                                Simpan Jam Siram Ini
                            </button>
                        </form>
                    </div>

                    <!-- 2. DAFTAR JAM SIRAM YANG SUDAH DIBUAT -->
                    <div class="rounded-2xl border border-stone-200 bg-white p-4 sm:p-6 shadow-sm">
                        <div class="border-b border-stone-100 pb-3 mb-3 flex items-center justify-between">
                            <div>
                                <h3 class="text-base font-black text-slate-900">Daftar Jam Siram Lahan</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Jadwal yang tersimpan saat ini.</p>
                            </div>
                            <span class="text-xs font-bold text-emerald-800 bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200">
                                {{ count($schedules) }} Jadwal
                            </span>
                        </div>

                        <div class="space-y-3">
                            @forelse ($schedules as $sched)
                                @php
                                    $timeStr = substr($sched->time ?? '06:30', 0, 5);
                                @endphp
                                <div class="p-3.5 rounded-xl border {{ $sched->is_active ? 'bg-stone-50 border-stone-200' : 'bg-stone-100/70 border-stone-200' }}">
                                    <!-- Baris Atas: Jam Besar & Status -->
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <p class="text-2xl font-black text-slate-900 leading-none">
                                                {{ $timeStr }} <span class="text-xs font-bold text-slate-500">WIB</span>
                                            </p>
                                            <p class="text-xs text-slate-600 mt-1.5 font-medium">
                                                Menyiram selama: <strong class="text-slate-900 font-bold">{{ $sched->duration_minutes ?? 15 }} Menit</strong>
                                            </p>
                                        </div>
                                        <div>
                                            @if ($sched->is_active)
                                                <span class="inline-block px-3 py-1 rounded-lg text-xs font-black bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                    Aktif
                                                </span>
                                            @else
                                                <span class="inline-block px-3 py-1 rounded-lg text-xs font-bold bg-stone-200 text-slate-600">
                                                    Mati / Jeda
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Baris Bawah: Tombol Aksi HP (Jeda / Aktifkan & Hapus) -->
                                    <div class="mt-3 pt-2.5 border-t border-stone-200/80 flex items-center gap-2">
                                        <form action="{{ route('petani.schedules.toggle', $sched->id) }}" method="POST" class="flex-1">
                                            @csrf
                                            <button type="submit" class="w-full py-2.5 px-3 rounded-lg text-xs font-bold transition text-center active:scale-98 {{ $sched->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }}">
                                                {{ $sched->is_active ? 'Hentikan Sementara' : 'Nyalakan Jadwal' }}
                                            </button>
                                        </form>

                                        <form action="{{ route('petani.schedules.destroy', $sched->id) }}" method="POST" onsubmit="return confirm('Hapus jam siram {{ $timeStr }} WIB?')" class="shrink-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="py-2.5 px-4 rounded-lg text-xs font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition active:scale-98">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <div class="py-6 text-center text-slate-500 text-xs">
                                    Belum ada jam siram yang dibuat. Silakan pilih atau atur jam siram di atas.
                                </div>
                            @endforelse
                        </div>
                    </div>

                </section>

                <!-- ========================================================= -->
                <!-- TAB 3: CUACA HARI INI                                     -->
                <!-- ========================================================= -->
                <section id="tab-cuaca" class="tab-content hidden space-y-5">
                    <div class="rounded-3xl border border-stone-200 bg-white p-5 sm:p-6 shadow-sm">
                        <div class="border-b border-stone-100 pb-4 flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-black text-slate-900">Perkiraan Cuaca Kebun</h3>
                                <p class="text-xs text-slate-500">Air Naningan, Tanggamus (Membantu menentukan perlu siram atau tidak)</p>
                            </div>
                            <span id="weatherStatusBadge" class="rounded-full bg-emerald-50 text-emerald-700 px-3 py-1 text-xs font-bold">Cuaca Aktif</span>
                        </div>

                        <!-- 3 Kartu Cuaca Hari Ini -->
                        <div id="liveWeatherContainer" class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200/80">
                                <p class="text-xs text-slate-500 font-semibold">Suhu Udara</p>
                                <p class="text-2xl font-black text-slate-900 mt-1">26°C</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Air Naningan</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200/80">
                                <p class="text-xs text-slate-500 font-semibold">Peluang Hujan</p>
                                <p class="text-2xl font-black text-blue-700 mt-1">Rendah (15%)</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Kondisi Cerah</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200/80">
                                <p class="text-xs text-slate-500 font-semibold">Kelembapan Udara</p>
                                <p class="text-2xl font-black text-slate-900 mt-1">75%</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Kondisi Lembap</p>
                            </div>
                        </div>

                        <!-- Prakiraan Hari Mendatang -->
                        <div class="mt-6 border-t border-stone-100 pt-5">
                            <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-3">Prakiraan 5 Hari ke Depan:</h4>
                            <div id="dailyForecastContainer" class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                                <div class="col-span-full rounded-2xl bg-stone-50 p-4 text-center text-xs text-slate-400">Memuat prakiraan cuaca...</div>
                            </div>
                        </div>
                    </div>
                </section>

            </div>
        </main>
    </div>

    <!-- BOTTOM BAR MOBILE PETANI (HANYA 3 TOMBOL BESAR & JELAS) -->
    <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-3 border-t border-stone-200 bg-white/95 px-3 pt-1.5 shadow-[0_-8px_24px_rgba(15,23,42,0.06)] backdrop-blur md:hidden" style="padding-bottom: max(0.5rem, env(safe-area-inset-bottom));">
        <button onclick="switchTab('dashboard')" class="mobile-nav-btn flex min-h-14 flex-col items-center justify-center gap-1 rounded-2xl text-xs font-black text-emerald-800" data-tab="dashboard">
            <i class="fa-solid fa-house text-lg"></i>
            <span>Kebun Saya</span>
        </button>
        <button onclick="switchTab('jadwal')" class="mobile-nav-btn flex min-h-14 flex-col items-center justify-center gap-1 rounded-2xl text-xs font-semibold text-slate-500" data-tab="jadwal">
            <i class="fa-regular fa-clock text-lg"></i>
            <span>Jadwal Siram</span>
        </button>
        <button onclick="switchTab('cuaca')" class="mobile-nav-btn flex min-h-14 flex-col items-center justify-center gap-1 rounded-2xl text-xs font-semibold text-slate-500" data-tab="cuaca">
            <i class="fa-solid fa-cloud-sun text-lg"></i>
            <span>Cuaca</span>
        </button>
    </nav>

    <!-- JAVASCRIPT LOGIC REALTIME PETANI -->
    <script>
        const deviceCode = @json($deviceCode);
        let currentPumpStatus = {{ (int) ($device->pump_status ?? 0) }};
        let initialRemainingSec = {{ ($device->pump_turn_off_at && ($device->pump_status ?? 0) == 1) ? max(0, (int) now()->diffInSeconds($device->pump_turn_off_at, false)) : 0 }};
        let chartInstance = null;
        let isRequesting = false;
        let pumpCountdownInterval = null;
        let pumpRemainingSec = 0;

        // Jam Real-time WIB
        function updateClock() {
            const now = new Date();
            const options = { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
            const timeString = new Intl.DateTimeFormat('id-ID', options).format(now);
            const clockEl = document.getElementById('realtimeClock');
            if (clockEl) clockEl.innerText = timeString + ' WIB';
        }

        // Toggle Sidebar Mobile Drawer & Backdrop
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (sidebar) sidebar.classList.toggle('-translate-x-full');
            if (backdrop) backdrop.classList.toggle('hidden');
        }

        // FUNGSI GANTI TAB NAVIGASI PETANI (DASHBOARD, JADWAL, CUACA)
        function switchTab(tabName) {
            // Sembunyikan semua tab content
            document.querySelectorAll('.tab-content').forEach(tab => tab.classList.add('hidden'));

            // Tampilkan tab yang dipilih
            const targetTab = document.getElementById('tab-' + tabName);
            if (targetTab) {
                targetTab.classList.remove('hidden');
            }

            // Update styling tombol navigasi sidebar desktop
            document.querySelectorAll('.sidebar-btn').forEach(btn => {
                const isActive = btn.id === 'nav-' + tabName;
                if (isActive) {
                    btn.className = 'sidebar-btn flex w-full items-center gap-3 rounded-2xl bg-emerald-700 px-4 py-3.5 text-left font-bold text-white shadow-sm transition';
                } else {
                    btn.className = 'sidebar-btn flex w-full items-center gap-3 rounded-2xl px-4 py-3.5 text-left font-semibold text-emerald-100 hover:bg-emerald-900 transition';
                }
            });

            // Update styling tombol bottom nav mobile
            document.querySelectorAll('.mobile-nav-btn').forEach(btn => {
                const isActive = btn.dataset.tab === tabName;
                if (isActive) {
                    btn.className = 'mobile-nav-btn flex min-h-14 flex-col items-center justify-center gap-1 rounded-2xl text-xs font-black text-emerald-800';
                } else {
                    btn.className = 'mobile-nav-btn flex min-h-14 flex-col items-center justify-center gap-1 rounded-2xl text-xs font-semibold text-slate-500';
                }
            });

            // Tutup sidebar mobile jika sedang terbuka saat tab dipilih
            const sidebar = document.getElementById('sidebar');
            if (sidebar && !sidebar.classList.contains('-translate-x-full') && window.innerWidth < 768) {
                toggleSidebar();
            }

            // Simpan tab aktif ke localStorage dan URL agar saat reload halaman tetap di tab ini
            try {
                localStorage.setItem('sitani_petani_active_tab', tabName);
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tabName);
                window.history.replaceState({}, '', url.toString());
            } catch (e) {
                console.warn('Gagal menyimpan state tab:', e);
            }

            // Re-render chart jika kembali ke tab dashboard
            if (tabName === 'dashboard' && chartInstance) {
                setTimeout(() => chartInstance.resize(), 100);
            }
        }

        function formatTimeRemaining(totalSeconds) {
            const m = Math.floor(totalSeconds / 60);
            const s = totalSeconds % 60;
            return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
        }

        // Sinkronisasi countdown dari server — semua dashboard pakai waktu server yang sama
        function syncPumpCountdown(serverRemainingSeconds) {
            const rawSec = parseInt(serverRemainingSeconds, 10);
            pumpRemainingSec = (!isNaN(rawSec) && rawSec > 0) ? rawSec : (pumpRemainingSec > 0 ? pumpRemainingSec : 900);
            const box = document.getElementById('pumpCountdownBox');
            const timerEl = document.getElementById('pumpCountdownTimer');
            const btnText = document.getElementById('mainPumpButtonText');

            if (currentPumpStatus === 1) {
                if (box) box.classList.remove('hidden');
                if (timerEl) timerEl.textContent = formatTimeRemaining(pumpRemainingSec);
                if (btnText) btnText.textContent = `HENTIKAN PENYIRAMAN (${formatTimeRemaining(pumpRemainingSec)})`;

                if (!pumpCountdownInterval) {
                    pumpCountdownInterval = setInterval(() => {
                        if (pumpRemainingSec > 0) {
                            pumpRemainingSec--;
                            if (timerEl) timerEl.textContent = formatTimeRemaining(pumpRemainingSec);
                            if (btnText && currentPumpStatus === 1) {
                                btnText.textContent = `HENTIKAN PENYIRAMAN (${formatTimeRemaining(pumpRemainingSec)})`;
                            }
                        }
                        if (pumpRemainingSec <= 0) {
                            clearInterval(pumpCountdownInterval);
                            pumpCountdownInterval = null;
                            updatePumpControls(0);
                        }
                    }, 1000);
                }
            } else {
                if (pumpCountdownInterval) {
                    clearInterval(pumpCountdownInterval);
                    pumpCountdownInterval = null;
                }
                pumpRemainingSec = 0;
                if (box) box.classList.add('hidden');
            }
        }

        function stopPumpCountdown() {
            if (pumpCountdownInterval) {
                clearInterval(pumpCountdownInterval);
                pumpCountdownInterval = null;
            }
            pumpRemainingSec = 0;
            const box = document.getElementById('pumpCountdownBox');
            if (box) box.classList.add('hidden');
        }

        let selectedDuration = 15;

        function selectPresetDuration(minutes) {
            if (currentPumpStatus === 1) {
                // Jangan izinkan ubah durasi saat penyiraman sedang berlangsung!
                return;
            }
            selectedDuration = minutes;
            updatePresetButtonsUI(minutes);
            const btnText = document.getElementById('mainPumpButtonText');
            if (btnText && currentPumpStatus === 0) {
                btnText.textContent = `Nyalakan Pompa (${minutes} Menit)`;
            }
        }

        function updatePresetButtonsUI(activeMinutes) {
            [15, 30, 60].forEach(m => {
                const btn = document.getElementById(`btnPreset${m}`);
                if (!btn) return;
                const sub = btn.querySelector('.preset-label-sub');

                if (currentPumpStatus === 1) {
                    btn.className = 'preset-btn flex flex-col items-center justify-center rounded-2xl p-3 transition border border-stone-200 bg-stone-100 text-stone-400 opacity-60 cursor-not-allowed';
                    if (sub) sub.className = 'preset-label-sub text-[11px] font-bold text-stone-400';
                } else {
                    if (m === activeMinutes) {
                        btn.className = 'preset-btn flex flex-col items-center justify-center rounded-2xl p-3 transition active:scale-95 border-2 border-emerald-600 bg-emerald-700 text-white shadow-sm font-black';
                        if (sub) sub.className = 'preset-label-sub text-[11px] font-bold text-emerald-100';
                    } else {
                        btn.className = 'preset-btn flex flex-col items-center justify-center rounded-2xl p-3 transition active:scale-95 border border-emerald-200/80 bg-emerald-50 text-emerald-900 hover:bg-emerald-100';
                        if (sub) sub.className = 'preset-label-sub text-[11px] font-bold text-emerald-700';
                    }
                }
            });

            const notice = document.getElementById('presetNotice');
            if (notice) {
                if (currentPumpStatus === 1) {
                    notice.textContent = 'Penyiraman sedang berjalan';
                    notice.className = 'text-[11px] font-bold text-amber-600';
                } else {
                    notice.textContent = `Durasi: ${activeMinutes} Menit terpilih`;
                    notice.className = 'text-[11px] font-medium text-emerald-700';
                }
            }
        }

        // Update Tampilan Tombol Pompa & Countdown — sinkron antar semua dashboard
        function updatePumpControls(status, serverRemainingSeconds = null) {
            currentPumpStatus = Number(status) === 1 ? 1 : 0;
            const badge = document.getElementById('pumpStatusBadge');
            const subtitle = document.getElementById('pumpStatusSubtitle');
            const btn = document.getElementById('mainPumpButton');
            const btnText = document.getElementById('mainPumpButtonText');
            const icon = document.getElementById('mainPumpIcon');
            const iconBox = document.getElementById('pumpIconBox');

            if (currentPumpStatus === 1) {
                if (badge) {
                    badge.textContent = 'SEDANG MENYIRAM';
                    badge.className = 'rounded-full bg-emerald-100 px-3 py-1.5 text-xs font-black text-emerald-800 animate-pulse';
                }
                if (subtitle) {
                    subtitle.textContent = 'Pompa air sedang menyala dan mengalirkan air ke tanaman.';
                }
                if (btn) {
                    btn.className = 'w-full flex items-center justify-center gap-2.5 rounded-2xl bg-rose-600 hover:bg-rose-700 py-4 text-white font-black text-base shadow-lg shadow-rose-600/25 transition active:scale-[0.98]';
                }
                if (btnText) {
                    btnText.textContent = pumpRemainingSec > 0 ? `HENTIKAN PENYIRAMAN (${formatTimeRemaining(pumpRemainingSec)})` : 'HENTIKAN PENYIRAMAN';
                }
                if (icon) {
                    icon.className = 'fa-solid fa-stop';
                }
                if (iconBox) {
                    iconBox.className = 'flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-500 text-white text-xl animate-bounce';
                }
                updatePresetButtonsUI(selectedDuration);
                syncPumpCountdown(serverRemainingSeconds);
            } else {
                stopPumpCountdown();
                if (badge) {
                    badge.textContent = 'MATI';
                    badge.className = 'rounded-full bg-stone-100 px-3 py-1.5 text-xs font-black text-slate-600';
                }
                if (subtitle) {
                    subtitle.textContent = 'Pompa saat ini dalam kondisi mati.';
                }
                if (btn) {
                    btn.className = 'w-full flex items-center justify-center gap-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 py-4 text-white font-black text-base shadow-lg shadow-emerald-600/20 transition active:scale-[0.98]';
                }
                if (btnText) {
                    btnText.textContent = `Nyalakan Pompa (${selectedDuration} Menit)`;
                }
                if (icon) {
                    icon.className = 'fa-solid fa-play';
                }
                if (iconBox) {
                    iconBox.className = 'flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-slate-600 text-xl';
                }
                updatePresetButtonsUI(selectedDuration);
            }
        }

        async function triggerPump(status, durationMinutes = null) {
            const targetDuration = durationMinutes !== null ? durationMinutes : selectedDuration;
            // OPTIMISTIC UI: langsung ubah tombol seketika tanpa menunggu response server
            updatePumpControls(status, targetDuration * 60);

            try {
                const res = await fetch('/api/device/pump-control', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        device_code: deviceCode,
                        status: status ? 1 : 0,
                        duration_minutes: targetDuration,
                        trigger_type: 'Manual Petani',
                        user_name: '{{ auth()->user()->name ?? "Petani" }}'
                    })
                });
                const json = await res.json();
                if (json.status === 'success') {
                    const remainingSec = json.remaining_seconds || (targetDuration * 60);
                    updatePumpControls(status, remainingSec);
                } else {
                    alert(json.message || 'Gagal mengubah pompa.');
                }
            } catch (e) {
                console.error('Trigger pump error:', e);
            }
        }

        function toggleMainPump() {
            if (currentPumpStatus === 1) {
                triggerPump(0, 0);
            } else {
                triggerPump(1, selectedDuration);
            }
        }

        // Ambil Data Sensor Terbaru
        async function fetchSensorRealtime() {
            if (isRequesting) return;
            isRequesting = true;
            try {
                const res = await fetch(`/api/sensor/latest?device_code=${encodeURIComponent(deviceCode)}`, { cache: 'no-store' });
                const json = await res.json();
                
                // Update Badge Status ESP32 Online / Offline Real-time
                const isOnline = Boolean(json.is_online);
                const badge = document.getElementById('badge-esp-status');
                const badgeText = document.getElementById('badge-esp-text');
                if (badge && badgeText) {
                    const dot = badge.querySelector('span');
                    if (isOnline) {
                        badge.className = 'inline-flex items-center gap-1.5 font-bold text-emerald-700';
                        if (dot) dot.className = 'h-2.5 w-2.5 rounded-full bg-emerald-500 animate-pulse';
                        badgeText.textContent = 'Sensor Terhubung';
                    } else {
                        badge.className = 'inline-flex items-center gap-1.5 font-bold text-rose-700';
                        if (dot) dot.className = 'h-2.5 w-2.5 rounded-full bg-rose-500';
                        badgeText.textContent = 'Sensor Terputus (Offline)';
                    }
                }

                if (json.status === 'success') {
                    const d = json.data ? json.data : json;
                    const m = Number(d.moisture || 0);

                    // Hero Banner Update
                    document.getElementById('hero-moisture-val').textContent = m.toFixed(1);
                    document.getElementById('val-moisture').textContent = m.toFixed(1);
                    document.getElementById('val-temperature').textContent = Number(d.temperature || 0).toFixed(1);
                    document.getElementById('val-ph').textContent = Number(d.ph || 0).toFixed(1);
                    document.getElementById('val-ec').textContent = Math.round(d.ec || 0);
                    document.getElementById('val-nitrogen').textContent = Math.round(d.nitrogen || 0);
                    document.getElementById('val-phosphorus').textContent = Math.round(d.phosphorus || 0);
                    document.getElementById('val-potassium').textContent = Math.round(d.potassium || 0);

                    const hero = document.getElementById('heroStatusCard');
                    const heroTitle = document.getElementById('soilSummaryTitle');
                    const heroDesc = document.getElementById('soilSummaryDesc');
                    const badgeM = document.getElementById('badge-moisture');

                    if (m < 24) {
                        hero.className = 'rounded-3xl bg-amber-600 p-6 text-white shadow-md transition-all';
                        heroTitle.textContent = '⚠️ Tanah Kering - Perlu Disiram';
                        heroDesc.textContent = 'Kadar air tanah rendah di bawah batas ideal (24%). Disarankan menyiram tanaman 15-30 menit.';
                        badgeM.textContent = 'Kering';
                        badgeM.className = 'mt-2 text-[11px] font-bold text-amber-600';
                    } else if (m > 45) {
                        hero.className = 'rounded-3xl bg-blue-600 p-6 text-white shadow-md transition-all';
                        heroTitle.textContent = '💧 Tanah Sangat Basah';
                        heroDesc.textContent = 'Kandungan air tanah sangat tinggi. Tidak perlu disiram agar perakaran tidak busuk.';
                        badgeM.textContent = 'Basah';
                        badgeM.className = 'mt-2 text-[11px] font-bold text-blue-600';
                    } else {
                        hero.className = 'rounded-3xl bg-emerald-600 p-6 text-white shadow-md transition-all';
                        heroTitle.textContent = '✅ Tanah Cukup Air & Subur';
                        heroDesc.textContent = 'Kadar air tanah optimal untuk pohon kopi Robusta. Tanaman tumbuh sehat.';
                        badgeM.textContent = 'Cukup Air';
                        badgeM.className = 'mt-2 text-[11px] font-bold text-emerald-600';
                    }

                    if (json.plts) {
                        const p = json.plts;
                        const setVal = (id, v, d = null) => {
                            const el = document.getElementById(id);
                            if (el) el.textContent = (v !== null && v !== undefined) ? (d !== null ? Number(v).toFixed(d) : Math.round(Number(v))) : '--';
                        };
                        setVal('petani-plts-soc', p.battery_soc);
                        setVal('petani-plts-volt', p.battery_voltage, 1);
                        setVal('petani-plts-charge', p.battery_charge_power);
                        setVal('petani-plts-pv', p.pv_power);
                        setVal('petani-plts-discharge', p.battery_discharge_power);
                        setVal('petani-plts-load', p.load_power);

                        const socBar = document.getElementById('petani-plts-soc-bar');
                        if (socBar) {
                            const pct = p.battery_soc !== null && p.battery_soc !== undefined ? Math.min(100, Math.max(0, Number(p.battery_soc))) : 0;
                            socBar.style.width = `${pct}%`;
                            socBar.className = `h-full rounded-full transition-all ${pct < 25 ? 'bg-rose-500' : pct < 50 ? 'bg-amber-500' : 'bg-emerald-500'}`;
                        }
                        const statusEl = document.getElementById('petani-plts-status');
                        if (statusEl) {
                            const labelMap = { Charging: 'Sedang Mengisi', Discharging: 'Sedang Dipakai', Standby: 'Standby' };
                            statusEl.textContent = p.available ? (labelMap[p.battery_status] || 'Standby') : 'Belum Terhubung';
                        }
                        const descEl = document.getElementById('petani-plts-desc');
                        if (descEl && p.available && p.updated_at) {
                            descEl.textContent = `Daya inverter Deye 3.6kW • Update ${p.updated_at}`;
                        }
                    }

                    if (json.pump_status !== undefined) {
                        const isPumpOn = (Number(json.pump_status) === 1);
                        updatePumpControls(isPumpOn, json.remaining_seconds);
                    }
                }
            } catch (e) {
                console.error('Fetch error:', e);
            } finally {
                isRequesting = false;
            }
        }

        // Cek Status Pompa Realtime dari Server
        async function checkPumpStatus() {
            try {
                const res = await fetch(`/api/device/${encodeURIComponent(deviceCode)}/pump-status`, { cache: 'no-store' });
                const json = await res.json();
                if (json.status === 'success') {
                    const isOn = (json.pump_status === 1 || json.pump_status === '1');
                    updatePumpControls(isOn, json.remaining_seconds);
                }
            } catch (e) {
                console.error('Pump status check error:', e);
            }
        }

        // Grafik Sederhana 24 Jam
        function initChart() {
            const ctx = document.getElementById('moistureChart');
            if (!ctx) return;
            chartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Kelembapan Air (%)',
                        data: [],
                        borderColor: '#059669',
                        backgroundColor: 'rgba(5, 150, 105, 0.1)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 2.5,
                        pointRadius: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                        y: {
                            min: 0,
                            max: 100,
                            ticks: { callback: v => `${v}%`, font: { size: 10 } },
                            grid: { color: '#f1f5f9' }
                        }
                    }
                }
            });
        }

        async function updateChartRealtime() {
            if (!chartInstance) return;
            try {
                const res = await fetch(`/api/sensor/history?device_code=${encodeURIComponent(deviceCode)}&range=1d`, { cache: 'no-store' });
                const json = await res.json();
                if (json.status === 'success' && json.data) {
                    if (Array.isArray(json.data)) {
                        chartInstance.data.labels = json.data.map(r => r.time || r.recorded_at || '');
                        chartInstance.data.datasets[0].data = json.data.map(r => r.moisture || 0);
                    } else {
                        chartInstance.data.labels = json.labels || [];
                        chartInstance.data.datasets[0].data = json.data.moisture || [];
                    }
                    chartInstance.update();
                }
            } catch (e) {
                console.error('Chart error:', e);
            }
        }

        // Cuaca OpenMeteo Air Naningan
        async function fetchWeather() {
            const url = 'https://api.open-meteo.com/v1/forecast?latitude=-5.35&longitude=104.65&current=temperature_2m,relative_humidity_2m&daily=temperature_2m_max,temperature_2m_min,precipitation_probability_max&timezone=Asia%2FJakarta';
            try {
                const res = await fetch(url);
                const data = await res.json();
                if (data.daily) {
                    const days = data.daily.time.slice(0, 5);
                    document.getElementById('dailyForecastContainer').innerHTML = days.map((day, i) => `
                        <div class="rounded-2xl border border-stone-200 bg-stone-50 p-3 text-center">
                            <p class="text-[11px] font-bold text-slate-700">${i === 0 ? 'Hari ini' : new Date(day).toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric' })}</p>
                            <p class="text-base font-black text-emerald-800 mt-1">${data.daily.temperature_2m_max[i]}°C</p>
                            <p class="text-[10px] text-blue-700 font-bold mt-1 bg-blue-50 py-0.5 rounded-lg">Hujan ${data.daily.precipitation_probability_max[i]}%</p>
                        </div>
                    `).join('');
                }
            } catch (e) {
                console.error('Weather error:', e);
            }
        }

        function setSchedulePreset(time, duration) {
            const timeInput = document.getElementById('inputScheduleTime');
            const durationInput = document.getElementById('selectScheduleDuration');
            if (timeInput) timeInput.value = time;
            if (durationInput) durationInput.value = duration;
        }

        document.addEventListener('DOMContentLoaded', () => {
            updateClock();
            setInterval(updateClock, 1000);
            initChart();
            updatePumpControls(currentPumpStatus, initialRemainingSec);
            fetchSensorRealtime();
            updateChartRealtime();
            checkPumpStatus();
            fetchWeather();

            // Cek parameter tab di URL atau localStorage (agar saat refresh/reload tetap di tab yang sama)
            const urlParams = new URLSearchParams(window.location.search);
            const activeTab = urlParams.get('tab') || localStorage.getItem('sitani_petani_active_tab') || 'dashboard';
            if (activeTab) {
                switchTab(activeTab);
            }

            // Polling berkala
            setInterval(fetchSensorRealtime, 4000);
            setInterval(checkPumpStatus, 2000);
            setInterval(updateChartRealtime, 20000);
        });
    </script>
</body>
</html>
