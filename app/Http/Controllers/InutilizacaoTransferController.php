<?php

namespace App\Http\Controllers;

use App\Models\NfceInutilizacao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Leva as inutilizacoes de NFC-e (dados + XML) de um banco para outro por arquivo ZIP.
 * Nada aqui fala com a SEFAZ: so copia o que ja foi inutilizado.
 */
class InutilizacaoTransferController extends Controller
{
    const FORMATO = 'inutilizacoes-nfce';
    const ARQUIVO_DADOS = 'dados_inutilizacoes.json';
    const MAX_XML = 2097152;      // 2 MB por XML
    const MAX_DADOS = 104857600;  // 100 MB

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $usuario = session('user_logged');
            if (!$usuario) {
                return $request->expectsJson()
                    ? response()->json(['ok' => false, 'message' => 'Sessão expirada. Entre no sistema de novo.'], 401)
                    : redirect('/login');
            }
            if ($usuario['acesso_caixa'] == 0) {
                return $request->expectsJson()
                    ? response()->json(['ok' => false, 'message' => 'Usuário sem permissão de caixa.'], 403)
                    : redirect('/sempermissao');
            }
            return $next($request);
        });
    }

    /** ZIP geral: dados_inutilizacoes.json + xml/*.xml + resumo. CNPJ vazio = todos. */
    public function exportar(Request $request)
    {
        @set_time_limit(600);
        if ($erro = $this->faltaMigration()) {
            return response($erro, 400);
        }
        $cnpj = preg_replace('/\D/', '', (string) $request->cnpj);

        $q = DB::table('nfce_inutilizacoes')->orderBy('serie')->orderBy('numero_inicio')->orderBy('id');
        if ($cnpj !== '') {
            $q->where('cnpj', $cnpj);
        }

        $zipPath = tempnam(sys_get_temp_dir(), 'inut');
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::OVERWRITE) !== true) {
            return response('Não foi possível criar o arquivo ZIP.', 500);
        }

        $registros = [];
        $csv = ['serie;numero_inicial;numero_final;quantidade;situacao;protocolo;data;ie;cnpj;xml'];
        foreach ($q->get() as $r) {
            $arquivo = null;
            if (!empty($r->xml)) {
                // o id no nome evita sobrescrever quando ha dois registros da mesma faixa
                $arquivo = 'xml/serie' . $r->serie . '_' . $r->numero_inicio . '_' . $r->numero_final . '_' . $r->id
                    . ($r->status === NfceInutilizacao::STATUS_USADO_SEFAZ ? '-consulta-nfce.xml' : '-procInutNFe.xml');
                $zip->addFromString($arquivo, $r->xml);
            }
            $registros[] = [
                'serie'            => (int) $r->serie,
                'ie'               => $r->ie,
                'cnpj'             => $r->cnpj,
                'numero_inicio'    => (int) $r->numero_inicio,
                'numero_final'     => (int) $r->numero_final,
                'ano'              => (int) $r->ano,
                'justificativa'    => $r->justificativa,
                'protocolo'        => $r->protocolo,
                'status'           => $r->status,
                'xml_reconstruido' => (int) $r->xml_reconstruido,
                'created_at'       => $r->created_at,
                'updated_at'       => $r->updated_at,
                'xml_arquivo'      => $arquivo,
            ];
            $csv[] = implode(';', [
                $r->serie, $r->numero_inicio, $r->numero_final, $r->numero_final - $r->numero_inicio + 1,
                $r->status, $r->protocolo, $r->created_at, $r->ie, $r->cnpj, $arquivo ? 'sim' : 'nao',
            ]);
        }
        if (!$registros) {
            $zip->addFromString('vazio.txt', '');
            $zip->close();
            @unlink($zipPath);
            return response('Nenhuma inutilização gravada para exportar.', 404);
        }

        $zip->addFromString(self::ARQUIVO_DADOS, json_encode([
            'formato'   => self::FORMATO,
            'versao'    => 1,
            'gerado_em' => date('Y-m-d H:i:s'),
            'origem'    => $request->getHost(),
            'registros' => $registros,
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        $zip->addFromString('resumo.csv', "\xEF\xBB\xBF" . implode("\r\n", $csv));
        if (!$zip->close()) {
            @unlink($zipPath);
            return response('Não foi possível gravar o arquivo ZIP.', 500);
        }

        // servidor e quantidade no nome: com so a data, e facil importar o arquivo do proprio servidor
        $nome = 'inutilizacoes_dados_de_' . preg_replace('/[^a-z0-9.-]/i', '', $request->getHost()) . '_' . count($registros) . 'registros'
            . ($cnpj !== '' ? '_' . $cnpj : '') . '_' . date('Ymd_His') . '.zip';
        return response()->download($zipPath, $nome, ['Content-Type' => 'application/zip'])->deleteFileAfterSend(true);
    }

    /**
     * modo=previa: so confere e devolve os totais por CNPJ/IE.
     * modo=gravar: grava os CNPJs marcados (cnpjs[]). Repetir a importacao nao duplica.
     */
    public function importar(Request $request)
    {
        @set_time_limit(600);
        if ($erro = $this->faltaMigration()) {
            return response()->json(['ok' => false, 'message' => $erro], 400);
        }

        $zip = null;
        try {
            [$zip, $registros, $info] = $this->lerArquivo();
            $gravar = $request->modo === 'gravar';
            $cnpjs = array_map('strval', (array) $request->input('cnpjs', []));
            if ($gravar && !$cnpjs) {
                throw new \InvalidArgumentException('Marque pelo menos um CNPJ para importar.');
            }

            $cnpjConfig = NfceInutilizacao::emissorAtual()['cnpj'];
            $porFaixa = $this->existentesPorFaixa();
            $grupos = [];
            $executar = function () use ($registros, $zip, $gravar, $cnpjs, $cnpjConfig, &$porFaixa, &$grupos) {
                foreach ($registros as $r) {
                    $k = $r['cnpj'] . '|' . $r['ie'];
                    if ($gravar && !in_array($k, $cnpjs, true)) {
                        continue;
                    }
                    if (!isset($grupos[$k])) {
                        $grupos[$k] = [
                            'chave' => $k, 'cnpj' => $r['cnpj'], 'ie' => $r['ie'],
                            'igual_config' => $r['cnpj'] !== '' && $r['cnpj'] === $cnpjConfig,
                            'total' => 0, 'novos' => 0, 'completados' => 0, 'ja_existem' => 0,
                            'com_xml' => 0, 'numeros' => 0, 'usados' => 0, 'series' => [],
                        ];
                    }
                    $g = &$grupos[$k];
                    $g['total']++;
                    $g['series'][$r['serie']] = true;
                    if ($r['status'] === NfceInutilizacao::STATUS_USADO_SEFAZ) {
                        $g['usados']++;
                    } else {
                        $g['numeros'] += $r['numero_final'] - $r['numero_inicio'] + 1;
                    }
                    $temXml = $r['xml_arquivo'] !== null;
                    $g['com_xml'] += $temXml ? 1 : 0;

                    $fk = $this->chaveFaixa($r);
                    $igual = $this->acharIgual($porFaixa[$fk] ?? [], $r);
                    if ($igual === null) {
                        $g['novos']++;
                        $id = null;
                        if ($gravar) {
                            $dados = $r;
                            unset($dados['xml_arquivo']);
                            $dados['ie'] = $r['ie'] !== '' ? $r['ie'] : null;
                            $dados['cnpj'] = $r['cnpj'] !== '' ? $r['cnpj'] : null;
                            $dados['xml'] = $temXml ? $this->lerXml($zip, $r) : null;
                            $id = DB::table('nfce_inutilizacoes')->insertGetId($dados);
                        }
                        $porFaixa[$fk][] = (object) [
                            'id' => $id, 'cnpj' => $r['cnpj'], 'ie' => $r['ie'],
                            'protocolo' => $r['protocolo'], 'tem_xml' => $temXml,
                        ];
                        unset($g);
                        continue;
                    }

                    // ja existe: so preenche o que estiver vazio, nunca troca o que ja esta gravado
                    $faltando = [];
                    foreach (['ie', 'cnpj', 'protocolo'] as $campo) {
                        if ((string) $igual->$campo === '' && (string) $r[$campo] !== '') {
                            $faltando[$campo] = $r[$campo];
                            $igual->$campo = $r[$campo];
                        }
                    }
                    if (!$igual->tem_xml && $temXml) {
                        $faltando['xml'] = $gravar ? $this->lerXml($zip, $r) : '';
                        $faltando['xml_reconstruido'] = $r['xml_reconstruido'];
                        $igual->tem_xml = true;
                    }
                    if ($faltando) {
                        $g['completados']++;
                        if ($gravar && $igual->id) {
                            DB::table('nfce_inutilizacoes')->where('id', $igual->id)->update($faltando);
                        }
                    } else {
                        $g['ja_existem']++;
                    }
                    unset($g);
                }
            };
            $gravar ? DB::transaction($executar) : $executar();

            foreach ($grupos as &$g) {
                $g['series'] = array_keys($g['series']);
                sort($g['series']);
            }
            unset($g);
            $zip->close();

            if ($gravar) {
                Log::info('[Inutilizacao] dados importados de outro banco', ['grupos' => array_values($grupos)]);
            }
            return response()->json([
                'ok' => true, 'gravado' => $gravar, 'cnpj_config' => $cnpjConfig,
                'gerado_em' => $info['gerado_em'], 'origem' => $info['origem'],
                'mesmo_servidor' => $info['origem'] !== '' && $info['origem'] === $request->getHost(),
                'total_banco' => DB::table('nfce_inutilizacoes')->count(),
                'grupos' => array_values($grupos),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            Log::error('[Inutilizacao] falha ao importar dados', ['erro' => $e->getMessage()]);
            return response()->json(['ok' => false, 'message' => 'A importação parou no meio. Importe o mesmo arquivo de novo: o que já foi gravado não duplica. Detalhe no log do sistema.'], 500);
        }
    }

    private function faltaMigration(): ?string
    {
        $sch = DB::getSchemaBuilder();
        foreach (['ie', 'cnpj', 'xml', 'xml_reconstruido'] as $coluna) {
            if (!$sch->hasColumn('nfce_inutilizacoes', $coluna)) {
                return 'Falta atualizar o banco deste servidor. Rode "php artisan migrate" e tente de novo.';
            }
        }
        return null;
    }

    /** Abre o ZIP enviado e devolve [ZipArchive, registros validados, origem e data do arquivo]. */
    private function lerArquivo(): array
    {
        $f = $_FILES['arquivo'] ?? null;
        $erro = $f['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($erro === UPLOAD_ERR_INI_SIZE || $erro === UPLOAD_ERR_FORM_SIZE) {
            throw new \InvalidArgumentException('O arquivo passa do limite de upload deste servidor (' . ini_get('upload_max_filesize') . '). Aumente upload_max_filesize e post_max_size no PHP.');
        }
        if ($erro !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            throw new \InvalidArgumentException('Arquivo não enviado.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($f['tmp_name']) !== true) {
            throw new \InvalidArgumentException('O arquivo não é um ZIP válido.');
        }
        $info = $zip->statName(self::ARQUIVO_DADOS);
        if (!$info || $info['size'] > self::MAX_DADOS) {
            throw new \InvalidArgumentException('Este ZIP não é da opção "Exportar tudo" (falta ' . self::ARQUIVO_DADOS . ').');
        }
        $json = json_decode((string) $zip->getFromName(self::ARQUIVO_DADOS), true);
        if (!is_array($json) || ($json['formato'] ?? '') !== self::FORMATO || ($json['versao'] ?? 0) !== 1 || empty($json['registros']) || !is_array($json['registros'])) {
            throw new \InvalidArgumentException('Arquivo de dados inválido ou de outra versão.');
        }

        $registros = [];
        foreach ($json['registros'] as $i => $r) {
            $registros[] = $this->validar((array) $r, $i + 1, $zip);
        }
        $gerado = strtotime((string) ($json['gerado_em'] ?? ''));
        return [$zip, $registros, [
            'gerado_em' => $gerado ? date('d/m/Y H:i', $gerado) : '',
            'origem'    => mb_substr((string) ($json['origem'] ?? ''), 0, 100),
        ]];
    }

    private function validar(array $r, int $linha, \ZipArchive $zip): array
    {
        $serie = (int) ($r['serie'] ?? 0);
        $ini = (int) ($r['numero_inicio'] ?? 0);
        $fim = (int) ($r['numero_final'] ?? 0);
        $status = (string) ($r['status'] ?? '');
        $cnpj = preg_replace('/\D/', '', (string) ($r['cnpj'] ?? ''));
        $ie = preg_replace('/\D/', '', (string) ($r['ie'] ?? ''));
        $statusOk = ['inutilizado', NfceInutilizacao::STATUS_JA_SEFAZ, NfceInutilizacao::STATUS_USADO_SEFAZ];
        if ($serie < 0 || $serie > 999 || $ini < 1 || $fim < $ini || $fim > 999999999
            || !in_array($status, $statusOk, true) || ($cnpj !== '' && strlen($cnpj) !== 14) || strlen($ie) > 20) {
            throw new \InvalidArgumentException('Registro ' . $linha . ' do arquivo está inválido. Nada foi importado.');
        }

        $arquivo = !empty($r['xml_arquivo']) ? (string) $r['xml_arquivo'] : null;
        if ($arquivo !== null) {
            $info = $zip->statName($arquivo);
            if (!$info || $info['size'] > self::MAX_XML) {
                throw new \InvalidArgumentException('O XML do registro ' . $linha . ' não está no arquivo. Nada foi importado.');
            }
        }

        $data = function ($v) {
            return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $v) ? $v : null;
        };
        $criado = $data($r['created_at'] ?? null) ?: date('Y-m-d H:i:s');
        $protocolo = preg_replace('/\D/', '', (string) ($r['protocolo'] ?? ''));
        return [
            'serie'            => $serie,
            'ie'               => $ie,
            'cnpj'             => $cnpj,
            'numero_inicio'    => $ini,
            'numero_final'     => $fim,
            'ano'              => (int) ($r['ano'] ?? 0),
            'justificativa'    => mb_substr((string) ($r['justificativa'] ?? ''), 0, 255),
            'protocolo'        => $protocolo !== '' ? mb_substr($protocolo, 0, 255) : null,
            'status'           => $status,
            'xml_reconstruido' => !empty($r['xml_reconstruido']) ? 1 : 0,
            'created_at'       => $criado,
            'updated_at'       => $data($r['updated_at'] ?? null) ?: $criado,
            'xml_arquivo'      => $arquivo,
        ];
    }

    /** Le o XML do ZIP e confere se e mesmo uma inutilizacao. */
    private function lerXml(\ZipArchive $zip, array $r): string
    {
        $xml = $zip->getFromName($r['xml_arquivo']);
        // numero ja usado guarda a consulta da nota; os demais, a inutilizacao
        $tag = $r['status'] === NfceInutilizacao::STATUS_USADO_SEFAZ ? 'retConsSitNFe' : 'inutNFe';
        if ($xml === false || stripos($xml, $tag) === false) {
            throw new \InvalidArgumentException('XML inválido na série ' . $r['serie'] . ', número ' . $r['numero_inicio'] . '. Nada foi importado.');
        }
        return $xml;
    }

    /** Numero usado (241) e inutilizacao nunca contam como o mesmo registro. */
    private function chaveFaixa(array $r): string
    {
        return implode('-', [
            $r['serie'], $r['numero_inicio'], $r['numero_final'],
            $r['status'] === NfceInutilizacao::STATUS_USADO_SEFAZ ? 'usado' : 'inut',
        ]);
    }

    private function existentesPorFaixa(): array
    {
        $lista = [];
        $linhas = DB::table('nfce_inutilizacoes')->selectRaw(
            "id, serie, numero_inicio, numero_final, status, protocolo, ie, cnpj, (xml is not null and xml <> '') as tem_xml"
        )->get();
        foreach ($linhas as $l) {
            $l->cnpj = preg_replace('/\D/', '', (string) $l->cnpj);
            $l->tem_xml = (bool) $l->tem_xml;
            $lista[$this->chaveFaixa((array) $l)][] = $l;
        }
        return $lista;
    }

    /**
     * Mesma faixa e mesmo CNPJ. Registro antigo sem CNPJ so e o mesmo se o protocolo bater,
     * porque um banco pode ter mais de uma empresa.
     */
    private function acharIgual(array $candidatos, array $r)
    {
        foreach ($candidatos as $c) {
            if ((string) $c->cnpj !== '' && $r['cnpj'] !== '') {
                if ($c->cnpj === $r['cnpj']) {
                    return $c;
                }
                continue;
            }
            if ((string) $c->protocolo === (string) $r['protocolo']
                && ((string) $r['protocolo'] !== '' || (string) $c->ie === $r['ie'])) {
                return $c;
            }
        }
        return null;
    }
}
