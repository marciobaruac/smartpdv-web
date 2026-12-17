<?php

namespace App\Services;

use App\Models\NfceInutilizacao;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use NFePHP\Common\UFList;

/**
 * Descobre a situacao de uma NFC-e so pela serie e numero (sem a chave).
 *
 * A SEFAZ so consulta por chave. Quando a chave consultada tem o mesmo emitente, serie e numero
 * de uma nota existente, mas outro codigo numerico, ela responde 562 com a chave correta entre
 * colchetes no motivo. Com a chave correta, a segunda consulta traz a situacao e o protocolo.
 * So faz consultas: nao emite, nao cancela e nao inutiliza nada.
 */
class NfceConsultaNumero
{
    private $consultarChave;
    private $uf;

    /** @param callable $consultarChave recebe a chave e devolve o retConsSitNFe em array */
    public function __construct(callable $consultarChave, string $siglaUF = 'MT')
    {
        $this->consultarChave = $consultarChave;
        $this->uf = (string) UFList::getCodeByUF(strtoupper($siglaUF));
    }

    public function consultar(int $serie, int $numero, string $cnpj, ?string $ie = null): array
    {
        $base = [
            'serie' => $serie, 'numero' => $numero, 'situacao' => 'indefinida', 'chave' => null,
            'protocolo' => null, 'data' => null, 'venda' => null, 'message' => '',
        ];

        // 1) ja esta inutilizado no sistema?
        $inut = NfceInutilizacao::doEmissorAtual($ie)->where('serie', $serie)
            ->where('numero_inicio', '<=', $numero)->where('numero_final', '>=', $numero)
            ->orderByRaw("(protocolo is null or protocolo = '')")->first();
        if ($inut) {
            return array_merge($base, [
                'situacao' => 'inutilizada', 'protocolo' => $inut->protocolo,
                'message' => 'Número inutilizado' . ($inut->protocolo ? ', protocolo ' . $inut->protocolo : '') . '.',
            ]);
        }

        // 2) mes de emissao (faz parte da chave): a venda sem chave e as notas vizinhas da mesma serie
        $vizinhas = $this->vizinhas($serie, $numero, $cnpj);
        $venda = $this->vendaSemChave($numero, $vizinhas);
        $meses = [];
        if ($venda) {
            $meses[] = date('ym', strtotime((string) $venda->created_at));
            $base['venda'] = $this->resumoVenda($venda);
        }
        foreach ($vizinhas as $v) {
            $meses[] = substr($v->chave, 2, 4);
        }
        $meses = array_slice(array_values(array_unique($meses)), 0, 3);
        if (!$meses) {
            return array_merge($base, ['message' => 'Não há nota vizinha desta série no sistema para saber o mês de emissão. Consulte no portal da SEFAZ.']);
        }

        // 3) pergunta a SEFAZ
        $ultimo = '';
        $todasNaoConsta = true;
        foreach ($meses as $aamm) {
            $chave = self::montarChave($this->uf, $aamm, $cnpj, $serie, $numero);
            $r = ($this->consultarChave)($chave);
            $cStat = (string) ($r['cStat'] ?? '');
            $motivo = (string) ($r['xMotivo'] ?? ($r['message'] ?? 'Sem resposta da SEFAZ'));
            $ultimo = trim('[' . $cStat . '] ' . $motivo);

            $real = self::chaveDoMotivo($motivo, $cnpj, $serie, $numero);
            if ($real !== null) {
                return $this->situacaoDaChave($base, $real);
            }
            if ($cStat !== '217') {
                $todasNaoConsta = false;
                if ($cStat === '' || $cStat === '656') {
                    break; // sem resposta ou consumo indevido: nao insiste
                }
            }
        }

        return array_merge($base, $todasNaoConsta ? [
            'situacao' => 'nao_encontrada',
            'message' => 'A SEFAZ não achou NFC-e com esta série e número (mês ' . implode(', ', $meses) . ').',
        ] : [
            'message' => 'A SEFAZ não informou a nota. Resposta: ' . $ultimo,
        ]);
    }

