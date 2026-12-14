<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddXmlToNfceInutilizacoesTable extends Migration
{
    public function up()
    {
        Schema::table('nfce_inutilizacoes', function (Blueprint $table) {
            if (!Schema::hasColumn('nfce_inutilizacoes', 'xml')) {
                // procInutNFe (pedido assinado + retorno da SEFAZ)
                $table->longText('xml')->nullable();
            }
            if (!Schema::hasColumn('nfce_inutilizacoes', 'xml_reconstruido')) {
                // 1 = montado depois, a partir do protocolo gravado (o retorno original nao foi salvo)
                $table->boolean('xml_reconstruido')->default(false);
            }
        });
    }

    public function down()
    {
        Schema::table('nfce_inutilizacoes', function (Blueprint $table) {
            if (Schema::hasColumn('nfce_inutilizacoes', 'xml_reconstruido')) {
                $table->dropColumn('xml_reconstruido');
            }
            if (Schema::hasColumn('nfce_inutilizacoes', 'xml')) {
                $table->dropColumn('xml');
            }
        });
    }
}
