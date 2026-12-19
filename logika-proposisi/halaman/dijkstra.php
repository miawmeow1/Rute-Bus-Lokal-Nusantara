<?php
$nama = trim($_GET['nama'] ?? 'Jalan Sudirman');
$sudah = isset($_GET['nama']) ? isset($_GET['sudah']) : false;
$lama = (int)($_GET['lama'] ?? 45);
$baru = (int)($_GET['baru'] ?? 30);

$P = !$sudah;           // P: persimpangan BELUM dievaluasi
$Q = $baru < $lama;     // Q: rute baru LEBIH CEPAT
$keputusan = $P && $Q;  // P ∧ Q
?>
<div class="card">
    <h2>Simulasi keputusan rute GPS (Dijkstra)</h2>
    <p class="muted">Pada tahap <i>relaxation</i>, jarak diperbarui hanya jika <b>P ∧ Q</b> benar.</p>
    <form method="get">
        <input type="hidden" name="p" value="dijkstra">
        <div class="row">
            <div><label for="nama">Nama persimpangan / jalan</label><input type="text" id="nama" name="nama" value="<?= h($nama) ?>"></div>
            <div><label for="lama">Waktu rute lama (menit)</label><input type="number" id="lama" name="lama" value="<?= $lama ?>" min="0"></div>
            <div><label for="baru">Waktu rute baru (menit)</label><input type="number" id="baru" name="baru" value="<?= $baru ?>" min="0"></div>
        </div>
        <div class="checkrow">
            <input type="checkbox" id="sudah" name="sudah" value="1" <?= $sudah ? 'checked' : '' ?>>
            <label for="sudah" style="margin:0">Persimpangan sudah dievaluasi permanen</label>
        </div>
        <button type="submit">Evaluasi</button>
    </form>
</div>

<div class="card">
    <h2>Evaluasi: <?= h($nama) ?></h2>
    <div class="logika">
        <p style="margin:0"><b>P</b> (belum dievaluasi): <b><?= $P ? 'True' : 'False' ?></b></p>
        <p style="margin:0"><b>Q</b> (<?= $baru ?> menit &lt; <?= $lama ?> menit, lebih cepat): <b><?= $Q ? 'True' : 'False' ?></b></p>
    </div>
    <div class="alert <?= $keputusan ? 'ok' : 'err' ?>">
        <b>P ∧ Q = <?= $keputusan ? 'TRUE' : 'FALSE' ?></b> —
        <?= $keputusan ? 'GPS memperbarui rute melewati persimpangan ini.' : 'GPS mengabaikan rute ini.' ?>
    </div>
    <h3>Baris yang sedang terjadi pada tabel P ∧ Q</h3>
    <div class="tabel-wrap"><table class="kebenaran">
        <thead><tr><th>P</th><th>Q</th><th class="sub">P ∧ Q</th></tr></thead>
        <tbody>
        <?php foreach ([[true,true],[true,false],[false,true],[false,false]] as [$p,$q]):
            $aktif = ($p === $P && $q === $Q); ?>
            <tr style="<?= $aktif ? 'outline:3px solid var(--brand)' : '' ?>">
                <td class="<?= $p ? 't' : 'f' ?>"><?= tf($p) ?></td>
                <td class="<?= $q ? 't' : 'f' ?>"><?= tf($q) ?></td>
                <td class="<?= ($p && $q) ? 't' : 'f' ?>"><?= tf($p && $q) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <p class="muted">Kode intinya: <code>$keputusan = !$sudahDievaluasi && ($waktuBaru &lt; $waktuLama);</code></p>
</div>