    /**
     * Grava a chave na venda que ficou sem ela e marca como APROVADO (a venda pode ter ficado como
     * REJEITADO quando a resposta da SEFAZ se perdeu). So quando a nota esta autorizada, ha uma unica
     * venda candidata e o horario da venda bate com o da autorizacao.
     */
    public function gravarChave(array $res): array
    {
        if (!empty($res['gravada'])) {
            return $res;
        }
        $nao = function (string $msg) use ($res) {
            return array_merge($res, ['gravada' => false, 'aviso' => $msg]);
        };
        if ($res['situacao'] !== 'autorizada' || empty($res['chave']) || empty($res['venda'])) {
            return $nao('Só dá para gravar a chave de nota autorizada que tenha a venda no sistema.');
        }
        $dif = abs(strtotime(substr((string) $res['data'], 0, 19)) - strtotime((string) $res['venda']['created_at']));
        if ($dif > 7200) {
            return $nao('O horário da venda #' . $res['venda']['id'] . ' não bate com o da autorização na SEFAZ. Confira a nota antes.');
        }
        if (strtoupper((string) $res['venda']['estado']) === 'CANCELADO') {
            return $nao('A venda #' . $res['venda']['id'] . ' está CANCELADA no sistema, mas a nota está autorizada na SEFAZ. Confira antes.');
        }
        if (DB::table('venda_caixas')->where('chave', $res['chave'])->exists()) {
            return $nao('Esta chave já está em outra venda.');
        }
        $n = DB::table('venda_caixas')->where('id', $res['venda']['id'])
            ->where(function ($q) { $q->whereNull('chave')->orWhere('chave', ''); })
            ->update(['chave' => $res['chave'], 'estado' => 'APROVADO']);
        if ($n !== 1) {
            return $nao('A venda já tinha chave; nada foi alterado.');
        }
        Log::info('[NFC-e] chave recuperada pela consulta por numero', [
            'venda_id' => $res['venda']['id'], 'chave' => $res['chave'], 'estado_anterior' => $res['venda']['estado'],
        ]);
        $res['estado_anterior'] = $res['venda']['estado'];
        $res['venda']['estado'] = 'APROVADO';
        return array_merge($res, ['gravada' => true, 'message' => 'Chave gravada na venda #' . $res['venda']['id'] . '.']);
    }

    private function situacaoDaChave(array $base, string $chave): array
    {
        // a chave pode ja estar gravada na venda
        if (!$base['venda']) {
            $v = DB::table('venda_caixas')->where('chave', $chave)->first(['id', 'estado', 'valor_total', 'created_at']);
            if ($v) {
                $base['venda'] = $this->resumoVenda($v);
                $base['gravada'] = true;
            }
        }
        return self::interpretar($base, $chave, ($this->consultarChave)($chave));
    }

    /**
     * Consulta ja salva (retConsSitNFe), para mostrar sem perguntar de novo a SEFAZ.
     * $vendas = vendas com chave deste numero, como vem na previa.
     */
    public static function daConsultaSalva(string $xml, int $serie, int $numero, array $vendas = []): ?array
    {
        $r = $xml !== '' ? @simplexml_load_string($xml) : false;
        $r = $r ? json_decode(json_encode($r), true) : null;
        $chave = (string) ($r['protNFe']['infProt']['chNFe'] ?? '');
        if (strlen($chave) !== 44) {
            return null;
        }
        $c = self::decompor($chave);
        if ($c['serie'] !== $serie || $c['numero'] !== $numero) {
            return null;
        }
        $base = ['serie' => $serie, 'numero' => $numero, 'chave' => null, 'venda' => null, 'salva' => true];
        foreach ($vendas as $v) {
            if ($v['chave'] === $chave && $v['tabela'] === 'venda_caixas') {
                $base['venda'] = ['id' => $v['id'], 'estado' => $v['estado'], 'valor' => $v['valor'], 'data' => $v['data']];
                $base['gravada'] = true;
            }
        }
        $res = self::interpretar($base, $chave, $r);
        return $res['chave'] ? $res : null;
    }

