<?php
$P = 'Saya present di lab komputer.';
$Q = 'Saya mengerjakan tugas dengan santai walaupun deadline.';
$R = 'Saya mendapat nilai B.';
$set = [
    ['P ∧ Q', 'P ^ Q', 'Saya present di lab komputer dan mengerjakan tugas dengan santai walaupun deadline.'],
    ['Q → R', 'Q -> R', 'Jika saya mengerjakan tugas dengan santai walaupun deadline, maka saya mendapat nilai B.'],
    ['P ↔ R', 'P <-> R', 'Saya present di lab komputer jika dan hanya jika saya mendapat nilai B.'],
];
?>
<div class="card">
    <h2>Pernyataan menjadi proposisi</h2>
    <p class="muted">Pertemuan 3 • Sub-CPMK 3 — Operator, Tabel Kebenaran, dan Ekuivalensi</p>
    <div class="logika"><b>P</b> = “<?= h($P) ?>”<br><b>Q</b> = “<?= h($Q) ?>”<br><b>R</b> = “<?= h($R) ?>”</div>
</div>

<div class="grid3">
<?php foreach ($set as [$judul, $ekspresi, $arti]): $t = tabelKebenaran($ekspresi); ?>
    <div class="card">
        <h2><?= h($judul) ?></h2>
        <p class="muted"><?= h($arti) ?></p>
        <?= renderTabel($t) ?>
    </div>
<?php endforeach; ?>
</div>

<?php $gab = tabelKebenaran('(P ^ Q) -> R'); ?>
<div class="card">
    <h2>Tabel gabungan 3 variabel (2³ = 8 baris): <?= h($gab['teks']) ?></h2>
    <?= renderTabel($gab) ?>
    <?php
    $salah = [];
    foreach ($gab['rows'] as $i => $r) if (!$r['hasil']) $salah[] = $i + 1;
    ?>
    <div class="alert info">
        Proposisi gabungan hanya salah pada baris ke-<?= implode(', ', $salah) ?>:
        saya present dan mengerjakan tugas dengan santai walaupun deadline, tetapi tidak mendapat nilai B.
    </div>
    <span class="badge kont"><?= h($gab['jenis']) ?></span>
</div>

<?php $dm = bandingkan('!(P ^ Q)', '!P v !Q'); ?>
<div class="card">
    <h2>Pembuktian Hukum De Morgan</h2>
    <p class="muted">¬(P ∧ Q) ≡ ¬P ∨ ¬Q — dibuktikan dengan membandingkan semua kombinasi nilai P dan Q.</p>
    <div class="tabel-wrap"><table class="kebenaran">
        <thead><tr><th>P</th><th>Q</th><th class="sub"><?= h($dm['teksA']) ?></th><th class="sub"><?= h($dm['teksB']) ?></th></tr></thead>
        <tbody>
        <?php foreach ($dm['rows'] as $r): ?>
            <tr>
                <?php foreach ($r['nilai'] as $v): ?><td class="<?= $v ? 't' : 'f' ?>"><?= tf($v) ?></td><?php endforeach; ?>
                <td class="<?= $r['a'] ? 't' : 'f' ?>"><?= tf($r['a']) ?></td>
                <td class="<?= $r['b'] ? 't' : 'f' ?>"><?= tf($r['b']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="alert <?= $dm['ekuivalen'] ? 'ok' : 'err' ?>">
        Hasil: <b><?= $dm['ekuivalen'] ? 'EKUIVALEN' : 'TIDAK ekuivalen' ?></b>
    </div>
    <p class="muted">Setara dengan program PHP di tugas: <code>$kiri = !($p && $q); $kanan = !$p || !$q;</code> lalu dibandingkan dengan <code>!==</code> pada setiap baris.</p>
</div>
