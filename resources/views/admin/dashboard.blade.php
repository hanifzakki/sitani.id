<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SITANI.ID - Panel Admin Irigasi Cerdas Kopi Air Naningan</title>
    <link rel="icon" type="image/png" href="{{ asset('images/sitani.png') }}">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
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
            max-width: 100% !important;
            box-sizing: border-box !important;
            background-color: #ffffff !important;
        }
        input[type="time"]::-webkit-date-and-time-value {
            text-align: left !important;
            min-height: 1.5em;
        }
        /* Custom scrollbar halus untuk tabel dan kartu */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>

<body class="bg-slate-100 text-slate-800 antialiased selection:bg-emerald-500 selection:text-white">

    <div id="dashboardSection" class="min-h-screen flex bg-slate-100 text-slate-800 relative">

        <!-- BACKDROP MOBILE DRAWER -->
        <div id="sidebarBackdrop" onclick="toggleSidebar()" class="fixed inset-0 z-40 hidden bg-slate-950/50 backdrop-blur-sm md:hidden transition-opacity"></div>

        <!-- SIDEBAR ADMIN (DESKTOP & MOBILE DRAWER) -->
        <aside id="sidebar"
            class="fixed inset-y-0 left-0 z-50 w-72 bg-slate-900 text-slate-300 flex flex-col justify-between transform -translate-x-full md:translate-x-0 transition-transform duration-300 shadow-2xl border-r border-slate-800">
            <div>
                <!-- Brand Logo & Header Sidebar -->
                <div class="p-6 flex items-center justify-between border-b border-slate-800/80 bg-slate-950/40">
                    <div class="flex items-center space-x-3.5">
                        <div class="w-11 h-11 bg-gradient-to-br from-emerald-500 to-teal-600 text-white rounded-2xl flex items-center justify-center font-bold text-xl shadow-lg shadow-emerald-500/20">
                            <i class="fa-solid fa-seedling"></i>
                        </div>
                        <div>
                            <h1 class="font-black text-white tracking-wide text-lg flex items-center gap-1.5">
                                SITANI<span class="text-emerald-400">.ID</span>
                            </h1>
                            <span class="inline-flex items-center text-[10px] uppercase font-bold tracking-wider px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                Panel Administrator
                            </span>
                        </div>
                    </div>
                    <button onclick="toggleSidebar()" class="md:hidden text-slate-400 hover:text-white p-2 rounded-xl hover:bg-slate-800/60 transition" aria-label="Tutup menu">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <!-- Info Perangkat Aktif di Sidebar -->
                <div class="mx-4 mt-5 p-3.5 rounded-2xl bg-slate-800/60 border border-slate-700/60 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold text-slate-400">Node Lahan:</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1.5 animate-pulse"></span>
                            {{ $selectedDevice->device_code ?? 'SITANI-01' }}
                        </span>
                    </div>
                    <p class="text-xs font-bold text-white mt-1.5 truncate">{{ $selectedDevice->name ?? 'ESP32-S3 Kebun Robusta' }}</p>
                    <p class="text-[11px] text-slate-400 mt-0.5 truncate"><i class="fa-solid fa-location-dot text-emerald-400 mr-1"></i>{{ $selectedDevice->location ?? 'Air Naningan, Tanggamus' }}</p>
                </div>

                <!-- Navigasi Menu Sidebar -->
                <nav class="p-4 space-y-1.5 mt-2">
                    <button onclick="switchTab('dashboard')" id="nav-dashboard"
                        class="sidebar-btn w-full flex items-center space-x-3 px-4 py-3 bg-emerald-600 text-white rounded-2xl font-bold shadow-md shadow-emerald-600/20 transition text-sm text-left">
                        <i class="fa-solid fa-chart-pie w-5 text-center text-base"></i>
                        <span>Dashboard Utama</span>
                    </button>
                    <button onclick="switchTab('jadwal')" id="nav-jadwal"
                        class="sidebar-btn w-full flex items-center space-x-3 px-4 py-3 hover:bg-slate-800/80 rounded-2xl transition text-slate-400 text-sm font-semibold text-left">
                        <i class="fa-regular fa-clock w-5 text-center text-base"></i>
                        <span>Jadwal Otomatis</span>
                    </button>
                    <button onclick="switchTab('cuaca')" id="nav-cuaca"
                        class="sidebar-btn w-full flex items-center space-x-3 px-4 py-3 hover:bg-slate-800/80 rounded-2xl transition text-slate-400 text-sm font-semibold text-left">
                        <i class="fa-solid fa-cloud-sun w-5 text-center text-base"></i>
                        <span>Cuaca & Lingkungan</span>
                    </button>
                    <button onclick="switchTab('pengaturan')" id="nav-pengaturan"
                        class="sidebar-btn w-full flex items-center space-x-3 px-4 py-3 hover:bg-slate-800/80 rounded-2xl transition text-slate-400 text-sm font-semibold text-left">
                        <i class="fa-solid fa-sliders w-5 text-center text-base"></i>
                        <span>Pengaturan Alat</span>
                    </button>
                </nav>
            </div>

            <!-- Bagian Bawah: Profil Admin & Logout -->
            <div class="p-4 border-t border-slate-800/80 bg-slate-950/30">
                <div class="flex items-center space-x-3 px-3 py-2.5 rounded-2xl bg-slate-800/50 mb-3 border border-slate-700/50">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-emerald-500 to-teal-400 text-white flex items-center justify-center font-black text-xs shadow">
                        {{ strtoupper(substr(auth()->user()->name ?? 'AD', 0, 2)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-white truncate">{{ auth()->user()->name ?? 'Administrator' }}</p>
                        <p class="text-[10px] text-emerald-400 truncate">{{ auth()->user()->email ?? 'admin@sitani.id' }}</p>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="flex items-center justify-center space-x-2 px-4 py-2.5 w-full hover:bg-rose-500/10 hover:text-rose-400 text-slate-400 rounded-xl transition text-xs font-bold border border-transparent hover:border-rose-500/20">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span>Keluar Sistem</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- KONTEN UTAMA -->
        <main class="flex-1 flex flex-col min-h-screen overflow-y-auto md:ml-72 pb-24 md:pb-12">

            <!-- HEADER NAVBAR ATAS -->
            <header class="bg-white/90 backdrop-blur-md border-b border-slate-200/80 px-4 md:px-8 py-3.5 flex items-center justify-between sticky top-0 z-30 shadow-sm">
                <div class="flex items-center space-x-3">
                    <button onclick="toggleSidebar()"
                        class="md:hidden p-2 rounded-xl text-slate-700 hover:text-emerald-600 hover:bg-slate-100 focus:outline-none transition" aria-label="Buka navigasi">
                        <i class="fa-solid fa-bars text-lg"></i>
                    </button>
                    <div>
                        <div class="flex items-center space-x-2 flex-wrap">
                            <h2 id="pageTitle" class="text-sm sm:text-base md:text-lg font-black text-slate-900 tracking-tight">Kebun Kopi Head Unit Irigasi</h2>
                            <button type="button" id="header-plts-badge" onclick="switchTab('pengaturan'); setTimeout(() => document.getElementById('plts-config-section')?.scrollIntoView({behavior:'smooth'}), 180);"
                                class="hidden lg:inline-flex items-center px-2 py-0.5 bg-amber-50 hover:bg-amber-100 text-amber-800 text-[10px] font-bold rounded-md border border-amber-200 transition cursor-pointer"
                                title="Klik untuk melihat atau mengatur koneksi inverter PLTS Deye">
                                <i class="fa-solid fa-solar-panel text-amber-500 mr-1"></i>
                                <span id="header-plts-text">
                                    @if($latestPower && $latestPower->battery_soc !== null)
                                        PLTS: {{ round($latestPower->battery_soc) }}% • PV {{ round($latestPower->pv_power ?? 0) }}W
                                    @else
                                        PLTS: {{ $selectedDevice->hasPltsConfigured() ? 'Sinkronisasi...' : 'Hubungkan Deye' }}
                                    @endif
                                </span>
                            </button>
                        </div>
                        <div class="text-[11px] text-slate-500 flex flex-wrap items-center gap-1.5 mt-0.5">
                            <span>Sinkron: <strong id="text-last-seen" class="text-slate-700 font-bold">Memuat...</strong></span>
                            <span class="text-slate-300">•</span>
                            <!-- INDIKATOR ESP32 REALTIME -->
                            <span id="badge-esp-status" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 mr-1.5"></span> ESP32 Memeriksa...
                            </span>
                            <!-- INDIKATOR WIFI REALTIME -->
                            <span id="badge-wifi-status" class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                <i class="fa-solid fa-wifi mr-1 text-[9px]"></i> WiFi Memeriksa...
                            </span>
                            <!-- INDIKATOR POMPA HEADER -->
                            <span id="badge-pump-header" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 border border-rose-200">
                                <i class="fa-solid fa-faucet-drip mr-1 text-[9px]"></i> Pompa OFF
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center space-x-2 md:space-x-3">
                    <div class="hidden sm:flex items-center space-x-1.5 bg-slate-50 text-slate-700 px-3 py-1.5 rounded-xl text-xs font-bold border border-slate-200">
                        <i class="fa-regular fa-clock text-emerald-600"></i>
                        <span id="realtimeClock">00:00:00 WIB</span>
                    </div>

                    <!-- TOMBOL UNDUH CSV -->
                    <a id="btnExportCsvHeader" href="{{ route('admin.exportCsv', ['device_code' => $selectedDevice->device_code ?? 'SITANI-01']) }}"
                        class="flex items-center space-x-1.5 bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-xl text-xs font-bold shadow-sm transition active:scale-95"
                        title="Unduh seluruh riwayat pembacaan sensor tanah 7-in-1 ke file .CSV">
                        <i class="fa-solid fa-file-csv text-sm"></i>
                        <span class="hidden sm:inline">Export CSV</span>
                    </a>

                    <div class="w-9 h-9 md:w-10 md:h-10 rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-700 text-white flex items-center justify-center font-black text-xs shadow-md">
                        {{ strtoupper(substr(auth()->user()->name ?? 'AD', 0, 2)) }}
                    </div>
                </div>
            </header>

            <!-- KONTEN ISI HALAMAN -->
            <div class="p-3.5 sm:p-5 md:p-8 space-y-6 max-w-7xl w-full mx-auto">

                <!-- =============================================================== -->
                <!-- TAB 1: DASHBOARD UTAMA (SENSOR TANAH 7-IN-1 RS485 MODBUS)       -->
                <!-- =============================================================== -->
                <div id="tab-dashboard" class="tab-content space-y-6">

                    <!-- BANNER STATUS SISTEM REAL-TIME -->
                    <div id="statusBanner" class="bg-gradient-to-r from-emerald-50 via-teal-50 to-slate-50 border border-emerald-200/80 p-4 sm:p-5 rounded-3xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-emerald-950 shadow-sm">
                        <div class="flex items-start sm:items-center space-x-3.5">
                            <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-700 text-white flex items-center justify-center text-base shadow-md shadow-emerald-600/20 flex-shrink-0">
                                <i class="fa-solid fa-seedling"></i>
                            </div>
                            <div>
                                <div class="flex items-center space-x-2 flex-wrap">
                                    <h4 class="font-black text-slate-900 text-sm md:text-base">Monitoring Lahan Kopi Air Naningan ({{ $selectedDevice->device_code ?? 'SITANI-01' }})</h4>
                                    <span class="px-2 py-0.5 bg-emerald-600 text-white text-[10px] font-black rounded-lg">Modbus RS485 7-in-1</span>
                                </div>
                                <p id="actionStatusInfo" class="text-xs text-slate-600 mt-1 leading-relaxed">
                                    Sensor membaca kelembapan, suhu, EC, pH, dan NPK tanah secara otomatis setiap 30 detik tanpa data simulasi.
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center space-x-2 self-end sm:self-auto flex-shrink-0">
                            <span id="bannerPumpStatus" class="inline-flex items-center px-3 py-1.5 rounded-xl text-xs font-black bg-rose-100 text-rose-700 border border-rose-200">
                                <span class="w-2 h-2 rounded-full bg-rose-500 mr-1.5"></span> Pompa OFF
                            </span>
                            <button onclick="fetchDashboardData()" class="px-3 py-1.5 bg-white hover:bg-emerald-50 text-emerald-700 font-bold rounded-xl border border-emerald-300 transition text-xs shadow-sm flex items-center space-x-1 active:scale-95">
                                <i class="fa-solid fa-arrows-rotate text-[11px]"></i>
                                <span>Segarkan</span>
                            </button>
                        </div>
                    </div>

                    <!-- 7 PARAMETER UTAMA SENSOR SOIL 7-IN-1 RS485 MODBUS + 1 INSIGHT CARD -->
                    <div>
                        <div class="flex items-center justify-between mb-3 px-1">
                            <div>
                                <h3 class="font-black text-slate-900 text-base md:text-lg">Kondisi Tanah Perkebunan Kopi (7 Parameter)</h3>
                                <p class="text-xs text-slate-500">Hasil pembacaan probe Modbus RS485 pada kedalaman perakaran kopi Robusta (±20 cm).</p>
                            </div>
                            <span id="sensorDataStateBadge" class="text-[11px] font-bold text-slate-600 bg-white px-3 py-1 rounded-xl border border-slate-200 shadow-sm">
                                Menunggu data sensor
                            </span>
                        </div>

                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">

                            <!-- 1. KELEMBAPAN TANAH (% VWC) -->
                            <div class="bg-white p-4 sm:p-5 rounded-3xl shadow-sm border border-slate-200/80 flex flex-col justify-between hover:shadow-md hover:border-emerald-200 transition">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Kelembapan Air</span>
                                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm">
                                            <i class="fa-solid fa-droplet"></i>
                                        </div>
                                    </div>
                                    <div class="flex items-baseline space-x-1.5 mt-1">
                                        <h3 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                                            <span id="val-moisture">{{ $latestReading ? number_format($latestReading->moisture ?? 0, 1) : '0.0' }}</span>
                                        </h3>
                                        <span class="text-xs font-semibold text-slate-500">% VWC</span>
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-t border-slate-100">
                                    <div class="w-full bg-slate-100 h-2 rounded-full relative overflow-hidden mb-1.5">
                                        <div id="bar-moisture" class="bg-emerald-500 h-full rounded-full transition-all duration-500" style="width: {{ $latestReading ? min(100, max(0, $latestReading->moisture ?? 0)) : 0 }}%;"></div>
                                    </div>
                                    <div class="flex justify-between items-center text-[10px]">
                                        <span id="badge-moisture" class="font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-lg">Belum ada data</span>
                                        <span class="text-slate-400 font-semibold">Min: {{ $selectedDevice->soil_threshold ?? 45 }}%</span>
                                    </div>
                                </div>
                            </div>

                            <!-- 2. SUHU TANAH (°C) -->
                            <div class="bg-white p-4 sm:p-5 rounded-3xl shadow-sm border border-slate-200/80 flex flex-col justify-between hover:shadow-md hover:border-amber-200 transition">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Suhu Tanah</span>
                                        <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm">
                                            <i class="fa-solid fa-temperature-three-quarters"></i>
                                        </div>
                                    </div>
                                    <div class="flex items-baseline space-x-1.5 mt-1">
                                        <h3 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                                            <span id="val-temperature">{{ $latestReading ? number_format($latestReading->temperature ?? 0, 1) : '0.0' }}</span>
                                        </h3>
                                        <span class="text-xs font-semibold text-slate-500">°C</span>
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                                    <span id="badge-temperature" class="text-[10px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-lg">Belum ada data</span>
                                    <span class="text-[10px] text-slate-400 font-semibold">Target: 22-28°C</span>
                                </div>
                            </div>

                            <!-- 3. DAYA HANTAR LISTRIK / EC (µS/cm) -->
                            <div class="bg-white p-4 sm:p-5 rounded-3xl shadow-sm border border-slate-200/80 flex flex-col justify-between hover:shadow-md hover:border-blue-200 transition">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Daya Hantar (EC)</span>
                                        <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-sm">
                                            <i class="fa-solid fa-bolt"></i>
                                        </div>
                                    </div>
                                    <div class="flex items-baseline space-x-1.5 mt-1">
                                        <h3 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                                            <span id="val-ec">{{ $latestReading ? round($latestReading->ec ?? 0) : '0' }}</span>
                                        </h3>
                                        <span class="text-xs font-semibold text-slate-500">µS/cm</span>
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                                    <span id="badge-ec" class="text-[10px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-lg">Belum ada data</span>
                                    <span class="text-[10px] text-slate-400 font-semibold">300-1200</span>
                                </div>
                            </div>

                            <!-- 4. DERAJAT KEASAMAN (pH TANAH) -->
                            <div class="bg-white p-4 sm:p-5 rounded-3xl shadow-sm border border-slate-200/80 flex flex-col justify-between hover:shadow-md hover:border-purple-200 transition">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Keasaman (pH)</span>
                                        <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-sm">
                                            <i class="fa-solid fa-flask"></i>
                                        </div>
                                    </div>
                                    <div class="flex items-baseline space-x-1.5 mt-1">
                                        <h3 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                                            <span id="val-ph">{{ $latestReading ? number_format($latestReading->ph ?? 0, 1) : '0.0' }}</span>
                                        </h3>
                                        <span class="text-xs font-semibold text-slate-500">pH</span>
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                                    <span id="badge-ph" class="text-[10px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-lg">Belum ada data</span>
                                    <span class="text-[10px] text-slate-400 font-semibold">Ideal: 5.5-6.5</span>
                                </div>
                            </div>

                            <!-- 5. NITROGEN TANAH (N) -->
                            <div class="bg-white p-4 sm:p-5 rounded-3xl shadow-sm border border-slate-200/80 flex flex-col justify-between hover:shadow-md hover:border-emerald-200 transition">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Nitrogen (N)</span>
                                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-xs font-black">
                                            N
                                        </div>
                                    </div>
                                    <div class="flex items-baseline space-x-1.5 mt-1">
                                        <h3 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                                            <span id="val-nitrogen">{{ $latestReading ? round($latestReading->nitrogen ?? 0) : '0' }}</span>
                                        </h3>
                                        <span class="text-xs font-semibold text-slate-500">mg/kg</span>
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                                    <span id="badge-nitrogen" class="text-[10px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-lg">Belum ada data</span>
                                    <span class="text-[10px] text-slate-400 font-semibold">&gt;{{ $selectedDevice->nitrogen_target ?? 40 }}</span>
                                </div>
                            </div>

                            <!-- 6. FOSFOR TANAH (P) -->
                            <div class="bg-white p-4 sm:p-5 rounded-3xl shadow-sm border border-slate-200/80 flex flex-col justify-between hover:shadow-md hover:border-teal-200 transition">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Fosfor (P)</span>
                                        <div class="w-8 h-8 rounded-xl bg-teal-50 text-teal-700 flex items-center justify-center text-xs font-black">
                                            P
                                        </div>
                                    </div>
                                    <div class="flex items-baseline space-x-1.5 mt-1">
                                        <h3 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                                            <span id="val-phosphorus">{{ $latestReading ? round($latestReading->phosphorus ?? 0) : '0' }}</span>
                                        </h3>
                                        <span class="text-xs font-semibold text-slate-500">mg/kg</span>
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                                    <span id="badge-phosphorus" class="text-[10px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-lg">Belum ada data</span>
                                    <span class="text-[10px] text-slate-400 font-semibold">&gt;{{ $selectedDevice->phosphorus_target ?? 30 }}</span>
                                </div>
                            </div>

                            <!-- 7. KALIUM TANAH (K) -->
                            <div class="bg-white p-4 sm:p-5 rounded-3xl shadow-sm border border-slate-200/80 flex flex-col justify-between hover:shadow-md hover:border-amber-200 transition">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Kalium (K)</span>
                                        <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center text-xs font-black">
                                            K
                                        </div>
                                    </div>
                                    <div class="flex items-baseline space-x-1.5 mt-1">
                                        <h3 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                                            <span id="val-potassium">{{ $latestReading ? round($latestReading->potassium ?? 0) : '0' }}</span>
                                        </h3>
                                        <span class="text-xs font-semibold text-slate-500">mg/kg</span>
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                                    <span id="badge-potassium" class="text-[10px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-lg">Belum ada data</span>
                                    <span class="text-[10px] text-slate-400 font-semibold">&gt;{{ $selectedDevice->potassium_target ?? 50 }}</span>
                                </div>
                            </div>

                            <!-- 8. STATUS KESUBURAN KESELURUHAN (INSIGHT PETANI) -->
                            <div class="bg-gradient-to-br from-emerald-700 via-teal-800 to-slate-900 text-white p-4 sm:p-5 rounded-3xl shadow-sm flex flex-col justify-between relative overflow-hidden">
                                <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-white/5 rounded-full blur-xl pointer-events-none"></div>
                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-[11px] font-black text-emerald-300 uppercase tracking-wider">Analisis Nutrisi</span>
                                        <i class="fa-solid fa-wand-magic-sparkles text-emerald-300 text-xs"></i>
                                    </div>
                                    <h4 id="soilInsightTitle" class="text-base sm:text-lg font-black mt-1 leading-snug">Data belum tersedia</h4>
                                    <p id="soilInsightDescription" class="text-xs text-emerald-100/80 mt-1 line-clamp-2">Menunggu pembacaan sensor tanah.</p>
                                </div>
                                <div class="mt-3 pt-3 border-t border-emerald-600/40 flex items-center justify-between text-xs">
                                    <span class="font-bold text-emerald-200 text-[11px]">Rekomendasi:</span>
                                    <span id="soilInsightRecommendation" class="px-2.5 py-1 bg-white/15 backdrop-blur-sm rounded-lg text-[10px] font-black tracking-wide text-white">Belum tersedia</span>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- MONITORING ENERGI PLTS & BATERAI (DEYE OFF-GRID 3.6KW) -->
                    <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-sm border border-amber-200/80">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                            <div class="flex items-center space-x-2.5">
                                <div class="w-9 h-9 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center text-sm">
                                    <i class="fa-solid fa-solar-panel"></i>
                                </div>
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <h3 class="font-black text-slate-900 text-base">Energi PLTS &amp; Baterai (Deye Off-Grid 3.6kW)</h3>
                                        <span id="plts-battery-status-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-600 border border-slate-200">
                                            {{ $latestPower?->battery_status ?? 'Menunggu Data' }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500">SN Inverter: <span class="font-mono font-bold text-slate-700">{{ $selectedDevice->plts_inverter_sn ?? '2605282430' }}</span> • WiFi Logger: <span class="font-mono font-bold text-slate-700">{{ $selectedDevice->plts_logger_sn ?? '1245104467' }}</span></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span id="plts-updated-at" class="text-[11px] font-bold text-slate-500 bg-slate-50 px-3 py-1 rounded-xl border border-slate-200">
                                    @if($latestPower)
                                        Update: {{ ($latestPower->source_collected_at ?? $latestPower->created_at)->copy()->timezone('Asia/Jakarta')->format('d M, H:i') }} WIB
                                    @else
                                        {{ $selectedDevice->hasPltsConfigured() ? 'Menunggu jadwal tarik data...' : 'Belum terhubung Cloud API' }}
                                    @endif
                                </span>
                                <button type="button" id="plts-setup-cta" onclick="switchTab('pengaturan'); setTimeout(() => document.getElementById('plts-config-section')?.scrollIntoView({behavior:'smooth'}), 180);"
                                    class="{{ $selectedDevice->hasPltsConfigured() ? 'hidden' : '' }} px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white text-xs font-black rounded-xl transition shadow-sm flex items-center space-x-1.5">
                                    <i class="fa-solid fa-plug-circle-bolt text-[11px]"></i>
                                    <span>Hubungkan API</span>
                                </button>
                            </div>
                        </div>

                        <div id="plts-error-note" class="{{ empty($selectedDevice->plts_last_error) ? 'hidden' : '' }} mb-4 p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                            <i class="fa-solid fa-triangle-exclamation mr-1.5"></i>
                            <span id="plts-error-text">{{ $selectedDevice->plts_last_error }}</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                            <!-- 1. KAPASITAS BATERAI (SOC %) -->
                            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-200/80 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-500">
                                        <span>Sisa Kapasitas Baterai</span>
                                        <i class="fa-solid fa-battery-three-quarters text-emerald-600 text-sm"></i>
                                    </div>
                                    <div class="flex items-baseline space-x-1.5 mt-1.5">
                                        <span id="plts-soc-val" class="text-2xl sm:text-3xl font-black text-slate-900">{{ $latestPower?->battery_soc !== null ? round($latestPower->battery_soc, 1) : '--' }}</span>
                                        <span class="text-xs font-bold text-slate-500">% SOC</span>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden mb-1.5">
                                        <div id="plts-soc-bar" class="h-full bg-emerald-500 rounded-full transition-all duration-500" style="width: {{ $latestPower?->battery_soc !== null ? min(100, max(0, $latestPower->battery_soc)) : 0 }}%;"></div>
                                    </div>
                                    <div class="flex justify-between text-[11px] font-semibold text-slate-500">
                                        <span>Tegangan: <strong id="plts-voltage-val" class="text-slate-800">{{ $latestPower?->battery_voltage !== null ? number_format($latestPower->battery_voltage, 1) : '--' }}</strong> V</span>
                                        <span>Arus: <strong id="plts-current-val" class="text-slate-800">{{ $latestPower?->battery_current !== null ? number_format($latestPower->battery_current, 1) : '--' }}</strong> A</span>
                                    </div>
                                </div>
                            </div>

                            <!-- 2. PEMASUKAN BATERAI (CHARGING & PV) -->
                            <div class="p-4 rounded-2xl bg-emerald-50/50 border border-emerald-200/70 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between text-xs font-bold text-emerald-800">
                                        <span>Pemasukan ke Baterai</span>
                                        <i class="fa-solid fa-arrow-down text-emerald-600 text-sm"></i>
                                    </div>
                                    <div class="flex items-baseline space-x-1.5 mt-1.5">
                                        <span id="plts-charge-val" class="text-2xl sm:text-3xl font-black text-emerald-900">{{ $latestPower?->battery_charge_power !== null ? round($latestPower->battery_charge_power) : '--' }}</span>
                                        <span class="text-xs font-bold text-emerald-700">W Charging</span>
                                    </div>
                                </div>
                                <div class="mt-3 pt-2.5 border-t border-emerald-200/70 flex justify-between text-[11px] font-semibold text-emerald-800">
                                    <span>Panel Surya (PV): <strong id="plts-pv-val">{{ $latestPower?->pv_power !== null ? round($latestPower->pv_power) : '--' }}</strong> W</span>
                                    <span>Hari ini: <strong id="plts-daily-pv">{{ $latestPower?->daily_pv_kwh !== null ? number_format($latestPower->daily_pv_kwh, 2) : '--' }}</strong> kWh</span>
                                </div>
                            </div>

                            <!-- 3. PENGGUNAAN BATERAI (DISCHARGING & LOAD) -->
                            <div class="p-4 rounded-2xl bg-amber-50/50 border border-amber-200/70 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between text-xs font-bold text-amber-800">
                                        <span>Penggunaan Baterai</span>
                                        <i class="fa-solid fa-arrow-up text-amber-600 text-sm"></i>
                                    </div>
                                    <div class="flex items-baseline space-x-1.5 mt-1.5">
                                        <span id="plts-discharge-val" class="text-2xl sm:text-3xl font-black text-amber-900">{{ $latestPower?->battery_discharge_power !== null ? round($latestPower->battery_discharge_power) : '--' }}</span>
                                        <span class="text-xs font-bold text-amber-700">W Terpakai</span>
                                    </div>
                                </div>
                                <div class="mt-3 pt-2.5 border-t border-amber-200/70 flex justify-between text-[11px] font-semibold text-amber-900">
                                    <span>Beban/Pompa: <strong id="plts-load-val">{{ $latestPower?->load_power !== null ? round($latestPower->load_power) : '--' }}</strong> W</span>
                                    <span>Hari ini: <strong id="plts-daily-load">{{ $latestPower?->daily_load_kwh !== null ? number_format($latestPower->daily_load_kwh, 2) : '--' }}</strong> kWh</span>
                                </div>
                            </div>

                            <!-- 4. RINGKASAN SIKLUS HARIAN BATERAI -->
                            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-200/80 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-500">
                                        <span>Energi Baterai Harian</span>
                                        <i class="fa-solid fa-bolt-lightning text-amber-500 text-sm"></i>
                                    </div>
                                    <div class="mt-2 space-y-1.5 text-xs">
                                        <div class="flex justify-between">
                                            <span class="text-slate-500">Masuk (Charge):</span>
                                            <strong class="text-emerald-700"><span id="plts-daily-charge">{{ $latestPower?->daily_charge_kwh !== null ? number_format($latestPower->daily_charge_kwh, 2) : '--' }}</span> kWh</strong>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-slate-500">Keluar (Discharge):</span>
                                            <strong class="text-amber-700"><span id="plts-daily-discharge">{{ $latestPower?->daily_discharge_kwh !== null ? number_format($latestPower->daily_discharge_kwh, 2) : '--' }}</span> kWh</strong>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-3 pt-2 border-t border-slate-200 flex items-center justify-between text-[11px]">
                                    <span class="text-slate-500">Status Inverter:</span>
                                    <span id="plts-device-state" class="font-bold text-slate-700">{{ $latestPower?->device_state ?? ($selectedDevice->hasPltsConfigured() ? 'Terjadwal (2 mnt)' : 'Belum Aktif') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BAGIAN TENGAH: GRAFIK TELEMETRI & KENDALI POMPA REALTIME -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 md:gap-6">

                        <!-- GRAFIK RIWAYAT SENSOR 7-IN-1 (CHART.JS) -->
                        <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-sm border border-slate-200/80 lg:col-span-2 flex flex-col justify-between">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <h3 class="text-base font-black text-slate-900">Grafik Telemetri Sensor Modbus</h3>
                                        <span class="px-2.5 py-0.5 bg-emerald-100 text-emerald-800 rounded-full text-[10px] font-black flex items-center gap-1">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span> LIVE
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">Pantau tren kelembapan, suhu, dan nutrisi secara akurat.</p>
                                </div>

                                <!-- FILTER PARAMETER & WAKTU -->
                                <div class="flex flex-wrap items-center gap-2">
                                    <!-- Parameter Metric Selector -->
                                    <select id="chartMetricSelector" onchange="changeChartMetric(this.value)" class="text-xs font-bold text-slate-700 bg-slate-50 border border-slate-300 rounded-xl px-2.5 py-1.5 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                        <option value="moisture">Kelembapan Air (% VWC)</option>
                                        <option value="temperature">Suhu Tanah (°C)</option>
                                        <option value="ec">Daya Hantar EC (µS/cm)</option>
                                        <option value="ph">Derajat Keasaman (pH)</option>
                                        <option value="npk">Hara NPK (N, P, K)</option>
                                        <option value="plts_soc">Baterai PLTS (% SOC)</option>
                                        <option value="plts_power">Daya PLTS: PV, Charge &amp; Pakai (W)</option>
                                    </select>

                                    <!-- Filter Rentang Waktu: 1 Hari, 7 Hari, 1 Bulan -->
                                    <div class="inline-flex p-1 bg-slate-100 rounded-xl border border-slate-200">
                                        <button type="button" id="btnFilter1d" onclick="setChartRange('1d')" class="px-3 py-1 rounded-lg text-xs font-black transition bg-emerald-600 text-white shadow-sm">
                                            1 Hari
                                        </button>
                                        <button type="button" id="btnFilter7d" onclick="setChartRange('7d')" class="px-3 py-1 rounded-lg text-xs font-bold transition text-slate-600 hover:text-slate-900">
                                            7 Hari
                                        </button>
                                        <button type="button" id="btnFilter30d" onclick="setChartRange('30d')" class="px-3 py-1 rounded-lg text-xs font-bold transition text-slate-600 hover:text-slate-900">
                                            1 Bulan
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="relative h-64 sm:h-72 w-full">
                                <canvas id="moistureChart"></canvas>
                            </div>
                        </div>

                        <!-- KENDALI POMPA BOOSTER -->
                        <div id="pumpControlCard" class="bg-white p-5 sm:p-6 rounded-3xl shadow-sm border-2 border-rose-300 flex flex-col justify-between transition-all duration-300">
                            <div>
                                <div class="flex justify-between items-center mb-3">
                                    <div class="flex items-center space-x-2.5">
                                        <div id="pumpIconBox" class="w-9 h-9 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center text-sm">
                                            <i class="fa-solid fa-faucet-drip"></i>
                                        </div>
                                        <div>
                                            <h3 class="font-black text-base text-slate-900">Kendali Pompa</h3>
                                            <span class="text-[10px] text-slate-400 font-bold uppercase">Booster Irigasi</span>
                                        </div>
                                    </div>
                                    <!-- BADGE STATUS POMPA -->
                                    <span id="pumpStatusBadge" class="px-3 py-1 bg-rose-100 text-rose-700 text-xs font-black rounded-full border border-rose-200 flex items-center">
                                        <span class="w-2 h-2 rounded-full bg-rose-500 inline-block mr-1.5"></span>
                                        Pompa MATI (OFF)
                                    </span>
                                </div>

                                <p id="pumpStatusSubtitle" class="text-xs text-slate-500 mb-4 leading-relaxed">
                                    Sistem irigasi tetes saat ini dalam keadaan tidak menyiram. Nyalakan pompa manual atau pilih preset durasi.
                                </p>

                                <!-- PRESET TOMBOL DURASI CEPAT -->
                                <div class="flex items-center justify-between mb-2">
                                    <label class="block text-xs font-bold text-slate-700">Pilih Preset Durasi:</label>
                                    <span id="adminPresetNotice" class="text-[11px] font-medium text-emerald-700">Durasi: 15 menit terpilih</span>
                                </div>
                                <div class="grid grid-cols-3 gap-2 mb-4">
                                    <button type="button" id="adminPresetBtn15" onclick="selectAdminPresetDuration(15)" class="py-2.5 bg-emerald-700 text-white border-2 border-emerald-600 rounded-xl text-xs font-black transition flex items-center justify-center space-x-1 shadow-sm active:scale-95">
                                        <i class="fa-regular fa-clock text-[10px]"></i>
                                        <span>15 mnt</span>
                                    </button>
                                    <button type="button" id="adminPresetBtn30" onclick="selectAdminPresetDuration(30)" class="py-2.5 bg-slate-50 hover:bg-emerald-50 hover:text-emerald-700 border border-slate-200 hover:border-emerald-300 rounded-xl text-xs font-bold text-slate-700 transition flex items-center justify-center space-x-1 active:scale-95">
                                        <i class="fa-regular fa-clock text-[10px]"></i>
                                        <span>30 mnt</span>
                                    </button>
                                    <button type="button" id="adminPresetBtn60" onclick="selectAdminPresetDuration(60)" class="py-2.5 bg-slate-50 hover:bg-emerald-50 hover:text-emerald-700 border border-slate-200 hover:border-emerald-300 rounded-xl text-xs font-bold text-slate-700 transition flex items-center justify-center space-x-1 active:scale-95">
                                        <i class="fa-regular fa-clock text-[10px]"></i>
                                        <span>60 mnt</span>
                                    </button>
                                </div>

                                <!-- TOMBOL UTAMA KENDALI POMPA -->
                                <button id="mainPumpButton" onclick="toggleMainPump()" class="w-full py-4 bg-emerald-600 hover:bg-emerald-700 text-white font-black rounded-2xl text-sm transition shadow-lg shadow-emerald-600/30 flex items-center justify-center space-x-2 active:scale-98">
                                    <i id="mainPumpIcon" class="fa-solid fa-play"></i>
                                    <span id="mainPumpButtonText">NYALAKAN POMPA (15 MNT)</span>
                                </button>
                            </div>

                            <!-- DURASI KUSTOM & HITUNG MUNDUR -->
                            <div class="mt-4 p-3.5 bg-slate-50 rounded-2xl border border-slate-200">
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Durasi Kustom (Menit):</label>
                                <div class="flex items-center gap-2">
                                    <input type="number" id="customDuration" min="1" max="300" placeholder="20" value="20" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 font-bold">
                                    <button onclick="startCustomDuration()" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-sm whitespace-nowrap active:scale-95">
                                        Mulai Siram
                                    </button>
                                </div>
                                <div id="pumpCountdownBox" class="hidden mt-2 pt-2 border-t border-slate-200 flex items-center justify-between text-[11px] text-emerald-700 font-bold">
                                    <span><i class="fa-solid fa-stopwatch mr-1"></i> Sisa Waktu Siram:</span>
                                    <span id="pumpCountdownText">--:--</span>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- TABEL RIWAYAT PENYIRAMAN REALTIME (VALVE LOGS) -->
                    <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-sm border border-slate-200/80">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                            <div>
                                <h3 class="font-black text-slate-900 text-base">Riwayat Aktivitas Penyiraman Lahan Kopi</h3>
                                <p class="text-xs text-slate-500">
                                    Catatan pompa perangkat {{ $selectedDevice->device_code ?? 'SITANI-01' }}. <span id="valveLogsLastUpdated" class="text-slate-600 font-bold">Menunggu pembaruan...</span>
                                    <span class="text-slate-400">• Refresh tiap 5 detik</span>
                                </p>
                            </div>
                            <div class="flex items-center space-x-2">
                                <button onclick="fetchValveLogsRealtime()" class="px-3 py-1.5 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-xl border border-slate-200 text-xs font-bold transition flex items-center space-x-1.5 active:scale-95">
                                    <i class="fa-solid fa-rotate text-emerald-600"></i>
                                    <span>Refresh</span>
                                </button>
                                <a href="{{ route('admin.exportCsv', ['device_code' => $selectedDevice->device_code ?? 'SITANI-01']) }}" class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-xl border border-emerald-200 text-xs font-bold transition flex items-center space-x-1.5 active:scale-95">
                                    <i class="fa-solid fa-download"></i>
                                    <span>Export CSV</span>
                                </a>
                            </div>
                        </div>

                        <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-slate-500 uppercase font-black tracking-wider border-b border-slate-200 text-[11px]">
                                    <tr>
                                        <th class="py-3 px-4">Waktu Mulai</th>
                                        <th class="py-3 px-4">Durasi</th>
                                        <th class="py-3 px-4">Sumber Pemicu</th>
                                        <th class="py-3 px-4 text-center">Status Katup</th>
                                        <th class="py-3 px-4 text-right">Operator / Sistem</th>
                                    </tr>
                                </thead>
                                <tbody id="valveLogsTableBody" class="divide-y divide-slate-100 text-slate-700 font-medium">
                                    @forelse($valveLogs as $log)
                                    <tr class="hover:bg-slate-50/80 transition">
                                        <td class="py-3.5 px-4 font-bold text-slate-900 whitespace-nowrap">
                                            {{ $log->started_at ? $log->started_at->format('d M, H:i') . ' WIB' : $log->created_at->format('d M, H:i') . ' WIB' }}
                                        </td>
                                        <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">{{ $log->duration ?? '15 menit' }}</td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <span class="px-2.5 py-1 bg-slate-100 text-slate-700 font-bold rounded-lg border border-slate-200 text-[11px]">
                                                {{ $log->source ?? 'IoT Otomatis' }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                            @if(($log->status ?? '') === 'ON')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 animate-pulse"></span> Buka (ON)
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-700">
                                                    Tutup (OFF)
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4 text-right font-semibold text-slate-600 whitespace-nowrap">
                                            {{ $log->triggered_by ?? ($log->source ?? 'Sistem Otomatis') }}
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="py-8 text-center text-slate-400">
                                            Belum ada catatan aktivitas penyiraman pada perangkat ini.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>

                <!-- =============================================================== -->
                <!-- TAB 2: JADWAL OTOMATIS (TERHUBUNG KE DATABASE)                   -->
                <!-- =============================================================== -->
                <div id="tab-jadwal" class="tab-content hidden space-y-6">
                    <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-sm border border-slate-200/80">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4 border-b border-slate-100 pb-5">
                            <div>
                                <h3 class="font-black text-slate-900 text-lg">Pengaturan Jadwal Penyiraman Otomatis</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Sistem akan menyalakan pompa secara otomatis sesuai jam yang ditetapkan (WIB).</p>
                            </div>

                            <!-- FORM TAMBAH JADWAL NYATA KE DATABASE -->
                            <form action="{{ route('admin.schedules.store') }}" method="POST" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                                @csrf
                                <div class="flex items-center space-x-2">
                                    <input type="time" name="time" required value="06:30" class="px-3 py-2 border border-slate-300 rounded-xl text-sm bg-slate-50 focus:ring-2 focus:ring-emerald-500 focus:outline-none font-bold">
                                    <div class="flex items-center bg-slate-50 border border-slate-300 rounded-xl px-2.5 py-2">
                                        <input type="number" name="duration_minutes" value="15" min="1" max="180" class="w-12 bg-transparent text-sm font-bold focus:outline-none text-center">
                                        <span class="text-xs text-slate-500 ml-1">mnt</span>
                                    </div>
                                </div>
                                <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-sm transition shadow-sm whitespace-nowrap flex items-center space-x-1.5 active:scale-95">
                                    <i class="fa-solid fa-plus"></i>
                                    <span>Tambah Jadwal</span>
                                </button>
                            </form>
                        </div>

                        <!-- LIST JADWAL AKTIF DARI DATABASE -->
                        <div id="scheduleList" class="space-y-3">
                            @forelse($schedules as $sch)
                            <div class="flex items-center justify-between p-4 bg-slate-50 rounded-2xl border border-slate-200 hover:border-emerald-300 transition">
                                <div class="flex items-center space-x-3.5">
                                    <div class="w-11 h-11 rounded-2xl {{ $sch->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }} flex items-center justify-center text-base font-black">
                                        <i class="fa-regular fa-clock"></i>
                                    </div>
                                    <div>
                                        <h4 class="font-black text-slate-900 text-sm">
                                            Pukul {{ $sch->time }} WIB
                                        </h4>
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            Durasi: <strong class="text-slate-800">{{ $sch->duration_minutes }} Menit</strong> • Pemicu: Otomatisasi Jadwal Timer
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center space-x-2.5">
                                    <form action="{{ route('admin.schedules.toggle', $sch->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3.5 py-1.5 rounded-full text-xs font-black transition {{ $sch->is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' }}">
                                            {{ $sch->is_active ? '● Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.schedules.destroy', $sch->id) }}" method="POST" onsubmit="return confirm('Hapus jadwal pukul {{ $sch->time }} WIB?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 rounded-xl hover:bg-rose-50 transition" title="Hapus jadwal">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            @empty
                            <div class="p-8 text-center bg-slate-50 rounded-2xl border border-slate-200">
                                <div class="w-12 h-12 rounded-2xl bg-slate-200 text-slate-400 flex items-center justify-center mx-auto mb-2 text-lg">
                                    <i class="fa-regular fa-calendar-xmark"></i>
                                </div>
                                <p class="text-xs font-bold text-slate-600">Belum ada jadwal penyiraman otomatis yang tersimpan.</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Gunakan form di atas untuk membuat jadwal baru.</p>
                            </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- =============================================================== -->
                <!-- TAB 3: CUACA & LINGKUNGAN                                       -->
                <!-- =============================================================== -->
                <div id="tab-cuaca" class="tab-content hidden space-y-6">
                    <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-sm border border-slate-200/80">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-3 border-b border-slate-100 pb-4">
                            <div>
                                <h3 class="font-black text-slate-900 text-lg">Prakiraan Cuaca & Lingkungan Kebun</h3>
                                <p class="text-xs text-slate-500">Titik Pantau: Kecamatan Air Naningan, Kabupaten Tanggamus, Lampung</p>
                            </div>
                            <span id="weatherStatusBadge"
                                class="text-xs bg-slate-100 text-slate-600 px-3 py-1 rounded-full font-bold border border-slate-200">
                                <i class="fa-solid fa-satellite-dish mr-1"></i> Memeriksa sumber cuaca
                            </span>
                        </div>

                        <div id="liveWeatherContainer" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
                            <div class="p-5 bg-slate-50 rounded-2xl border border-slate-200 flex items-center justify-between animate-pulse">
                                <div>
                                    <span class="text-xs text-slate-400">Memuat data cuaca...</span>
                                    <h4 class="text-xl font-bold text-slate-700 mt-1">-- °C</h4>
                                </div>
                            </div>
                        </div>

                        <div class="pt-6 border-t border-slate-100">
                            <div class="flex justify-between items-center mb-4">
                                <h4 class="font-black text-slate-900 text-sm flex items-center gap-2">
                                    <i class="bi bi-calendar-week text-emerald-600 text-base"></i> Prakiraan Cuaca 5 Hari ke Depan
                                </h4>
                                <span class="text-[11px] text-slate-400 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200 font-semibold">Sumber: Open-Meteo Daily</span>
                            </div>
                            <div id="dailyForecastContainer" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
                                <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 text-center animate-pulse col-span-full">
                                    <span class="text-xs text-slate-400">Memuat prakiraan cuaca harian...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- =============================================================== -->
                <!-- TAB 4: PENGATURAN ALAT & FIRMWARE (ESP32-S3)                    -->
                <!-- =============================================================== -->
                <div id="tab-pengaturan" class="tab-content hidden space-y-6">

                    <!-- FLASH MESSAGE NOTIFIKASI -->
                    @if(session('success'))
                    <div id="alertSuccess" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex items-center justify-between shadow-sm">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center font-bold text-sm shadow">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            <div>
                                <h4 class="font-black text-xs uppercase tracking-wide text-emerald-950">Operasi Berhasil</h4>
                                <p class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</p>
                            </div>
                        </div>
                        <button onclick="document.getElementById('alertSuccess').remove()" class="text-emerald-500 hover:text-emerald-700 p-1">
                            <i class="fa-solid fa-xmark text-sm"></i>
                        </button>
                    </div>
                    @endif

                    @if(session('error'))
                    <div id="alertError" class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl flex items-center justify-between shadow-sm">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center font-bold text-sm shadow">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                            </div>
                            <div>
                                <h4 class="font-black text-xs uppercase tracking-wide text-rose-950">Terjadi Kesalahan</h4>
                                <p class="text-xs text-rose-700 mt-0.5">{{ session('error') }}</p>
                            </div>
                        </div>
                        <button onclick="document.getElementById('alertError').remove()" class="text-rose-500 hover:text-rose-700 p-1">
                            <i class="fa-solid fa-xmark text-sm"></i>
                        </button>
                    </div>
                    @endif

                    @if(isset($errors) && $errors->any())
                    <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs space-y-1">
                        <div class="font-bold flex items-center gap-1.5 text-rose-900 mb-1">
                            <i class="fa-solid fa-circle-exclamation text-rose-600"></i> Periksa kembali isian form berikut:
                        </div>
                        <ul class="list-disc list-inside text-rose-700 pl-2">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <!-- BANNER PERINTAH TERTUNDA JIKA ADA -->
                    @if(!empty($selectedDevice->pending_command))
                    <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-2xl flex items-center justify-between shadow-sm">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 rounded-xl bg-amber-500 text-white flex items-center justify-center font-bold text-sm animate-pulse shadow">
                                <i class="fa-solid fa-hourglass-half"></i>
                            </div>
                            <div>
                                <h4 class="font-black text-xs uppercase tracking-wide text-amber-950">Perintah Antrean Aktif</h4>
                                <p class="text-xs text-amber-800 mt-0.5">
                                    Instruksi <span class="font-mono font-black bg-amber-100 px-2 py-0.5 rounded text-amber-900">{{ strtoupper($selectedDevice->pending_command) }}</span> sedang menunggu dieksekusi saat ESP32 melakukan polling berikutnya.
                                </p>
                            </div>
                        </div>
                        <span class="text-[11px] font-bold bg-amber-200/80 text-amber-900 px-3 py-1 rounded-full">Sinkronisasi Otomatis</span>
                    </div>
                    @endif

                    <!-- HEADER HALAMAN & PILIH PERANGKAT -->
                    <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-sm border border-slate-200/80">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div>
                                <div class="flex items-center space-x-2">
                                    <h3 class="font-black text-slate-900 text-lg md:text-xl">Pengaturan Alat & Firmware IoT</h3>
                                    <span class="px-2.5 py-0.5 bg-emerald-50 text-emerald-700 text-xs font-black rounded-lg border border-emerald-200">ESP32-S3</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">
                                    Atur konfigurasi jaringan WiFi, broker MQTT, ambang batas irigasi cerdas, perintah jarak jauh, dan pembaruan firmware (OTA).
                                </p>
                            </div>

                            <!-- DEVICE SELECTOR & ACTION BUTTONS -->
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="flex items-center space-x-2 bg-slate-50 p-1.5 rounded-2xl border border-slate-200">
                                    <label class="text-[11px] font-bold text-slate-500 uppercase px-2">Perangkat:</label>
                                    <select onchange="changeActiveDevice(this.value)" class="text-xs font-black text-slate-800 bg-white border border-slate-300 rounded-xl px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                        @foreach($devices as $dev)
                                        <option value="{{ $dev->device_code }}" {{ ($selectedDevice->device_code ?? '') === $dev->device_code ? 'selected' : '' }}>
                                            {{ $dev->device_code }} - {{ $dev->name ?? 'Node Kebun' }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>

                                <button type="button" onclick="openAddDeviceModal()" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-sm flex items-center space-x-1.5 active:scale-95">
                                    <i class="fa-solid fa-plus"></i>
                                    <span>Tambah Alat</span>
                                </button>

                                @if(count($devices) > 1)
                                <form action="{{ route('admin.devices.destroy', $selectedDevice->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus perangkat {{ $selectedDevice->device_code }} dari sistem? Data yang terhubung akan dilepas.')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-2 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl text-xs font-bold transition border border-rose-200" title="Hapus Perangkat Ini">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </div>

                        <!-- 4 KARTU TELEMETRI & KONEKTIVITAS REAL-TIME -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 mt-6 pt-6 border-t border-slate-100">
                            <!-- KARTU 1: STATUS PERANGKAT -->
                            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 flex flex-col justify-between">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Status Node</span>
                                    <span id="deviceSettingsStatusBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400 mr-1.5"></span> Memeriksa...
                                    </span>
                                </div>
                                <h4 class="text-sm font-black text-slate-800 truncate">{{ $selectedDevice->device_code ?? 'SITANI-01' }}</h4>
                                <p class="text-[11px] text-slate-500 mt-1">
                                    Aktif: <strong id="deviceSettingsLastSeen" class="text-slate-700">Memeriksa...</strong>
                                </p>
                            </div>

                            <!-- KARTU 2: KONEKSI WIFI & SINYAL -->
                            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 flex flex-col justify-between">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">WiFi / SSID</span>
                                    <span id="deviceWifiStatusBadge" class="text-[10px] font-bold text-slate-600 bg-slate-200 px-1.5 py-0.5 rounded">Memeriksa...</span>
                                </div>
                                <h4 id="deviceWifiSsid" class="text-sm font-black text-slate-800 truncate">{{ $selectedDevice->wifi_ssid ?? '0' }}</h4>
                                <div class="mt-1 flex items-center justify-between">
                                    <span class="text-[11px] text-slate-500">RSSI: <strong id="deviceWifiRssi" class="text-slate-700">0 dBm</strong></span>
                                    <span id="deviceWifiStrength" class="text-[10px] font-bold text-slate-600 bg-slate-200 px-1.5 py-0.5 rounded">Belum ada data</span>
                                </div>
                            </div>

                            <!-- KARTU 3: IP & MAC ADDRESS -->
                            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 flex flex-col justify-between">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Jaringan Node</span>
                                    <i class="fa-solid fa-network-wired text-blue-600 text-xs"></i>
                                </div>
                                <h4 id="deviceIpAddress" class="text-xs font-mono font-bold text-slate-800">0.0.0.0</h4>
                                <p class="text-[10px] font-mono text-slate-500 mt-1 truncate">
                                    MAC: <span id="deviceMacAddress">00:00:00:00:00:00</span>
                                </p>
                            </div>

                            <!-- KARTU 4: VERSI FIRMWARE & STATUS OTA -->
                            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 flex flex-col justify-between">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Firmware Node</span>
                                    <i class="fa-solid fa-code-commit text-purple-600 text-xs"></i>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <h4 id="deviceFirmwareVersion" class="text-sm font-mono font-black text-slate-800">0</h4>
                                    @if(isset($activeFirmware) && $selectedDevice->firmware_version !== $activeFirmware->version)
                                        <span class="text-[9px] font-bold bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded">Ada Update</span>
                                    @else
                                        <span class="text-[9px] font-bold bg-emerald-100 text-emerald-800 px-1.5 py-0.5 rounded">Mutakhir</span>
                                    @endif
                                </div>
                                <p class="text-[10px] text-slate-500 mt-1">
                                    OTA Server: <strong class="text-purple-700">{{ $activeFirmware->version ?? 'Belum ada' }}</strong>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- FORM PENGATURAN PARAMETER PERANGKAT LENGKAP -->
                    <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-sm border border-slate-200/80">
                        <div class="border-b border-slate-200 pb-4 mb-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="font-black text-slate-900 text-base">Konfigurasi Pengaturan Perangkat ({{ $selectedDevice->device_code }})</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">Perubahan akan langsung disimpan ke database dan diambil oleh ESP32 pada siklus polling berikutnya.</p>
                                </div>
                                <span id="cloudConnectionBadge" class="hidden sm:inline-flex items-center text-xs text-slate-600 bg-slate-100 px-3 py-1 rounded-full font-bold border border-slate-200">
                                    <i class="fa-solid fa-circle-question mr-1.5"></i> Memeriksa koneksi perangkat
                                </span>
                            </div>
                        </div>

                        <form id="formDeviceConfig" action="{{ route('admin.devices.config', $selectedDevice->id) }}" method="POST" class="space-y-6">
                            @csrf

                            <!-- SEKSI 1: IDENTITAS & LOKASI -->
                            <div class="bg-slate-50/80 p-4 md:p-5 rounded-2xl border border-slate-200">
                                <div class="flex items-center space-x-2 mb-3">
                                    <i class="fa-solid fa-location-dot text-emerald-600 text-sm"></i>
                                    <h4 class="font-black text-xs uppercase tracking-wider text-slate-700">1. Identitas & Penempatan Blok Perangkat</h4>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Perangkat / Node</label>
                                        <input type="text" name="name" value="{{ old('name', $selectedDevice->name ?? 'ESP32-S3 Node Kebun Kopi') }}" placeholder="Cth: Node Utama Irigasi Blok A" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Lokasi Blok / Kebun Kopi</label>
                                        <input type="text" name="location" value="{{ old('location', $selectedDevice->location ?? 'Blok A - Kebun Robusta Naningan') }}" placeholder="Cth: Blok A - Lereng Barat" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none" required>
                                    </div>
                                </div>
                            </div>

                            <!-- SEKSI 2: PENGATURAN KONEKSI WIFI -->
                            <div class="bg-slate-50/80 p-4 md:p-5 rounded-2xl border border-slate-200">
                                <div class="flex items-center space-x-2 mb-3">
                                    <i class="fa-solid fa-wifi text-emerald-600 text-sm"></i>
                                    <h4 class="font-black text-xs uppercase tracking-wider text-slate-700">2. Pengaturan Jaringan WiFi (Primary & Backup)</h4>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">SSID WiFi Utama (Router Kebun / Modem 4G) <span class="text-rose-500">*</span></label>
                                        <input type="text" name="wifi_ssid" value="{{ old('wifi_ssid', $selectedDevice->wifi_ssid ?? 'SITANI_Coffee_Router') }}" placeholder="Nama WiFi Utama" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Password WiFi Utama</label>
                                        <div class="relative">
                                            <input type="password" id="inputWifiPass" name="wifi_password" value="{{ old('wifi_password', $selectedDevice->wifi_password ?? 'airnaningan2026') }}" placeholder="Kata sandi WiFi" class="w-full px-4 py-2.5 pr-10 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                            <button type="button" onclick="togglePasswordVisibility('inputWifiPass', 'eyeIconWifi')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none">
                                                <i id="eyeIconWifi" class="fa-solid fa-eye text-xs"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">SSID WiFi Cadangan (Hotspot HP Mandor/Petani)</label>
                                        <input type="text" name="wifi_backup_ssid" value="{{ old('wifi_backup_ssid', $selectedDevice->wifi_backup_ssid ?? '') }}" placeholder="Cth: Hotspot_Mandor (Opsional)" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Password WiFi Cadangan</label>
                                        <div class="relative">
                                            <input type="password" id="inputBackupWifiPass" name="wifi_backup_password" value="{{ old('wifi_backup_password', $selectedDevice->wifi_backup_password ?? '') }}" placeholder="Kata sandi WiFi cadangan" class="w-full px-4 py-2.5 pr-10 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                            <button type="button" onclick="togglePasswordVisibility('inputBackupWifiPass', 'eyeIconBackupWifi')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none">
                                                <i id="eyeIconBackupWifi" class="fa-solid fa-eye text-xs"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Mode Operasi WiFi ESP32</label>
                                        <select name="wifi_mode" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none font-medium">
                                            <option value="sta" {{ ($selectedDevice->wifi_mode ?? 'sta') === 'sta' ? 'selected' : '' }}>Station Mode (STA) - Hanya menghubungkan ke Router / Hotspot</option>
                                            <option value="both" {{ ($selectedDevice->wifi_mode ?? '') === 'both' ? 'selected' : '' }}>Dual Mode (STA + AP Fallback) - Nyalakan Hotspot lokal jika koneksi terputus</option>
                                            <option value="ap" {{ ($selectedDevice->wifi_mode ?? '') === 'ap' ? 'selected' : '' }}>Access Point Only (AP) - Mode konfigurasi mandiri offline</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- SEKSI 3: MQTT BROKER & KOMUNIKASI CLOUD -->
                            <div class="bg-slate-50/80 p-4 md:p-5 rounded-2xl border border-slate-200">
                                <div class="flex items-center space-x-2 mb-3">
                                    <i class="fa-solid fa-server text-emerald-600 text-sm"></i>
                                    <h4 class="font-black text-xs uppercase tracking-wider text-slate-700">3. Konfigurasi Broker MQTT & Cloud Server</h4>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Host Broker MQTT (Cloud VPS / Server IP) <span class="text-rose-500">*</span></label>
                                        <input type="text" name="mqtt_server" value="{{ old('mqtt_server', $selectedDevice->mqtt_server ?? 'mqtt.sitani.id') }}" placeholder="Cth: mqtt.sitani.id atau 103.x.x.x" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Port MQTT <span class="text-rose-500">*</span></label>
                                        <input type="number" name="mqtt_port" value="{{ old('mqtt_port', $selectedDevice->mqtt_port ?? 1883) }}" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none" required>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Username MQTT (Opsional)</label>
                                        <input type="text" name="mqtt_user" value="{{ old('mqtt_user', $selectedDevice->mqtt_user ?? '') }}" placeholder="Username auth MQTT" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Password MQTT (Opsional)</label>
                                        <input type="password" name="mqtt_pass" value="{{ old('mqtt_pass', $selectedDevice->mqtt_pass ?? '') }}" placeholder="Password auth MQTT" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Topik MQTT Telemetri</label>
                                        <input type="text" readonly value="sitani/{{ $selectedDevice->device_code }}/telemetry" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs bg-slate-100 font-mono text-slate-600 cursor-not-allowed font-bold">
                                    </div>
                                </div>
                            </div>

                            <!-- SEKSI 4: AMBANG BATAS SENSOR & IRIGASI OTOMATIS -->
                            <div class="bg-slate-50/80 p-4 md:p-5 rounded-2xl border border-slate-200">
                                <div class="flex items-center space-x-2 mb-3">
                                    <i class="fa-solid fa-faucet-drip text-emerald-600 text-sm"></i>
                                    <h4 class="font-black text-xs uppercase tracking-wider text-slate-700">4. Parameter Sensor & Otomatisasi Irigasi Tetes</h4>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Interval Kirim Telemetri</label>
                                        <select name="interval_sec" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none font-medium">
                                            <option value="10" {{ ($selectedDevice->interval_sec ?? 30) == 10 ? 'selected' : '' }}>10 Detik (Sangat Cepat)</option>
                                            <option value="15" {{ ($selectedDevice->interval_sec ?? 30) == 15 ? 'selected' : '' }}>15 Detik</option>
                                            <option value="30" {{ ($selectedDevice->interval_sec ?? 30) == 30 ? 'selected' : '' }}>30 Detik (Direkomendasikan)</option>
                                            <option value="60" {{ ($selectedDevice->interval_sec ?? 30) == 60 ? 'selected' : '' }}>1 Menit (Hemat Baterai PLTS)</option>
                                            <option value="300" {{ ($selectedDevice->interval_sec ?? 30) == 300 ? 'selected' : '' }}>5 Menit</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Ambang Kelembapan Min (%) <span class="text-rose-500">*</span></label>
                                        <input type="number" name="soil_threshold" value="{{ old('soil_threshold', $selectedDevice->soil_threshold ?? 45) }}" min="10" max="90" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none font-bold" required>
                                        <p class="text-[10px] text-slate-400 mt-1 font-medium">Pompa ON otomatis jika kelembapan &lt; nilai ini</p>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Ambang Kelembapan Sasaran (%) <span class="text-rose-500">*</span></label>
                                        <input type="number" name="soil_target" value="{{ old('soil_target', $selectedDevice->soil_target ?? 75) }}" min="20" max="100" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none font-bold" required>
                                        <p class="text-[10px] text-slate-400 mt-1 font-medium">Pompa OFF jika kelembapan &gt;= nilai ini</p>
                                    </div>

                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Durasi Maksimum Irigasi Otomatis (Menit)</label>
                                        <input type="number" name="irrigation_duration" value="{{ old('irrigation_duration', $selectedDevice->irrigation_duration ?? 15) }}" min="1" max="120" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none font-bold" required>
                                        <p class="text-[10px] text-slate-400 mt-1 font-medium">Proteksi mati otomatis untuk mencegah banjir di lahan</p>
                                    </div>

                                    <div class="flex items-center pt-2 md:pt-4">
                                        <label class="relative inline-flex items-center cursor-pointer">
                                            <input type="checkbox" name="auto_irrigation" value="1" {{ ($selectedDevice->auto_irrigation ?? true) ? 'checked' : '' }} class="sr-only peer">
                                            <div class="w-11 h-6 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                                            <span class="ml-3 text-xs font-black text-slate-700">Aktifkan Irigasi Cerdas (Smart Drip)</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- TOMBOL SIMPAN PENGATURAN -->
                            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-slate-200">
                                <span class="text-xs text-slate-500">
                                    <i class="fa-solid fa-shield-halved text-emerald-600 mr-1"></i> Data konfigurasi disimpan aman di database SITANI.ID.
                                </span>
                                <button type="submit" class="w-full sm:w-auto px-6 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-black rounded-xl text-sm transition shadow-md shadow-emerald-600/20 flex items-center justify-center space-x-2 active:scale-95">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    <span>Simpan & Sinkronkan ke Alat</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- KONTROL & AKSI JARAK JAUH KE ESP32 (REMOTE ACTIONS) -->
                    <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-sm border border-slate-200/80">
                        <div class="mb-4">
                            <h3 class="font-black text-slate-900 text-base">Aksi & Perintah Jarak Jauh (Remote Action)</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Kirimkan instruksi nirkabel langsung ke unit mikrokontroler di perkebunan kopi Air Naningan.</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                            <!-- 1. REBOOT ESP32 -->
                            <form action="{{ route('admin.devices.command', $selectedDevice->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin mengirim perintah REBOOT ke unit ESP32 {{ $selectedDevice->device_code }}?')" class="w-full">
                                @csrf
                                <input type="hidden" name="command" value="reboot">
                                <button type="submit" class="w-full p-4 bg-slate-50 hover:bg-amber-50 rounded-2xl border border-slate-200 hover:border-amber-300 text-left transition group active:scale-98">
                                    <div class="w-10 h-10 rounded-2xl bg-amber-500 text-white flex items-center justify-center text-sm shadow mb-3 group-hover:scale-105 transition-transform">
                                        <i class="fa-solid fa-power-off"></i>
                                    </div>
                                    <h4 class="font-black text-xs text-slate-800 uppercase tracking-wide">Restart ESP32</h4>
                                    <p class="text-[11px] text-slate-500 mt-1 font-medium">Reboot sistem mikrokontroler secara nirkabel.</p>
                                </button>
                            </form>

                            <!-- 2. PAKSA UPDATE FIRMWARE (OTA) -->
                            <form action="{{ route('admin.devices.command', $selectedDevice->id) }}" method="POST" onsubmit="return confirm('Paksa unit ESP32 untuk mengunduh dan memasang firmware OTA terbaru saat ini?')" class="w-full">
                                @csrf
                                <input type="hidden" name="command" value="ota">
                                <button type="submit" class="w-full p-4 bg-slate-50 hover:bg-purple-50 rounded-2xl border border-slate-200 hover:border-purple-300 text-left transition group active:scale-98">
                                    <div class="w-10 h-10 rounded-2xl bg-purple-600 text-white flex items-center justify-center text-sm shadow mb-3 group-hover:scale-105 transition-transform">
                                        <i class="fa-solid fa-cloud-arrow-down"></i>
                                    </div>
                                    <h4 class="font-black text-xs text-slate-800 uppercase tracking-wide">Trigger OTA Update</h4>
                                    <p class="text-[11px] text-slate-500 mt-1 font-medium">Instruksikan ESP32 unduh firmware terbaru sekarang.</p>
                                </button>
                            </form>

                            <!-- 3. PAKSA SINKRONISASI DATA -->
                            <form action="{{ route('admin.devices.command', $selectedDevice->id) }}" method="POST" class="w-full">
                                @csrf
                                <input type="hidden" name="command" value="sync">
                                <button type="submit" class="w-full p-4 bg-slate-50 hover:bg-emerald-50 rounded-2xl border border-slate-200 hover:border-emerald-300 text-left transition group active:scale-98">
                                    <div class="w-10 h-10 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-sm shadow mb-3 group-hover:scale-105 transition-transform">
                                        <i class="fa-solid fa-arrows-rotate"></i>
                                    </div>
                                    <h4 class="font-black text-xs text-slate-800 uppercase tracking-wide">Paksa Sinkron</h4>
                                    <p class="text-[11px] text-slate-500 mt-1 font-medium">Perbarui telemetri dan waktu internal sensor.</p>
                                </button>
                            </form>

                            <!-- 4. RESET KE PENGATURAN DEFAULT -->
                            <form action="{{ route('admin.devices.command', $selectedDevice->id) }}" method="POST" onsubmit="return confirm('PERINGATAN: Konfigurasi WiFi dan ambang batas akan dikembalikan ke setelan bawaan pabrik SITANI. Lanjutkan?')" class="w-full">
                                @csrf
                                <input type="hidden" name="command" value="reset_defaults">
                                <button type="submit" class="w-full p-4 bg-slate-50 hover:bg-rose-50 rounded-2xl border border-slate-200 hover:border-rose-300 text-left transition group active:scale-98">
                                    <div class="w-10 h-10 rounded-2xl bg-rose-500 text-white flex items-center justify-center text-sm shadow mb-3 group-hover:scale-105 transition-transform">
                                        <i class="fa-solid fa-rotate-left"></i>
                                    </div>
                                    <h4 class="font-black text-xs text-slate-800 uppercase tracking-wide">Setelan Pabrik</h4>
                                    <p class="text-[11px] text-slate-500 mt-1 font-medium">Reset konfigurasi WiFi & parameter ke default.</p>
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- SEKSI MANAJEMEN FIRMWARE (OTA - OVER THE AIR) -->
                    <div id="firmware-section" class="bg-white p-5 sm:p-6 rounded-3xl shadow-sm border border-slate-200/80 space-y-6">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
                            <div>
                                <div class="flex items-center space-x-2">
                                    <h3 class="font-black text-slate-900 text-lg">Pusat Pembaruan Firmware OTA (ESP32-S3)</h3>
                                    <span class="text-xs font-black bg-purple-50 text-purple-700 px-2.5 py-0.5 rounded-lg border border-purple-200">OTA Server</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">Unggah file biner (.bin) hasil build PlatformIO / Arduino IDE untuk pembaruan sistem tanpa kabel.</p>
                            </div>

                            <div class="flex flex-wrap items-center gap-3">
                                <!-- STATUS FIRMWARE DI ALAT ESP32 -->
                                <div class="flex items-center space-x-3 bg-emerald-50 p-3 rounded-2xl border border-emerald-200">
                                    <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-sm shadow">
                                        <i class="fa-solid fa-microchip"></i>
                                    </div>
                                    <div>
                                        <span class="text-[10px] uppercase font-black text-emerald-700">Terpasang di ESP32</span>
                                        <div class="text-xs font-mono font-black text-emerald-950 flex items-center gap-1.5">
                                            <span id="activeInstalledFwVersion">{{ $selectedDevice->firmware_version ?? 'v1.0.0' }}</span>
                                            @if(isset($activeFirmware) && ($selectedDevice->firmware_version ?? '') === $activeFirmware->version)
                                                <span class="px-1.5 py-0.2 bg-emerald-200 text-emerald-800 text-[9px] font-bold rounded-md">Up-to-date</span>
                                            @else
                                                <span class="px-1.5 py-0.2 bg-amber-200 text-amber-900 text-[9px] font-bold rounded-md animate-pulse">Ada Update</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                @if(isset($activeFirmware))
                                <div class="flex items-center space-x-3 bg-purple-50/70 p-3 rounded-2xl border border-purple-200">
                                    <div class="w-9 h-9 rounded-xl bg-purple-600 text-white flex items-center justify-center text-sm shadow">
                                        <i class="fa-solid fa-cloud-arrow-down"></i>
                                    </div>
                                    <div>
                                        <span class="text-[10px] uppercase font-black text-purple-600">Firmware Aktif Server</span>
                                        <div class="text-xs font-mono font-black text-purple-900">{{ $activeFirmware->version }} ({{ $activeFirmware->file_size ?? 'N/A' }})</div>
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- FORM UPLOAD FIRMWARE BARU -->
                        <div class="bg-slate-50 p-4 sm:p-5 rounded-2xl border border-slate-200">
                            <h4 class="font-black text-xs uppercase tracking-wider text-slate-700 mb-3 flex items-center space-x-2">
                                <i class="fa-solid fa-upload text-emerald-600"></i>
                                <span>Unggah File Firmware Baru (.bin)</span>
                            </h4>

                            <form action="{{ route('firmware.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                                @csrf
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-slate-700 font-bold mb-1 text-xs uppercase">Versi Firmware (Cth: v1.3.0) <span class="text-rose-500">*</span></label>
                                        <input type="text" name="version" required placeholder="v1.3.0" class="w-full border border-slate-300 rounded-xl px-4 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 font-mono font-bold">
                                    </div>
                                    <div>
                                        <label class="block text-slate-700 font-bold mb-1 text-xs uppercase">File Biner Firmware (.bin) <span class="text-rose-500">*</span></label>
                                        <input type="file" name="file" accept=".bin" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs bg-white file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                                        <p class="text-[10px] text-slate-400 mt-1 font-medium">Maksimal: 10 MB (File .bin kompilasi ESP32-S3)</p>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-slate-700 font-bold mb-1 text-xs uppercase">Catatan Perubahan (Changelog / Release Notes)</label>
                                    <textarea name="description" rows="2" placeholder="Jelaskan fitur baru, perbaikan baudrate sensor, atau stabilitas WiFi..." class="w-full border border-slate-300 rounded-xl px-4 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
                                </div>

                                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                                    <label class="inline-flex items-center cursor-pointer text-xs font-bold text-slate-700">
                                        <input type="checkbox" name="set_active" value="1" checked class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 mr-2">
                                        Jadikan versi ini aktif untuk update OTA secara otomatis
                                    </label>

                                    <button type="submit" class="w-full sm:w-auto px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-black rounded-xl text-xs transition shadow-md shadow-emerald-600/20 flex items-center justify-center space-x-1.5 active:scale-95">
                                        <i class="fa-solid fa-cloud-arrow-up"></i>
                                        <span>Simpan & Unggah Firmware</span>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- TABEL RIWAYAT FIRMWARE -->
                        <div>
                            <div class="flex items-center justify-between mb-3 px-1">
                                <h4 class="font-black text-xs uppercase tracking-wider text-slate-700">Riwayat Versi Firmware Tersimpan</h4>
                                <span class="text-xs text-slate-500 font-medium">Total: <strong class="text-slate-800">{{ count($firmwares) }}</strong> file</span>
                            </div>

                            @if($firmwares->isEmpty())
                            <div class="p-8 text-center bg-slate-50 rounded-2xl border border-slate-200">
                                <div class="w-12 h-12 rounded-2xl bg-slate-200 text-slate-400 flex items-center justify-center mx-auto mb-3 text-lg">
                                    <i class="fa-solid fa-code-commit"></i>
                                </div>
                                <h5 class="text-xs font-bold text-slate-700">Belum ada firmware yang diunggah</h5>
                                <p class="text-[11px] text-slate-400 mt-0.5">Unggah file biner firmware (.bin) pertama Anda melalui form di atas.</p>
                            </div>
                            @else
                            <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-50 text-slate-500 uppercase font-black border-b border-slate-200 text-[11px]">
                                        <tr>
                                            <th class="px-4 py-3">Versi</th>
                                            <th class="px-4 py-3">Ukuran</th>
                                            <th class="px-4 py-3">Tanggal Unggah</th>
                                            <th class="px-4 py-3">Catatan Rilis</th>
                                            <th class="px-4 py-3 text-center">Status OTA</th>
                                            <th class="px-4 py-3 text-center">Pasang ke ESP32</th>
                                            <th class="px-4 py-3 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 font-medium">
                                        @foreach($firmwares as $fw)
                                        <tr class="hover:bg-slate-50/80 transition">
                                            <td class="px-4 py-3 font-mono font-black text-slate-900 whitespace-nowrap">
                                                <div class="flex items-center gap-1.5">
                                                    <span>{{ $fw->version }}</span>
                                                    @if(($selectedDevice->firmware_version ?? '') === $fw->version)
                                                        <span class="px-1.5 py-0.5 rounded text-[9px] bg-emerald-100 text-emerald-800 font-bold border border-emerald-300">Terpasang</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap">
                                                {{ $fw->file_size ?? '-' }}
                                            </td>
                                            <td class="px-4 py-3 text-slate-500 whitespace-nowrap">
                                                {{ $fw->created_at->format('d M Y, H:i') }} WIB
                                            </td>
                                            <td class="px-4 py-3 text-slate-600 max-w-xs truncate" title="{{ $fw->description }}">
                                                {{ $fw->description ?? '-' }}
                                            </td>
                                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                                @if($fw->is_active)
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                        <i class="fa-solid fa-circle-check mr-1 text-emerald-600"></i> Aktif OTA
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">
                                                        Arsip
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                                <form action="{{ route('admin.devices.command', $selectedDevice->id) }}" method="POST" onsubmit="return confirm('Kirim perintah OTA untuk memasang versi {{ $fw->version }} ke unit ESP32? Jika alat sedang offline, pembaruan akan otomatis dikirim saat alat terhubung kembali.')" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="command" value="ota">
                                                    <input type="hidden" name="firmware_id" value="{{ $fw->id }}">
                                                    @php
                                                        $installedVer = $selectedDevice->firmware_version ?? '';
                                                        $isSameVer = $installedVer === $fw->version;
                                                        $isOlderVer = $installedVer !== '' && version_compare(ltrim($fw->version, 'vV'), ltrim($installedVer, 'vV'), '<');
                                                    @endphp
                                                    <button type="submit" class="px-3 py-1.5 {{ $isOlderVer ? 'bg-amber-600 hover:bg-amber-700' : 'bg-purple-600 hover:bg-purple-700' }} text-white rounded-xl text-xs font-bold transition shadow-sm inline-flex items-center gap-1.5 active:scale-95">
                                                        <i class="fa-solid {{ $isOlderVer ? 'fa-clock-rotate-left' : 'fa-cloud-arrow-down' }}"></i>
                                                        <span>{{ $isOlderVer ? 'Rollback' : ($isSameVer ? 'Kirim Ulang' : 'Kirim OTA') }}</span>
                                                    </button>
                                                </form>
                                            </td>
                                            <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                                                @if(!$fw->is_active)
                                                <form action="{{ route('firmware.setActive', $fw->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg text-xs font-bold transition" title="Jadikan versi aktif OTA">
                                                        <i class="fa-solid fa-check mr-1"></i> Aktifkan
                                                    </button>
                                                </form>
                                                @endif

                                                <a href="{{ route('firmware.download', $fw->id) }}" class="inline-flex items-center px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold transition" title="Unduh file .bin">
                                                    <i class="fa-solid fa-download"></i>
                                                </a>

                                                <form action="{{ route('firmware.destroy', $fw->id) }}" method="POST" onsubmit="return confirm('Hapus file firmware versi {{ $fw->version }}?')" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="px-2 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg text-xs font-bold transition" title="Hapus firmware">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- SEKSI INTEGRASI INVERTER PLTS DEYE CLOUD / SOLARMAN -->
                    <div id="plts-config-section" class="bg-white p-5 sm:p-6 rounded-3xl shadow-sm border border-amber-200/80 space-y-5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center text-base">
                                    <i class="fa-solid fa-solar-panel"></i>
                                </div>
                                <div>
                                    <h3 class="font-black text-slate-900 text-base">Integrasi Inverter PLTS &amp; Baterai (Deye / Solarman Cloud)</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">Tarik data pemasukan PV, pengisian baterai, kapasitas SOC %, dan penggunaan daya secara otomatis.</p>
                                </div>
                            </div>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-black {{ $selectedDevice->hasPltsConfigured() ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                {{ $selectedDevice->hasPltsConfigured() ? 'Cloud API Aktif' : 'Menunggu Kredensial' }}
                            </span>
                        </div>

                        <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200 text-xs text-amber-950 space-y-1.5">
                            <p class="font-black text-amber-900"><i class="fa-solid fa-circle-info mr-1.5"></i>Cara Mendapatkan AppId &amp; AppSecret (Gratis &plusmn;2 Menit):</p>
                            <ol class="list-decimal list-inside space-y-1 text-amber-900">
                                <li>Buka <a href="https://developer.deyecloud.com" target="_blank" rel="noopener noreferrer" class="underline font-bold text-amber-800">developer.deyecloud.com</a> (atau portal developer Solarman jika memakai aplikasi Solarman Smart).</li>
                                <li>Login dengan <strong>email &amp; password akun Deye Cloud</strong> yang sama dengan yang terpasang di HP Anda.</li>
                                <li>Masuk ke menu <strong>Application &rarr; Create App</strong>, lalu salin <strong>AppId</strong> dan <strong>AppSecret</strong> ke form di bawah ini.</li>
                            </ol>
                        </div>

                        <form action="{{ route('admin.devices.plts', $selectedDevice->id) }}" method="POST" class="space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Platform Cloud Inverter</label>
                                    <select name="plts_provider" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-amber-500 focus:outline-none font-semibold">
                                        <option value="deye_cloud" {{ ($selectedDevice->plts_provider ?? 'deye_cloud') === 'deye_cloud' ? 'selected' : '' }}>Deye Cloud OpenAPI (Direkomendasikan)</option>
                                        <option value="solarman" {{ ($selectedDevice->plts_provider ?? '') === 'solarman' ? 'selected' : '' }}>Solarman OpenAPI (Smart)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Server Region URL</label>
                                    <input type="url" name="plts_api_base_url" value="{{ old('plts_api_base_url', $selectedDevice->plts_api_base_url ?? 'https://eu1-developer.deyecloud.com') }}" placeholder="https://eu1-developer.deyecloud.com" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                    <p class="text-[10px] text-slate-400 mt-1">Indonesia/Asia umumnya: <code class="font-mono">https://eu1-developer.deyecloud.com</code></p>
                                </div>
                                <div class="flex items-center pt-3 md:pt-5">
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" name="plts_enabled" value="1" {{ ($selectedDevice->plts_enabled ?? false) ? 'checked' : '' }} class="sr-only peer">
                                        <div class="w-11 h-6 bg-slate-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-500"></div>
                                        <span class="ml-3 text-xs font-black text-slate-700">Aktifkan Sinkronisasi PLTS</span>
                                    </label>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">AppId Developer</label>
                                    <input type="text" name="plts_app_id" value="{{ old('plts_app_id', $selectedDevice->plts_app_id ?? '') }}" placeholder="Tempel AppId dari portal Deye/Solarman" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">AppSecret Developer</label>
                                    <input type="password" name="plts_app_secret" placeholder="{{ $selectedDevice->plts_app_secret ? 'Tersimpan aman (kosongkan jika tidak diubah)' : 'Tempel AppSecret dari portal Deye/Solarman' }}" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Email Akun Deye / Solarman</label>
                                    <input type="text" name="plts_account_email" value="{{ old('plts_account_email', $selectedDevice->plts_account_email ?? '') }}" placeholder="email@anda.com" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Password Akun Deye / Solarman</label>
                                    <input type="password" name="plts_account_password" placeholder="{{ $selectedDevice->plts_account_password ? 'Tersimpan aman (kosongkan jika tidak diubah)' : 'Password akun login HP' }}" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">SN Inverter Deye</label>
                                    <input type="text" name="plts_inverter_sn" value="{{ old('plts_inverter_sn', $selectedDevice->plts_inverter_sn ?? '2605282430') }}" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-mono font-bold bg-white focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">WiFi Logger SN</label>
                                    <input type="text" name="plts_logger_sn" value="{{ old('plts_logger_sn', $selectedDevice->plts_logger_sn ?? '1245104467') }}" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-mono font-bold bg-white focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                            </div>

                            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-3 border-t border-slate-100">
                                <span class="text-[11px] text-slate-500">
                                    AppSecret &amp; Password dienkripsi di database sebelum disimpan.
                                </span>
                                <button type="submit" class="w-full sm:w-auto px-6 py-2.5 bg-amber-500 hover:bg-amber-600 text-white font-black rounded-xl text-sm transition shadow-md flex items-center justify-center space-x-2 active:scale-95">
                                    <i class="fa-solid fa-bolt"></i>
                                    <span>Simpan &amp; Test Tarik Data PLTS</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- DOKUMENTASI API & INTEGRASI HARDWARE ESP32 -->
                    <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-sm border border-slate-200/80">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="font-black text-slate-900 text-base">Panduan Integrasi Hardware ESP32 & REST API</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Endpoint API yang dipanggil oleh firmware mikrokontroler untuk sinkronisasi konfigurasi dan update firmware.</p>
                            </div>
                            <span class="text-xs bg-blue-50 text-blue-700 px-3 py-1 rounded-full font-bold border border-blue-200">
                                <i class="fa-solid fa-book-open mr-1"></i> REST API v1
                            </span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center space-x-2 mb-2">
                                        <span class="px-2 py-0.5 bg-blue-600 text-white rounded font-mono text-[10px] font-bold">GET</span>
                                        <span class="text-xs font-bold text-slate-800">Baca Konfigurasi Alat</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500">Membaca setelan WiFi, MQTT, ambang batas, dan perintah pending dari server.</p>
                                </div>
                                <code class="mt-3 block p-2 bg-slate-800 text-emerald-400 rounded-xl text-[10px] font-mono select-all">
                                    /api/device/{{ $selectedDevice->device_code }}/config
                                </code>
                            </div>

                            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center space-x-2 mb-2">
                                        <span class="px-2 py-0.5 bg-emerald-600 text-white rounded font-mono text-[10px] font-bold">POST</span>
                                        <span class="text-xs font-bold text-slate-800">Heartbeat Status Node</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500">ESP32 mengirim IP lokal, MAC, RSSI sinyal WiFi, dan status aktif ke server.</p>
                                </div>
                                <code class="mt-3 block p-2 bg-slate-800 text-emerald-400 rounded-xl text-[10px] font-mono select-all">
                                    /api/device/{{ $selectedDevice->device_code }}/status
                                </code>
                            </div>

                            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center space-x-2 mb-2">
                                        <span class="px-2 py-0.5 bg-purple-600 text-white rounded font-mono text-[10px] font-bold">GET</span>
                                        <span class="text-xs font-bold text-slate-800">Pengecekan OTA Firmware</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500">ESP32 mengecek ketersediaan file .bin firmware versi terbaru di server.</p>
                                </div>
                                <code class="mt-3 block p-2 bg-slate-800 text-emerald-400 rounded-xl text-[10px] font-mono select-all">
                                    /api/firmware/check?version=v1.0.0
                                </code>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- MODAL TAMBAH PERANGKAT BARU -->
                <div id="modalAddDevice" class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
                    <div class="bg-white w-full max-w-md rounded-3xl p-6 shadow-2xl border border-slate-100 transform transition-all">
                        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                            <div class="flex items-center space-x-2.5">
                                <div class="w-9 h-9 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-sm shadow">
                                    <i class="fa-solid fa-microchip"></i>
                                </div>
                                <h3 class="font-black text-slate-900 text-base">Daftarkan Perangkat Baru</h3>
                            </div>
                            <button type="button" onclick="closeAddDeviceModal()" class="text-slate-400 hover:text-slate-600 text-lg p-1.5 rounded-xl hover:bg-slate-100">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <form action="{{ route('admin.devices.store') }}" method="POST" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Kode Perangkat (Cth: SITANI-02) <span class="text-rose-500">*</span></label>
                                <input type="text" name="device_code" required placeholder="SITANI-02" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none uppercase font-mono font-bold">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Perangkat</label>
                                <input type="text" name="name" placeholder="ESP32-S3 Node Blok B" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Lokasi Kebun Kopi <span class="text-rose-500">*</span></label>
                                <input type="text" name="location" required placeholder="Blok B - Lereng Atas Air Naningan" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            </div>

                            <div class="pt-3 flex justify-end space-x-2 border-t border-slate-100">
                                <button type="button" onclick="closeAddDeviceModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition">
                                    Batal
                                </button>
                                <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black transition shadow-md shadow-emerald-600/20 active:scale-95">
                                    Simpan Perangkat
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- ========================================================================= -->
    <!-- BOTTOM NAVBAR KHUSUS MOBILE (4 MENU UTAMA)                                -->
    <!-- ========================================================================= -->
    <nav class="md:hidden fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200 grid grid-cols-4 px-2 py-1 shadow-[0_-8px_24px_rgba(15,23,42,0.06)]" style="padding-bottom: max(0.5rem, env(safe-area-inset-bottom));">
        <button onclick="switchTab('dashboard')" id="mobile-nav-dashboard" class="mobile-nav-btn flex min-h-14 flex-col items-center justify-center gap-1 rounded-2xl text-xs font-black text-emerald-800" data-tab="dashboard">
            <i class="fa-solid fa-chart-pie text-base"></i>
            <span class="text-[10px]">Dashboard</span>
        </button>
        <button onclick="switchTab('jadwal')" id="mobile-nav-jadwal" class="mobile-nav-btn flex min-h-14 flex-col items-center justify-center gap-1 rounded-2xl text-xs font-semibold text-slate-500" data-tab="jadwal">
            <i class="fa-regular fa-clock text-base"></i>
            <span class="text-[10px]">Jadwal</span>
        </button>
        <button onclick="switchTab('cuaca')" id="mobile-nav-cuaca" class="mobile-nav-btn flex min-h-14 flex-col items-center justify-center gap-1 rounded-2xl text-xs font-semibold text-slate-500" data-tab="cuaca">
            <i class="fa-solid fa-cloud-sun text-base"></i>
            <span class="text-[10px]">Cuaca</span>
        </button>
        <button onclick="switchTab('pengaturan')" id="mobile-nav-pengaturan" class="mobile-nav-btn flex min-h-14 flex-col items-center justify-center gap-1 rounded-2xl text-xs font-semibold text-slate-500" data-tab="pengaturan">
            <i class="fa-solid fa-sliders text-base"></i>
            <span class="text-[10px]">Alat</span>
        </button>
    </nav>

    <!-- ========================================================================= -->
    <!-- JAVASCRIPT & AJAX POLLING                                                 -->
    <!-- ========================================================================= -->
    <script>
        // Jam Real-time WIB
        function updateClock() {
            const now = new Date();
            const options = { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
            const timeString = new Intl.DateTimeFormat('id-ID', options).format(now);
            const clockEl = document.getElementById('realtimeClock');
            if (clockEl) clockEl.innerText = timeString + ' WIB';
        }
        setInterval(updateClock, 1000);
        updateClock();

        // Toggle Sidebar Mobile Drawer & Backdrop
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (sidebar) sidebar.classList.toggle('-translate-x-full');
            if (backdrop) backdrop.classList.toggle('hidden');
        }

        // Tab Switcher Desktop & Mobile
        function switchTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => tab.classList.add('hidden'));
            const targetTab = document.getElementById('tab-' + tabName);
            if (targetTab) targetTab.classList.remove('hidden');

            // Update Desktop Sidebar Buttons
            document.querySelectorAll('.sidebar-btn').forEach(btn => {
                const isActive = btn.id === 'nav-' + tabName;
                btn.className = `sidebar-btn w-full flex items-center space-x-3 px-4 py-3 rounded-2xl transition text-sm text-left ${isActive ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-600/20' : 'text-slate-400 hover:bg-slate-800/80 font-semibold'}`;
            });

            // Update Mobile Bottom Nav Buttons
            document.querySelectorAll('.mobile-nav-btn').forEach(btn => {
                const isActive = btn.dataset.tab === tabName;
                btn.className = `mobile-nav-btn flex min-h-14 flex-col items-center justify-center gap-1 rounded-2xl text-xs transition ${isActive ? 'font-black text-emerald-800' : 'font-semibold text-slate-500'}`;
            });

            // Close mobile sidebar if open
            const sidebar = document.getElementById('sidebar');
            if (sidebar && !sidebar.classList.contains('-translate-x-full') && window.innerWidth < 768) {
                toggleSidebar();
            }

            // Simpan tab aktif ke localStorage dan URL agar saat reload halaman tetap di tab ini
            try {
                localStorage.setItem('sitani_admin_active_tab', tabName);
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tabName);
                window.history.replaceState({}, '', url.toString());
            } catch (e) {
                console.warn('Gagal menyimpan state tab admin:', e);
            }

            if (tabName === 'dashboard') {
                setTimeout(updateChartRealtime, 150);
            }
        }

        const chartMetrics = {
            moisture: { labels: ['Kelembapan Tanah'], keys: ['moisture'], colors: ['#10b981'], unit: '%', endpoint: '/api/sensor/history' },
            temperature: { labels: ['Suhu Tanah'], keys: ['temperature'], colors: ['#ea580c'], unit: '°C', endpoint: '/api/sensor/history' },
            ec: { labels: ['Daya Hantar EC'], keys: ['ec'], colors: ['#2563eb'], unit: 'µS/cm', endpoint: '/api/sensor/history' },
            ph: { labels: ['Derajat Keasaman'], keys: ['ph'], colors: ['#7c3aed'], unit: 'pH', endpoint: '/api/sensor/history' },
            npk: { labels: ['Nitrogen', 'Fosfor', 'Kalium'], keys: ['nitrogen', 'phosphorus', 'potassium'], colors: ['#059669', '#0d9488', '#d97706'], unit: 'mg/kg', endpoint: '/api/sensor/history' },
            plts_soc: { labels: ['Kapasitas Baterai (SOC)'], keys: ['battery_soc'], colors: ['#059669'], unit: '%', endpoint: '/api/power/history' },
            plts_power: { labels: ['Panel Surya (PV)', 'Masuk Baterai', 'Pakai Baterai', 'Beban/Pompa'], keys: ['pv_power', 'battery_charge_power', 'battery_discharge_power', 'load_power'], colors: ['#f59e0b', '#10b981', '#e11d48', '#2563eb'], unit: 'W', endpoint: '/api/power/history' }
        };
        let chartRange = '1d';
        let chartMetric = 'moisture';
        let moistureChartInstance = null;

        function initChart() {
            const canvasEl = document.getElementById('moistureChart');
            if (!canvasEl) return;

            moistureChartInstance = new Chart(canvasEl, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: []
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { intersect: false, mode: 'index' },
                    scales: {
                        y: { beginAtZero: true, grid: { color: '#F1F5F9' } },
                        x: { grid: { display: false } }
                    },
                    plugins: { legend: { display: true, position: 'bottom' } }
                }
            });
        }

        function updateChartControls() {
            ['1d', '7d', '30d'].forEach(range => {
                const button = document.getElementById(`btnFilter${range}`);
                if (!button) return;

                button.className = `px-3 py-1 rounded-lg text-xs font-bold transition ${chartRange === range ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'}`;
            });
        }

        async function updateChartRealtime() {
            if (!moistureChartInstance) return;

            try {
                const metric = chartMetrics[chartMetric];
                const params = new URLSearchParams({ device_code: deviceCode, range: chartRange });
                const response = await fetch(`${metric.endpoint}?${params}`, { cache: 'no-store' });
                const result = await response.json();
                if (!response.ok || result.status !== 'success') {
                    throw new Error(result.message || 'Gagal memuat grafik sensor.');
                }

                moistureChartInstance.data.labels = result.labels || [];
                moistureChartInstance.data.datasets = metric.keys.map((key, index) => ({
                    label: metric.labels[index],
                    data: result.data[key] || [],
                    borderColor: metric.colors[index],
                    backgroundColor: `${metric.colors[index]}22`,
                    borderWidth: 2,
                    fill: metric.keys.length === 1,
                    tension: 0.3,
                    pointRadius: 2
                }));
                moistureChartInstance.options.scales.y.title = { display: true, text: metric.unit };
                moistureChartInstance.update('none');
            } catch (error) {
                console.error('Gagal memperbarui grafik sensor:', error);
            }
        }

        function setChartRange(range) {
            if (!['1d', '7d', '30d'].includes(range)) return;

            chartRange = range;
            updateChartControls();
            updateChartRealtime();
        }

        function changeChartMetric(metric) {
            if (!chartMetrics[metric]) return;

            chartMetric = metric;
            updateChartRealtime();
        }

        const deviceCode = @json($selectedDevice->device_code);
        let currentPumpStatus = {{ (int) ($selectedDevice->pump_status ?? 0) }};
        const soilThreshold = Number(@json($selectedDevice->soil_threshold ?? 45));
        const soilTarget = Number(@json($selectedDevice->soil_target ?? 75));
        const nutrientTargets = {
            nitrogen: Number(@json($selectedDevice->nitrogen_target ?? 40)),
            phosphorus: Number(@json($selectedDevice->phosphorus_target ?? 30)),
            potassium: Number(@json($selectedDevice->potassium_target ?? 50))
        };
        let dashboardRequestInProgress = false;
        let valveLogsRequestInProgress = false;

        function setMetricBadge(id, isAvailable, value, minimum, maximum = null) {
            const badge = document.getElementById(id);
            if (!badge) return;

            if (!isAvailable) {
                badge.textContent = 'Belum ada data';
                badge.className = 'text-[10px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-lg';
                return;
            }

            const inRange = value >= minimum && (maximum === null || value <= maximum);
            badge.textContent = inRange ? 'Dalam rentang' : 'Di luar rentang';
            badge.className = `text-[10px] font-bold px-2 py-0.5 rounded-lg ${inRange ? 'text-emerald-800 bg-emerald-100' : 'text-amber-800 bg-amber-100'}`;
        }

        function updateSensorDashboard(data) {
            const values = {
                moisture: Number(data.moisture) || 0,
                temperature: Number(data.temperature) || 0,
                ec: Number(data.ec) || 0,
                ph: Number(data.ph) || 0,
                nitrogen: Number(data.nitrogen) || 0,
                phosphorus: Number(data.phosphorus) || 0,
                potassium: Number(data.potassium) || 0
            };
            const available = data.data_available ? (data.available_parameters || {}) : {};

            document.getElementById('val-moisture').textContent = values.moisture.toFixed(1);
            document.getElementById('val-temperature').textContent = values.temperature.toFixed(1);
            document.getElementById('val-ec').textContent = Math.round(values.ec);
            document.getElementById('val-ph').textContent = values.ph.toFixed(1);
            document.getElementById('val-nitrogen').textContent = Math.round(values.nitrogen);
            document.getElementById('val-phosphorus').textContent = Math.round(values.phosphorus);
            document.getElementById('val-potassium').textContent = Math.round(values.potassium);

            const moistureBar = document.getElementById('bar-moisture');
            if (moistureBar) moistureBar.style.width = `${available.moisture ? Math.min(100, Math.max(0, values.moisture)) : 0}%`;

            setMetricBadge('badge-moisture', available.moisture === true, values.moisture, soilThreshold, soilTarget);
            setMetricBadge('badge-temperature', available.temperature === true, values.temperature, 22, 28);
            setMetricBadge('badge-ec', available.ec === true, values.ec, 300, 1200);
            setMetricBadge('badge-ph', available.ph === true, values.ph, 5.5, 6.5);
            setMetricBadge('badge-nitrogen', available.nitrogen === true, values.nitrogen, nutrientTargets.nitrogen);
            setMetricBadge('badge-phosphorus', available.phosphorus === true, values.phosphorus, nutrientTargets.phosphorus);
            setMetricBadge('badge-potassium', available.potassium === true, values.potassium, nutrientTargets.potassium);

            const sensorState = document.getElementById('sensorDataStateBadge');
            if (sensorState) {
                if (!data.data_available) {
                    sensorState.textContent = 'Belum ada data sensor';
                    sensorState.className = 'text-[11px] font-bold text-slate-600 bg-white px-3 py-1 rounded-xl border border-slate-200 shadow-sm';
                } else {
                    sensorState.textContent = data.data_is_fresh
                        ? `Data terbaru ${data.data_updated_diff || ''}`.trim()
                        : `Data lama ${data.data_updated_diff || ''}`.trim();
                    sensorState.className = `text-[11px] font-bold px-3 py-1 rounded-xl border shadow-sm ${data.data_is_fresh ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-amber-700 bg-amber-50 border-amber-200'}`;
                }
            }

            const parameterNames = Object.keys(available);
            const allParametersAvailable = data.data_available && parameterNames.length > 0
                && parameterNames.every(name => available[name] === true);
            const allParametersInRange = values.moisture >= soilThreshold && values.moisture <= soilTarget
                && values.temperature >= 22 && values.temperature <= 28
                && values.ec >= 300 && values.ec <= 1200
                && values.ph >= 5.5 && values.ph <= 6.5
                && values.nitrogen >= nutrientTargets.nitrogen
                && values.phosphorus >= nutrientTargets.phosphorus
                && values.potassium >= nutrientTargets.potassium;
            const insightTitle = document.getElementById('soilInsightTitle');
            const insightDescription = document.getElementById('soilInsightDescription');
            const insightRecommendation = document.getElementById('soilInsightRecommendation');

            if (insightTitle && insightDescription && insightRecommendation) {
                if (!data.data_available) {
                    insightTitle.textContent = 'Data belum tersedia';
                    insightDescription.textContent = 'Menunggu pembacaan sensor tanah untuk menampilkan evaluasi.';
                    insightRecommendation.textContent = 'Belum tersedia';
                } else if (!allParametersAvailable) {
                    insightTitle.textContent = 'Data sensor belum lengkap';
                    insightDescription.textContent = 'Sebagian parameter belum diterima dari probe RS485.';
                    insightRecommendation.textContent = 'Periksa probe';
                } else {
                    insightTitle.textContent = allParametersInRange ? 'Kondisi Tanah Sangat Prima' : 'Perlu Penyesuaian Lahan';
                    insightDescription.textContent = allParametersInRange
                        ? 'Semua parameter 7-in-1 berada dalam rentang target optimal tanaman kopi Robusta.'
                        : 'Satu atau lebih parameter (kelembapan/pH/NPK) memerlukan tindakan penyesuaian.';
                    insightRecommendation.textContent = allParametersInRange ? 'Pertahankan pola' : 'Cek pupuk & air';
                }
            }
        }

        function updateStatusBadge(element, status, label) {
            if (!element) return;
            const colors = {
                online: 'bg-emerald-100 text-emerald-800 border-emerald-200',
                offline: 'bg-rose-100 text-rose-700 border-rose-200',
                unknown: 'bg-slate-100 text-slate-600 border-slate-200'
            };
            const dots = {
                online: 'bg-emerald-500 animate-pulse',
                offline: 'bg-rose-500',
                unknown: 'bg-slate-400'
            };
            element.className = `inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border ${colors[status]}`;
            element.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${dots[status]} mr-1.5"></span>${label}`;
        }

        function updateDeviceIndicators(data, apiAvailable = true) {
            const status = !apiAvailable ? 'unknown' : (data.is_online ? 'online' : 'offline');
            const statusLabel = status === 'online' ? 'ESP32 online' : status === 'offline' ? 'ESP32 offline' : 'Status tidak diketahui';
            const espBadge = document.getElementById('badge-esp-status');
            const settingsBadge = document.getElementById('deviceSettingsStatusBadge');
            const settingsLastSeen = document.getElementById('deviceSettingsLastSeen');

            updateStatusBadge(espBadge, status, statusLabel);
            updateStatusBadge(settingsBadge, status, status === 'online' ? 'Online' : status === 'offline' ? 'Offline' : 'Tidak diketahui');
            if (settingsLastSeen) {
                settingsLastSeen.textContent = apiAvailable
                    ? (data.last_seen_diff || 'Belum pernah aktif')
                    : 'Tidak diketahui';
            }

            const cloudBadge = document.getElementById('cloudConnectionBadge');
            if (cloudBadge) {
                cloudBadge.className = `hidden sm:inline-flex items-center text-xs px-3 py-1 rounded-full font-bold border ${apiAvailable ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-rose-700 bg-rose-50 border-rose-200'}`;
                cloudBadge.innerHTML = `<i class="fa-solid ${apiAvailable ? 'fa-circle-check' : 'fa-circle-xmark'} mr-1.5"></i>${apiAvailable ? 'Server dapat dijangkau' : 'Server tidak dapat dijangkau'}`;
            }

            const networkAvailable = apiAvailable && data.wifi && data.wifi.available === true;
            const wifiStatus = networkAvailable ? 'online' : 'unknown';
            const wifiLabel = networkAvailable ? 'WiFi terhubung' : 'WiFi belum diketahui';
            const headerWifiBadge = document.getElementById('badge-wifi-status');
            const settingsWifiBadge = document.getElementById('deviceWifiStatusBadge');
            updateStatusBadge(headerWifiBadge, wifiStatus, `<i class="fa-solid fa-wifi mr-1 text-[9px]"></i>${wifiLabel}`);
            if (settingsWifiBadge) {
                settingsWifiBadge.className = `text-[10px] font-bold px-1.5 py-0.5 rounded ${wifiStatus === 'online' ? 'text-emerald-700 bg-emerald-50' : 'text-slate-600 bg-slate-200'}`;
                settingsWifiBadge.textContent = wifiStatus === 'online' ? 'Terhubung' : 'Belum ada data';
            }

            const lastSeen = document.getElementById('text-last-seen');
            if (lastSeen) lastSeen.textContent = apiAvailable ? (data.last_seen || 'Belum pernah aktif') : 'Tidak diketahui';

            const ssid = document.getElementById('deviceWifiSsid');
            const rssi = document.getElementById('deviceWifiRssi');
            const strength = document.getElementById('deviceWifiStrength');
            const ipAddress = document.getElementById('deviceIpAddress');
            const macAddress = document.getElementById('deviceMacAddress');
            const firmwareVersion = document.getElementById('deviceFirmwareVersion');
            if (ssid) ssid.textContent = data.wifi && data.wifi.ssid_configured ? data.wifi.ssid_configured : '0';
            if (rssi) rssi.textContent = networkAvailable && data.wifi.rssi !== null ? `${data.wifi.rssi} dBm` : '0 dBm';
            if (strength) {
                strength.textContent = networkAvailable ? data.wifi.strength : 'Belum ada data';
                strength.className = `text-[10px] font-bold px-1.5 py-0.5 rounded ${networkAvailable ? 'text-emerald-700 bg-emerald-50' : 'text-slate-600 bg-slate-200'}`;
            }
            if (ipAddress) ipAddress.textContent = networkAvailable && data.ip_address ? data.ip_address : '0.0.0.0';
            if (macAddress) macAddress.textContent = networkAvailable && data.mac_address ? data.mac_address : '00:00:00:00:00:00';
            if (firmwareVersion) firmwareVersion.textContent = networkAvailable && data.firmware_version ? data.firmware_version : '0';
            
            // Perbarui juga badge versi terpasang di Seksi OTA
            const activeFwBadge = document.getElementById('activeInstalledFwVersion');
            if (activeFwBadge && data.firmware_version) {
                const prev = activeFwBadge.textContent.trim();
                activeFwBadge.textContent = data.firmware_version;
                // Jika versi berubah (misal setelah OTA selesai), beri notifikasi sukses!
                if (prev !== '0' && prev !== '' && prev !== data.firmware_version) {
                    showOtaSuccessNotification(data.firmware_version);
                }
            }
        }

        // Notifikasi Toast ketika Firmware Baru Berhasil Terpasang di ESP32
        function showOtaSuccessNotification(version) {
            const toast = document.createElement('div');
            toast.className = 'fixed top-6 right-6 z-50 p-4 bg-emerald-600 text-white rounded-2xl shadow-2xl flex items-center space-x-3 transition-all duration-500 transform translate-y-0';
            toast.innerHTML = `
                <div class="w-10 h-10 rounded-xl bg-white text-emerald-600 flex items-center justify-center font-bold text-lg shadow">
                    <i class="fa-solid fa-cloud-arrow-down"></i>
                </div>
                <div>
                    <h4 class="font-black text-sm uppercase tracking-wider">OTA Update Berhasil!</h4>
                    <p class="text-xs text-emerald-100 mt-0.5">ESP32 sekarang menjalankan firmware versi <strong>${version}</strong>.</p>
                </div>
                <button onclick="this.parentElement.remove()" class="text-emerald-200 hover:text-white p-1">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            `;
            document.body.appendChild(toast);
            setTimeout(() => {
                toast.classList.add('opacity-0', 'translate-y-2');
                setTimeout(() => toast.remove(), 500);
            }, 8000);
        }

        function updateValveLogsTable(logs) {
            const tableBody = document.getElementById('valveLogsTableBody');
            if (!tableBody) return;
            tableBody.replaceChildren();

            if (!logs.length) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = 5;
                cell.className = 'py-8 text-center text-slate-400';
                cell.textContent = 'Belum ada catatan aktivitas penyiraman pada perangkat ini.';
                row.appendChild(cell);
                tableBody.appendChild(row);
                return;
            }

            logs.forEach(log => {
                const row = document.createElement('tr');
                row.className = 'hover:bg-slate-50/80 transition';

                const time = document.createElement('td');
                time.className = 'py-3.5 px-4 font-bold text-slate-900 whitespace-nowrap';
                time.textContent = log.time || '0';

                const duration = document.createElement('td');
                duration.className = 'py-3.5 px-4 text-slate-600 whitespace-nowrap';
                duration.textContent = log.duration || '0';

                const sourceCell = document.createElement('td');
                sourceCell.className = 'py-3.5 px-4 whitespace-nowrap';
                const source = document.createElement('span');
                source.className = 'px-2.5 py-1 bg-slate-100 text-slate-700 font-bold rounded-lg border border-slate-200 text-[11px]';
                source.textContent = log.source || 'Tidak diketahui';
                sourceCell.appendChild(source);

                const statusCell = document.createElement('td');
                statusCell.className = 'py-3.5 px-4 text-center whitespace-nowrap';
                const status = document.createElement('span');
                const isOn = log.status === 'ON';
                status.className = `inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black ${isOn ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700'}`;
                status.textContent = isOn ? 'Buka (ON)' : 'Tutup (OFF)';
                statusCell.appendChild(status);

                const operator = document.createElement('td');
                operator.className = 'py-3.5 px-4 text-right font-semibold text-slate-600 whitespace-nowrap';
                operator.textContent = log.triggered_by || log.source || 'Tidak diketahui';

                row.append(time, duration, sourceCell, statusCell, operator);
                tableBody.appendChild(row);
            });
        }

        async function fetchValveLogsRealtime() {
            if (valveLogsRequestInProgress) return;
            valveLogsRequestInProgress = true;

            try {
                const response = await fetch(`/api/device/${encodeURIComponent(deviceCode)}/valve-logs`, { cache: 'no-store' });
                const data = await response.json();
                if (!response.ok || data.status !== 'success') {
                    throw new Error(data.message || 'Gagal memuat riwayat penyiraman.');
                }

                updateValveLogsTable(Array.isArray(data.logs) ? data.logs : []);
                const updatedAt = document.getElementById('valveLogsLastUpdated');
                if (updatedAt) {
                    updatedAt.textContent = `Diperbarui ${new Intl.DateTimeFormat('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false
                    }).format(new Date())} WIB`;
                }
            } catch (error) {
                console.error('Gagal memperbarui riwayat penyiraman:', error);
                const updatedAt = document.getElementById('valveLogsLastUpdated');
                if (updatedAt) updatedAt.textContent = 'Gagal memperbarui riwayat';
            } finally {
                valveLogsRequestInProgress = false;
            }
        }

        let adminPumpCountdownInterval = null;
        let adminPumpRemainingSec = 0;

        function formatAdminTime(totalSeconds) {
            const m = Math.floor(totalSeconds / 60);
            const s = totalSeconds % 60;
            return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
        }

        // Sinkronisasi countdown dari server — semua dashboard pakai waktu server yang sama
        function syncAdminPumpCountdown(serverRemainingSeconds) {
            adminPumpRemainingSec = Math.max(0, Math.round(serverRemainingSeconds || 0));
            const box = document.getElementById('pumpCountdownBox');
            const timerEl = document.getElementById('pumpCountdownText');
            const buttonText = document.getElementById('mainPumpButtonText');

            if (adminPumpRemainingSec > 0 && currentPumpStatus === 1) {
                if (box) box.classList.remove('hidden');
                if (timerEl) timerEl.textContent = formatAdminTime(adminPumpRemainingSec);
                if (buttonText) buttonText.textContent = `MATIKAN POMPA (${formatAdminTime(adminPumpRemainingSec)})`;

                // Ticker lokal 1 detik untuk tampilan halus, di-overwrite setiap poll server
                if (!adminPumpCountdownInterval) {
                    adminPumpCountdownInterval = setInterval(() => {
                        if (adminPumpRemainingSec > 0) {
                            adminPumpRemainingSec--;
                            if (timerEl) timerEl.textContent = formatAdminTime(adminPumpRemainingSec);
                            if (buttonText && currentPumpStatus === 1) {
                                buttonText.textContent = `MATIKAN POMPA (${formatAdminTime(adminPumpRemainingSec)})`;
                            }
                        }
                        if (adminPumpRemainingSec <= 0) {
                            clearInterval(adminPumpCountdownInterval);
                            adminPumpCountdownInterval = null;
                            updatePumpControls(0);
                        }
                    }, 1000);
                }
            } else if (currentPumpStatus !== 1) {
                if (adminPumpCountdownInterval) { clearInterval(adminPumpCountdownInterval); adminPumpCountdownInterval = null; }
                adminPumpRemainingSec = 0;
                if (box) box.classList.add('hidden');
            }
        }

        function stopAdminPumpCountdown() {
            if (adminPumpCountdownInterval) {
                clearInterval(adminPumpCountdownInterval);
                adminPumpCountdownInterval = null;
            }
            adminPumpRemainingSec = 0;
            const box = document.getElementById('pumpCountdownBox');
            if (box) box.classList.add('hidden');
        }

        function updatePumpControls(status, serverRemainingSeconds = null) {
            currentPumpStatus = Number(status) === 1 ? 1 : 0;
            const isOn = currentPumpStatus === 1;
            const card = document.getElementById('pumpControlCard');
            const iconBox = document.getElementById('pumpIconBox');
            const badge = document.getElementById('pumpStatusBadge');
            const subtitle = document.getElementById('pumpStatusSubtitle');
            const button = document.getElementById('mainPumpButton');
            const buttonIcon = document.getElementById('mainPumpIcon');
            const buttonText = document.getElementById('mainPumpButtonText');
            const headerBadge = document.getElementById('badge-pump-header');
            const bannerBadge = document.getElementById('bannerPumpStatus');

            if (card) card.classList.toggle('border-emerald-300', isOn);
            if (card) card.classList.toggle('border-rose-300', !isOn);
            if (iconBox) {
                iconBox.className = `w-9 h-9 rounded-2xl flex items-center justify-center text-sm ${isOn ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600'}`;
            }
            if (badge) {
                badge.className = `px-3 py-1 text-xs font-black rounded-full border flex items-center ${isOn ? 'bg-emerald-100 text-emerald-700 border-emerald-200' : 'bg-rose-100 text-rose-700 border-rose-200'}`;
                badge.innerHTML = `<span class="w-2 h-2 rounded-full ${isOn ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500'} inline-block mr-1.5"></span> Pompa ${isOn ? 'NYALA (ON)' : 'MATI (OFF)'}`;
            }
            if (subtitle) {
                subtitle.textContent = isOn
                    ? 'Pompa sedang aktif mengalirkan air ke jaringan tetes. Matikan secara manual atau tunggu durasi selesai.'
                    : 'Sistem irigasi tetes saat ini dalam keadaan tidak menyiram. Nyalakan pompa manual atau pilih preset durasi.';
            }
            if (button) {
                button.className = `w-full py-4 text-white font-black rounded-2xl text-sm transition shadow-lg flex items-center justify-center space-x-2 active:scale-98 ${isOn ? 'bg-rose-600 hover:bg-rose-700 shadow-rose-600/30' : 'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-600/30'}`;
            }
            if (buttonIcon) buttonIcon.className = `fa-solid ${isOn ? 'fa-stop' : 'fa-play'}`;
            if (headerBadge) {
                headerBadge.className = `inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border ${isOn ? 'bg-emerald-100 text-emerald-700 border-emerald-200' : 'bg-rose-100 text-rose-700 border-rose-200'}`;
                headerBadge.innerHTML = `<i class="fa-solid fa-faucet-drip mr-1 text-[9px]"></i> Pompa ${isOn ? 'ON' : 'OFF'}`;
            }
            if (bannerBadge) {
                bannerBadge.className = `inline-flex items-center px-3 py-1.5 rounded-xl text-xs font-black border ${isOn ? 'bg-emerald-100 text-emerald-700 border-emerald-200' : 'bg-rose-100 text-rose-700 border-rose-200'}`;
                bannerBadge.innerHTML = `<span class="w-2 h-2 rounded-full ${isOn ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500'} mr-1.5"></span> Pompa ${isOn ? 'ON' : 'OFF'}`;
            }

            if (isOn) {
                syncAdminPumpCountdown(serverRemainingSeconds != null ? serverRemainingSeconds : 900);
                if (buttonText && adminPumpRemainingSec > 0) {
                    buttonText.textContent = `MATIKAN POMPA (${formatAdminTime(adminPumpRemainingSec)})`;
                } else if (buttonText) {
                    buttonText.textContent = 'MATIKAN POMPA SEKARANG';
                }
            } else {
                stopAdminPumpCountdown();
                if (buttonText) buttonText.textContent = `NYALAKAN POMPA (${adminSelectedDuration} MNT)`;
            }
            updateAdminPresetButtonsUI(adminSelectedDuration);
        }

        let adminSelectedDuration = 15;

        function selectAdminPresetDuration(minutes) {
            if (currentPumpStatus === 1) {
                // Sedang berjalan, jangan timpa
                return;
            }
            adminSelectedDuration = minutes;
            updateAdminPresetButtonsUI(minutes);
            const buttonText = document.getElementById('mainPumpButtonText');
            if (buttonText && currentPumpStatus === 0) {
                buttonText.textContent = `NYALAKAN POMPA (${minutes} MNT)`;
            }
        }

        function updateAdminPresetButtonsUI(activeMinutes) {
            [15, 30, 60].forEach(m => {
                const btn = document.getElementById(`adminPresetBtn${m}`);
                if (!btn) return;
                if (currentPumpStatus === 1) {
                    btn.className = 'py-2.5 bg-slate-100 text-slate-400 border border-slate-200 rounded-xl text-xs font-bold flex items-center justify-center space-x-1 opacity-60 cursor-not-allowed';
                } else {
                    if (m === activeMinutes) {
                        btn.className = 'py-2.5 bg-emerald-700 text-white border-2 border-emerald-600 rounded-xl text-xs font-black transition flex items-center justify-center space-x-1 shadow-sm active:scale-95';
                    } else {
                        btn.className = 'py-2.5 bg-slate-50 hover:bg-emerald-50 hover:text-emerald-700 border border-slate-200 hover:border-emerald-300 rounded-xl text-xs font-bold text-slate-700 transition flex items-center justify-center space-x-1 active:scale-95';
                    }
                }
            });

            const notice = document.getElementById('adminPresetNotice');
            if (notice) {
                if (currentPumpStatus === 1) {
                    notice.textContent = 'Penyiraman sedang berjalan';
                    notice.className = 'text-[11px] font-bold text-amber-600';
                } else {
                    notice.textContent = `Durasi: ${activeMinutes} menit terpilih`;
                    notice.className = 'text-[11px] font-medium text-emerald-700';
                }
            }
        }

        // Kontrol Pompa
        async function triggerPump(status, duration = null) {
            const targetDuration = duration !== null ? duration : adminSelectedDuration;
            const payload = { device_code: deviceCode, pump_status: status };
            if (status === 1) payload.duration = targetDuration;
            const button = document.getElementById('mainPumpButton');
            if (button) button.disabled = true;

            // OPTIMISTIC UI: Langsung ubah status UI seketika tombol diklik (0 delay)
            updatePumpControls(status, targetDuration * 60);

            try {
                const response = await fetch('/api/device/pump-control', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify(payload)
                });
                const data = await response.json();
                if (!response.ok || data.status !== 'success') {
                    throw new Error(data.message || 'Gagal mengirim perintah ke server.');
                }
                updatePumpControls(data.pump_status, data.remaining_seconds);
            } catch (error) {
                console.error('Gagal mengirim perintah pompa:', error);
                alert(error.message || 'Gagal mengirim perintah ke server.');
                // Kembalikan ke status semula jika gagal
                checkPumpStatusRealtime();
            } finally {
                if (button) button.disabled = false;
            }
        }

        function toggleMainPump() {
            triggerPump(currentPumpStatus === 1 ? 0 : 1, adminSelectedDuration);
        }

        function startCustomDuration() {
            if (currentPumpStatus === 1) return;
            let customInput = document.getElementById('customDuration');
            let minutes = parseInt(customInput.value);
            if (isNaN(minutes) || minutes <= 0) {
                alert('Masukkan durasi menit yang valid!');
                return;
            }
            adminSelectedDuration = minutes;
            updateAdminPresetButtonsUI(0);
            triggerPump(1, minutes);
        }

        function checkPumpStatusRealtime() {
            fetch(`/api/device/${encodeURIComponent(deviceCode)}/pump-status`, { cache: 'no-store' })
                .then(response => response.json())
                .then(data => {
                    const isOn = Number(data.pump_status) === 1;
                    updatePumpControls(isOn, data.remaining_seconds);
                })
                .catch(err => console.error('Gagal memuat status pompa:', err));
        }

        function togglePasswordVisibility(inputId = 'inputWifiPass', iconId = 'eyeIconWifi') {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                if (icon) icon.className = "fa-solid fa-eye-slash text-emerald-600 text-xs";
            } else {
                input.type = 'password';
                if (icon) icon.className = "fa-solid fa-eye text-slate-400 text-xs";
            }
        }

        function changeActiveDevice(deviceCode) {
            window.location.href = `{{ route('admin.dashboard') }}?tab=pengaturan&device_code=${deviceCode}`;
        }

        function openAddDeviceModal() {
            const modal = document.getElementById('modalAddDevice');
            if (modal) modal.classList.remove('hidden');
        }

        function closeAddDeviceModal() {
            const modal = document.getElementById('modalAddDevice');
            if (modal) modal.classList.add('hidden');
        }

        // Live Open-Meteo Weather for Air Naningan, Tanggamus
        async function fetchLiveWeather() {
            const latitude = -5.35;
            const longitude = 104.65;
            const url = `https://api.open-meteo.com/v1/forecast?latitude=${latitude}&longitude=${longitude}&current=temperature_2m,relative_humidity_2m&daily=temperature_2m_max,temperature_2m_min,precipitation_probability_max&timezone=Asia%2FJakarta`;
            try {
                const response = await fetch(url, { cache: 'no-store' });
                if (!response.ok) throw new Error('Open-Meteo tidak dapat dijangkau.');
                const data = await response.json();
                if (!data.current || !data.daily || !Array.isArray(data.daily.time)) {
                    throw new Error('Respons Open-Meteo tidak berisi data cuaca yang lengkap.');
                }
                let temp = data.current.temperature_2m;
                let humidity = data.current.relative_humidity_2m;
                const weatherStatus = document.getElementById('weatherStatusBadge');
                if (weatherStatus) {
                    weatherStatus.className = 'text-xs bg-emerald-50 text-emerald-700 px-3 py-1 rounded-full font-bold border border-emerald-200';
                    weatherStatus.innerHTML = '<i class="fa-solid fa-satellite-dish mr-1"></i> Open-Meteo terhubung';
                }

                let container = document.getElementById('liveWeatherContainer');
                if (container) {
                    container.innerHTML = `
                        <div class="p-5 bg-gradient-to-br from-emerald-50/80 to-white rounded-3xl border border-emerald-100 flex items-center justify-between shadow-sm">
                            <div>
                                <span class="text-xs font-black text-emerald-600 uppercase tracking-wider">Suhu Udara</span>
                                <h4 class="text-2xl font-black text-emerald-950 mt-1">${temp}°C</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5">Air Naningan, Lampung</p>
                            </div>
                            <div class="w-12 h-12 bg-emerald-600 text-white rounded-2xl flex items-center justify-center shadow-md shadow-emerald-600/20">
                                <i class="fa-solid fa-temperature-high text-xl"></i>
                            </div>
                        </div>
                        <div class="p-5 bg-gradient-to-br from-blue-50/80 to-white rounded-3xl border border-blue-100 flex items-center justify-between shadow-sm">
                            <div>
                                <span class="text-xs font-black text-blue-600 uppercase tracking-wider">Kelembapan Udara</span>
                                <h4 class="text-2xl font-black text-blue-950 mt-1">${humidity}%</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5">RH Lingkungan Kebun</p>
                            </div>
                            <div class="w-12 h-12 bg-blue-600 text-white rounded-2xl flex items-center justify-center shadow-md shadow-blue-600/20">
                                <i class="fa-solid fa-droplet text-xl"></i>
                            </div>
                        </div>
                        <div class="p-5 bg-gradient-to-br from-purple-50/80 to-white rounded-3xl border border-purple-100 flex items-center justify-between shadow-sm">
                            <div>
                                <span class="text-xs font-black text-purple-600 uppercase tracking-wider">Zona Waktu</span>
                                <h4 class="text-xl font-black text-purple-950 mt-1">WIB (GMT+7)</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5">Sumber data: Open-Meteo</p>
                            </div>
                            <div class="w-12 h-12 bg-purple-600 text-white rounded-2xl flex items-center justify-center shadow-md shadow-purple-600/20">
                                <i class="fa-solid fa-globe text-xl"></i>
                            </div>
                        </div>
                    `;
                }

                let dailyContainer = document.getElementById('dailyForecastContainer');
                if (dailyContainer) {
                    dailyContainer.innerHTML = '';
                    for (let i = 0; i < 5; i++) {
                        let dateStr = data.daily.time[i];
                        let maxTemp = data.daily.temperature_2m_max[i];
                        let minTemp = data.daily.temperature_2m_min[i];
                        let rainProb = data.daily.precipitation_probability_max[i];
                        let options = { weekday: 'long', day: 'numeric', month: 'short' };
                        let formattedDate = new Date(dateStr).toLocaleDateString('id-ID', options);
                        if (i === 0) formattedDate = "Hari Ini";

                        dailyContainer.innerHTML += `
                            <div class="bg-white hover:bg-emerald-50/30 p-4 rounded-2xl border border-slate-200/80 hover:border-emerald-300 text-center transition shadow-sm">
                                <div class="text-xs font-black text-slate-800 mb-2 pb-2 border-b border-slate-100">${formattedDate}</div>
                                <div class="my-2.5">
                                    <div class="text-base font-black text-emerald-800">${maxTemp}°C</div>
                                    <div class="text-[11px] font-medium text-slate-400">Min: ${minTemp}°C</div>
                                </div>
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-blue-50 text-blue-700 text-[10px] font-black rounded-lg border border-blue-100">
                                    <i class="bi bi-cloud-rain-fill text-xs text-blue-500"></i>
                                    <span>${rainProb}%</span>
                                </div>
                            </div>
                        `;
                    }
                }
            } catch (error) {
                console.error("Gagal memuat data cuaca:", error);
                const weatherStatus = document.getElementById('weatherStatusBadge');
                if (weatherStatus) {
                    weatherStatus.className = 'text-xs bg-rose-50 text-rose-700 px-3 py-1 rounded-full font-bold border border-rose-200';
                    weatherStatus.innerHTML = '<i class="fa-solid fa-circle-xmark mr-1"></i> Cuaca tidak tersedia';
                }
            }
        }

        function resetTelemetryIndicators() {
            const emptyData = {
                is_online: false,
                last_seen: 'Tidak diketahui',
                last_seen_diff: 'Tidak diketahui',
                data_available: false,
                data_is_fresh: false,
                available_parameters: {},
                moisture: 0,
                temperature: 0,
                ec: 0,
                ph: 0,
                nitrogen: 0,
                phosphorus: 0,
                potassium: 0
            };
            updateDeviceIndicators(emptyData, false);
            updateSensorDashboard(emptyData);
        }

        function updatePltsDashboard(plts) {
            if (!plts) return;

            const available = Boolean(plts.available);
            const configured = Boolean(plts.configured);
            const soc = plts.battery_soc;
            const pv = plts.pv_power;

            const headerText = document.getElementById('header-plts-text');
            if (headerText) {
                headerText.textContent = (available && soc !== null)
                    ? `PLTS: ${Math.round(soc)}% • PV ${Math.round(pv ?? 0)}W`
                    : (configured ? 'PLTS: Menunggu Data' : 'PLTS: Hubungkan Deye');
            }

            const setupCta = document.getElementById('plts-setup-cta');
            if (setupCta) setupCta.classList.toggle('hidden', configured);

            const errorNote = document.getElementById('plts-error-note');
            const errorText = document.getElementById('plts-error-text');
            if (errorNote && errorText) {
                errorNote.classList.toggle('hidden', !plts.last_error);
                errorText.textContent = plts.last_error || '';
            }

            const statusBadge = document.getElementById('plts-battery-status-badge');
            if (statusBadge) {
                const st = plts.battery_status || 'Standby';
                const styles = {
                    Charging: 'bg-emerald-100 text-emerald-800 border-emerald-200',
                    Discharging: 'bg-amber-100 text-amber-800 border-amber-200',
                    Standby: 'bg-slate-100 text-slate-600 border-slate-200'
                };
                statusBadge.className = `px-2.5 py-0.5 rounded-full text-[10px] font-black border ${styles[st] || styles.Standby}`;
                statusBadge.textContent = available ? (st === 'Charging' ? 'Mengisi (Charging)' : st === 'Discharging' ? 'Terpakai (Discharging)' : 'Standby') : 'Menunggu Data';
            }

            const updatedAt = document.getElementById('plts-updated-at');
            if (updatedAt) {
                updatedAt.textContent = available && plts.updated_at
                    ? `Update: ${plts.updated_at}`
                    : (configured ? 'Menunggu tarik data berikutnya...' : 'Belum terhubung Cloud API');
            }

            const setText = (id, val, dec = null) => {
                const el = document.getElementById(id);
                if (!el) return;
                el.textContent = (val !== null && val !== undefined)
                    ? (dec !== null ? Number(val).toFixed(dec) : Math.round(Number(val)))
                    : '--';
            };

            setText('plts-soc-val', soc, 1);
            setText('plts-voltage-val', plts.battery_voltage, 1);
            setText('plts-current-val', plts.battery_current, 1);
            setText('plts-charge-val', plts.battery_charge_power);
            setText('plts-pv-val', pv);
            setText('plts-discharge-val', plts.battery_discharge_power);
            setText('plts-load-val', plts.load_power);
            setText('plts-daily-pv', plts.daily_pv_kwh, 2);
            setText('plts-daily-load', plts.daily_load_kwh, 2);
            setText('plts-daily-charge', plts.daily_charge_kwh, 2);
            setText('plts-daily-discharge', plts.daily_discharge_kwh, 2);

            const socBar = document.getElementById('plts-soc-bar');
            if (socBar) {
                const pct = soc !== null && soc !== undefined ? Math.min(100, Math.max(0, Number(soc))) : 0;
                socBar.style.width = `${pct}%`;
                socBar.className = `h-full rounded-full transition-all duration-500 ${pct < 25 ? 'bg-rose-500' : pct < 50 ? 'bg-amber-500' : 'bg-emerald-500'}`;
            }

            const stateEl = document.getElementById('plts-device-state');
            if (stateEl) {
                stateEl.textContent = plts.device_state || (configured ? 'Aktif (Sync 2 mnt)' : 'Belum Aktif');
            }
        }

        async function fetchDashboardData() {
            if (dashboardRequestInProgress) return;
            dashboardRequestInProgress = true;

            try {
                const response = await fetch(`/api/sensor/latest?device_code=${encodeURIComponent(deviceCode)}`, { cache: 'no-store' });
                const data = await response.json();
                if (!response.ok || data.status !== 'success') {
                    throw new Error(data.message || 'Gagal memuat status perangkat.');
                }

                updateDeviceIndicators(data);
                updateSensorDashboard(data);
                updatePltsDashboard(data.plts);
                if (data.pump_status !== undefined) {
                    updatePumpControls(Number(data.pump_status) === 1, data.remaining_seconds);
                }
            } catch (error) {
                console.error('Gagal mengambil status perangkat dan data sensor:', error);
                resetTelemetryIndicators();
            } finally {
                dashboardRequestInProgress = false;
            }
        }

        function exportCSV() {
            alert('Mengunduh data log sensor dan riwayat penyiraman dalam format .CSV ...');
        }

        // Jalankan Saat Halaman Dimuat
        document.addEventListener("DOMContentLoaded", function () {
            initChart();
            fetchDashboardData();
            updateChartRealtime();
            updatePumpControls(currentPumpStatus);
            checkPumpStatusRealtime();
            fetchValveLogsRealtime();
            fetchLiveWeather();

            // Cek parameter tab di URL atau localStorage (agar saat refresh/reload tetap di tab yang sama)
            const urlParams = new URLSearchParams(window.location.search);
            const activeTab = urlParams.get('tab') || localStorage.getItem('sitani_admin_active_tab') || 'dashboard';
            if (activeTab) {
                switchTab(activeTab);
            }

            // Scroll ke seksi hash jika ada (misal: #firmware-section)
            if (window.location.hash) {
                const targetEl = document.querySelector(window.location.hash);
                if (targetEl) {
                    setTimeout(() => targetEl.scrollIntoView({ behavior: 'smooth' }), 300);
                }
            }

            setInterval(fetchDashboardData, 4000);
            setInterval(updateChartRealtime, 5000);
            setInterval(fetchValveLogsRealtime, 4000);
            setInterval(checkPumpStatusRealtime, 2000);
        });
    </script>
</body>

</html>