    private static function interpretar(array $base, string $chave, array $r): array
    {
        $cStat = (string) ($r['cStat'] ?? '');
        $inf = $r['protNFe']['infProt'] ?? [];
        $situacoes = [
            '100' => 'autorizada', '150' => 'autorizada',
            '101' => 'cancelada', '151' => 'cancelada', '155' => 'cancelada',
            '110' => 'denegada', '301' => 'denegada', '302' => 'denegada',
        ];
        $situacao = $situacoes[$cStat] ?? 'indefinida';
        // a resposta tem que ser da mesma chave (logo, mesma serie e numero)
        $chaveResposta = (string) ($inf['chNFe'] ?? ($r['chNFe'] ?? ''));
        if ($situacao !== 'indefinida' && $chaveResposta !== $chave) {
            return array_merge($base, ['message' => 'A SEFAZ respondeu sobre outra nota (chave ' . $chaveResposta . '). Resultado descartado.']);
        }
        $textos = [
            'autorizada' => 'NFC-e AUTORIZADA: o número foi usado e a nota vale.',
            'cancelada'  => 'NFC-e CANCELADA: o número foi usado e a nota foi cancelada.',
            'denegada'   => 'NFC-e DENEGADA: o número foi usado.',
        ];
        return array_merge($base, [
            'situacao'  => $situacao,
            'chave'     => $chave,
            'conferido' => self::decompor($chave),
            'protocolo' => $inf['nProt'] ?? null,
            'data'      => $inf['dhRecbto'] ?? null,
            'message'   => $textos[$situacao] ?? ('Existe NFC-e com este número, mas a situação não veio. Resposta: ['
                . $cStat . '] ' . ($r['xMotivo'] ?? ($r['message'] ?? ''))),
        ]);
    }

    /** Nota com chave logo antes e logo depois, na mesma serie e CNPJ. */
    private function vizinhas(int $serie, int $numero, string $cnpj): array
    {
        $num = 'CAST(SUBSTRING(chave, 26, 9) AS UNSIGNED)';
        $out = [];
        foreach ([['<', 'desc'], ['>', 'asc']] as [$op, $ordem]) {
            $v = DB::table('venda_caixas')
                ->whereRaw('LENGTH(chave) = 44')
                ->whereRaw('SUBSTRING(chave, 7, 19) = ?', [$cnpj . '65' . str_pad((string) $serie, 3, '0', STR_PAD_LEFT)])
                ->whereRaw("$num $op ?", [$numero])
                ->orderByRaw("$num $ordem")
                ->first(['id', 'chave', 'created_at']);
            if ($v) {
                $out[] = $v;
            }
        }
        return $out;
    }

    /**
     * Venda do PDV com este numero e sem chave. A venda nao guarda a serie, entao ela so vale
     * se for do mesmo periodo das notas vizinhas (ate 1 dia) e se for a unica.
     */
    private function vendaSemChave(int $numero, array $vizinhas)
    {
        if (!$vizinhas) {
            return null;
        }
        $datas = array_map(function ($v) { return strtotime((string) $v->created_at); }, $vizinhas);
        $achadas = DB::table('venda_caixas')->where('NFcNumero', $numero)
            ->where(function ($q) { $q->whereNull('chave')->orWhere('chave', ''); })
            ->whereBetween('created_at', [date('Y-m-d H:i:s', min($datas) - 86400), date('Y-m-d H:i:s', max($datas) + 86400)])
            ->limit(2)->get(['id', 'estado', 'valor_total', 'created_at']);
        return $achadas->count() === 1 ? $achadas->first() : null;
    }

    private function resumoVenda($v): array
    {
        return [
            'id' => $v->id, 'estado' => $v->estado, 'valor' => (float) $v->valor_total,
            'created_at' => (string) $v->created_at, 'data' => date('d/m/Y H:i', strtotime((string) $v->created_at)),
        ];
    }

