<?php

namespace App\Services;

/**
 * Le o Anexo I (tabela SERIE | INICIAL | FINAL | QUANT_PULO) de uma notificacao
 * SEFAZ-MT em PDF escaneado (so imagem), usando pdftoppm + Tesseract.
 *
 * Cada linha e conferida por QUANT = FINAL - INICIAL + 1 e pela ordem crescente.
 * Linhas que nao fecham sao relidas celula por celula; se ainda assim nao fecharem
 * entram em $avisos e ficam de fora.
 *
 * Caminhos podem ser definidos no .env: OCR_PDFTOPPM e OCR_TESSERACT.
 */
class NotificacaoInutilizacaoOcr
{
    public $avisos = [];
    public $linhasLidas = 0;

    private $tmpDir;
    private $tesseract;
    private $pdftoppm;
    private $paralelo = 10;

    public function disponivel(): bool
    {
        $this->pdftoppm = $this->acharBinario('OCR_PDFTOPPM', [
            'pdftoppm',
            'C:\\laragon\\bin\\git\\mingw64\\bin\\pdftoppm.exe',
            '/usr/bin/pdftoppm',
            '/usr/local/bin/pdftoppm',
        ], '-v');
        $this->tesseract = $this->acharBinario('OCR_TESSERACT', [
            'tesseract',
            'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
            '/usr/bin/tesseract',
            '/usr/local/bin/tesseract',
        ], '--version');

        return $this->pdftoppm !== null && $this->tesseract !== null;
    }

    /**
     * Retorna texto "SERIE;INICIAL;FINAL;QUANT" (uma faixa por linha) ou '' se nao achar tabela.
     */
    public function lerPdf(string $pdfPath): string
    {
        if (!$this->disponivel()) {
            $this->avisos[] = 'OCR indisponível no servidor (precisa de pdftoppm e tesseract).';
            return '';
        }

        @set_time_limit(600);
        $this->tmpDir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'nfce_ocr_' . uniqid();
        @mkdir($this->tmpDir, 0777, true);

        try {
            $this->renderizar($pdfPath);

            $paginas = glob($this->tmpDir . DIRECTORY_SEPARATOR . 'p-*.png') ?: [];
            sort($paginas, SORT_NATURAL);

            // fase 1: acha a grade de cada pagina e grava as colunas
            $metas = [];
            $jobs = [];
            foreach ($paginas as $png) {
                $pagina = preg_match('/-(\d+)\.png$/', $png, $m) ? (int) $m[1] : count($metas) + 1;
                $meta = $this->analisarPagina($png, $pagina);
                if ($meta) {
                    $metas[] = $meta;
                    foreach ($meta['jobs'] as $k => $arq) {
                        $jobs[$k] = $arq;
                    }
                }
            }

            // fase 2: OCR de todas as colunas de uma vez (em paralelo)
            $res = $this->tesseractVarios($jobs, 6);

            // fase 3: confere linha a linha e rele o que nao fechar
            $linhas = $this->finalizarTodas($metas, $res);

            $this->repararPelaOrdem($linhas);
            $this->conferirOrdem($linhas);

            $this->linhasLidas = count($linhas);
            $txt = '';
            foreach ($linhas as $l) {
                if ($l['ok']) {
                    $txt .= $l['v'][0] . ';' . $l['v'][1] . ';' . $l['v'][2] . ';' . $l['v'][3] . "\n";
                }
            }
            return $txt;
        } finally {
            $this->limpar();
        }
    }

