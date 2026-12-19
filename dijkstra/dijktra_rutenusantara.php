<?php
require_once __DIR__ . '/bus_logic.php';

$peta = getPetaBusSurabayaJakarta();
$asal = $_POST['asal'] ?? 'Terminal Purabaya (Surabaya)';
$tujuan = $_POST['tujuan'] ?? 'Terminal Kampung Rambutan (Jakarta)';

$hasil = hitungDijkstra($peta, $asal, $tujuan);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RuteNusantara : Rute Bus Surabaya - Jakarta</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .hero-stage {
            min-height: 340px;
            isolation: isolate;
            background: linear-gradient(120deg, #1e1b4b 0%, #312e81 48%, #7c3aed 100%);
        }
        .hero-copy { position: relative; z-index: 3; }
        .hero-scene { position: absolute; inset: 0; z-index: 1; overflow: hidden; pointer-events: none; }
        .city-glow {
            position: absolute;
            inset: 0 0 72px;
            opacity: .48;
            background:
                linear-gradient(to top, #312e81 0 14%, transparent 14%),
                repeating-linear-gradient(90deg, transparent 0 5%, rgba(196,181,253,.28) 5% 5.3%, transparent 5.3% 11%);
            mask-image: linear-gradient(to top, black, transparent 92%);
        }
        .road {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 82px;
            background: linear-gradient(#334155, #0f172a);
            border-top: 4px solid rgba(226,232,240,.5);
        }
        .road::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            top: 38px;
            height: 5px;
            background: repeating-linear-gradient(90deg, #f8fafc 0 48px, transparent 48px 92px);
            animation: road-dashes 1.1s linear infinite;
        }
        .bus {
            position: absolute;
            left: -230px;
            bottom: 43px;
            width: 150px;
            height: 52px;
            border: 2px solid rgba(255,255,255,.92);
            border-radius: 12px 18px 7px 7px;
            background: linear-gradient(145deg, #fdf2f8, #f9a8d4);
            box-shadow: 0 8px 18px rgba(15,23,42,.35);
            animation: bus-drive 17s linear infinite;
        }
        .bus::before {
            content: "";
            position: absolute;
            left: 12px;
            right: 18px;
            top: 8px;
            height: 18px;
            border-radius: 5px;
            background: repeating-linear-gradient(90deg, #312e81 0 23px, #c4b5fd 23px 27px);
        }
        .bus::after {
            content: "";
            position: absolute;
            right: -3px;
            top: 30px;
            width: 6px;
            height: 8px;
            border-radius: 3px;
            background: #fbbf24;
            box-shadow: -119px 0 #f43f5e;
        }
        .bus-name {
            position: absolute;
            left: 13px;
            bottom: 4px;
            color: #701a75;
            font-size: 7px;
            font-weight: 900;
            letter-spacing: .12em;
        }
        .wheel {
            position: absolute;
            bottom: -7px;
            left: 22px;
            width: 16px;
            height: 16px;
            border: 4px solid #cbd5e1;
            border-radius: 50%;
            background: #0f172a;
            box-shadow: 86px 0 0 -4px #0f172a, 86px 0 0 0 #cbd5e1;
        }
        .traffic-signal {
            position: absolute;
            right: 9%;
            bottom: 80px;
            z-index: 2;
            width: 30px;
            height: 78px;
            padding: 6px 5px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: center;
            border: 2px solid rgba(255,255,255,.55);
            border-radius: 14px;
            background: #111827;
            box-shadow: 0 0 24px rgba(196,181,253,.35);
        }
        .traffic-signal::after {
            content: "";
            position: absolute;
            top: 74px;
            left: 11px;
            height: 22px;
            border-left: 4px solid #94a3b8;
        }
        .signal-light { width: 12px; height: 12px; border-radius: 50%; background: #475569; }
        .signal-red { animation: signal-red 6s steps(1,end) infinite; }
        .signal-amber { animation: signal-amber 6s steps(1,end) infinite; }
        .signal-green { animation: signal-green 6s steps(1,end) infinite; }
        @keyframes bus-drive {
            from { left: -230px; }
            to { left: calc(100% + 230px); }
        }
        @keyframes road-dashes { to { background-position: -92px 0; } }
        @keyframes signal-red {
            0%, 34% { background: #fb7185; box-shadow: 0 0 14px #fb7185; }
            35%, 100% { background: #4c1d32; box-shadow: none; }
        }
        @keyframes signal-amber {
            0%, 34%, 68%, 100% { background: #713f12; box-shadow: none; }
            35%, 67% { background: #fbbf24; box-shadow: 0 0 14px #fbbf24; }
        }
        @keyframes signal-green {
            0%, 67% { background: #14532d; box-shadow: none; }
            68%, 100% { background: #4ade80; box-shadow: 0 0 14px #4ade80; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; scroll-behavior: auto !important; }
            .bus { left: 18%; }
        }
    </style>
</head>
<body class="p-4 md:p-8">
    <?php require $_SERVER['DOCUMENT_ROOT'] . '/shared/project-nav.php'; ?>

    <header class="max-w-6xl mx-auto flex flex-wrap justify-between items-center py-4 mb-8 border-b border-pink-200 text-sm">
        <div class="flex items-center space-x-2">
            <span class="text-xl font-bold brand-gradient">🚌 RuteNusantara</span>
            <span class="text-xs px-2.5 py-1 rounded-full bg-pink-100 text-pink-700 font-medium">Surabaya - Jakarta Express</span>
        </div>
        <nav class="flex flex-wrap gap-4 text-xs font-semibold text-slate-600">
            <a href="/rute-bus-lokal/index.php" class="hover:text-pink-600 transition">Peta Rute Lokal</a>
            <a href="/nlp-p12/demo.php" class="hover:text-pink-600 transition">NLP P12</a>
            <a href="/busbot/index.html" class="hover:text-pink-600 transition">BusBot</a>
        </nav>
    </header>

    <main class="max-w-6xl mx-auto space-y-8">
        <section class="hero-stage relative overflow-hidden rounded-[2rem] px-6 py-10 text-center text-white shadow-2xl md:px-12 md:py-14">
            <div class="hero-scene" aria-hidden="true">
                <div class="city-glow"></div>
                <div class="traffic-signal">
                    <span class="signal-light signal-red"></span>
                    <span class="signal-light signal-amber"></span>
                    <span class="signal-light signal-green"></span>
                </div>
                <div class="road"></div>
                <div class="bus"><span class="bus-name">RUTENUSANTARA</span><span class="wheel"></span></div>
            </div>
            <div class="hero-copy mx-auto max-w-3xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-[11px] font-bold uppercase tracking-[.2em] text-fuchsia-100 backdrop-blur">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-emerald-300"></span>
                    Algoritma Dijkstra · Shortest Path
                </span>
                <h1 class="mt-5 text-3xl font-black tracking-tight md:text-5xl">
                    Temukan Rute Bus <span class="text-pink-200">Terbaik</span>
                </h1>
                <p class="mx-auto mt-4 max-w-2xl text-sm leading-6 text-indigo-100 md:text-base">
                    Jelajahi jalur antarkota dengan visualisasi perjalanan, lampu lalu lintas, dan kalkulasi jarak melalui terminal transit di Pulau Jawa.
                </p>
                <div class="mt-6 flex flex-wrap justify-center gap-3 text-xs font-semibold">
                    <span class="rounded-full border border-white/20 bg-white/10 px-4 py-2 backdrop-blur">📍 Surabaya</span>
                    <span class="rounded-full border border-white/20 bg-white/10 px-4 py-2 backdrop-blur">🛣️ Terminal transit</span>
                    <span class="rounded-full border border-white/20 bg-white/10 px-4 py-2 backdrop-blur">🏁 Jakarta</span>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <div class="soft-card h-fit space-y-4 rounded-2xl p-6 shadow-xl">
                <div class="border-b border-slate-100 pb-3">
                    <span class="text-[10px] font-bold uppercase tracking-[.2em] text-pink-600">Rencanakan perjalanan</span>
                    <h2 class="mt-1 text-base font-extrabold text-slate-800">Pilih Terminal</h2>
                </div>
                
                <form method="POST" class="space-y-4 text-xs">
                    <div>
                        <label for="asal" class="mb-1 block font-semibold text-slate-600">TERMINAL ASAL:</label>
                        <select id="asal" name="asal" class="w-full rounded-xl border border-slate-200 bg-slate-50 p-3 font-semibold text-slate-700 focus:border-pink-500 focus:outline-none">
                            <?php foreach (array_keys($peta) as $term): ?>
                                <option value="<?= htmlspecialchars($term, ENT_QUOTES, 'UTF-8') ?>" <?= $asal === $term ? 'selected' : '' ?>><?= htmlspecialchars($term, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="tujuan" class="mb-1 block font-semibold text-slate-600">TERMINAL TUJUAN:</label>
                        <select id="tujuan" name="tujuan" class="w-full rounded-xl border border-slate-200 bg-slate-50 p-3 font-semibold text-slate-700 focus:border-pink-500 focus:outline-none">
                            <?php foreach (array_keys($peta) as $term): ?>
                                <option value="<?= htmlspecialchars($term, ENT_QUOTES, 'UTF-8') ?>" <?= $tujuan === $term ? 'selected' : '' ?>><?= htmlspecialchars($term, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-gradient-to-r from-pink-600 to-violet-600 py-3 font-bold text-white shadow-lg shadow-pink-500/25 transition hover:-translate-y-0.5 hover:shadow-xl">
                        🚌 Hitung Rute Tercepat
                    </button>
                </form>
                <div class="rounded-xl border border-violet-100 bg-violet-50 p-3 text-[11px] leading-5 text-violet-800">
                    <b>Tips:</b> pilih terminal mana pun untuk membandingkan jalur transit dan total kilometer.
                </div>
            </div>

            <div class="lg:col-span-2 space-y-6">
                <section id="route-result" class="soft-card space-y-6 rounded-2xl p-6 shadow-xl">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <span class="text-xs font-semibold uppercase text-slate-400">Hasil kalkulasi jalur</span>
                            <h2 class="text-sm font-bold text-slate-800"><?= htmlspecialchars($asal, ENT_QUOTES, 'UTF-8') ?> <span class="text-pink-600">→</span> <?= htmlspecialchars($tujuan, ENT_QUOTES, 'UTF-8') ?></h2>
                        </div>
                        <span class="rounded-xl border border-pink-100 bg-pink-50 px-4 py-2 text-sm font-extrabold text-pink-600">
                            Total Jarak: <?= is_finite((float)$hasil['jarak']) ? htmlspecialchars((string)$hasil['jarak'], ENT_QUOTES, 'UTF-8') : 'Tidak tersedia' ?> KM
                        </span>
                    </div>

                    <div class="space-y-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Urutan transit perjalanan</span>
                        <ol class="grid grid-cols-1 gap-2.5 md:grid-cols-2">
                            <?php foreach ($hasil['jalur'] as $idx => $node): ?>
                                <li class="flex items-center space-x-3 rounded-xl border border-slate-100 bg-white/80 p-3 shadow-sm">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-pink-100 text-xs font-bold text-pink-600">
                                        <?= $idx + 1 ?>
                                    </span>
                                    <span class="text-xs font-bold text-slate-700"><?= htmlspecialchars($node, ENT_QUOTES, 'UTF-8') ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>

                    <div class="rounded-xl border border-purple-100 bg-purple-50/60 p-4 text-xs leading-relaxed text-purple-800">
                        ✨ <strong class="font-semibold">Mesin rute:</strong> Dijkstra membandingkan total bobot jarak dan memilih jalur terpendek dari terminal asal ke tujuan.
                    </div>

                    <?php
                    $routeJson = [
                        'algorithm' => 'Dijkstra',
                        'origin' => $asal,
                        'destination' => $tujuan,
                        'distance_km' => is_finite((float)$hasil['jarak']) ? (float)$hasil['jarak'] : null,
                        'path' => $hasil['jalur'],
                    ];
                    ?>
                    <details class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <summary class="cursor-pointer px-4 py-3 text-xs font-bold text-slate-700 hover:bg-slate-50">Lihat struktur output JSON rute</summary>
                        <pre class="overflow-x-auto border-t border-slate-100 bg-slate-950 p-4 text-[11px] leading-5 text-emerald-300"><?= htmlspecialchars(json_encode($routeJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?></pre>
                    </details>
                </section>
            </div>

        </div>
    </main>

    <!-- Footer -->
    <footer class="max-w-6xl mx-auto mt-12 pt-6 border-t border-pink-200 text-center text-xs text-slate-500">
        RuteNusantara &copy; 2026 · Dirancang Kreatif oleh An Nisaa Nurrahman (241002)
    </footer>

</body>
</html>