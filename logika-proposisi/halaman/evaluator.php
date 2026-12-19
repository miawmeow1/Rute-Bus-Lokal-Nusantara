<?php
$ekspresi = trim($_GET['ekspresi'] ?? '(P ^ Q) -> R');
$hasil = null; $error = null;
if (isset($_GET['ekspresi'])) {
    try { $hasil = tabelKebenaran($ekspresi); }
    catch (Throwable $e) { $error = $e->getMessage(); }
}
if (!isset($_GET['ekspresi'])) { try { $hasil = tabelKebenaran($ekspresi); } catch (Throwable $e) {} }
$contoh = ['P ^ Q', 'P v Q', '!P', 'P -> Q', 'P <-> Q', 'P xor Q', '(P ^ Q) -> R', 'P v !P', '(P -> Q) <-> (!Q -> !P)'];
?>
<div class="card">
    <h2>Kalkulator tabel kebenaran</h2>
    <p class="muted">Ketik ekspresi dengan variabel huruf besar (P, Q, R, …, maksimal 5 variabel).</p>
    <form method="get">
        <input type="hidden" name="p" value="evaluator">
        <label for="ekspresi">Ekspresi</label>
        <input type="text" id="ekspresi" name="ekspresi" value="<?= h($ekspresi) ?>" autocomplete="off" placeholder="contoh: (P ^ Q) -> R">
        <div class="chips">
            <?php foreach ($contoh as $c): ?><span class="chip" data-isi="<?= h($c) ?>" data-target="ekspresi"><?= h($c) ?></span><?php endforeach; ?>
        </div>
        <button type="submit">Buat tabel</button>
    </form>
    <h3>Simbol yang didukung</h3>
    <table class="cheat">
        <tr><th>Operator</th><th>Boleh ditulis</th></tr>
        <tr><td>Negasi ¬</td><td><code>!</code> <code>~</code> <code>¬</code> <code>NOT</code></td></tr>
        <tr><td>Konjungsi ∧</td><td><code>^</code> <code>&amp;</code> <code>&amp;&amp;</code> <code>∧</code> <code>AND</code></td></tr>
        <tr><td>Disjungsi ∨</td><td><code>v</code> <code>|</code> <code>||</code> <code>∨</code> <code>OR</code></td></tr>
        <tr><td>XOR ⊕</td><td><code>XOR</code> <code>⊕</code></td></tr>
        <tr><td>Implikasi →</td><td><code>-&gt;</code> <code>=&gt;</code> <code>→</code></td></tr>
        <tr><td>Biimplikasi ↔</td><td><code>&lt;-&gt;</code> <code>&lt;=&gt;</code> <code>↔</code></td></tr>
    </table>
</div>

<?php if ($error): ?>
    <div class="alert err"><b>Ekspresi tidak valid:</b> <?= h($error) ?></div>
<?php elseif ($hasil): ?>
<div class="card">
    <h2><?= h($hasil['teks']) ?></h2>
    <?php $cls = ['Tautologi' => 'taut', 'Kontradiksi' => 'kontra', 'Kontingensi' => 'kont'][$hasil['jenis']]; ?>
    <span class="badge <?= $cls ?>"><?= h($hasil['jenis']) ?></span>
    <span class="muted"> • <?= count($hasil['rows']) ?> baris (2<sup><?= count($hasil['vars']) ?></sup>)</span>
    <?= renderTabel($hasil) ?>
    <p class="muted">Kolom ungu = langkah perhitungan; kotak bergaris = hasil akhir. Baris bertanda merah di sisi kiri = hasil akhir salah (F).</p>
</div>
<?php endif; ?>
