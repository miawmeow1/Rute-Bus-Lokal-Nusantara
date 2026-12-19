<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/logika.php';

/** Parsing teks graf: tiap baris "A-B:4" (atau "A B 4", "A,B,4"). */
function parseGraf(string $teks): array
{
    $edges = []; $nodes = [];
    foreach (preg_split('/\R/', $teks) as $no => $baris) {
        $baris = trim($baris);
        if ($baris === '' || $baris[0] === '#') continue;
        if (!preg_match('/^([A-Za-z0-9_]{1,8})\s*(?:->|-|,|\s)\s*([A-Za-z0-9_]{1,8})\s*[:,\s]\s*(\d+(?:\.\d+)?)$/', $baris, $m)) {
            throw new InvalidArgumentException('Baris ' . ($no + 1) . " tidak valid: \"$baris\". Format: A-B:4 (bobot harus angka positif).");
        }
        [, $a, $b, $w] = $m;
        if ($a === $b) throw new InvalidArgumentException('Baris ' . ($no + 1) . ': node tidak boleh terhubung ke dirinya sendiri.');
        if ((float)$w <= 0) throw new InvalidArgumentException('Baris ' . ($no + 1) . ': bobot harus lebih dari 0 (Dijkstra tidak mendukung bobot negatif/nol).');
        $edges[] = ['a' => $a, 'b' => $b, 'w' => (float)$w];
        $nodes[$a] = true; $nodes[$b] = true;
    }
    if (!$edges) throw new InvalidArgumentException('Graf kosong. Isi minimal satu sisi, misalnya A-B:4.');
    $nodes = array_keys($nodes);
    if (count($nodes) > 12) throw new InvalidArgumentException('Maksimal 12 node agar diagram tetap terbaca.');
    return [$nodes, $edges];
}

function fmt(float $x): string
{
    if (is_infinite($x)) return '∞';
    return rtrim(rtrim(number_format($x, 2, '.', ''), '0'), '.');
}

function dijkstraSteps(array $nodes, array $edges, bool $berarah, string $start): array
{
    $dist = []; $prev = []; $visited = []; $adj = [];
    foreach ($nodes as $n) { $dist[$n] = INF; $prev[$n] = null; $visited[$n] = false; $adj[$n] = []; }
    $dist[$start] = 0.0;
    foreach ($edges as $i => $e) {
        $adj[$e['a']][] = [$e['b'], $e['w'], $i];
        if (!$berarah) $adj[$e['b']][] = [$e['a'], $e['w'], $i];
    }
    $steps = [['u' => null, 'visited' => [], 'dist' => $dist, 'relax' => []]];
    while (true) {
        $u = null; $best = INF;
        foreach ($nodes as $n) if (!$visited[$n] && $dist[$n] < $best) { $best = $dist[$n]; $u = $n; }
        if ($u === null) break;
        $visited[$u] = true;
        $relax = [];
        foreach ($adj[$u] as [$v, $w, $i]) {
            $P = !$visited[$v];
            $lama = $dist[$v]; $baru = $dist[$u] + $w;
            $Q = $baru < $lama;
            $upd = $P && $Q;
            if ($upd) { $dist[$v] = $baru; $prev[$v] = $u; }
            $relax[] = ['v' => $v, 'edge' => $i, 'lama' => $lama, 'baru' => $baru, 'P' => $P, 'Q' => $Q, 'upd' => $upd];
        }
        $steps[] = ['u' => $u, 'visited' => array_keys(array_filter($visited)), 'dist' => $dist, 'relax' => $relax];
    }
    return [$steps, $dist, $prev];
}

// ---------------- input ----------------
$default = "Surabaya-Gresik:35\n"
    . "Surabaya-Lamongan:50\n"
    . "Surabaya-Semarang:250\n"
    . "Gresik-Tuban:90\n"
    . "Lamongan-Tuban:60\n"
    . "Tuban-Semarang:160\n"
    . "Semarang-Tegal:130\n"
    . "Semarang-Bandung:340\n"
    . "Tegal-Cirebon:70\n"
    . "Cirebon-Jakarta:220\n"
    . "Bandung-Jakarta:150";