    /** So o retConsSitNFe da resposta da SEFAZ, sem o envelope SOAP e sem alterar o conteudo. */
    public static function retornoConsulta(string $resposta): ?string
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        if ($resposta === '' || !@$dom->loadXML($resposta)) {
            return null;
        }
        $no = $dom->getElementsByTagName('retConsSitNFe')->item(0);
        return $no ? '<?xml version="1.0" encoding="UTF-8"?>' . $dom->saveXML($no) : null;
    }

    /** Chave correta que veio no motivo, so se for mesmo deste emitente, serie e numero. */
    public static function chaveDoMotivo(string $motivo, string $cnpj, int $serie, int $numero): ?string
    {
        $miolo = $cnpj . '65' . str_pad((string) $serie, 3, '0', STR_PAD_LEFT) . str_pad((string) $numero, 9, '0', STR_PAD_LEFT);
        preg_match_all('/\d{44}/', $motivo, $m);
        foreach ($m[0] as $chave) {
            if (substr($chave, 6, 28) === $miolo && self::digito(substr($chave, 0, 43)) === (int) $chave[43]) {
                return $chave;
            }
        }
        return null;
    }

    /** Dados que estao dentro da chave de 44 digitos. */
    public static function decompor(string $chave): array
    {
        return [
            'cnpj' => substr($chave, 6, 14), 'modelo' => substr($chave, 20, 2),
            'serie' => (int) substr($chave, 22, 3), 'numero' => (int) substr($chave, 25, 9),
            'mes' => substr($chave, 4, 2) . '/20' . substr($chave, 2, 2),
        ];
    }

    /** Comeco do nome dos arquivos baixados: serie2_num148 ou serie3_num17436-27435. */
    public static function nomeSerieNumero(int $serie, int $inicio, ?int $fim = null): string
    {
        return 'serie' . $serie . '_num' . $inicio . ($fim !== null && $fim !== $inicio ? '-' . $fim : '');
    }

    /** Nome do arquivo da nota com a serie e o numero lidos da propria chave. */
    public static function nomeArquivo(string $chave, string $tipo = 'NFCe'): string
    {
        if (!preg_match('/^\d{44}$/', $chave)) {
            return $chave . '.xml';
        }
        $c = self::decompor($chave);
        return self::nomeSerieNumero((int) $c['serie'], (int) $c['numero']) . '_' . $tipo . '_' . $chave . '.xml';
    }

    /** O XML completo e mesmo desta nota? Confere chave, serie, numero e CNPJ dentro do XML. */
    public static function xmlConfere(string $xml, string $chave): bool
    {
        $dom = new \DOMDocument();
        if ($xml === '' || !@$dom->loadXML($xml)) {
            return false;
        }
        $inf = $dom->getElementsByTagName('infNFe')->item(0);
        if (!$inf || $inf->getAttribute('Id') !== 'NFe' . $chave || !$dom->getElementsByTagName('SignatureValue')->item(0)) {
            return false;
        }
        $valor = function ($pai, $tag) use ($inf) {
            $no = $inf->getElementsByTagName($pai)->item(0);
            $f = $no ? $no->getElementsByTagName($tag)->item(0) : null;
            return $f ? trim($f->nodeValue) : '';
        };
        $c = self::decompor($chave);
        return (int) $valor('ide', 'serie') === $c['serie'] && (int) $valor('ide', 'nNF') === $c['numero']
            && $valor('ide', 'mod') === $c['modelo'] && $valor('emit', 'CNPJ') === $c['cnpj'];
    }

    public static function montarChave(string $uf, string $aamm, string $cnpj, int $serie, int $numero): string
    {
        $k = $uf . $aamm . $cnpj . '65' . str_pad((string) $serie, 3, '0', STR_PAD_LEFT)
            . str_pad((string) $numero, 9, '0', STR_PAD_LEFT) . '1' . '12345670';
        return $k . self::digito($k);
    }

    public static function digito(string $k43): int
    {
        $peso = 2;
        $soma = 0;
        for ($i = 42; $i >= 0; $i--) {
            $soma += (int) $k43[$i] * $peso;
            $peso = $peso === 9 ? 2 : $peso + 1;
        }
        $resto = $soma % 11;
        return $resto < 2 ? 0 : 11 - $resto;
    }
}
