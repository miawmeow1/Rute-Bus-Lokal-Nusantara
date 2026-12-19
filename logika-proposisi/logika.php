<?php
declare(strict_types=1);

/**
 * Mesin Logika Proposisi (tanpa eval, aman).
 * Operator internal: ! (NOT)  & (AND)  | (OR)  + (XOR)  > (IMPLIKASI)  # (BIIMPLIKASI)
 */

function normalisasi(string $s): string
{
    $s = str_replace(['<=>', '<->', '↔', '⇔'], ' # ', $s);
    $s = str_replace(['=>', '->', '→', '⇒'], ' > ', $s);
    $s = str_replace(['∧', '&&', '^'], ' & ', $s);
    $s = str_replace(['∨', '||'], ' | ', $s);
    $s = str_replace(['¬', '~'], ' ! ', $s);
    $s = str_replace(['⊕'], ' + ', $s);
    $s = preg_replace('/\bXOR\b/i', ' + ', $s);
    $s = preg_replace('/\bAND\b/i', ' & ', $s);
    $s = preg_replace('/\bOR\b/i', ' | ', $s);
    $s = preg_replace('/\bNOT\b/i', ' ! ', $s);
    $s = preg_replace('/(?<![A-Za-z])v(?![A-Za-z])/', ' | ', $s); // "P v Q"
    return strtoupper($s);
}

function tokenisasi(string $s): array
{
    $s = normalisasi($s);
    $tokens = [];
    $n = strlen($s);
    for ($i = 0; $i < $n; $i++) {
        $c = $s[$i];
        if (ctype_space($c)) continue;
        if (ctype_alpha($c)) { $tokens[] = ['var', $c]; continue; }
        if (strpos('!&|+>#()', $c) !== false) { $tokens[] = ['op', $c]; continue; }
        throw new InvalidArgumentException("Karakter tidak dikenal: '$c'");
    }
    if (!$tokens) throw new InvalidArgumentException('Ekspresi kosong.');
    return $tokens;
}

/** Parser rekursif. Prioritas: ! > & > | > + > > (kanan) > # */
class Parser
{
    private int $i = 0;
    public function __construct(private array $t) {}

    public function parse(): array
    {
        $node = $this->iff();
        if ($this->i < count($this->t)) throw new InvalidArgumentException('Ada simbol berlebih / kurung tidak seimbang.');
        return $node;
    }
    private function cek(string $op): bool
    {
        return isset($this->t[$this->i]) && $this->t[$this->i] === ['op', $op];
    }
    private function iff(): array
    {
        $l = $this->imp();
        while ($this->cek('#')) { $this->i++; $l = ['#', $l, $this->imp()]; }
        return $l;
    }
    private function imp(): array
    {
        $l = $this->xor();
        if ($this->cek('>')) { $this->i++; return ['>', $l, $this->imp()]; }
        return $l;
    }
    private function xor(): array
    {
        $l = $this->or();
        while ($this->cek('+')) { $this->i++; $l = ['+', $l, $this->or()]; }
        return $l;
    }
    private function or(): array
    {
        $l = $this->and();
        while ($this->cek('|')) { $this->i++; $l = ['|', $l, $this->and()]; }
        return $l;
    }
    private function and(): array
    {
        $l = $this->not();
        while ($this->cek('&')) { $this->i++; $l = ['&', $l, $this->not()]; }
        return $l;
    }
    private function not(): array
    {
        if ($this->cek('!')) { $this->i++; return ['!', $this->not()]; }
        return $this->atom();
    }
    private function atom(): array
    {
        if (!isset($this->t[$this->i])) throw new InvalidArgumentException('Ekspresi berakhir tidak lengkap.');
        [$tipe, $v] = $this->t[$this->i];
        if ($tipe === 'var') { $this->i++; return ['var', $v]; }
        if ($v === '(') {
            $this->i++;
            $node = $this->iff();
            if (!$this->cek(')')) throw new InvalidArgumentException('Kurung tutup ")" kurang.');
            $this->i++;
            return $node;
        }
        throw new InvalidArgumentException("Simbol '$v' tidak pada tempatnya.");
    }
}

function parseEkspresi(string $s): array
{
    return (new Parser(tokenisasi($s)))->parse();
}

function evaluasi(array $n, array $nilai): bool
{
    switch ($n[0]) {
        case 'var': return $nilai[$n[1]];
        case '!':   return !evaluasi($n[1], $nilai);
        case '&':   return evaluasi($n[1], $nilai) && evaluasi($n[2], $nilai);
        case '|':   return evaluasi($n[1], $nilai) || evaluasi($n[2], $nilai);
        case '+':   return evaluasi($n[1], $nilai) !== evaluasi($n[2], $nilai);
        case '>':   return !evaluasi($n[1], $nilai) || evaluasi($n[2], $nilai);
        case '#':   return evaluasi($n[1], $nilai) === evaluasi($n[2], $nilai);
    }
    throw new LogicException('Node tidak valid');
}