    private function renderizar(string $pdfPath): void
    {
        $conteudo = (string) @file_get_contents($pdfPath);
        $total = preg_match_all('/\/Type\s*\/Page(?!s)/', $conteudo);
        $base = $this->q($this->pdftoppm) . ' -r 300 -gray -png ';
        $saida = $this->q($this->tmpDir . DIRECTORY_SEPARATOR . 'p');

        if ($total < 4) {
            @exec($base . $this->q($pdfPath) . ' ' . $saida . ' 2>&1');
            return;
        }

        $partes = min($this->paralelo, (int) ceil($total / 3));
        $por = (int) ceil($total / $partes);
        $procs = [];
        for ($ini = 1; $ini <= $total; $ini += $por) {
            $fim = min($total, $ini + $por - 1);
            $cmd = $base . '-f ' . $ini . ' -l ' . $fim . ' ' . $this->q($pdfPath) . ' ' . $saida;
            $p = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['file', $this->nulo(), 'w'], 2 => ['file', $this->nulo(), 'w']], $pipes);
            if (is_resource($p)) {
                fclose($pipes[0]);
                $procs[] = $p;
            }
        }
        foreach ($procs as $p) {
            proc_close($p);
        }
    }

    private function analisarPagina(string $png, int $pagina): ?array
    {
        $im = $this->abrir($png);
        if (!$im) {
            return null;
        }
        $W = imagesx($im);
        $H = imagesy($im);
        $passo = 6;

        // linhas horizontais: mais da metade da largura escura
        $mask = [];
        for ($y = 0; $y < $H; $y++) {
            $c = 0; $n = 0;
            for ($x = 0; $x < $W; $x += $passo) {
                $n++;
                if (((imagecolorat($im, $x, $y) >> 16) & 255) < 140) $c++;
            }
            $mask[$y] = ($c / $n) > 0.5;
        }
        $hl = $this->runs($mask);
        if (count($hl) < 3) {
            imagedestroy($im);
            return null; // pagina sem tabela (texto da notificacao)
        }
        $top = $hl[0][0];
        $bot = $hl[count($hl) - 1][1];

        // linhas verticais: escuras em quase toda a altura (0.9 evita confundir coluna de digitos "1")
        $mask = [];
        for ($x = 0; $x < $W; $x++) {
            $c = 0; $n = 0;
            for ($y = $top; $y <= $bot; $y += $passo) {
                $n++;
                if (((imagecolorat($im, $x, $y) >> 16) & 255) < 140) $c++;
            }
            $mask[$x] = ($c / $n) > 0.9;
        }
        $vl = $this->runs($mask);

        $bandas = [];
        for ($i = 0; $i < count($hl) - 1; $i++) {
            $y0 = $hl[$i][1] + 1;
            $y1 = $hl[$i + 1][0] - 1;
            if ($y1 - $y0 > 8) $bandas[] = [$y0, $y1];
        }
        array_shift($bandas); // cabecalho

        $cols = [];
        for ($i = 0; $i < count($vl) - 1; $i++) {
            $x0 = $vl[$i][1] + 1;
            $x1 = $vl[$i + 1][0] - 1;
            if ($x1 - $x0 > 20) $cols[] = [$x0, $x1];
        }

        if (count($cols) !== 4 || empty($bandas)) {
            if (count($bandas) > 5) {
                $this->avisos[] = "Página $pagina: tabela não reconhecida (" . count($cols) . ' colunas).';
            }
            imagedestroy($im);
            return null;
        }

        // uma imagem por coluna com as celulas empilhadas
        $jobs = [];
        foreach ($cols as $k => $c) {
            $jobs["p{$pagina}c{$k}"] = $this->montarColuna($im, $c, $bandas, "p{$pagina}c{$k}");
        }
        imagedestroy($im);

        return ['png' => $png, 'pagina' => $pagina, 'cols' => $cols, 'bandas' => $bandas, 'jobs' => $jobs];
    }

    private function abrir(string $png)
    {
        $im = @imagecreatefrompng($png);
        if ($im && !imageistruecolor($im)) {
            imagepalettetotruecolor($im);
        }
        return $im ?: null;
    }

    /**
     * Confere as colunas lidas de todas as paginas. As releituras celula a celula
     * sao feitas em lote (todas as paginas juntas) para aproveitar o paralelismo.
     */
    private function finalizarTodas(array $metas, array $res): array
    {
        // a) colunas desalinhadas: le celula por celula
        $porPagina = [];
        foreach ($metas as $mi => $meta) {
            foreach ($meta['cols'] as $k => $c) {
                if (count($res["p{$meta['pagina']}c{$k}"] ?? []) !== count($meta['bandas'])) {
                    foreach ($meta['bandas'] as $b => $banda) {
                        $porPagina[$mi][] = ["p{$meta['pagina']}c{$k}b{$b}", $c, $banda, 2, false];
                    }
                }
            }
        }
        $cr = $this->celulasEmLote($metas, $porPagina);

        $valores = [];
        $linhas = [];
        foreach ($metas as $mi => $meta) {
            $pg = $meta['pagina'];
            foreach ($meta['cols'] as $k => $c) {
                $lido = $res["p{$pg}c{$k}"] ?? [];
                if (count($lido) !== count($meta['bandas'])) {
                    $lido = [];
                    foreach ($meta['bandas'] as $b => $banda) {
                        $lido[] = $cr["p{$pg}c{$k}b{$b}"][0] ?? '?';
                    }
                }
                $valores[$mi][$k] = $lido;
            }
            foreach ($meta['bandas'] as $b => $banda) {
                $v = [$valores[$mi][0][$b], $valores[$mi][1][$b], $valores[$mi][2][$b], $valores[$mi][3][$b]];
                $linhas[$mi][$b] = ['pagina' => $pg, 'linha' => $b + 1, 'v' => $v, 'ok' => $this->linhaOk($v)];
            }
        }

        // b) linhas que nao fecham: rele as 4 celulas (2x) e depois ampliada 3x em preto e branco
        foreach ([['r', 2, false], ['x', 3, true]] as [$pref, $escala, $pb]) {
            $porPagina = [];
            foreach ($metas as $mi => $meta) {
                foreach ($linhas[$mi] as $b => $l) {
                    if ($l['ok']) continue;
                    foreach ($meta['cols'] as $k => $c) {
                        $porPagina[$mi][] = ["{$pref}{$meta['pagina']}b{$b}c{$k}", $c, $meta['bandas'][$b], $escala, $pb];
                    }
                }
            }
            if (!$porPagina) break;
            $cr = $this->celulasEmLote($metas, $porPagina);
            foreach ($porPagina as $mi => $itens) {
                $pg = $metas[$mi]['pagina'];
                foreach ($linhas[$mi] as $b => $l) {
                    if ($l['ok']) continue;
                    $v = [];
                    foreach ($metas[$mi]['cols'] as $k => $c) {
                        $v[] = $cr["{$pref}{$pg}b{$b}c{$k}"][0] ?? '?';
                    }
                    if ($this->linhaOk($v)) {
                        $linhas[$mi][$b]['v'] = $v;
                        $linhas[$mi][$b]['ok'] = true;
                    }
                }
            }
        }

        $todas = [];
        foreach ($metas as $mi => $meta) {
            foreach ($linhas[$mi] as $l) {
                $todas[] = $l;
            }
        }
        return $todas;
    }

    /** $porPagina[indiceMeta] = [[chave, coluna, banda, escala, pretoBranco], ...] */
    private function celulasEmLote(array $metas, array $porPagina): array
    {
        if (!$porPagina) return [];
        $jobs = [];
        foreach ($porPagina as $mi => $itens) {
            $im = $this->abrir($metas[$mi]['png']);
            if (!$im) continue;
            foreach ($itens as [$chave, $c, $banda, $escala, $pb]) {
                $jobs[$chave] = $this->montarCelula($im, $c, $banda, $chave, $escala, $pb);
            }
            imagedestroy($im);
        }
        return $this->tesseractLista($jobs, 7);
    }

    /**
     * Muitas imagens pequenas: agrupa em listas (um processo do tesseract le varias imagens;
     * a saida de cada imagem vem separada por \f).
     */
    private function tesseractLista(array $imagens, int $psm): array
    {
        if (!$imagens) return [];
        $chaves = array_keys($imagens);
        $tam = max(10, (int) ceil(count($imagens) / $this->paralelo));
        $grupos = array_chunk($chaves, min(60, $tam));
        $listas = [];
        foreach ($grupos as $g => $grupo) {
            $arq = $this->tmpDir . DIRECTORY_SEPARATOR . "lista{$psm}_" . uniqid() . "_{$g}.txt";
            file_put_contents($arq, implode("\n", array_map(function ($k) use ($imagens) { return $imagens[$k]; }, $grupo)) . "\n");
            $listas[$g] = $arq;
        }
        $saidas = $this->tesseractVarios($listas, $psm, true);

        $resultado = [];
        foreach ($grupos as $g => $grupo) {
            $paginas = explode("\f", $saidas[$g] ?? '');
            foreach ($grupo as $i => $chave) {
                $linhas = [];
                foreach (preg_split('/\r\n|\r|\n/', $paginas[$i] ?? '') as $l) {
                    $l = trim($l);
                    if ($l !== '') $linhas[] = $l;
                }
                $resultado[$chave] = $linhas;
            }
        }
        return $resultado;
    }

    private function linhaOk(array $v): bool
    {
        foreach ($v as $x) {
            if (!ctype_digit((string) $x)) return false;
        }
        return (int) $v[1] > 0 && (int) $v[2] - (int) $v[1] + 1 === (int) $v[3];
    }

    /**
     * Linha que nao fechou: se QUANT foi lido, tenta INICIAL = FINAL - QUANT + 1 (ou o contrario)
     * e aceita so se o valor ficar entre a faixa anterior e a seguinte da mesma serie.
     */
    private function repararPelaOrdem(array &$linhas): void
    {
        $n = count($linhas);
        for ($i = 0; $i < $n; $i++) {
            $l = $linhas[$i];
            if ($l['ok']) continue;
            [$s, $a, $b, $q] = $l['v'];
            if (!ctype_digit((string) $s) || !ctype_digit((string) $q) || (int) $q < 1) continue;
            $ant = null;
            for ($j = $i - 1; $j >= 0; $j--) {
                if ($linhas[$j]['ok']) { $ant = $linhas[$j]; break; }
            }
            $prox = null;
            for ($j = $i + 1; $j < $n; $j++) {
                if ($linhas[$j]['ok']) { $prox = $linhas[$j]; break; }
            }
            if (!$ant || !$prox || (int) $ant['v'][0] !== (int) $s || (int) $prox['v'][0] !== (int) $s) continue;
            $min = (int) $ant['v'][2];
            $max = (int) $prox['v'][1];
            $cands = [];
            if (ctype_digit((string) $a)) $cands[] = [(int) $a, (int) $a + (int) $q - 1];
            if (ctype_digit((string) $b)) $cands[] = [(int) $b - (int) $q + 1, (int) $b];
            $validos = [];
            foreach ($cands as $c) {
                if ($c[0] > $min && $c[1] < $max) $validos[$c[0] . '-' . $c[1]] = $c;
            }
            if (count($validos) === 1) {
                $c = array_values($validos)[0];
                $linhas[$i]['v'] = [(string) (int) $s, (string) $c[0], (string) $c[1], (string) (int) $q];
                $linhas[$i]['ok'] = true;
                $this->avisos[] = "Página {$l['pagina']}, linha {$l['linha']}: leitura ajustada para {$c[0]} a {$c[1]} (lido: " . implode(' | ', $l['v']) . '). Confira no PDF.';
            }
        }
    }

    private function conferirOrdem(array &$linhas): void
    {
        $ultimo = [];
        foreach ($linhas as &$l) {
            if (!$l['ok']) {
                $this->avisos[] = "Página {$l['pagina']}, linha {$l['linha']}: não foi possível ler (" . implode(' | ', $l['v']) . '). Confira no PDF e inclua essa faixa à mão.';
                continue;
            }
            $s = (int) $l['v'][0];
            if (isset($ultimo[$s]) && (int) $l['v'][1] <= $ultimo[$s]) {
                $l['ok'] = false;
                $this->avisos[] = "Página {$l['pagina']}, linha {$l['linha']}: leitura fora de ordem (" . implode(' | ', $l['v']) . '). Confira no PDF e inclua essa faixa à mão.';
                continue;
            }
            $ultimo[$s] = (int) $l['v'][2];
        }
        unset($l);
    }

    private function montarColuna($im, array $c, array $bandas, string $nome): string
    {
        [$x0, $x1] = $c;
        $w = ($x1 - 3) - ($x0 + 3);
        $hc = 0;
        foreach ($bandas as $b) {
            $hc = max($hc, ($b[1] - 1) - ($b[0] + 2));
        }
        $hc += 30;
        $out = imagecreatetruecolor($w + 40, $hc * count($bandas) + 40);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        foreach ($bandas as $i => $b) {
            imagecopy($out, $im, 20, 20 + $i * $hc, $x0 + 3, $b[0] + 2, $w, ($b[1] - 1) - ($b[0] + 2));
        }
        $arq = $this->tmpDir . DIRECTORY_SEPARATOR . $nome . '.png';
        imagepng($out, $arq);
        imagedestroy($out);
        return $arq;
    }

    private function montarCelula($im, array $c, array $b, string $nome, int $escala = 2, bool $pretoBranco = false): string
    {
        [$x0, $x1] = $c;
        $w = ($x1 - 3) - ($x0 + 3);
        $h = ($b[1] - 1) - ($b[0] + 2);
        $out = imagecreatetruecolor($w * $escala + 40, $h * $escala + 40);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $im, 20, 20, $x0 + 3, $b[0] + 2, $w * $escala, $h * $escala, $w, $h);
        if ($pretoBranco) {
            imagefilter($out, IMG_FILTER_GRAYSCALE);
            imagefilter($out, IMG_FILTER_CONTRAST, -60);
        }
        $arq = $this->tmpDir . DIRECTORY_SEPARATOR . $nome . '.png';
        imagepng($out, $arq);
        imagedestroy($out);
        return $arq;
    }

    /**
     * Roda o tesseract em varias imagens ao mesmo tempo. Retorna [chave => [linhas lidas]].
     */
    private function tesseractVarios(array $imagens, int $psm, bool $bruto = false): array
    {
        $fila = $imagens;
        $rodando = [];
        $resultado = [];

        while ($fila || $rodando) {
            while ($fila && count($rodando) < $this->paralelo) {
                $chave = array_key_first($fila);
                $img = $fila[$chave];
                unset($fila[$chave]);
                $base = substr($img, 0, -4) . "_o{$psm}";
                $cmd = $this->q($this->tesseract) . ' ' . $this->q($img) . ' ' . $this->q($base)
                    . ' --psm ' . $psm . ' -c tessedit_char_whitelist=0123456789';
                $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['file', $this->nulo(), 'w'], 2 => ['file', $this->nulo(), 'w']], $pipes);
                if (is_resource($proc)) {
                    fclose($pipes[0]);
                    $rodando[$chave] = [$proc, $base . '.txt'];
                } else {
                    $resultado[$chave] = [];
                }
            }
            foreach ($rodando as $chave => [$proc, $txt]) {
                $st = proc_get_status($proc);
                if (!$st['running']) {
                    proc_close($proc);
                    $conteudo = is_file($txt) ? (string) file_get_contents($txt) : '';
                    if ($bruto) {
                        $resultado[$chave] = $conteudo;
                        unset($rodando[$chave]);
                        continue;
                    }
                    $linhas = [];
                    foreach (preg_split('/\r\n|\r|\n/', $conteudo) as $l) {
                        $l = trim($l);
                        if ($l !== '') $linhas[] = $l;
                    }
                    $resultado[$chave] = $linhas;
                    unset($rodando[$chave]);
                }
            }
            if ($rodando) usleep(30000);
        }

        return $resultado;
    }

    private function runs(array $mask): array
    {
        $out = [];
        $s = null;
        $p = null;
        foreach ($mask as $i => $m) {
            if ($m) {
                if ($s === null) $s = $i;
                $p = $i;
            } elseif ($s !== null) {
                $out[] = [$s, $p];
                $s = null;
            }
        }
        if ($s !== null) $out[] = [$s, $p];
        return $out;
    }

    private function acharBinario(string $env, array $candidatos, string $arg): ?string
    {
        $doEnv = getenv($env) ?: ($_ENV[$env] ?? ($_SERVER[$env] ?? ''));
        if (function_exists('env') && !$doEnv) {
            $doEnv = (string) env($env, '');
        }
        if ($doEnv) {
            array_unshift($candidatos, $doEnv);
        }
        foreach ($candidatos as $bin) {
            if (strpos($bin, DIRECTORY_SEPARATOR) !== false || strpos($bin, '/') !== false) {
                if (!is_file($bin)) continue;
            }
            $o = [];
            $code = 1;
            @exec($this->q($bin) . ' ' . $arg . ' 2>&1', $o, $code);
            if ($code === 0 || stripos(implode(' ', $o), 'version') !== false) {
                return $bin;
            }
        }
        return null;
    }

    private function q(string $s): string
    {
        return '"' . str_replace('"', '\\"', $s) . '"';
    }

    private function nulo(): string
    {
        return DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
    }

    private function limpar(): void
    {
        if (!$this->tmpDir || !is_dir($this->tmpDir)) return;
        foreach (glob($this->tmpDir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->tmpDir);
    }
}
