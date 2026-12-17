<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class NfceInutilizacao extends Model
{
    protected $table = 'nfce_inutilizacoes';

    protected $fillable = [
        'serie',
        'ie',
        'cnpj',
        'numero_inicio',
        'numero_final',
        'ano',
        'justificativa',
        'protocolo',
        'status',
        'xml',
        'xml_reconstruido',
    ];

    protected $hidden = ['xml'];

    /**
     * Numeracao que a SEFAZ informou ja estar inutilizada (retorno 563/256): o pedido original
     * nao foi feito por aqui e nao deve ser reconstruido. O xml, quando existe, e a consulta:
     * o nosso pedido repetido e a resposta da SEFAZ com o protocolo.
     */
    const STATUS_JA_SEFAZ = 'ja_inutilizado_sefaz';

    /**
     * Numero que a SEFAZ recusou inutilizar por ja ter sido usado em NFC-e (retorno 241).
     * NAO e uma inutilizacao: fica gravado so para a previa mostrar a situacao certa.
     * Depois da consulta, xml guarda a resposta da SEFAZ (retConsSitNFe) e protocolo o da nota.
     */
    const STATUS_USADO_SEFAZ = 'usado_sefaz';

    /** Grava que a SEFAZ informou o numero como ja usado (nao mexe em inutilizacao existente). */
    public static function registrarUsado(int $serie, int $numero, array $emissor): void
    {
        $reg = self::firstOrNew(array_merge([
            'serie'         => $serie,
            'numero_inicio' => $numero,
            'numero_final'  => $numero,
            'status'        => self::STATUS_USADO_SEFAZ,
        ], $emissor));
        $reg->ano = (int) date('Y');
        $reg->justificativa = 'Numero ja usado em NFC-e na SEFAZ (retorno 241)';
        $reg->updated_at = now();
        $reg->save();
    }

    /** Guarda a resposta da consulta no numero ja marcado como usado (nao cria registro novo). */
    public static function salvarConsultaUsado(int $serie, int $numero, ?string $ie, ?string $protocolo, ?string $xml): void
    {
        $dados = array_filter(['protocolo' => $protocolo] + (self::temColunaXml() ? ['xml' => $xml] : []));
        if ($dados) {
            self::where('status', self::STATUS_USADO_SEFAZ)->filtroIe($ie)
                ->where('serie', $serie)->where('numero_inicio', $numero)
                ->update($dados);
        }
    }

    /** Numeros ja usados na SEFAZ: ["serie-numero" => ['data' => dd/mm/aaaa da ultima resposta, 'xml' => consulta salva]]. */
    public static function usadosSefaz(?string $ie = null): array
    {
        $usados = [];
        foreach (self::where('status', self::STATUS_USADO_SEFAZ)->filtroIe($ie)->get() as $r) {
            $usados[$r->serie . '-' . $r->numero_inicio] = [
                'data' => $r->updated_at ? $r->updated_at->format('d/m/Y') : '',
                'xml'  => (string) $r->xml,
            ];
        }
        return $usados;
    }

    /**
     * A rejeicao significa que a faixa inteira ja esta inutilizada na SEFAZ?
     * 563 = ja existe pedido igual (mesma faixa). 256 = algum numero da faixa ja inutilizado,
     * entao so vale quando a faixa e de um numero so.
     */
    public static function rejeicaoJaInutilizada(string $cStat, int $inicio, int $fim): bool
    {
        return $cStat === '563' || ($cStat === '256' && $inicio === $fim);
    }

    /** Protocolo (15 digitos) que a SEFAZ manda entre colchetes no motivo: "[+151240520609270]Rejeicao...". */
    public static function protocoloDoMotivo(string $xMotivo): ?string
    {
        return preg_match('/\[\+?(\d{15})\]/', $xMotivo, $m) ? $m[1] : null;
    }

    /** Grava a faixa que a SEFAZ informou ja estar inutilizada (sem duplicar). */
    public static function registrarJaInutilizada(int $serie, int $inicio, int $fim, string $cStat, ?string $protocolo, array $emissor, ?string $xmlConsulta = null): self
    {
        $inut = self::where('status', '<>', self::STATUS_USADO_SEFAZ)->firstOrNew(array_merge([
            'serie'         => $serie,
            'numero_inicio' => $inicio,
            'numero_final'  => $fim,
        ], $emissor));
        if (!$inut->exists) {
            // ano do pedido original: posicoes 4-5 do protocolo (tipo + UF + ano + sequencial)
            $inut->ano = $protocolo ? 2000 + (int) substr($protocolo, 3, 2) : (int) date('Y');
            $inut->justificativa = 'Ja inutilizada na SEFAZ (retorno ' . $cStat . ')';
            $inut->status = self::STATUS_JA_SEFAZ;
        }
        if (empty($inut->protocolo)) {
            $inut->protocolo = $protocolo;
        }
        // nunca troca o XML de uma inutilizacao feita por este sistema
        if ($inut->status === self::STATUS_JA_SEFAZ) {
            $inut->fill(self::dadosXml($xmlConsulta));
        }
        $inut->save();
        return $inut;
    }

    private static $temColunaXml = null;

    /** Campo xml para gravar junto (vazio se a migration 2026_12_12 ainda nao rodou). */
    public static function dadosXml(?string $xml): array
    {
        if (self::$temColunaXml === null) {
            try {
                self::$temColunaXml = Schema::hasColumn('nfce_inutilizacoes', 'xml');
            } catch (\Exception $e) {
                self::$temColunaXml = false;
            }
        }
        if (!self::$temColunaXml || empty($xml)) {
            return [];
        }
        return ['xml' => $xml, 'xml_reconstruido' => false];
    }

    public static function temColunaXml(): bool
    {
        self::dadosXml(null);
        return (bool) self::$temColunaXml;
    }

    private static $temColunaIe = null;

    /** As colunas ie/cnpj ja existem? (migration 2026_12_11 rodada) */
    public static function temColunaIe(): bool
    {
        if (self::$temColunaIe === null) {
            try {
                self::$temColunaIe = Schema::hasColumn('nfce_inutilizacoes', 'ie');
            } catch (\Exception $e) {
                self::$temColunaIe = false;
            }
        }
        return self::$temColunaIe;
    }

    /** IE e CNPJ (so digitos) do emissor cadastrado na Config Nota. */
    public static function emissorAtual(): array
    {
        $config = ConfigNota::first();
        return [
            'ie'           => $config ? preg_replace('/\D/', '', (string) $config->ie) : '',
            'cnpj'         => $config ? preg_replace('/\D/', '', (string) $config->cnpj) : '',
            'razao_social' => $config ? (string) $config->razao_social : '',
        ];
    }

    /**
     * Campos ie/cnpj para gravar junto (vazio se a migration ainda nao rodou).
     * Sem parametros usa a Config Nota; a tela de inutilizacao pode informar outro emissor.
     */
    public static function dadosEmissor(?string $ie = null, ?string $cnpj = null): array
    {
        if (!self::temColunaIe()) {
            return [];
        }
        $e = self::emissorAtual();
        $ie = $ie !== null ? preg_replace('/\D/', '', $ie) : $e['ie'];
        $cnpj = $cnpj !== null ? preg_replace('/\D/', '', $cnpj) : $e['cnpj'];
        return [
            'ie'   => $ie !== '' ? $ie : null,
            'cnpj' => $cnpj !== '' ? $cnpj : null,
        ];
    }

    /**
     * Filtra pelas inutilizacoes do emissor atual. Registros antigos sem IE
     * entram tambem, ate serem preenchidos pela rotina.
     */
    public function scopeDoEmissorAtual($query, ?string $ie = null)
    {
        // numero usado em NFC-e nao e inutilizacao
        return $query->where('status', '<>', self::STATUS_USADO_SEFAZ)->filtroIe($ie);
    }

    /** A faixa inteira ja esta gravada como inutilizada NESTA serie? */
    public static function faixaGravada(int $serie, int $inicio, int $fim, ?string $ie = null): bool
    {
        $n = $inicio;
        $regs = self::doEmissorAtual($ie)->where('serie', $serie)->where('numero_inicio', '<=', $fim)
            ->where('numero_final', '>=', $inicio)->orderBy('numero_inicio')->get(['numero_inicio', 'numero_final']);
        foreach ($regs as $r) {
            if ((int) $r->numero_inicio > $n) {
                return false;
            }
            $n = max($n, (int) $r->numero_final + 1);
        }
        return $n > $fim;
    }

    /**
     * Primeiro numero a partir de $numero que nao esta inutilizado na serie. So considera o que foi
     * gravado com a IE do emissor atual: registro antigo sem IE pode ser de outra empresa.
     */
    public static function proximoLivre(int $serie, int $numero): int
    {
        $ie = self::emissorAtual()['ie'];
        if (!self::temColunaIe() || $ie === '') {
            return $numero;
        }
        $regs = self::where('status', '<>', self::STATUS_USADO_SEFAZ)->where('ie', $ie)->where('serie', $serie)
            ->where('numero_final', '>=', $numero)->orderBy('numero_inicio')->get(['numero_inicio', 'numero_final']);
        foreach ($regs as $r) {
            if ((int) $r->numero_inicio > $numero) {
                break;
            }
            $numero = max($numero, (int) $r->numero_final + 1);
        }
        return $numero;
    }

    /** So o filtro de IE (sem IE entra tambem). */
    public function scopeFiltroIe($query, ?string $ie = null)
    {
        if (!self::temColunaIe()) {
            return $query;
        }
        $ie = $ie !== null && preg_replace('/\D/', '', $ie) !== '' ? preg_replace('/\D/', '', $ie) : self::emissorAtual()['ie'];
        if ($ie === '') {
            return $query;
        }
        return $query->where(function ($q) use ($ie) {
            $q->where('ie', $ie)->orWhereNull('ie')->orWhere('ie', '');
        });
    }
}