const SIMBOL = ['&' => '∧', '|' => '∨', '+' => '⊕', '>' => '→', '#' => '↔'];

function keString(array $n, bool $luar = true): string
{
    if ($n[0] === 'var') return $n[1];
    if ($n[0] === '!') {
        $d = $n[1];
        return '¬' . ($d[0] === 'var' || $d[0] === '!' ? keString($d, false) : '(' . keString($d) . ')');
    }
    $s = keString($n[1], false) . ' ' . SIMBOL[$n[0]] . ' ' . keString($n[2], false);
    return $luar ? $s : '(' . $s . ')';
}

function variabel(array $n, array &$out = []): array
{
    if ($n[0] === 'var') { $out[$n[1]] = true; }
    else { for ($i = 1; $i < count($n); $i++) variabel($n[$i], $out); }
    $k = array_keys($out); sort($k);
    return $k;
}

/** Sub-ekspresi (post-order, unik) untuk kolom tabel. */
function subEkspresi(array $n, array &$daftar = []): array
{
    if ($n[0] !== 'var') {
        for ($i = 1; $i < count($n); $i++) subEkspresi($n[$i], $daftar);
        $daftar[keString($n)] = $n;
    }
    return $daftar;
}

/** Semua baris kombinasi, urutan T dulu seperti di tugas. */
function kombinasi(array $vars): array
{
    $n = count($vars);
    $baris = [];
    for ($i = 0; $i < (1 << $n); $i++) {
        $row = [];
        foreach ($vars as $k => $v) $row[$v] = !(($i >> ($n - 1 - $k)) & 1);
        $baris[] = $row;
    }
    return $baris;
}

function tabelKebenaran(string $ekspresi): array
{
    $ast = parseEkspresi($ekspresi);
    $vars = variabel($ast);
    if (count($vars) > 5) throw new InvalidArgumentException('Maksimal 5 variabel.');
    $subs = subEkspresi($ast);
    if (!$subs) { $subs = [keString($ast) => $ast]; }
    $rows = [];
    $hasil = [];
    foreach (kombinasi($vars) as $nilai) {
        $kol = [];
        foreach ($subs as $label => $node) $kol[$label] = evaluasi($node, $nilai);
        $final = evaluasi($ast, $nilai);
        $hasil[] = $final;
        $rows[] = ['nilai' => $nilai, 'kolom' => $kol, 'hasil' => $final];
    }
    $jenis = !in_array(false, $hasil, true) ? 'Tautologi'
        : (!in_array(true, $hasil, true) ? 'Kontradiksi' : 'Kontingensi');
    return ['ast' => $ast, 'teks' => keString($ast), 'vars' => $vars,
            'subs' => array_keys($subs), 'rows' => $rows, 'jenis' => $jenis];
}

function bandingkan(string $a, string $b): array
{
    $A = parseEkspresi($a); $B = parseEkspresi($b);
    $vars = array_values(array_unique(array_merge(variabel($A), variabel($B))));
    sort($vars);
    if (count($vars) > 5) throw new InvalidArgumentException('Maksimal 5 variabel.');
    $rows = []; $ekuivalen = true;
    foreach (kombinasi($vars) as $nilai) {
        $x = evaluasi($A, $nilai); $y = evaluasi($B, $nilai);
        if ($x !== $y) $ekuivalen = false;
        $rows[] = ['nilai' => $nilai, 'a' => $x, 'b' => $y];
    }
    return ['vars' => $vars, 'rows' => $rows, 'ekuivalen' => $ekuivalen,
            'teksA' => keString($A), 'teksB' => keString($B)];
}

function tf(bool $v): string { return $v ? 'T' : 'F'; }
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function renderTabel(array $t): string
{
    $o = '<div class="tabel-wrap"><table class="kebenaran"><thead><tr>';
    foreach ($t['vars'] as $v) $o .= '<th>' . h($v) . '</th>';
    foreach ($t['subs'] as $s) $o .= '<th class="sub">' . h($s) . '</th>';
    $o .= '</tr></thead><tbody>';
    $lastIdx = count($t['subs']) - 1;
    foreach ($t['rows'] as $i => $r) {
        $o .= '<tr' . (!$r['hasil'] ? ' class="salah"' : '') . '>';
        foreach ($r['nilai'] as $v) $o .= '<td class="' . ($v ? 't' : 'f') . '">' . tf($v) . '</td>';
        $j = 0;
        foreach ($r['kolom'] as $v) {
            $o .= '<td class="' . ($v ? 't' : 'f') . ($j === $lastIdx ? ' akhir' : '') . '">' . tf($v) . '</td>';
            $j++;
        }
        $o .= '</tr>';
    }
    return $o . '</tbody></table></div>';
}