$teks = $_GET['graf'] ?? $default;
$berarah = isset($_GET['graf']) ? isset($_GET['berarah']) : false;
$error = null; $nodes = []; $edges = [];
try { [$nodes, $edges] = parseGraf($teks); } catch (Throwable $e) { $error = $e->getMessage(); }

$awal = strtoupper(trim($_GET['awal'] ?? ''));
$tujuan = strtoupper(trim($_GET['tujuan'] ?? ''));
$peta = []; foreach ($nodes as $n) $peta[strtoupper($n)] = $n;
if (!$error) {
    $awal = $peta[$awal] ?? $nodes[0];
    $tujuan = $peta[$tujuan] ?? $nodes[count($nodes) - 1];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Graf Dijkstra Kolaboratif - Logika Proposisi</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<?php require $_SERVER['DOCUMENT_ROOT'] . '/shared/project-nav.php'; ?>
<header>
    <div class="in">
        <h1>Editor Graf Dijkstra</h1>
        <p>Perubahan graf tersinkron antar-tab menggunakan Operational Transformation.</p>
    </div>
</header>
<main>
<div class="card">
    <h2>Diagram graf algoritma Dijkstra</h2>
    <p class="muted">Isi sisi graf satu baris satu sisi, lalu lihat jalur terpendek dan jalankan algoritmanya langkah demi langkah.</p>
    <form method="get">
        <input type="hidden" name="p" value="graf">
        <label for="graf">Sisi graf (format <code>A-B:4</code>)</label>
        <textarea id="graf" name="graf" data-ot-document="nusantara-main" rows="6" spellcheck="false"><?= h($teks) ?></textarea>
        <div class="row">
            <div><label for="awal">Node awal</label><input type="text" id="awal" name="awal" value="<?= h($awal) ?>" maxlength="8"></div>
            <div><label for="tujuan">Node tujuan</label><input type="text" id="tujuan" name="tujuan" value="<?= h($tujuan) ?>" maxlength="8"></div>
        </div>
        <div class="checkrow">
            <input type="checkbox" id="berarah" name="berarah" value="1" <?= $berarah ? 'checked' : '' ?>>
            <label for="berarah" style="margin:0">Graf berarah (A-B hanya dari A ke B)</label>
        </div>
        <div class="chips">
            <span class="chip" data-target="graf" data-isi="A-B:1&#10;A-C:4&#10;B-C:2&#10;B-D:5&#10;C-D:1">Contoh dijkstra.php</span>
            <span class="chip" data-target="graf" data-isi="A-B:7&#10;A-C:9&#10;A-F:14&#10;B-C:10&#10;B-D:15&#10;C-D:11&#10;C-F:2&#10;D-E:6&#10;E-F:9">Contoh 6 node</span>
        </div>
        <button type="submit">Gambar &amp; hitung</button>
    </form>
</div>

<?php if ($error): ?>
    <div class="alert err"><b>Graf tidak valid:</b> <?= h($error) ?></div>
<?php else:
    [$steps, $dist, $prev] = dijkstraSteps($nodes, $edges, $berarah, $awal);

    // jalur ke tujuan
    $jalur = []; $jalurEdge = [];
    if (!is_infinite($dist[$tujuan])) {
        for ($x = $tujuan; $x !== null; $x = $prev[$x]) array_unshift($jalur, $x);
        for ($k = 0; $k < count($jalur) - 1; $k++) {
            foreach ($edges as $i => $e) {
                $cocok = ($e['a'] === $jalur[$k] && $e['b'] === $jalur[$k + 1]) || (!$berarah && $e['b'] === $jalur[$k] && $e['a'] === $jalur[$k + 1]);
                if ($cocok) { $jalurEdge[$i] = true; }
            }
        }
    }

    // layout melingkar
    $W = 680; $H = 470; $cx = $W / 2; $cy = $H / 2; $R = 175; $r = 25;
    $pos = []; $n = count($nodes);
    foreach ($nodes as $k => $nm) {
        $ang = -M_PI / 2 + 2 * M_PI * $k / $n;
        $pos[$nm] = [$cx + ($n === 1 ? 0 : $R * cos($ang)), $cy + ($n === 1 ? 0 : ($R - 15) * sin($ang))];
    }

    // data langkah untuk JS
    $js = [];
    foreach ($steps as $k => $s) {
        $d = []; foreach ($s['dist'] as $nm => $v) $d[$nm] = fmt($v);
        if ($k === 0) {
            $info = '<b>Langkah 0 — Inisialisasi.</b> Jarak <b>' . h($awal) . '</b> = 0, semua node lain = ∞.';
        } else {
            $info = '<b>Langkah ' . $k . ' — pilih node ' . h($s['u']) . '</b> (jarak terkecil yang belum dikunjungi = ' . fmt($s['dist'][$s['u']]) . ').';
            if (!$s['relax']) $info .= '<br>Tidak ada tetangga yang bisa dievaluasi.';
            foreach ($s['relax'] as $rx) {
                $info .= '<div class="logika"><b>' . h($s['u']) . ' → ' . h($rx['v']) . '</b>: jarak baru ' . fmt($rx['baru']) . ' vs lama ' . fmt($rx['lama'])
                    . '<br>P (belum dikunjungi) = ' . ($rx['P'] ? 'True' : 'False')
                    . ' • Q (baru &lt; lama) = ' . ($rx['Q'] ? 'True' : 'False')
                    . ' • <b>P ∧ Q = ' . ($rx['upd'] ? 'True → jarak diperbarui' : 'False → diabaikan') . '</b></div>';
            }
        }
        $js[] = ['u' => $s['u'], 'visited' => $s['visited'], 'dist' => $d,
                 'relax' => array_map(fn($x) => $x['edge'], array_filter($s['relax'], fn($x) => $x['upd'])), 'info' => $info];
    }
?>
<div class="card">
    <?php if (is_infinite($dist[$tujuan])): ?>
        <div class="alert err">Node <b><?= h($tujuan) ?></b> tidak dapat dicapai dari <b><?= h($awal) ?></b>.</div>
    <?php else: ?>
        <div class="alert ok">Jalur terpendek <b><?= h($awal) ?> → <?= h($tujuan) ?></b>:
            <b><?= h(implode(' → ', $jalur)) ?></b> dengan total jarak <b><?= fmt($dist[$tujuan]) ?></b></div>
    <?php endif; ?>
    <footer>Graf Nusantara · OT real-time lokal antar-tab</footer>
    <script src="/rute-bus-lokal/assets/ot-editor.js"></script>
    </main>
    </body>
    </html>

    <div class="graf-wrap">
    <svg id="graf-svg" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Diagram graf Dijkstra">
        <defs><marker id="panah" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" fill="context-stroke"/></marker></defs>
        <?php foreach ($edges as $i => $e):
            [$x1, $y1] = $pos[$e['a']]; [$x2, $y2] = $pos[$e['b']];
            $dx = $x2 - $x1; $dy = $y2 - $y1; $len = max(1.0, hypot($dx, $dy)); $ux = $dx / $len; $uy = $dy / $len;
            $sx = $x1 + $ux * $r; $sy = $y1 + $uy * $r; $ex = $x2 - $ux * ($r + ($berarah ? 4 : 0)); $ey = $y2 - $uy * ($r + ($berarah ? 4 : 0));
            $mx = ($x1 + $x2) / 2; $my = ($y1 + $y2) / 2; ?>
            <g>
                <line class="edge" id="e<?= $i ?>" x1="<?= round($sx, 1) ?>" y1="<?= round($sy, 1) ?>" x2="<?= round($ex, 1) ?>" y2="<?= round($ey, 1) ?>"<?= $berarah ? ' marker-end="url(#panah)"' : '' ?>/>
                <rect class="wlabel" x="<?= round($mx - 16, 1) ?>" y="<?= round($my - 11, 1) ?>" width="32" height="22" rx="6"/>
                <text class="wtext" x="<?= round($mx, 1) ?>" y="<?= round($my + 5, 1) ?>" text-anchor="middle"><?= fmt($e['w']) ?></text>
            </g>
        <?php endforeach; ?>
        <?php foreach ($nodes as $nm): [$x, $y] = $pos[$nm]; ?>
            <g class="node" id="n-<?= h($nm) ?>">
                <circle cx="<?= round($x, 1) ?>" cy="<?= round($y, 1) ?>" r="<?= $r ?>"/>
                <text x="<?= round($x, 1) ?>" y="<?= round($y + 5, 1) ?>" text-anchor="middle" class="nname"><?= h($nm) ?></text>
                <text x="<?= round($x, 1) ?>" y="<?= round($y - $r - 8, 1) ?>" text-anchor="middle" class="dlabel" id="d-<?= h($nm) ?>"></text>
            </g>
        <?php endforeach; ?>
    </svg>
    </div>
    <div class="legend">
        <span><i style="background:var(--brand)"></i> node diproses</span>
        <span><i style="background:var(--t-bg);border:2px solid var(--t)"></i> sudah final</span>
        <span><i style="background:#f59e0b"></i> sisi yang diperbarui</span>
        <span><i style="background:var(--brand);height:5px"></i> jalur terpendek</span>
        <span class="muted" style="margin:0">angka di atas node = jarak sementara</span>
    </div>

    <h3>Jalankan langkah demi langkah</h3>
    <div class="stepper">
        <button type="button" id="prev" class="kecil">◀</button>
        <input type="range" id="slider" min="0" max="<?= count($steps) - 1 ?>" value="<?= count($steps) - 1 ?>">
        <button type="button" id="next" class="kecil">▶</button>
        <button type="button" id="play" class="kecil">Putar</button>
    </div>
    <div id="info" class="info"></div>
</div>

<div class="card">
    <h2>Tabel jarak dari <?= h($awal) ?></h2>
    <div class="tabel-wrap"><table class="kebenaran">
        <thead><tr><th>Langkah</th><th>Dipilih</th><?php foreach ($nodes as $nm): ?><th class="sub"><?= h($nm) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($steps as $k => $s): ?>
            <tr><td><?= $k ?></td><td><?= $s['u'] === null ? '—' : h($s['u']) ?></td>
            <?php foreach ($nodes as $nm): ?><td><?= fmt($s['dist'][$nm]) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>

<script>
(function () {
    var steps = <?= json_encode($js, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    var jalur = <?= json_encode(array_values($jalur), JSON_UNESCAPED_UNICODE) ?>;
    var jalurEdge = <?= json_encode(array_map('strval', array_keys($jalurEdge))) ?>;
    var nodes = <?= json_encode($nodes, JSON_UNESCAPED_UNICODE) ?>;
    var nEdges = <?= count($edges) ?>;
    var slider = document.getElementById('slider'), info = document.getElementById('info');
    var timer = null;

    function tampil(i) {
        var s = steps[i], akhir = (i === steps.length - 1);
        nodes.forEach(function (n) {
            var g = document.getElementById('n-' + n);
            g.setAttribute('class', 'node' + (s.visited.indexOf(n) > -1 ? ' visited' : '') + (s.u === n ? ' current' : '') + (akhir && jalur.indexOf(n) > -1 ? ' pathn' : ''));
            document.getElementById('d-' + n).textContent = s.dist[n];
        });
        for (var e = 0; e < nEdges; e++) {
            var el = document.getElementById('e' + e), c = 'edge';
            if (s.relax.indexOf(e) > -1) c += ' relax';
            if (akhir && jalurEdge.indexOf(String(e)) > -1) c += ' path';
            el.setAttribute('class', c);
        }
        info.innerHTML = s.info + (akhir ? '<div class="alert info">Selesai — semua node yang bisa dicapai sudah final.</div>' : '');
        slider.value = i;
    }
    function maju(d) { var v = Math.min(steps.length - 1, Math.max(0, parseInt(slider.value) + d)); tampil(v); }
    slider.addEventListener('input', function () { tampil(parseInt(slider.value)); });
    document.getElementById('prev').onclick = function () { maju(-1); };
    document.getElementById('next').onclick = function () { maju(1); };
    document.getElementById('play').onclick = function () {
        if (timer) { clearInterval(timer); timer = null; this.textContent = 'Putar'; return; }
        var btn = this; btn.textContent = 'Jeda';
        if (parseInt(slider.value) >= steps.length - 1) tampil(0);
        timer = setInterval(function () {
            if (parseInt(slider.value) >= steps.length - 1) { clearInterval(timer); timer = null; btn.textContent = 'Putar'; return; }
            maju(1);
        }, 1100);
    };
    tampil(steps.length - 1);
})();
</script>
<?php endif; ?>