<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Guarda de qual emissor (IE/CNPJ) e cada inutilizacao, para um mesmo banco
 * poder inutilizar numeracao de mais de uma empresa.
 */
class AddIeCnpjToNfceInutilizacoesTable extends Migration
{
    public function up()
    {
        Schema::table('nfce_inutilizacoes', function (Blueprint $table) {
            if (!Schema::hasColumn('nfce_inutilizacoes', 'ie')) {
                $table->string('ie', 20)->nullable()->after('serie')->index();
            }
            if (!Schema::hasColumn('nfce_inutilizacoes', 'cnpj')) {
                $table->string('cnpj', 20)->nullable()->after('ie');
            }
        });
    }

    public function down()
    {
        Schema::table('nfce_inutilizacoes', function (Blueprint $table) {
            if (Schema::hasColumn('nfce_inutilizacoes', 'cnpj')) {
                $table->dropColumn('cnpj');
            }
            if (Schema::hasColumn('nfce_inutilizacoes', 'ie')) {
                $table->dropIndex(['ie']);
                $table->dropColumn('ie');
            }
        });
    }
}
