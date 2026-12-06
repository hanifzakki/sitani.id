<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SITANI.ID - Panel Mitra & Riset Kebun Kopi</title>
    <link rel="icon" type="image/png" href="{{ asset('images/sitani.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-stone-50 text-slate-800 antialiased">
    <div class="min-h-screen md:flex">
        <!-- Backdrop Mobile -->
        <div id="sidebarBackdrop" onclick="toggleSidebar()" class="fixed inset-0 z-30 hidden bg-slate-950/40 md:hidden"></div>

        <!-- SIDEBAR MITRA -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col justify-between bg-slate-900 text-slate-100 shadow-xl transition-transform duration-300 md:translate-x-0">
            <div>
                <!-- Brand Header -->
                <div class="flex items-center gap-3 border-b border-slate-800 px-6 py-5">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600 text-xl text-white shadow-md">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                    <div>
                        <h1 class="text-lg font-extrabold tracking-wide text-white">SITANI.ID</h1>
                        <p class="text-xs font-semibold text-indigo-400">Panel Mitra & Riset</p>
                    </div>
                    <button onclick="toggleSidebar()" class="ml-auto text-slate-400 hover:text-white md:hidden" aria-label="Tutup menu">
                        <i class="fa-solid fa-xmark text-xl"></i>
                    </button>
                </div>

                <!-- Device Info Pill -->
                <div class="mx-4 mt-4 rounded-xl bg-slate-800/70 p-3.5 border border-slate-700/60 text-xs">
                    <div class="flex items-center justify-between text-slate-400">
                        <span>Lahan Pengamatan:</span>
                        <span class="rounded bg-indigo-900/60 text-indigo-300 px-2 py-0.5 font-bold">Mitra Binaan</span>
                    </div>
                    <p class="mt-1 font-bold text-white text-sm">Blok A - Robusta Naningan</p>
                    <p class="mt-0.5 text-slate-400 text-[11px]"><i class="fa-solid fa-microchip mr-1"></i>Kode Node: {{ $deviceCode }}</p>
                </div>

                <!-- Navigation Links -->
                <nav class="space-y-1.5 p-4 mt-2">
                    <button id="nav-ringkasan" onclick="switchTab('ringkasan')" class="sidebar-btn flex w-full items-center gap-3 rounded-xl bg-indigo-600 px-4 py-3 text-left font-semibold text-white shadow-sm transition">
                        <i class="fa-solid fa-chart-pie w-5 text-center"></i>
                        <span>Ringkasan Sensor</span>
                    </button>
                    <button id="nav-analisis" onclick="switchTab('analisis')" class="sidebar-btn flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left font-medium text-slate-300 hover:bg-slate-800 transition">
                        <i class="fa-solid fa-flask w-5 text-center"></i>
                        <span>Kualitas Tanah (NPK)</span>
                    </button>
                    <button id="nav-grafik" onclick="switchTab('grafik')" class="sidebar-btn flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left font-medium text-slate-300 hover:bg-slate-800 transition">
                        <i class="fa-solid fa-chart-line w-5 text-center"></i>
                        <span>Tren Riwayat Data</span>
                    </button>
                    <button id="nav-irigasi" onclick="switchTab('irigasi')" class="sidebar-btn flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left font-medium text-slate-300 hover:bg-slate-800 transition">
                        <i class="fa-solid fa-faucet-drip w-5 text-center"></i>
                        <span>Log Konsumsi Air</span>
                    </button>
                    <button id="nav-cuaca" onclick="switchTab('cuaca')" class="sidebar-btn flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left font-medium text-slate-300 hover:bg-slate-800 transition">
                        <i class="fa-solid fa-cloud-sun w-5 text-center"></i>
                        <span>Cuaca Kebun</span>
                    </button>
                </nav>
            </div>

            <!-- Footer Sidebar: Profil & Logout -->
            <div class="border-t border-slate-800 p-4">
                <div class="flex items-center gap-3 rounded-xl bg-slate-800/50 p-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-500/20 text-indigo-400 font-bold">
                        <i class="fa-solid fa-handshake"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-bold text-white">{{ auth()->user()->name ?? 'Mitra Riset' }}</p>
                        <p class="text-[10px] text-indigo-400 font-medium">Akses Read-Only</p>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="text-slate-400 hover:text-rose-400 p-1.5 transition" title="Keluar">
                            <i class="fa-solid fa-right-from-bracket"></i>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- MAIN CONTENT AREA -->
        <main class="min-w-0 flex-1 md:ml-72 pb-24 md:pb-8">
            <!-- Top Navbar -->
            <header class="sticky top-0 z-20 flex items-center justify-between border-b border-stone-200 bg-white/90 px-4 py-3.5 backdrop-blur sm:px-6">
                <div class="flex items-center gap-3">
                    <button onclick="toggleSidebar()" class="rounded-xl border border-stone-200 p-2 text-slate-600 hover:bg-stone-50 md:hidden" aria-label="Buka menu">
                        <i class="fa-solid fa-bars text-lg"></i>
                    </button>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900 sm:text-lg">Panel Monitoring Kemitraan</h2>
                        <div class="flex items-center gap-2 text-xs text-slate-500">
                            <span>Lahan: Kebun Kopi Air Naningan</span>
                            <span>•</span>
                            <span id="badge-esp-status" class="inline-flex items-center gap-1.5 font-bold {{ $device?->isOnline() ? 'text-emerald-700' : 'text-rose-700' }}">
                                <span class="h-2 w-2 rounded-full {{ $device?->isOnline() ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500' }}"></span>
                                <span id="badge-esp-text">{{ $device?->isOnline() ? 'Sensor Terhubung' : 'Sensor Terputus (Offline)' }}</span>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <!-- Realtime Clock -->
                    <div class="hidden items-center gap-1.5 rounded-full bg-stone-100 px-3 py-1.5 text-xs font-semibold text-slate-700 sm:flex">
                        <i class="fa-regular fa-clock text-slate-500"></i>
                        <span id="realtimeClock">--:-- WIB</span>
                    </div>

                    <!-- Realtime Pump Status Badge -->
                    <span id="badge-pump-mitra" class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 border border-rose-200 px-3 py-1.5 text-xs font-bold text-rose-700 transition">
                        <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                        <span id="badge-pump-mitra-text">Pompa MATI</span>
                    </span>

                    <!-- Unduh CSV Button -->
                    <a href="{{ route('petani.exportCsv', ['device_code' => $deviceCode]) }}" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-3 py-2 text-xs font-bold text-white shadow-sm hover:bg-indigo-700 transition" title="Ekspor Dataset CSV">
                        <i class="fa-solid fa-file-arrow-down"></i>
                        <span class="hidden sm:inline">Ekspor CSV</span>
                    </a>

                    <!-- Role Badge -->
                    <span class="rounded-full bg-indigo-50 border border-indigo-200 px-2.5 py-1 text-[11px] font-bold text-indigo-700">
                        Mitra
                    </span>
                </div>
            </header>

            <div class="p-4 sm:p-6 lg:p-8 space-y-6">

                <!-- NOTIFIKASI AKSES READ-ONLY -->
                <div class="rounded-2xl border border-indigo-100 bg-indigo-50/60 p-4 text-xs text-indigo-900 flex items-center gap-3 shadow-sm">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white font-bold">
                        <i class="fa-solid fa-circle-info"></i>
                    </div>
                    <div>
                        <p class="font-bold">Mode Kemitraan & Riset Aktif</p>
                        <p class="text-indigo-700 mt-0.5">Anda memiliki hak akses penuh untuk memantau telemetri sensor 7-in-1, mengamati riwayat tren, dan mengunduh dataset riset. Pengaturan kontrol pompa manual hanya dapat dioperasikan oleh Petani Pengelola & Admin Lapangan.</p>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- TAB 1: RINGKASAN SENSOR 7-IN-1                            -->
                <!-- ========================================================= -->
                <section id="tab-ringkasan" class="tab-content space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-stone-200 pb-3">
                        <div>
                            <h3 class="text-lg font-extrabold text-slate-900">Kondisi Fisik & Kimia Tanah Real-Time</h3>
                            <p class="text-xs text-slate-500">Sensor Soil 7-in-1 RS485 Modbus RTU pada kedalaman ±20 cm</p>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <span id="badge-esp-status" class="flex items-center gap-1.5 font-bold text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200">
                                <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                Node Sensor Aktif
                            </span>
                        </div>
                    </div>

                    <!-- Grid Metrik 7-in-1 -->
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <!-- Kelembapan -->
                        <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                                <span>Kelembapan Tanah</span>
                                <i class="fa-solid fa-droplet text-blue-500"></i>
                            </div>
                            <p class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900">
                                <span id="val-moisture">{{ $latestReading ? number_format($latestReading->moisture ?? 0, 1) : '0.0' }}</span>
                                <span class="text-sm font-semibold text-slate-500">% VWC</span>
                            </p>
                            <div class="mt-3 h-2 w-full rounded-full bg-stone-100 overflow-hidden">
                                <div id="bar-moisture" class="h-full rounded-full bg-blue-500 transition-all" style="width: {{ $latestReading ? min(100, max(0, $latestReading->moisture ?? 0)) : 0 }}%"></div>
                            </div>
                            <p class="mt-2 text-[11px] text-slate-400">Target Robusta: 24 - 45%</p>
                        </div>

                        <!-- Suhu Tanah -->
                        <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                                <span>Suhu Tanah</span>
                                <i class="fa-solid fa-temperature-half text-orange-500"></i>
                            </div>
                            <p class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900">
                                <span id="val-temperature">{{ $latestReading ? number_format($latestReading->temperature ?? 0, 1) : '0.0' }}</span>
                                <span class="text-sm font-semibold text-slate-500">°C</span>
                            </p>
                            <p class="mt-4 text-[11px] text-emerald-600 font-semibold"><i class="fa-solid fa-circle-check mr-1"></i>Suhu perakaran stabil</p>
                        </div>

                        <!-- pH Tanah -->
                        <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                                <span>Derajat Keasaman (pH)</span>
                                <i class="fa-solid fa-scale-balanced text-purple-500"></i>
                            </div>
                            <p class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900">
                                <span id="val-ph">{{ $latestReading ? number_format($latestReading->ph ?? 0, 1) : '0.0' }}</span>
                                <span class="text-sm font-semibold text-slate-500">pH</span>
                            </p>
                            <p class="mt-4 text-[11px] text-slate-500">Optimal Kopi: 6.0 - 6.8</p>
                        </div>

                        <!-- EC -->
                        <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                                <span>Konduktivitas (EC)</span>
                                <i class="fa-solid fa-bolt text-amber-500"></i>
                            </div>
                            <p class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900">
                                <span id="val-ec">{{ $latestReading ? round($latestReading->ec ?? 0) : '0' }}</span>
                                <span class="text-sm font-semibold text-slate-500">µS/cm</span>
                            </p>
                            <p class="mt-4 text-[11px] text-slate-500">Indikator Salinitas & Pupuk</p>
                        </div>
                    </div>

                    <!-- Nutrisi NPK Card Grid -->
                    <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                            <div>
                                <h4 class="font-extrabold text-slate-900 text-sm">Konsentrasi Hara Makro (NPK) Tanah</h4>
                                <p class="text-xs text-slate-500">Kandungan Nitrogen, Fosfor, dan Kalium untuk fase vegetatif & generatif</p>
                            </div>
                            <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700">Satuan: mg/kg</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4">
                            <div class="rounded-xl bg-stone-50 p-4 border border-stone-200/70">
                                <p class="text-xs font-semibold text-slate-500">Nitrogen (N)</p>
                                <p class="mt-1 text-2xl font-black text-emerald-700"><span id="val-nitrogen">{{ $latestReading ? round($latestReading->nitrogen ?? 0) : '0' }}</span> <span class="text-xs font-medium text-slate-500">mg/kg</span></p>
                                <p class="mt-2 text-[11px] text-slate-500">Pertumbuhan daun & cabang</p>
                            </div>
                            <div class="rounded-xl bg-stone-50 p-4 border border-stone-200/70">
                                <p class="text-xs font-semibold text-slate-500">Fosfor (P)</p>
                                <p class="mt-1 text-2xl font-black text-teal-700"><span id="val-phosphorus">{{ $latestReading ? round($latestReading->phosphorus ?? 0) : '0' }}</span> <span class="text-xs font-medium text-slate-500">mg/kg</span></p>
                                <p class="mt-2 text-[11px] text-slate-500">Pembentukan akar & bunga</p>
                            </div>
                            <div class="rounded-xl bg-stone-50 p-4 border border-stone-200/70">
                                <p class="text-xs font-semibold text-slate-500">Kalium (K)</p>
                                <p class="mt-1 text-2xl font-black text-amber-700"><span id="val-potassium">{{ $latestReading ? round($latestReading->potassium ?? 0) : '0' }}</span> <span class="text-xs font-medium text-slate-500">mg/kg</span></p>
                                <p class="mt-2 text-[11px] text-slate-500">Kepadatan & bobot biji kopi</p>
                            </div>
                        </div>
                    </div>

                    <!-- Telemetri Energi PLTS & Baterai (Deye Off-Grid) -->
                    <div class="rounded-2xl border border-amber-200/80 bg-white p-5 shadow-sm">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-stone-100 pb-3">
                            <div>
                                <h4 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                                    <i class="fa-solid fa-solar-panel text-amber-500"></i>
                                    <span>Telemetri Energi PLTS &amp; Baterai (Deye Off-Grid)</span>
                                </h4>
                                <p id="mitra-plts-updated" class="text-xs text-slate-500 mt-0.5">
                                    @if($latestPower)
                                        Pembaruan inverter: {{ ($latestPower->source_collected_at ?? $latestPower->created_at)->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                    @else
                                        Menunggu sinkronisasi Deye Cloud / Solarman API oleh Admin
                                    @endif
                                </p>
                            </div>
                            <span id="mitra-plts-status" class="self-start sm:self-auto rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800 border border-amber-200">
                                {{ $latestPower?->battery_status ?? 'Standby' }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4">
                            <div class="rounded-xl bg-stone-50 p-4 border border-stone-200/70">
                                <p class="text-xs font-semibold text-slate-500">Kapasitas Baterai (SOC)</p>
                                <p class="mt-1 text-2xl font-black text-emerald-700"><span id="mitra-plts-soc">{{ $latestPower?->battery_soc !== null ? number_format($latestPower->battery_soc, 1) : '--' }}</span> <span class="text-xs font-medium text-slate-500">%</span></p>
                                <p class="mt-2 text-[11px] text-slate-500">Tegangan: <strong id="mitra-plts-volt">{{ $latestPower?->battery_voltage !== null ? number_format($latestPower->battery_voltage, 1) : '--' }}</strong> V</p>
                            </div>
                            <div class="rounded-xl bg-emerald-50/50 p-4 border border-emerald-200/70">
                                <p class="text-xs font-semibold text-emerald-800">Pemasukan (Charge &amp; PV)</p>
                                <p class="mt-1 text-2xl font-black text-emerald-800"><span id="mitra-plts-charge">{{ $latestPower?->battery_charge_power !== null ? round($latestPower->battery_charge_power) : '--' }}</span> <span class="text-xs font-medium text-emerald-700">W</span></p>
                                <p class="mt-2 text-[11px] text-emerald-800">Panel Surya (PV): <strong id="mitra-plts-pv">{{ $latestPower?->pv_power !== null ? round($latestPower->pv_power) : '--' }}</strong> W (<span id="mitra-plts-daily-pv">{{ $latestPower?->daily_pv_kwh !== null ? number_format($latestPower->daily_pv_kwh, 2) : '--' }}</span> kWh/hari)</p>
                            </div>
                            <div class="rounded-xl bg-amber-50/50 p-4 border border-amber-200/70">
                                <p class="text-xs font-semibold text-amber-800">Penggunaan (Discharge &amp; Load)</p>
                                <p class="mt-1 text-2xl font-black text-amber-800"><span id="mitra-plts-discharge">{{ $latestPower?->battery_discharge_power !== null ? round($latestPower->battery_discharge_power) : '--' }}</span> <span class="text-xs font-medium text-amber-700">W</span></p>
                                <p class="mt-2 text-[11px] text-amber-900">Beban Aktif: <strong id="mitra-plts-load">{{ $latestPower?->load_power !== null ? round($latestPower->load_power) : '--' }}</strong> W (<span id="mitra-plts-daily-load">{{ $latestPower?->daily_load_kwh !== null ? number_format($latestPower->daily_load_kwh, 2) : '--' }}</span> kWh/hari)</p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ========================================================= -->
                <!-- TAB 2: ANALISIS KUALITAS TANAH (AGRONOMI)                 -->
                <!-- ========================================================= -->
                <section id="tab-analisis" class="tab-content hidden space-y-6">
                    <div class="border-b border-stone-200 pb-3">
                        <h3 class="text-lg font-extrabold text-slate-900">Evaluasi Kesuburan Tanah & Rekomendasi</h3>
                        <p class="text-xs text-slate-500">Analisis agronomis untuk perencanaan pemupukan dan penanganan lahan</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Card 1: Status Hara NPK -->
                        <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm space-y-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                                    <i class="fa-solid fa-seedling"></i>
                                </div>
                                <div>
                                    <h4 class="font-bold text-slate-900 text-sm">Status Keseimbangan N-P-K</h4>
                                    <p class="text-xs text-slate-500">Analisis rasio hara makro kopi</p>
                                </div>
                            </div>
                            <div class="space-y-3 pt-2 text-xs">
                                <div>
                                    <div class="flex justify-between font-semibold mb-1">
                                        <span>Nitrogen: Cukup</span>
                                        <span class="text-emerald-600">Level Aman</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-stone-100 overflow-hidden">
                                        <div class="h-full bg-emerald-500 w-3/4"></div>
                                    </div>
                                </div>
                                <div>
                                    <div class="flex justify-between font-semibold mb-1">
                                        <span>Fosfor: Optimal</span>
                                        <span class="text-emerald-600">Mendukung Bunga</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-stone-100 overflow-hidden">
                                        <div class="h-full bg-teal-500 w-2/3"></div>
                                    </div>
                                </div>
                                <div>
                                    <div class="flex justify-between font-semibold mb-1">
                                        <span>Kalium: Baik</span>
                                        <span class="text-amber-600">Menjelang Pematangan</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-stone-100 overflow-hidden">
                                        <div class="h-full bg-amber-500 w-4/5"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card 2: Rekomendasi Tindakan -->
                        <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm space-y-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700">
                                    <i class="fa-solid fa-list-check"></i>
                                </div>
                                <div>
                                    <h4 class="font-bold text-slate-900 text-sm">Rekomendasi Agronomi Mitra</h4>
                                    <p class="text-xs text-slate-500">Catatan berkala untuk pendampingan petani</p>
                                </div>
                            </div>
                            <ul class="space-y-2.5 pt-1 text-xs text-slate-600">
                                <li class="flex items-start gap-2">
                                    <i class="fa-solid fa-check text-emerald-600 mt-0.5"></i>
                                    <span>Tingkat keasaman tanah (pH) berada dalam toleransi baik tanaman kopi Robusta.</span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <i class="fa-solid fa-check text-emerald-600 mt-0.5"></i>
                                    <span>Irigasi tetes berkala mempertahankan kelembapan perakaran di kisaran efisien 24-45%.</span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <i class="fa-solid fa-check text-emerald-600 mt-0.5"></i>
                                    <span>Direkomendasikan pemberian pupuk organik cair / kompos untuk menjaga struktur mikroba tanah.</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- ========================================================= -->
                <!-- TAB 3: TREN RIWAYAT DATA (GRAFIK)                         -->
                <!-- ========================================================= -->
                <section id="tab-grafik" class="tab-content hidden space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-stone-200 pb-3">
                        <div>
                            <h3 class="text-lg font-extrabold text-slate-900">Grafik Fluktuasi Parameter Tanah</h3>
                            <p class="text-xs text-slate-500">Visualisasi historis telemetri sensor lahan</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <!-- Metric Selector -->
                            <select id="chartMetricSelect" onchange="changeChartMetric(this.value)" class="rounded-xl border border-stone-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="moisture">Kelembapan Tanah (%)</option>
                                <option value="temperature">Suhu (°C)</option>
                                <option value="ec">EC (µS/cm)</option>
                                <option value="ph">pH</option>
                                <option value="npk">NPK (mg/kg)</option>
                                <option value="plts_soc">Baterai PLTS (% SOC)</option>
                                <option value="plts_power">Daya PLTS: PV, Charge &amp; Beban (W)</option>
                            </select>

                            <!-- Range Selector -->
                            <div class="flex rounded-xl bg-stone-200/70 p-1 text-xs font-bold text-slate-600">
                                <button onclick="changeChartRange('1d')" id="range-1d" class="range-btn rounded-lg bg-white px-2.5 py-1 text-indigo-700 shadow-sm">24 Jam</button>
                                <button onclick="changeChartRange('7d')" id="range-7d" class="range-btn rounded-lg px-2.5 py-1 hover:text-slate-900">7 Hari</button>
                                <button onclick="changeChartRange('30d')" id="range-30d" class="range-btn rounded-lg px-2.5 py-1 hover:text-slate-900">30 Hari</button>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                        <div class="h-72 w-full">
                            <canvas id="mitraHistoryChart"></canvas>
                        </div>
                    </div>
                </section>

                <!-- ========================================================= -->
                <!-- TAB 4: LOG KONSUMSI AIR & PENYIRAMAN                      -->
                <!-- ========================================================= -->
                <section id="tab-irigasi" class="tab-content hidden space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-stone-200 pb-3">
                        <div>
                            <h3 class="text-lg font-extrabold text-slate-900">Log Penggunaan Air Irigasi</h3>
                            <p class="text-xs text-slate-500">Riwayat pengaktifan pompa booster dan katup tetes oleh Petani/Sistem</p>
                        </div>
                        <span class="rounded-lg bg-stone-100 px-3 py-1 text-xs font-bold text-slate-600">Total Sesi Tercatat</span>
                    </div>

                    <div class="overflow-x-auto rounded-2xl border border-stone-200 bg-white shadow-sm">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-stone-50 border-b border-stone-200 text-slate-500 uppercase font-bold text-[11px]">
                                <tr>
                                    <th class="p-3.5">Waktu Mulai</th>
                                    <th class="p-3.5">Durasi</th>
                                    <th class="p-3.5">Status Katup</th>
                                    <th class="p-3.5">Pemicu</th>
                                    <th class="p-3.5">Pengguna</th>
                                </tr>
                            </thead>
                            <tbody id="valveLogsTableBody" class="divide-y divide-stone-100 text-slate-700 font-medium">
                                <tr>
                                    <td colspan="5" class="p-6 text-center text-slate-400">Memuat log penyiraman...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- ========================================================= -->
                <!-- TAB 5: CUACA KEBUN                                        -->
                <!-- ========================================================= -->
                <section id="tab-cuaca" class="tab-content hidden space-y-6">
                    <div class="border-b border-stone-200 pb-3 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-extrabold text-slate-900">Prakiraan & Kondisi Atmosfer</h3>
                            <p class="text-xs text-slate-500">Stasiun Cuaca Terbuka • Air Naningan, Tanggamus, Lampung</p>
                        </div>
                        <span id="weatherStatusBadge" class="rounded-full bg-stone-100 px-3 py-1 text-xs font-bold text-slate-600">Memuat...</span>
                    </div>

                    <div id="liveWeatherContainer" class="grid gap-3 sm:grid-cols-3">
                        <div class="animate-pulse rounded-2xl bg-stone-100 p-5 text-sm text-slate-500">Memuat cuaca...</div>
                    </div>

                    <div class="border-t border-stone-200 pt-5">
                        <h4 class="text-sm font-extrabold text-slate-900 mb-3">Prakiraan Cuaca 5 Hari ke Depan</h4>
                        <div id="dailyForecastContainer" class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                            <div class="col-span-full rounded-2xl bg-stone-100 p-5 text-sm text-slate-500">Memuat prakiraan cuaca...</div>
                        </div>
                    </div>
                </section>

            </div>
        </main>
    </div>

    <!-- BOTTOM MOBILE NAVIGATION FOR MITRA -->
    <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-4 border-t border-stone-200 bg-white/95 px-2 pt-1 shadow-lg backdrop-blur md:hidden" style="padding-bottom: max(0.35rem, env(safe-area-inset-bottom));">
        <button onclick="switchTab('ringkasan')" class="mobile-nav-btn flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-xs font-bold text-indigo-700" data-tab="ringkasan">
            <i class="fa-solid fa-chart-pie text-base"></i>
            <span>Sensor</span>
        </button>
        <button onclick="switchTab('analisis')" class="mobile-nav-btn flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-xs font-semibold text-slate-500" data-tab="analisis">
            <i class="fa-solid fa-flask text-base"></i>
            <span>Tanah</span>
        </button>
        <button onclick="switchTab('grafik')" class="mobile-nav-btn flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-xs font-semibold text-slate-500" data-tab="grafik">
            <i class="fa-solid fa-chart-line text-base"></i>
            <span>Tren</span>
        </button>
        <button onclick="switchTab('cuaca')" class="mobile-nav-btn flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-xs font-semibold text-slate-500" data-tab="cuaca">
            <i class="fa-solid fa-cloud-sun text-base"></i>
            <span>Cuaca</span>
        </button>
    </nav>

    <!-- JAVASCRIPT LOGIC MITRA -->
    <script>
        const deviceCode = @json($deviceCode);
        let chartRange = '1d';
        let chartMetric = 'moisture';
        let chartInstance = null;
        let isFetching = false;

        const chartMetricsConfig = {
            moisture: { labels: ['Kelembapan Tanah'], keys: ['moisture'], colors: ['#2563eb'], unit: '%', endpoint: '/api/sensor/history' },
            temperature: { labels: ['Suhu Tanah'], keys: ['temperature'], colors: ['#ea580c'], unit: '°C', endpoint: '/api/sensor/history' },
            ec: { labels: ['EC'], keys: ['ec'], colors: ['#d97706'], unit: 'µS/cm', endpoint: '/api/sensor/history' },
            ph: { labels: ['pH Tanah'], keys: ['ph'], colors: ['#7c3aed'], unit: 'pH', endpoint: '/api/sensor/history' },
            npk: { labels: ['Nitrogen', 'Fosfor', 'Kalium'], keys: ['nitrogen', 'phosphorus', 'potassium'], colors: ['#059669', '#0d9488', '#b45309'], unit: 'mg/kg', endpoint: '/api/sensor/history' },
            plts_soc: { labels: ['Kapasitas Baterai SOC'], keys: ['battery_soc'], colors: ['#059669'], unit: '%', endpoint: '/api/power/history' },
            plts_power: { labels: ['Panel Surya (PV)', 'Masuk Baterai', 'Pakai Baterai', 'Beban'], keys: ['pv_power', 'battery_charge_power', 'battery_discharge_power', 'load_power'], colors: ['#f59e0b', '#10b981', '#e11d48', '#2563eb'], unit: 'W', endpoint: '/api/power/history' }
        };

        function updateClock() {
            const time = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            }).format(new Date());
            const clock = document.getElementById('realtimeClock');
            if (clock) clock.textContent = `${time} WIB`;
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (!sidebar || !backdrop) return;
            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        }

        function switchTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => tab.classList.add('hidden'));
            const target = document.getElementById(`tab-${tabName}`);
            if (target) target.classList.remove('hidden');

            document.querySelectorAll('.sidebar-btn').forEach(btn => {
                const isActive = btn.id === `nav-${tabName}`;
                btn.className = `sidebar-btn flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left transition ${isActive ? 'bg-indigo-600 font-semibold text-white shadow-sm' : 'font-medium text-slate-300 hover:bg-slate-800'}`;
            });

            document.querySelectorAll('.mobile-nav-btn').forEach(btn => {
                const isActive = btn.dataset.tab === tabName;
                btn.className = `mobile-nav-btn flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-xs ${isActive ? 'font-bold text-indigo-700' : 'font-semibold text-slate-500'}`;
            });

            // Simpan tab aktif ke localStorage dan URL agar saat reload halaman tetap di tab ini
            try {
                localStorage.setItem('sitani_mitra_active_tab', tabName);
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tabName);
                window.history.replaceState({}, '', url.toString());
            } catch (e) {
                console.warn('Gagal menyimpan state tab mitra:', e);
            }

            if (tabName === 'grafik') {
                setTimeout(updateChartRealtime, 150);
            }
        }

        async function fetchDashboardData() {
            if (isFetching) return;
            isFetching = true;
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
                        if (dot) dot.className = 'h-2 w-2 rounded-full bg-emerald-500 animate-pulse';
                        badgeText.textContent = 'Sensor Terhubung';
                    } else {
                        badge.className = 'inline-flex items-center gap-1.5 font-bold text-rose-700';
                        if (dot) dot.className = 'h-2 w-2 rounded-full bg-rose-500';
                        badgeText.textContent = 'Sensor Terputus (Offline)';
                    }
                }

                if (json.status === 'success') {
                    const d = json.data ? json.data : json;
                    document.getElementById('val-moisture').textContent = Number(d.moisture || 0).toFixed(1);
                    document.getElementById('val-temperature').textContent = Number(d.temperature || 0).toFixed(1);
                    document.getElementById('val-ph').textContent = Number(d.ph || 0).toFixed(1);
                    document.getElementById('val-ec').textContent = Math.round(d.ec || 0);
                    document.getElementById('val-nitrogen').textContent = Math.round(d.nitrogen || 0);
                    document.getElementById('val-phosphorus').textContent = Math.round(d.phosphorus || 0);
                    document.getElementById('val-potassium').textContent = Math.round(d.potassium || 0);

                    const bar = document.getElementById('bar-moisture');
                    if (bar) bar.style.width = `${Math.min(100, Math.max(0, d.moisture || 0))}%`;

                    if (json.plts) {
                        const p = json.plts;
                        const setVal = (id, v, dec = null) => {
                            const el = document.getElementById(id);
                            if (el) el.textContent = (v !== null && v !== undefined) ? (dec !== null ? Number(v).toFixed(dec) : Math.round(Number(v))) : '--';
                        };
                        setVal('mitra-plts-soc', p.battery_soc, 1);
                        setVal('mitra-plts-volt', p.battery_voltage, 1);
                        setVal('mitra-plts-charge', p.battery_charge_power);
                        setVal('mitra-plts-pv', p.pv_power);
                        setVal('mitra-plts-daily-pv', p.daily_pv_kwh, 2);
                        setVal('mitra-plts-discharge', p.battery_discharge_power);
                        setVal('mitra-plts-load', p.load_power);
                        setVal('mitra-plts-daily-load', p.daily_load_kwh, 2);
                        const st = document.getElementById('mitra-plts-status');
                        if (st) st.textContent = p.available ? (p.battery_status || 'Standby') : 'Menunggu Data';
                        const upd = document.getElementById('mitra-plts-updated');
                        if (upd && p.available && p.updated_at) upd.textContent = `Pembaruan inverter: ${p.updated_at}`;
                    }
                }
            } catch (e) {
                console.error('Fetch sensor error:', e);
            } finally {
                isFetching = false;
            }
        }

        function initChart() {
            const ctx = document.getElementById('mitraHistoryChart');
            if (!ctx) return;
            chartInstance = new Chart(ctx, {
                type: 'line',
                data: { labels: [], datasets: [] },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11, weight: 'bold' } } }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                        y: { grid: { color: '#f1f5f9' }, ticks: { font: { size: 10 } } }
                    }
                }
            });
        }

        async function updateChartRealtime() {
            if (!chartInstance) return;
            try {
                const cfg = chartMetricsConfig[chartMetric] || chartMetricsConfig.moisture;
                const endpoint = cfg.endpoint || '/api/sensor/history';
                const res = await fetch(`${endpoint}?device_code=${encodeURIComponent(deviceCode)}&range=${chartRange}`, { cache: 'no-store' });
                const json = await res.json();
                if (json.status === 'success' && json.data) {
                    if (Array.isArray(json.data)) {
                        const rows = json.data;
                        chartInstance.data.labels = rows.map(r => r.time || r.recorded_at || '');
                        chartInstance.data.datasets = cfg.keys.map((k, idx) => ({
                            label: `${cfg.labels[idx]} (${cfg.unit})`,
                            data: rows.map(r => r[k] || 0),
                            borderColor: cfg.colors[idx],
                            backgroundColor: `${cfg.colors[idx]}15`,
                            borderWidth: 2,
                            tension: 0.35,
                            fill: cfg.keys.length === 1
                        }));
                    } else {
                        chartInstance.data.labels = json.labels || [];
                        chartInstance.data.datasets = cfg.keys.map((k, idx) => ({
                            label: `${cfg.labels[idx]} (${cfg.unit})`,
                            data: json.data[k] || [],
                            borderColor: cfg.colors[idx],
                            backgroundColor: `${cfg.colors[idx]}15`,
                            borderWidth: 2,
                            tension: 0.35,
                            fill: cfg.keys.length === 1
                        }));
                    }
                    chartInstance.update();
                }
            } catch (e) {
                console.error('Chart update error:', e);
            }
        }

        function changeChartMetric(metric) {
            chartMetric = metric;
            updateChartRealtime();
        }

        function changeChartRange(range) {
            chartRange = range;
            document.querySelectorAll('.range-btn').forEach(b => {
                const active = b.id === `range-${range}`;
                b.className = `range-btn rounded-lg px-2.5 py-1 ${active ? 'bg-white text-indigo-700 shadow-sm font-bold' : 'hover:text-slate-900 font-medium'}`;
            });
            updateChartRealtime();
        }

        async function fetchValveLogs() {
            try {
                const res = await fetch(`/api/device/${encodeURIComponent(deviceCode)}/valve-logs`, { cache: 'no-store' });
                const json = await res.json();
                const tbody = document.getElementById('valveLogsTableBody');
                if (json.status === 'success' && json.data && json.data.length > 0) {
                    tbody.innerHTML = json.data.map(log => `
                        <tr class="hover:bg-stone-50/60 transition">
                            <td class="p-3.5">${log.created_at || log.start_time || '-'}</td>
                            <td class="p-3.5 font-bold">${log.duration_minutes || log.duration || 15} Menit</td>
                            <td class="p-3.5"><span class="px-2 py-0.5 rounded-full font-bold text-[10px] ${log.status === 'success' || log.status === '1' ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-600'}">${log.status === '1' ? 'SELESAI' : log.status || 'SELESAI'}</span></td>
                            <td class="p-3.5 text-slate-500">${log.trigger_type || log.trigger || 'Jadwal Otomatis'}</td>
                            <td class="p-3.5 text-slate-500">${log.user_name || 'Petani Pengelola'}</td>
                        </tr>
                    `).join('');
                } else {
                    tbody.innerHTML = `<tr><td colspan="5" class="p-6 text-center text-slate-400">Belum ada catatan log penyiraman pada sistem.</td></tr>`;
                }
            } catch (e) {
                console.error('Valve logs error:', e);
            }
        }

        async function fetchLiveWeather() {
            const lat = -5.35;
            const lon = 104.65;
            const url = `https://api.open-meteo.com/v1/forecast?latitude=${lat}&longitude=${lon}&current=temperature_2m,relative_humidity_2m&daily=temperature_2m_max,temperature_2m_min,precipitation_probability_max&timezone=Asia%2FJakarta`;
            try {
                const res = await fetch(url);
                const data = await res.json();
                if (data.current) {
                    document.getElementById('liveWeatherContainer').innerHTML = `
                        <div class="rounded-2xl border border-stone-200 bg-white p-4 flex items-center justify-between">
                            <div>
                                <p class="text-xs font-semibold text-slate-500">Suhu Udara</p>
                                <p class="text-2xl font-black text-slate-900 mt-1">${data.current.temperature_2m}°C</p>
                                <p class="text-[11px] text-slate-400 mt-1">Air Naningan</p>
                            </div>
                            <div class="h-11 w-11 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center text-lg"><i class="fa-solid fa-temperature-half"></i></div>
                        </div>
                        <div class="rounded-2xl border border-stone-200 bg-white p-4 flex items-center justify-between">
                            <div>
                                <p class="text-xs font-semibold text-slate-500">Kelembapan Udara</p>
                                <p class="text-2xl font-black text-slate-900 mt-1">${data.current.relative_humidity_2m}%</p>
                                <p class="text-[11px] text-slate-400 mt-1">Kondisi Atmosfer</p>
                            </div>
                            <div class="h-11 w-11 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center text-lg"><i class="fa-solid fa-droplet"></i></div>
                        </div>
                        <div class="rounded-2xl border border-stone-200 bg-white p-4 flex items-center justify-between">
                            <div>
                                <p class="text-xs font-semibold text-slate-500">Zona Waktu</p>
                                <p class="text-2xl font-black text-slate-900 mt-1">WIB</p>
                                <p class="text-[11px] text-slate-400 mt-1">Lampung Barat / Tanggamus</p>
                            </div>
                            <div class="h-11 w-11 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-lg"><i class="fa-solid fa-clock"></i></div>
                        </div>
                    `;
                    document.getElementById('weatherStatusBadge').textContent = 'Cuaca Diperbarui';
                }

                if (data.daily) {
                    const days = data.daily.time.slice(0, 5);
                    document.getElementById('dailyForecastContainer').innerHTML = days.map((day, i) => `
                        <div class="rounded-2xl border border-stone-200 bg-white p-3.5 text-center">
                            <p class="text-xs font-bold text-slate-700">${i === 0 ? 'Hari ini' : new Date(day).toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short' })}</p>
                            <p class="text-lg font-black text-indigo-700 mt-2">${data.daily.temperature_2m_max[i]}°C</p>
                            <p class="text-[11px] text-slate-400">Min ${data.daily.temperature_2m_min[i]}°C</p>
                            <p class="text-[10px] font-bold text-blue-600 bg-blue-50 rounded-lg py-1 mt-2">Hujan ${data.daily.precipitation_probability_max[i]}%</p>
                        </div>
                    `).join('');
                }
            } catch (e) {
                console.error('Weather error:', e);
            }
        }

        // Cek Status Pompa Realtime untuk Mitra
        async function checkPumpStatusMitra() {
            try {
                const res = await fetch(`/api/device/${encodeURIComponent(deviceCode)}/pump-status`, { cache: 'no-store' });
                const json = await res.json();
                const badge = document.getElementById('badge-pump-mitra');
                const text = document.getElementById('badge-pump-mitra-text');
                if (!badge || !text) return;

                const isOn = (json.pump_status === 1 || json.pump_status === '1');
                if (isOn) {
                    badge.className = 'inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1.5 text-xs font-black text-emerald-700 animate-pulse transition';
                    const rem = json.remaining_seconds ? ` (${Math.ceil(json.remaining_seconds / 60)} mnt)` : '';
                    text.textContent = `Pompa MENYIRAM${rem}`;
                    const dot = badge.querySelector('span');
                    if (dot) dot.className = 'h-2 w-2 rounded-full bg-emerald-500';
                } else {
                    badge.className = 'inline-flex items-center gap-1.5 rounded-full bg-rose-50 border border-rose-200 px-3 py-1.5 text-xs font-bold text-rose-700 transition';
                    text.textContent = 'Pompa MATI';
                    const dot = badge.querySelector('span');
                    if (dot) dot.className = 'h-2 w-2 rounded-full bg-rose-500';
                }
            } catch (e) {
                console.error('Pump status check error:', e);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            updateClock();
            setInterval(updateClock, 1000);
            initChart();
            fetchDashboardData();
            updateChartRealtime();
            fetchValveLogs();
            fetchLiveWeather();
            checkPumpStatusMitra();

            // Cek parameter tab di URL atau localStorage (agar saat refresh/reload tetap di tab yang sama)
            const urlParams = new URLSearchParams(window.location.search);
            const activeTab = urlParams.get('tab') || localStorage.getItem('sitani_mitra_active_tab') || 'ringkasan';
            if (activeTab) {
                switchTab(activeTab);
            }

            setInterval(fetchDashboardData, 5000);
            setInterval(updateChartRealtime, 20000);
            setInterval(fetchValveLogs, 15000);
            setInterval(checkPumpStatusMitra, 3000);
        });
    </script>
</body>
</html>

