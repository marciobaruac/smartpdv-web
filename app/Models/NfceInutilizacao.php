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
