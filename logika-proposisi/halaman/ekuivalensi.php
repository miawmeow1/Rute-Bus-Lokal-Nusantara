<?php
require_once dirname(__DIR__) . '/logika.php';
$a = trim($_GET['a'] ?? '!(P ^ Q)');
$b = trim($_GET['b'] ?? '!P v !Q');
$hasil = null; $error = null;
try { $hasil = bandingkan($a, $b); } catch (Throwable $e) { $error = $e->getMessage(); }
$hukum = [
    ['De Morgan 1', '!(P ^ Q)', '!P v !Q'],
    ['De Morgan 2', '!(P v Q)', '!P ^ !Q'],
    ['Implikasi', 'P -> Q', '!P v Q'],
    ['Kontraposisi', 'P -> Q', '!Q -> !P'],
    ['Biimplikasi', 'P <-> Q', '(P -> Q) ^ (Q -> P)'],
    ['Distributif', 'P ^ (Q v R)', '(P ^ Q) v (P ^ R)'],
    ['Bukan ekuivalen', 'P -> Q', 'Q -> P'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ekuivalensi - Logika Proposisi</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<?php require $_SERVER['DOCUMENT_ROOT'] . '/shared/project-nav.php'; ?>
<header>
    <div class="in">
        <h1>Pemeriksa Ekuivalensi Proposisi</h1>
        <p>Bandingkan dua ekspresi logika berdasarkan seluruh kombinasi nilai kebenaran.</p>
    </div>
</header>
<main>
<div class="card">
    <h2>Cek ekuivalensi dua ekspresi</h2>
    <p class="muted">Dua ekspresi ekuivalen (≡) bila nilai kebenarannya sama pada semua baris.</p>
    <form method="get">
        <input type="hidden" name="p" value="ekuivalensi">
        <div class="row">
            <div><label for="a">Ekspresi kiri</label><input type="text" id="a" name="a" value="<?= h($a) ?>"></div>
            <div><label for="b">Ekspresi kanan</label><input type="text" id="b" name="b" value="<?= h($b) ?>"></div>
        </div>
        <div class="chips">
            <?php foreach ($hukum as [$nama, $x, $y]): ?>
                <button type="button" class="chip" data-isi="<?= h($x) ?>" data-target="a" data-isi2="<?= h($y) ?>" data-target2="b"><?= h($nama) ?></button>
            <?php endforeach; ?>
        </div>
        <button type="submit">Bandingkan</button>
    </form>
</div>

<?php if ($error): ?>
    <div class="alert err"><b>Ekspresi tidak valid:</b> <?= h($error) ?></div>
<?php elseif ($hasil): ?>
<div class="card">
    <h2><?= h($hasil['teksA']) ?> <?= $hasil['ekuivalen'] ? '≡' : '≢' ?> <?= h($hasil['teksB']) ?></h2>
    <div class="tabel-wrap"><table class="kebenaran">
        <thead><tr>
            <?php foreach ($hasil['vars'] as $v): ?><th><?= h($v) ?></th><?php endforeach; ?>
            <th class="sub"><?= h($hasil['teksA']) ?></th><th class="sub"><?= h($hasil['teksB']) ?></th><th>Sama?</th>
        </tr></thead>
        <tbody>
        <?php foreach ($hasil['rows'] as $r): $sama = $r['a'] === $r['b']; ?>
            <tr<?= $sama ? '' : ' class="salah"' ?>>
                <?php foreach ($r['nilai'] as $v): ?><td class="<?= $v ? 't' : 'f' ?>"><?= tf($v) ?></td><?php endforeach; ?>
                <td class="<?= $r['a'] ? 't' : 'f' ?>"><?= tf($r['a']) ?></td>
                <td class="<?= $r['b'] ? 't' : 'f' ?>"><?= tf($r['b']) ?></td>
                <td class="<?= $sama ? 't' : 'f' ?>"><?= $sama ? '✓' : '✗' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="alert <?= $hasil['ekuivalen'] ? 'ok' : 'err' ?>">
        Hasil: <b><?= $hasil['ekuivalen'] ? 'EKUIVALEN' : 'TIDAK ekuivalen' ?></b>
    </div>
</div>
<?php endif; ?>
</main>
<script>
document.querySelectorAll('.chip').forEach((chip) => {
    chip.addEventListener('click', () => {
        document.getElementById(chip.dataset.target).value = chip.dataset.isi;
        document.getElementById(chip.dataset.target2).value = chip.dataset.isi2;
    });
});
</script>
</body>
</html>
