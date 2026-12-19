<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\VendaCaixa;
use App\Helpers\StockMove;
use App\Models\ConfigNota;
use App\Models\NaturezaOperacao;
use App\Models\Categoria;
use App\Models\Produto;
use App\Models\Cliente;
use App\Models\Tributacao;
use App\Models\Usuario;
use App\Models\Certificado;
use App\Models\ListaPreco;
use App\Models\AberturaCaixa;
use App\Models\ProdutoPizza;
use App\Models\Orcamento;
use App\Models\CreditoVenda;
use App\Models\ConfigCaixa;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\PedidoDelete;
use App\Models\ItemPedido;
use App\Models\ComplementoDelivery;
use App\Models\ItemPedidoComplementoLocal;
use App\Models\ProdutoListaPreco;
use App\Models\SangriaCaixa;
//use App\Models\Cupom;
use App\Services\CupomFechamentoPdf;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\NfceInutilizacao;



class FrontBoxController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $value = session('user_logged');
            if (!$value) {
                return redirect("/login");
            } else {
                if ($value['acesso_caixa'] == 0) {
                    return redirect("/sempermissao");
                }
            }
            return $next($request);
        });
    }

    public function index($pedidoId = 0)
    {

        $config = ConfigNota::first();
        $naturezas = NaturezaOperacao::all();

        $categorias = Categoria::orderBy('nome', 'desc')
            ->get();

        //  $produtos = Produto::
        $produtosaux = Produto::where('valor_venda', '>', 0)
            ->where('ativo', true)

            ->get();
        $tributacao = Tributacao::first();
        $tiposPagamento = VendaCaixa::tiposPagamento();
        $config = ConfigNota::first();
        $certificado = Certificado::first();
        $usuario = Usuario::find(get_id_user());

        if (count($naturezas) == 0 || count($produtosaux) == 0 || $config == null || count($categorias) == 0 || $tributacao == null) {

            return view("frontBox/alerta")
                ->with('produtos', count($produtosaux))
                ->with('categorias', count($categorias))
                ->with('naturezas', $naturezas)
                ->with('config', $config)
                ->with('tributacao', $tributacao)
                ->with('title', "Validação para Emitir");
        } else {

            if ($config->nat_op_padrao == 0) {

                session()->flash('mensagem_erro', 'Informe a natureza de operação para o PDV!');
                return redirect('/configNF');
            } else {
                $tiposPagamentoMulti = VendaCaixa::tiposPagamentoMulti();
                $produtos = Produto::select('produtos.*', 'produto_lista_precos.referencia as referenciatabela', 'produto_lista_precos.id as idprecoproduto', 'produto_lista_precos.valor', 'produto_lista_precos.quantidade_minima', 'lista_precos.nome as nomelista', 'lista_precos.id as lista')
                    ->join('produto_lista_precos', 'produtos.id', 'produto_lista_precos.produto_id')
                    ->join('lista_precos', 'lista_id', 'lista_precos.id')
                    ->where('valor', '>', 0)
                    ->where('ativo', true)
                    ->orderBy('produto_lista_precos.ordem')->get();



                foreach ($produtos as $p) {
                    $p->listaPreco;
                }
                $categorias = Categoria::orderBy('nome')->get();
                $clientes = Cliente::orderBy('razao_social')->get();

                foreach ($clientes as $c) {
                    $c->totalEmAberto = 0;
                    $soma = $this->getTotalContaCredito($c);
                    if ($soma != null) {
                        $c->totalEmAberto = $soma->total;
                    }
                }

                $orcamentos = Orcamento::where('estado', 'NOVO')
                    ->get();

                $atalhos = ConfigCaixa::where('usuario_id', get_id_user())
                    ->first();

                $view = 'main';
                if ($atalhos != null && $atalhos->modelo_pdv == 1) {
                    $view = 'main2';
                }

                $mesas = Mesa::all();

                $adicionais = ComplementoDelivery::all();
                foreach ($adicionais as $a) {
                    $a->nome = $a->nome();
                }

                $pedido = null;

                if ($pedidoId > 0) {
                    $pedido = Pedido::find($pedidoId);
                }

                $pedidos = Pedido::where('desativado', false)
                    ->orderBy('comanda')
                    ->get();

                return view('frontBox/' . $view)
                    ->with('frenteCaixa', true)
                    ->with('tiposPagamento', $tiposPagamento)
                    ->with('config', $config)
                    ->with('pedidos', $pedidos)
                    ->with('atalhos', $atalhos)
                    ->with('adicionais', $adicionais)
                    ->with('mesas', $mesas)
                    ->with('pedido', $pedido)
                    ->with('orcamentos', $orcamentos)
                    ->with('certificado', $certificado)
                    ->with('listaPreco', ListaPreco::all())
                    ->with('disableFooter', true)
                    ->with('usuario', $usuario)
                    ->with('produtos', $produtos)
                    ->with('clientes', $clientes)
                    ->with('categorias', $categorias)
                    ->with('tiposPagamentoMulti', $tiposPagamentoMulti)
                    ->with('title', 'Frente de Caixa');
            }
        }
    }

    private function getTotalContaCredito($cliente)
    {
        return CreditoVenda::selectRaw('sum(vendas.valor_total) as total')
            ->join('vendas', 'vendas.id', '=', 'credito_vendas.venda_id')
            ->where('credito_vendas.cliente_id', $cliente->id)
            ->where('status', 0)
            ->first();
    }

    private function cancelarNFCe($venda)
    {
        $config = ConfigNota::first();

        $cnpj = str_replace(".", "", $config->cnpj);
        $cnpj = str_replace("/", "", $cnpj);
        $cnpj = str_replace("-", "", $cnpj);
        $cnpj = str_replace(" ", "", $cnpj);
        $nfe_service = new NFeService([
            "atualizacao" => date('Y-m-d h:i:s'),
            "tpAmb" => 2,
            "razaosocial" => $config->razao_social,
            "siglaUF" => $config->UF,
            "cnpj" => $cnpj,
            "schemes" => "PL_009_V4",
            "versao" => "4.00",
            "tokenIBPT" => "AAAAAAA",
            "CSC" => "XTZOH6COASX5DYLKBUZXG5TABFG7ZFTQVSA2",
            "CSCid" => "000001"
        ], 65);

        $nfce = $nfe_service->cancelarNFCe($venda->id, "Troca de produtos requisitada pelo cliente");
        return is_array($nfce);
    }

    public function deleteVenda(Request $request)
    {
        DB::beginTransaction();

        $datacancelamento = date('Y/m/d H:i:s');


        $id = $request->id;

        $venda = VendaCaixa
            ::where('id', $id)
            ->first();


        $stockMove = new StockMove();

        foreach ($venda->itens as $i) {
            if ($i->produto->receita) {
                $receita = $i->produto->receita;
                foreach ($receita->itens as $rec) {

                    if (!empty($rec->produto->receita)) {


                        $receita2 = $rec->produto->receita;

                        foreach ($receita2->itens as $rec2) {

                            $produtor = Produto::where('id', $rec2->produto_id)
                                ->first();
                            $stockMove->pluStock(
                                $rec2->produto_id,
                                (float) str_replace(",", ".", $i['quantidade']) * ($rec2->quantidade / $receita2->rendimento),
                                'Extorno de Venda',
                                'Obs. ' . 'N: ' . '-' . 'Mov: ' . $venda->id,
                                $i->id,
                                $i->produto->valor_compra
                            );
                        }
                    } else {
                        $stockMove->pluStock(
                            $i->produto->id,
                            $i->quantidade,
                            'Extorno de Venda',
                            'Obs. ' . 'N: ' . '-' . 'Mov: ' . $venda->id,
                            $i->id,
                            $i->produto->valor_compra
                        );
                    }
                }
            } else {

                $stockMove->pluStock(
                    $i->produto->id,
                    $i->quantidade,
                    'Extorno de Venda',
                    'Obs. ' . 'N: ' . '-' . 'Mov: ' . $venda->id,
                    $i->id,
                    $i->produto->valor_compra
                );
            }
        }

        foreach ($venda->duplicatas as $c) {

            $c->ativo = false;
            $c->save();
        }

        $venda->ativo = false;
        $venda->data_cancelamento =  $datacancelamento;
        $venda->motivo_cancelamento = $request->justificativa;
        if ($venda->save()) {
            DB::commit();
            //   session()->flash("mensagem_sucesso", "Venda cancelada com sucesso!");
            //   return response()->json($venda, 200);

            //    echo json_encode($result);


        } else {
            //  session()->flash('mensagem_erro', 'Erro ao cancelar venda!');
            //     return response()->json($venda, 401);

        }

        echo json_encode($venda);
        //return redirect('/frenteCaixa/devolucao');

    }

    public function list()
    {
        // $vendas = VendaCaixa::
        // orderBy('id', 'desc')
        // ->get();

        $vendas = VendaCaixa::filtroData(
            $this->parseDate(date("Y-m-d")),
            $this->parseDate(date("Y-m-d"), true)
        );
        $dataInicial =  date('d/m/Y');
        $dataFinal =    date('d/m/Y');


        $somaTiposPagamento = $this->somaTiposPagamento($vendas);
        return view('frontBox/list')
            ->with('vendas', $vendas)
            ->with('frenteCaixa', true)
            ->with('somaTiposPagamento', $somaTiposPagamento)
            ->with('data1', $this->parseDate($dataInicial))
            ->with('data2', $this->parseDate($dataFinal))
            ->with('estadoNfce', 'todos')

            ->with('info', "Lista de vendas de Hoje: " . date("d/m/Y"))
            ->with('title', 'Lista de Vendas na Frente de Caixa');
    }

    private function somaTiposPagamento($vendas)
    {
        $tipos = $this->preparaTipos();

        foreach ($vendas as $v) {
            if (isset($tipos[$v->tipo_pagamento])) {
                $tipos[$v->tipo_pagamento] += $v->valor_total;
            }
        }
        return $tipos;
    }

    private function preparaTipos()
    {
        $temp = [];
        foreach (VendaCaixa::tiposPagamento() as $key => $tp) {
            $temp[$key] = 0;
        }
        return $temp;
    }

    public function devolucao()
    {
        $vendas = VendaCaixa::where('ativo', true)
            ->orderBy('id', 'desc')
            ->limit(20)
            ->get();
        return view('frontBox/devolucao')
            ->with('vendas', $vendas)
            ->with('frenteCaixa', true)
            ->with('nome', '')
            ->with('nfce', '')
            ->with('valor', '')
            ->with('info', "Lista das ultimas 20 vendas")

            ->with('title', 'Devolução');
    }

    public function filtro(Request $request)
    {
        $dataInicial = $request->data_inicial;
        $dataFinal = $request->data_final;
        $estadoNfce = $this->normalizarFiltroEstadoNfce((string) $request->estado_nfce);

        $query = VendaCaixa::where('ativo', true)
            ->orderBy('id', 'desc')
            ->whereBetween('created_at', [
                $this->parseDate($dataInicial),
                $this->parseDate($dataFinal, true)
            ]);

        $this->aplicarFiltroEstadoNfce($query, $estadoNfce);
        $vendas = $query->get();

        $somaTiposPagamento = $this->somaTiposPagamento($vendas);
        $textoEstado = $this->descricaoFiltroEstadoNfce($estadoNfce);

        return view('frontBox/list')
            ->with('vendas', $vendas)
            ->with('dataInicial', $dataInicial)
            ->with('somaTiposPagamento', $somaTiposPagamento)
            ->with('info', "Lista de vendas período: $dataInicial até $dataFinal")
            ->with('dataFinal', $dataFinal)
            ->with('estadoNfce', $estadoNfce)

            ->with('data1', $this->parseDate($request->data_inicial))
            ->with('data2', $this->parseDate($request->data_final))

            ->with('frenteCaixa', true)
            ->with('info', "Lista de vendas periodo: $dataInicial ate $dataFinal - $textoEstado")
            ->with('title', 'Filtro de Vendas na Frente de Caixa');
    }

    private function normalizarFiltroEstadoNfce(string $estado): string
    {
        $estado = strtolower(trim($estado));
        $permitidos = ['todos', 'rejeitado', 'pendente', 'rejeitado_pendente', 'aprovado', 'disponivel'];
        return in_array($estado, $permitidos, true) ? $estado : 'todos';
    }

    private function aplicarFiltroEstadoNfce($query, string $estado): void
    {
        if ($estado === 'todos') {
            return;
        }

        if ($estado === 'rejeitado_pendente') {
            $query->whereIn('estado', ['REJEITADO', 'PENDENTE']);
            return;
        }

        $query->where('estado', strtoupper($estado));
    }

    private function descricaoFiltroEstadoNfce(string $estado): string
    {
        $descricoes = [
            'todos' => 'Todos os estados',
            'rejeitado' => 'Somente rejeitadas',
            'pendente' => 'Somente pendentes',
            'rejeitado_pendente' => 'Rejeitadas + pendentes',
            'aprovado' => 'Somente aprovadas',
            'disponivel' => 'Somente disponiveis',
        ];

        return $descricoes[$estado] ?? $descricoes['todos'];
    }

    private function parseDate($date, $plusDay = false)
    {
        if ($plusDay == false)
            return date('Y-m-d', strtotime(str_replace("/", "-", $date)));
        else
            return date('Y-m-d', strtotime("+1 day", strtotime(str_replace("/", "-", $date))));
    }



    public function filtroCliente(Request $request)
    {

        $vendas = VendaCaixa::filtroCliente($request->nome);
        return view('frontBox/devolucao')
            ->with('vendas', $vendas)
            ->with('frenteCaixa', true)
            ->with('valor', '')
            ->with('nome', $request->nome)
            ->with('nfce', '')
            ->with('info', "Filtro cliente: $request->nome")

            ->with('title', 'Filtro por cliente');
    }


    public function filtroNFCe(Request $request)
    {

        $vendas = VendaCaixa::filtroNFCe($request->nfce);
        return view('frontBox/devolucao')
            ->with('vendas', $vendas)
            ->with('frenteCaixa', true)
            ->with('valor', '')
            ->with('nfce', $request->nfce)
            ->with('nome', '')
            ->with('info', "Filtro NFCE: $request->nfce")
            ->with('title', 'Filtro por NFCe');
    }

    public function filtroValor(Request $request)
    {

        $vendas = VendaCaixa::filtroValor($request->valor);
        return view('frontBox/devolucao')
            ->with('vendas', $vendas)
            ->with('frenteCaixa', true)
            ->with('nfce', '')
            ->with('valor', $request->valor)
            ->with('nome', '')
            ->with('info', "Filtro valor: $request->valor")

            ->with('title', 'Filtro por Valor');
    }

    public function fechar()
    {
        $abertura = AberturaCaixa::where('ultima_venda', 0)->orderBy('id', 'desc')->first();
        $ultimaFechada = AberturaCaixa::where('ultima_venda', '>', 0)->orderBy('id', 'desc')->first();
        $usuario = Usuario::find(get_id_user());


        $ultimaVendaCaixa = VendaCaixa::orderBy('id', 'desc')
            ->first();
        $vendas = [];
        $somaTiposPagamento = [];
        if ($ultimaVendaCaixa != null) {
            $ultimaVendaCaixa = $ultimaVendaCaixa->id;

            $vendas = VendaCaixa::where('ativo', true)
                ->whereBetween('id', [
                    ($ultimaFechada != null ? $ultimaFechada->ultima_venda + 1 : 0),
                    $ultimaVendaCaixa
                ])
                ->get();

            $somaTiposPagamento = $this->somaTiposPagamento($vendas);
        }
        if ($abertura == null) {
            return redirect('/frenteCaixa')->with('erro', 'O caixa esta fechado!!');
        } else {
            return view('frontBox/fechar_caixa')
                ->with('vendas', $vendas)
                ->with('abertura', $abertura)
                ->with('usuario', $usuario)

                ->with('somaTiposPagamento', $somaTiposPagamento)
                ->with('title', 'Fechar caixa');
        }
    }

  public function fecharPost(Request $request)
{
    \Log::info('Iniciando fechamento de caixa', [
        'request' => $request->all()
    ]);

    try {
        // Validação dos dados
        $request->validate([
            'abertura_id' => 'required|exists:abertura_caixas,id',
            'saldo_informado_fechamento' => 'required|numeric|min:0',
        ]);

        \Log::info('Validação OK', [
            'abertura_id' => $request->abertura_id,
            'saldo_informado_fechamento' => $request->saldo_informado_fechamento
        ]);

        // Busca a abertura
        $id = $request->abertura_id;
        $abertura = AberturaCaixa::find($id);

        if (!$abertura) {
            \Log::error('Abertura não encontrada', ['id' => $id]);
            throw new \Exception('Abertura não encontrada');
        }

        \Log::info('Abertura encontrada', [
            'abertura' => $abertura->toArray()
        ]);

        // Busca a última venda
        $ultimaVendaCaixa = VendaCaixa::orderBy('id', 'desc')->first();

        if ($ultimaVendaCaixa) {
            \Log::info('Última venda encontrada', [
                'id' => $ultimaVendaCaixa->id
            ]);
        } else {
            \Log::warning('Nenhuma venda encontrada');
        }

        // Atualiza os campos da abertura
        $abertura->ultima_venda = $ultimaVendaCaixa ? $ultimaVendaCaixa->id : null;
        $abertura->saldo_informado_fechamento = $request->saldo_informado_fechamento;

        $abertura->save();

        \Log::info('Abertura atualizada com sucesso', [
            'abertura_id' => $abertura->id,
            'ultima_venda' => $abertura->ultima_venda,
            'saldo_informado_fechamento' => $abertura->saldo_informado_fechamento
        ]);

        // Mensagem de sucesso
        session()->flash("mensagem_sucesso", "Caixa fechado com sucesso!");

        return redirect('frenteCaixa/list');

    } catch (\Exception $e) {
        \Log::error('Erro ao fechar o caixa', [
            'erro' => $e->getMessage(),
            'linha' => $e->getLine(),
            'arquivo' => $e->getFile()
        ]);

        session()->flash("mensagem_erro", "Erro ao fechar caixa: " . $e->getMessage());
        return redirect()->back();
    }
}



    public function fechamentos()
    {
        $aberturas = AberturaCaixa::where('ultima_venda', '>', 0)->get();
        $arr = [];

        for ($i = 0; $i < sizeof($aberturas); $i++) {
            $atual = $aberturas[$i]->ultima_venda;
            if ($i == 0) {
                $anterior = 0;
            } else {
                $anterior = $aberturas[$i - 1]->ultima_venda;
            }
            $vendas = VendaCaixa
                ::whereBetween('id', [
                    $anterior + 1,
                    $atual
                ])
                ->where('ativo', true)
                ->get();

            $total = 0;
            foreach ($vendas as $v) {
                $total += $v->valor_total;
            }

            $temp = [
                'inicio' => \Carbon\Carbon::parse($aberturas[$i]->created_at)->format('d/m/Y H:i:s'),
                'fim' => \Carbon\Carbon::parse($aberturas[$i]->updated_at)->format('d/m/Y H:i:s'),
                'total' => $total,
                'id' => $aberturas[$i]->id
            ];

            array_push($arr, $temp);
        }

        usort($arr, function ($a, $b) {
            return ($a['id'] < $b['id']) ? 1 : -1;
        });

        return view('frontBox/fechamentos')
            ->with('fechamentos', $arr)
            ->with('title', 'Lista de Caixas');
    }

    public function listaFechamento($id)
    {
        $aberturas = AberturaCaixa::all();
        $abertura = null;
        $inicio = 0;
        $fim = 0;

        for ($i = 0; $i < sizeof($aberturas); $i++) {
            if ($aberturas[$i]->id == $id) {
                $abertura = $aberturas[$i];
                if ($i > 0) {
                    $inicio = $aberturas[$i - 1]->ultima_venda + 1;
                }

                $fim = $aberturas[$i]->ultima_venda;
            }
        }

        $vendas = [];
        $somaTiposPagamento = [];


        $vendas = VendaCaixa
            ::whereBetween('id', [
                $inicio,
                $fim
            ])
            ->where('ativo', true)
            ->get();

        $somaTiposPagamento = $this->somaTiposPagamento($vendas);

        return view('frontBox/lista_fecha_caixa')
            ->with('vendas', $vendas)
            ->with('abertura', $abertura)
            ->with('somaTiposPagamento', $somaTiposPagamento)
            ->with('title', 'Detalhe fecha caixa');
    }


    public function imprimirFechamento($id)
{
    $aberturas = AberturaCaixa::all();
    $abertura = null;
    $inicio = 0;
    $fim = 0;

    for ($i = 0; $i < sizeof($aberturas); $i++) {
        if ($aberturas[$i]->id == $id) {
            $abertura = $aberturas[$i];
            if ($i > 0) {
                $inicio = $aberturas[$i - 1]->ultima_venda + 1;
            }
            $fim = $aberturas[$i]->ultima_venda;
        }
    }

    $dadosfechamento = AberturaCaixa::where('id', $id)->first();

    // 🔸 Soma dos pagamentos simples
    $somaTiposPagamento = VendaCaixa::selectRaw('sum(valor_total) as total, tipo_pagamento')
        ->whereBetween('id', [$inicio, $fim])
        ->where('tipo_pagamento', '<>', '99')
        ->where('ativo', true)
        ->groupBy('tipo_pagamento')
        ->get();

    // 🔸 Soma dos pagamentos múltiplos
    $somaMultFormas = VendaCaixa::select(
            'valor_pagamento_1',
            'valor_pagamento_2',
            'valor_pagamento_3',
            'tipo_pagamento_1',
            'tipo_pagamento_2',
            'tipo_pagamento_3'
        )
        ->whereBetween('id', [$inicio, $fim])
        ->where('tipo_pagamento', '=', '99')
        ->where('ativo', true)
        ->get();

    // 🔸 Consulta das sangrias dentro do período
    $sangrias = SangriaCaixa::whereBetween('data_registro', [
            $dadosfechamento->data_registro,
            $dadosfechamento->updated_at
        ])
        ->get();

    // 🔥 🔸 Criação do log se tiver sangria
    if ($sangrias->count() > 0) {
        $valorSangria = $sangrias->sum('valor');

        \Log::info('Fechamento de caixa com sangria detectada', [
            'abertura_id' => $id,
            'usuario' => auth()->user()->name ?? 'Desconhecido',
            'valor_sangria' => $valorSangria,
            'data_fechamento' => now()->format('Y-m-d H:i:s'),
            'mensagem' => 'Fechamento de caixa realizado com sangria.'
        ]);
    }

    // 🔸 Caminho da logo
    $public = getenv('SERVIDOR_WEB') ? 'public/' : '';
    $pathLogo = $public . 'imgs/logo.jpg';

    // 🔸 Geração do cupom PDF
    $pdf = (new CupomFechamentoPdf($somaTiposPagamento, $somaMultFormas, $dadosfechamento, $sangrias, $pathLogo))->render();

    return response($pdf)
        ->header('Content-Type', 'application/pdf');
}





    public function config()
    {

        $config = ConfigCaixa::where('usuario_id', get_id_user())
            ->first();

        return view('frontBox/config')
            ->with('config', $config)
            ->with('title', 'Configuração Caixa');
    }

    public function configSave(Request $request)
    {
        // $usuario = Usuario::find(get_id_user());
        $config = ConfigCaixa::where('usuario_id', get_id_user())
            ->first();

        if ($config == null) {
            $data = [
                'finalizar' => $request->finalizar ?? '',
                'reiniciar' => $request->reiniciar ?? '',
                'editar_desconto' => $request->editar_desconto ?? '',
                'editar_acrescimo' => $request->editar_acrescimo ?? '',
                'editar_observacao' => $request->editar_observacao ?? '',
                'setar_valor_recebido' => $request->setar_valor_recebido ?? '',
                'forma_pagamento_dinheiro' => $request->forma_pagamento_dinheiro ?? '',
                'forma_pagamento_debito' => $request->forma_pagamento_debito ?? '',
                'forma_pagamento_credito' => $request->forma_pagamento_credito ?? '',
                'forma_pagamento_pix' => $request->forma_pagamento_pix ?? '',
                'setar_leitor' => $request->setar_leitor ?? '',
                'impressora_modelo' => $request->impressora_modelo ?? 80,
                'modelo_pdv' => $request->modelo_pdv,
                'valor_recebido_automatico' => $request->valor_recebido_automatico ? true : false,
                'usuario_id' => get_id_user()
            ];

            ConfigCaixa::create($data);
            session()->flash("mensagem_sucesso", "Configuração salva!");
        } else {
            $config->finalizar = $request->finalizar ?? '';
            $config->reiniciar = $request->reiniciar ?? '';
            $config->editar_desconto = $request->editar_desconto ?? '';
            $config->editar_acrescimo = $request->editar_acrescimo ?? '';
            $config->editar_observacao = $request->editar_observacao ?? '';
            $config->setar_valor_recebido = $request->setar_valor_recebido ?? '';
            $config->forma_pagamento_dinheiro = $request->forma_pagamento_dinheiro ?? '';
            $config->forma_pagamento_debito = $request->forma_pagamento_debito ?? '';
            $config->forma_pagamento_credito = $request->forma_pagamento_credito ?? '';
            $config->forma_pagamento_pix = $request->forma_pagamento_pix ?? '';
            $config->setar_leitor = $request->setar_leitor ?? '';
            $config->valor_recebido_automatico = $request->valor_recebido_automatico ? true : false;
            $config->impressora_modelo = $request->impressora_modelo ?? 80;
            $config->modelo_pdv = $request->modelo_pdv;

            $config->save();
            session()->flash("mensagem_sucesso", "Configuração editada!");
        }

        return redirect()->back();
    }

    public function saveItemPedido(Request $request)
    {
        $this->_validateItem($request);

        // print_r($request->all());

        $comanda = Pedido::where('comanda', $request->id)
            // ->where('desativado', false)
            ->first();

        if (empty($comanda)) {
            $res = Pedido::create([
                'comanda' => $request->id,
                'observacao' => $request->observacao ?? '',
                'status' => false,
                'nome' => '',
                'rua' => '',
                'numero' => '',
                'bairro_id' => null,
                'referencia' => '',
                'telefone' => '',
                'fechar_mesa' => false,
                'desativado' => false,
                'mesa_id' => $request->mesa_id != 'null' ? $request->mesa_id : null
            ]);
            if ($res) {
                $result = ItemPedido::create([
                    'pedido_id' => $res->id,
                    'produto_id' => $request->produto,
                    'quantidade' => str_replace(",", ".", $request->quantidade),
                    'status' => false,
                    'tamanho_pizza_id' => $request->tamanho_pizza_id ?? NULL,
                    'observacao' => $request->observacao ?? '',
                    'valor' => str_replace(",", ".", $request->valor),
                    'impresso' => false,
                    'usuario_id' => get_id_user()
                ]);

                if ($request->adicional > 0) {
                    $item = ItemPedidoComplementoLocal::create([
                        'item_pedido' => $result->id,
                        'complemento_id' => $request->adicional,
                        'quantidade' => str_replace(",", ".", $request->quantidade),
                    ]);
                }
                session()->flash('mensagem_sucesso', 'Comanda aberta com sucesso!');
                return redirect('/frenteCaixa/comPedido/' . $res->id);
            }
        } else {
            $result = ItemPedido::create([
                'pedido_id' => $comanda->id,
                'produto_id' => $request->produto,
                'quantidade' => str_replace(",", ".", $request->quantidade),
                'status' => false,
                'tamanho_pizza_id' => $request->tamanho_pizza_id ?? NULL,
                'observacao' => $request->observacao ?? '',
                'valor' => str_replace(",", ".", $request->valor),
                'impresso' => false,
                'usuario_id' => get_id_user()
            ]);

            if ($request->adicional > 0) {
                $item = ItemPedidoComplementoLocal::create([
                    'item_pedido' => $result->id,
                    'complemento_id' => $request->adicional,
                    'quantidade' => str_replace(",", ".", $request->quantidade),
                ]);
            }
            // session()->flash('mensagem_erro', 'Esta comanda encontra-se ativa!');
            // return redirect()->back();
            session()->flash('mensagem_sucesso', 'Item adicionado com sucesso!');
            return redirect('/frenteCaixa/comPedido/' . $comanda->id);
        }
    }

    private function _validateItem(Request $request)
    {
        $validaTamanho = false;

        $rules = [
            'id' => 'required',
            'produto' => 'required|numeric|min:1',
            'quantidade' => 'required',
            'valor' => 'required',
        ];

        $messages = [
            'id.required' => 'Campo obrigatório.',
            'produto.required' => 'O campo produto é obrigatório.',
            'produto.numeric' => 'O campo produto é obrigatório.',
            'produto.min' => 'O campo produto é obrigatório.',
            'quantidade.required' => 'O campo quantidade é obrigatório.',
            'valor.required' => 'O campo valor é obrigatório.',
        ];

        $this->validate($request, $rules, $messages);
    }

    public function deleteItemPedido($id)
    {
        $item = ItemPedido::where('id', $id)
            ->first();

        PedidoDelete::create(
            [
                'pedido_id' => $item->pedido_id,
                'produto' => $item->nomeDoProduto(),
                'quantidade' => $item->quantidade,
                'valor' => $item->valor,
                'data_insercao' => \Carbon\Carbon::parse($item->created_at)->format('d/m/Y H:i:s')
            ]
        );

        if ($item->delete()) {
            session()->flash('mensagem_sucesso', 'Item removido!');
        } else {
            session()->flash('mensagem_erro', 'Erro');
        }
        return redirect()->back();
    }


    //  public function imprimirFechamento($id){
    //	$venda = VendaCaixa::
    //	where('id', $id)
    //	->first();
    //	$public = getenv('SERVIDOR_WEB') ? 'public/' : '';
    //	$pathLogo = $public.'imgs/logo.jpg';

    //	$cupom = new Cupom($venda, $pathLogo);
    //$cupom->monta();
    //$pdf = $cupom->render();

    // header('Content-Type: application/pdf');
    // echo $pdf;
    //	return response($pdf)
    //	->header('Content-Type', 'application/pdf');
    public function relatorioFiltro($data_inicial, $data_final)
    {

        //  $domPdf = new Dompdf();

        // ob_start();

        //$fluxo = $this->criarArrayDeDatas($this->parseDate($data_inicial),
        //    $this->parseDate($data_final));
        // $p = view('fluxoCaixa/relatorio')
        // ->with('fluxo', $fluxo);
        //  $domPdf->loadHtml($p);

        // $pdf = ob_get_clean();

        //  $domPdf->setPaper("A4");
        // $domPdf->render();
        // $domPdf->stream("file.pdf");

        $aberturas = AberturaCaixa::all();
        $abertura = null;
        $inicio = 0;
        $fim = 0;

        //print_r($data_inicial);
        // echo "</pre>";

        //die();

        //for($i = 0; $i < sizeof($aberturas); $i++){
        //  if($aberturas[$i]->id == $id){
        //     $abertura = $aberturas[$i];
        //     if($i > 0){
        //        $inicio = $aberturas[$i-1]->ultima_venda +1;
        //   }

        //   $fim = $aberturas[$i]->ultima_venda;
        //  }
        //  }

        $vendas = [];
        $somaTiposPagamento = [];


        $dadosfechamento = AberturaCaixa::where('id', 1)
            ->first();

        $dataInicial = $data_inicial;
        $dataFinal = $data_final;

        // $vendas = VendaCaixa::filtroData(
        //     $this->parseDate($dataInicial),
        //    $this->parseDate($dataFinal, true)
        // );





        $somaTiposPagamento = VendaCaixa::selectRaw('sum(valor_total) as total, tipo_pagamento')
            ->whereBetween('data_registro', [
                $this->parseDate($dataInicial),
                $this->parseDate($dataFinal, true)
            ])
            ->where('tipo_pagamento', '<>', '99')
            ->where('ativo', true)
            ->groupBy('tipo_pagamento')
            ->get();

        $somaMultFormas = VendaCaixa::select('valor_pagamento_1', 'valor_pagamento_2', 'valor_pagamento_3', 'tipo_pagamento_1', 'tipo_pagamento_2', 'tipo_pagamento_3')
            ->whereBetween('data_registro', [
                $this->parseDate($dataInicial),
                $this->parseDate($dataFinal, true)
            ])
            ->where('tipo_pagamento', '=', '99')
            ->where('ativo', true)
            ->get();


        //	 print_r($somaTiposPagamento);
        ///	 echo "</pre>";

        ///	die();

        //  $ab = AberturaCaixa::where('ultima_venda', 0)->orderBy('id', 'desc')->first();

        //  date_default_timezone_set('America/Sao_Paulo');
        // $hoje = date("Y-m-d") . " 00:00:00";

        $amanha = date('Y-m-d', strtotime('+1 days')) . " 00:00:00";
        $sangrias = SangriaCaixa::whereBetween('data_registro', [
                $this->parseDate($dataInicial),
                $this->parseDate($dataFinal, true)
            ])
            ->get();



            //  $sangrias = SangriaCaixa::
            //  whereBetween('data_registro', [ $inicio,
            //  $fim])
        ;


        $public = getenv('SERVIDOR_WEB') ? 'public/' : '';
        $pathLogo = $public . 'imgs/logo.jpg';

        $pdf = (new CupomFechamentoPdf($somaTiposPagamento, $somaMultFormas, $dadosfechamento, $sangrias, $pathLogo, $dataInicial, $dataFinal))->render();
        // file_put_contents($public.'pdf/CUPOM_PEDIDO.pdf',$pdf);
        // return redirect($public.'pdf/CUPOM_PEDIDO.pdf');

        return response($pdf)
            ->header('Content-Type', 'application/pdf');
    }

    public function importarNumerosInutilizacao(Request $request)
    {
        @set_time_limit(300); // PDF escaneado passa por OCR
        $fileData = $_FILES['arquivo'] ?? null;

        if (
            empty($fileData) ||
            !isset($fileData['error']) ||
            $fileData['error'] !== UPLOAD_ERR_OK ||
            empty($fileData['tmp_name']) ||
            !is_uploaded_file($fileData['tmp_name'])
        ) {
            return response()->json([
                'ok' => false,
                'message' => 'Arquivo não enviado.',
            ], 400);
        }

        $tmpPath  = $fileData['tmp_name'];
        $origName = $fileData['name'] ?? '';
        $extension = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        $content = @file_get_contents($tmpPath);
        if ($content === false || $content === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Não foi possível ler o arquivo.',
            ], 400);
        }

        $text = $this->extrairTextoArquivoInutilizacao($content, $extension, $tmpPath);

        $parsed = $this->extrairNumerosInutilizacao($text);

        // PDF escaneado (so imagem): tenta ler o Anexo I por OCR
        $avisos = [];
        $viaOcr = false;
        if ($extension === 'pdf' && empty($parsed['ranges'])) {
            $ocr = new \App\Services\NotificacaoInutilizacaoOcr();
            $textoOcr = $ocr->lerPdf($tmpPath);
            $avisos = $ocr->avisos;
            if ($textoOcr !== '') {
                $viaOcr = true;
                $parsed = $this->extrairNumerosInutilizacao($textoOcr);
            }
        }

        // num TXT/CSV toda linha importa; no PDF ha cabecalho e rodape com numeros
        if ($extension !== 'pdf') {
            foreach ($parsed['nao_lidas'] ?? [] as $linha) {
                $avisos[] = 'Linha não lida: ' . mb_substr(mb_convert_encoding($linha, 'UTF-8', 'UTF-8'), 0, 80);
            }
            if (empty($parsed['ranges']) && $avisos) {
                $avisos = array_slice($avisos, 0, 3);
                $avisos[] = 'Use uma linha por faixa: SÉRIE;INICIAL;FINAL;QUANTIDADE, ou com o cabeçalho inicial;final;serie;especie.';
            }
        }

        // faixa sem serie no arquivo: vale a serie da tela, senao a conferencia mistura as series
        $serieTela = trim((string) $request->serie);
        if (preg_match('/^\d{1,3}$/', $serieTela)) {
            foreach ($parsed['ranges'] as $k => $r) {
                if ($r['serie'] === null) {
                    $parsed['ranges'][$k]['serie'] = (int) $serieTela;
                }
            }
        }

        // IE do emissor escolhida na tela (padrao: Config Nota)
        $ieEmissor = preg_replace('/\D/', '', (string) $request->ie_emissor);
        $ieEmissor = $ieEmissor !== '' ? $ieEmissor : null;

        $jaInutilizados = $this->verificarJaInutilizados($parsed['numbers'], $parsed['series'], $ieEmissor);
        $jaSet = array_flip($jaInutilizados);

        // Inutilizacoes ja gravadas, para conferir cada faixa na SUA serie
        $inutGravadas = collect();
        if (!empty($parsed['ranges'])) {
            $inutGravadas = NfceInutilizacao::doEmissorAtual($ieEmissor)->where('numero_inicio', '<=', max(array_column($parsed['ranges'], 'fim')))
                ->where('numero_final', '>=', min(array_column($parsed['ranges'], 'inicio')))
                ->toBase()
                ->get(array_merge(
                    ['serie', 'numero_inicio', 'numero_final', 'protocolo', 'status'],
                    NfceInutilizacao::temColunaIe() ? ['ie'] : [],
                    NfceInutilizacao::temColunaXml() ? [DB::raw("(xml is not null and xml <> '') as tem_xml")] : []
                ));
        }

        $vendasPorNumero = $this->vendasComNumeroNfce($parsed['ranges']);
        $usadosSefaz = NfceInutilizacao::usadosSefaz($ieEmissor);

        $ranges = [];
        foreach ($parsed['ranges'] as $range) {
            $qtd = $range['fim'] - $range['inicio'] + 1;
            $ja = 0;
            $vendas = [];
            if ($range['serie'] !== null) {
                // soma a sobreposicao com as inutilizacoes gravadas da mesma serie
                $cobertos = [];
                $iesGravadas = [];
                $protocolos = [];
                $qtdXml = 0;
                foreach ($inutGravadas as $g) {
                    if ((int) $g->serie !== (int) $range['serie']) {
                        continue;
                    }
                    $ini = max($range['inicio'], (int) $g->numero_inicio);
                    $fim = min($range['fim'], (int) $g->numero_final);
                    if ($ini <= $fim) {
                        $cobertos[] = [$ini, $fim];
                        $iesGravadas[(string) ($g->ie ?? '') !== '' ? (string) $g->ie : 'sem IE'] = true;
                        if (!empty($g->protocolo)) {
                            $protocolos[] = (string) $g->protocolo;
                            // a que ja estava inutilizada na SEFAZ (563/256) so tem XML depois da consulta
                            $qtdXml += $g->status !== NfceInutilizacao::STATUS_JA_SEFAZ || !empty($g->tem_xml) ? 1 : 0;
                        }
                    }
                }
                $range['ie_gravada'] = implode(', ', array_keys($iesGravadas));
                $range['protocolos'] = array_values(array_unique($protocolos));
                $range['qtd_xml'] = $qtdXml;
                usort($cobertos, function ($a, $b) { return $a[0] <=> $b[0]; });
                $ate = $range['inicio'] - 1;
                $faltam = [];
                foreach ($cobertos as $c) {
                    if ($c[0] > $ate + 1) {
                        $faltam[] = [$ate + 1, $c[0] - 1];
                    }
                    $ini = max($c[0], $ate + 1);
                    if ($ini <= $c[1]) {
                        $ja += $c[1] - $ini + 1;
                        $ate = $c[1];
                    }
                }
                if ($ate < $range['fim']) {
                    $faltam[] = [$ate + 1, $range['fim']];
                }
                // pedacos ainda nao inutilizados (para continuar uma faixa que parou no meio)
                $range['faltam'] = $faltam;
            }
            for ($n = $range['inicio']; $n <= $range['fim']; $n++) {
                if ($range['serie'] === null && isset($jaSet[$n])) {
                    $ja++;
                }
                foreach ($vendasPorNumero[$n] ?? [] as $v) {
                    if ($range['serie'] === null || (int) $v['serie'] === (int) $range['serie']) {
                        $vendas[] = $v;
                    }
                }
            }
            $range['quantidade'] = $qtd;
            $range['ja_inutilizados'] = $ja;
            // numero que a SEFAZ ja respondeu estar usado em NFC-e (241): data da resposta
            $range['usado_sefaz'] = $qtd === 1 && $ja === 0
                ? ($usadosSefaz[(int) $range['serie'] . '-' . $range['inicio']]['data'] ?? null)
                : null;
            if ($range['usado_sefaz'] !== null) {
                // resultado salvo da ultima consulta: aparece sem precisar consultar de novo
                $range['consulta'] = \App\Services\NfceConsultaNumero::daConsultaSalva(
                    $usadosSefaz[(int) $range['serie'] . '-' . $range['inicio']]['xml'], (int) $range['serie'], (int) $range['inicio'], $vendas
                );
                if ($range['consulta']) {
                    $range['consulta']['tem_xml'] = $this->xmlCompletoNfce($range['consulta']['chave'], $range['consulta']['venda']['id'] ?? 0) !== null;
                }
            }
            // Bloqueia so venda COM chave de acesso que nao foi rejeitada (APROVADO ou PENDENTE/contingencia).
            // Venda sem chave nunca gerou NFC-e (sem XML), entao o numero pode ser inutilizado.
            $range['vendas_bloqueio'] = array_values(array_filter($vendas, function ($v) {
                $e = strtoupper((string) $v['estado']);
                return strpos($e, 'REJEITADO') !== 0 && strpos($e, 'SEM CHAVE') === false;
            }));
            $range['vendas_sem_chave'] = count(array_filter($vendas, function ($v) {
                $e = strtoupper((string) $v['estado']);
                return strpos($e, 'REJEITADO') !== 0 && strpos($e, 'SEM CHAVE') !== false;
            }));
            $range['vendas_rejeitadas'] = count($vendas) - count($range['vendas_bloqueio']) - $range['vendas_sem_chave'];
            // lista para o detalhe na tela (limitada)
            // NFC-e com chave primeiro (o foco e o numero da NFC-e), depois as sem chave; cada grupo por numero
            usort($vendas, function ($a, $b) {
                $ca = empty($a['chave']) ? 1 : 0;
                $cb = empty($b['chave']) ? 1 : 0;
                return [$ca, $a['numero']] <=> [$cb, $b['numero']];
            });
            $range['vendas_lista'] = array_slice($vendas, 0, 200);
            // periodo das NFC-e com chave (ou de todas, se nao houver), com todas as vendas
            $comChave = array_filter($vendas, function ($v) { return !empty($v['chave']); });
            $baseP = $comChave ?: $vendas;
            $datasP = [];
            foreach ($baseP as $v) {
                if (!empty($v['data']) && preg_match('#^(\d{2})/(\d{2})/(\d{4}) (\d{2}:\d{2})#', $v['data'], $m)) {
                    $datasP[$m[3] . $m[2] . $m[1] . $m[4]] = $v['data'];
                }
            }
            ksort($datasP);
            $range['periodo'] = $datasP ? [
                'de' => reset($datasP), 'ate' => end($datasP), 'nfce' => (bool) $comChave, 'qtd' => count($datasP),
            ] : null;
            $range['vendas_total'] = count($vendas);
            $porEstado = [];
            $aprovadas = [];
            foreach ($vendas as $v) {
                $porEstado[$v['estado']] = ($porEstado[$v['estado']] ?? 0) + 1;
                if (strtoupper((string) $v['estado']) === 'APROVADO') {
                    $aprovadas[] = (int) $v['numero'];
                }
            }
            ksort($porEstado);
            $range['vendas_por_estado'] = $porEstado;
            // numeros com NFC-e APROVADA (com chave): ja usados, a SEFAZ nao deixa inutilizar
            $range['numeros_aprovados'] = array_values(array_unique($aprovadas));
            $ranges[] = $range;
        }

        return response()->json([
            'ok' => true,
            'emissor' => array_merge(NfceInutilizacao::emissorAtual(), $ieEmissor ? ['ie' => $ieEmissor] : []),
            // numeracao atual do PDV: a faixa que contem o proximo numero bloquearia as proximas vendas
            'pdv' => (function () {
                $c = ConfigNota::first();
                return $c ? [
                    'serie'   => (int) $c->numero_serie_nfce,
                    'ultimo'  => (int) $c->ultimo_numero_nfce,
                    'proximo' => (int) $c->ultimo_numero_nfce + 1,
                ] : null;
            })(),
            'via_ocr' => $viaOcr,
            'avisos' => $avisos,
            'ranges' => $ranges,
            'numbers' => $parsed['numbers'],
            'series' => $parsed['series'],
            'already_inutilized' => $jaInutilizados,
            'count' => array_sum(array_column($ranges, 'quantidade')),
            'message' => count($parsed['numbers']) > 0
                ? count($ranges) . ' faixa(s), ' . array_sum(array_column($ranges, 'quantidade')) . ' número(s) encontrado(s).'
                : 'Nenhum número encontrado no arquivo.' . ($avisos ? ' ' . implode(' ', $avisos) : ''),
        ]);
    }

    /**
     * Emissor atual (Config Nota) e quantas inutilizacoes ainda estao sem IE.
     */
    public function inutilizacoesSemIe()
    {
        $emissor = NfceInutilizacao::emissorAtual();
        if (!NfceInutilizacao::temColunaIe()) {
            return response()->json([
                'ok' => true, 'tem_coluna' => false, 'emissor' => $emissor, 'sem_ie' => 0, 'por_serie' => [],
                'message' => 'Rode "php artisan migrate" para criar as colunas IE/CNPJ na tabela nfce_inutilizacoes.',
            ]);
        }

        $base = NfceInutilizacao::where(function ($q) { $q->whereNull('ie')->orWhere('ie', ''); });
        $porSerie = (clone $base)->selectRaw('serie, count(*) as faixas, sum(numero_final - numero_inicio + 1) as numeros, min(created_at) as de, max(created_at) as ate')
            ->groupBy('serie')->orderBy('serie')->get();

        $porIe = NfceInutilizacao::whereNotNull('ie')->where('ie', '<>', '')
            ->selectRaw('ie, count(*) as faixas, sum(numero_final - numero_inicio + 1) as numeros')
            ->groupBy('ie')->get();

        return response()->json([
            'ok'         => true,
            'tem_coluna' => true,
            'emissor'    => $emissor,
            'sem_ie'     => (clone $base)->count(),
            'por_serie'  => $porSerie,
            'por_ie'     => $porIe,
        ]);
    }

    /**
     * Baixa um ZIP com o XML (procInutNFe) das inutilizacoes de NFC-e.
     * Filtros opcionais: ie, serie, data_ini, data_fim (data do envio, Y-m-d).
     * Inutilizacoes antigas sem XML salvo sao montadas a partir do protocolo e gravadas.
     */
    public function xmlInutilizacoes(Request $request)
    {
        @set_time_limit(600);
        $config = ConfigNota::first();
        if ($config == null) {
            return response('Configuração fiscal não encontrada.', 400);
        }

        $q = NfceInutilizacao::whereIn('status', ['inutilizado', NfceInutilizacao::STATUS_JA_SEFAZ])
            ->whereNotNull('protocolo')->where('protocolo', '<>', '');
        $ie = preg_replace('/\D/', '', (string) $request->ie);
        if ($ie !== '' && NfceInutilizacao::temColunaIe()) {
            $q->doEmissorAtual($ie);
        }
        if ($request->filled('serie')) {
            $q->where('serie', (int) $request->serie);
        }
        if ($request->filled('data_ini')) {
            $q->where('created_at', '>=', $request->data_ini . ' 00:00:00');
        }
        if ($request->filled('data_fim')) {
            $q->where('created_at', '<=', $request->data_fim . ' 23:59:59');
        }
        // Faixas marcadas na tela: [{serie, inicio, fim}] -> so as inutilizacoes que caem nelas
        $faixas = [];
        if ($request->filled('faixas')) {
            $json = json_decode((string) $request->faixas, true);
            foreach ((array) $json as $f) {
                $ini = (int) ($f['inicio'] ?? 0);
                $fim = (int) ($f['fim'] ?? 0);
                if ($ini > 0 && $fim >= $ini) {
                    $faixas[(int) ($f['serie'] ?? 0)][] = [$ini, $fim];
                }
            }
            if (!$faixas) {
                return response('Nenhuma faixa válida selecionada.', 400);
            }
            $q->whereIn('serie', array_keys($faixas));
        }

        $lista = $q->orderBy('serie')->orderBy('numero_inicio')->get();
        if ($faixas) {
            $lista = $lista->filter(function ($inut) use ($faixas) {
                foreach ($faixas[(int) $inut->serie] ?? [] as $f) {
                    if ($inut->numero_inicio <= $f[1] && $inut->numero_final >= $f[0]) {
                        return true;
                    }
                }
                return false;
            })->values();
        }
        if ($lista->isEmpty()) {
            return response('Nenhuma inutilização com protocolo encontrada para o filtro.', 404);
        }

        $cnpjConfig = preg_replace('/\D/', '', (string) $config->cnpj);
        $service = null;
        $erros = [];
        $reconstruidos = 0;
        $xmls = []; // nome => conteudo

        $zipPath = tempnam(sys_get_temp_dir(), 'inut');
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::OVERWRITE) !== true) {
            return response('Não foi possível criar o arquivo ZIP.', 500);
        }

        foreach ($lista as $inut) {
            // pedido original feito fora do sistema: sem a consulta so entra no resumo, com o protocolo
            $ehConsulta = $inut->status === NfceInutilizacao::STATUS_JA_SEFAZ;
            if ($ehConsulta && empty($inut->xml)) {
                continue;
            }
            $xml = $inut->xml;
            if (empty($xml)) {
                try {
                    if ($service === null) {
                        $service = new \App\Services\NFCeService([
                            "atualizacao" => date('Y-m-d h:i:s'),
                            "tpAmb" => (int) $config->ambiente,
                            "razaosocial" => $config->razao_social,
                            "siglaUF" => $config->UF,
                            "cnpj" => $cnpjConfig,
                            "schemes" => "PL_009_V4",
                            "versao" => "4.00",
                            "tokenIBPT" => "AAAAAAA",
                            "CSC" => $config->csc,
                            "CSCid" => $config->csc_id
                        ]);
                    }
                    $xml = $service->montarXmlInutilizacao($inut, (int) $config->ambiente, (string) $config->UF);
                    $inut->xml = $xml;
                    $inut->xml_reconstruido = true;
                    $inut->save();
                    $reconstruidos++;
                } catch (\Exception $e) {
                    $erros[] = "Série {$inut->serie} {$inut->numero_inicio}-{$inut->numero_final}: " . $e->getMessage();
                    continue;
                }
            }

            $nome = \App\Services\NfceConsultaNumero::nomeSerieNumero((int) $inut->serie, (int) $inut->numero_inicio, (int) $inut->numero_final)
                . ($ehConsulta ? '_ja-inutilizada-consulta' : '_inutilizacao') . '_prot' . preg_replace('/\D/', '', (string) $inut->protocolo) . '.xml';
            $zip->addFromString($nome, $xml);
            $xmls[$nome] = $xml;
        }

        // Botao XML de uma linha: um arquivo so sai direto em .xml; faixa enviada em partes sai em ZIP
        if ($request->filled('avulso') && count($xmls) <= 1) {
            $zip->close();
            @unlink($zipPath);
            if (!$xmls) {
                return response($erros ? implode("\n", $erros) : 'Esta faixa não tem XML no sistema.', 404);
            }
            return response(reset($xmls), 200, [
                'Content-Type'        => 'application/xml; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . key($xmls) . '"',
            ]);
        }

        // Resumo para o contador
        $linhas = ["serie;numero_inicial;numero_final;quantidade;protocolo;data_envio;ie;cnpj;xml"];
        foreach ($lista as $inut) {
            $linhas[] = implode(';', [
                $inut->serie, $inut->numero_inicio, $inut->numero_final,
                $inut->numero_final - $inut->numero_inicio + 1,
                $inut->protocolo, (string) $inut->created_at, $inut->ie, $inut->cnpj,
                $inut->status === NfceInutilizacao::STATUS_JA_SEFAZ
                    ? (empty($inut->xml) ? 'sem XML: ja estava inutilizada na SEFAZ' : 'consulta: resposta da SEFAZ com o protocolo')
                    : (empty($inut->xml) ? 'erro' : ($inut->xml_reconstruido ? 'reconstruido pelo protocolo' : 'retorno original SEFAZ')),
            ]);
        }
        $zip->addFromString('resumo_inutilizacoes.csv', "\xEF\xBB\xBF" . implode("\r\n", $linhas));
        if ($erros) {
            $zip->addFromString('erros.txt', implode("\r\n", $erros));
        }
        $zip->close();

        Log::info('[Inutilizacao] ZIP de XML gerado', [
            'faixas' => $lista->count(), 'reconstruidos' => $reconstruidos, 'erros' => count($erros),
        ]);

        $umaFaixa = count($faixas) === 1 && count(reset($faixas)) === 1
            ? '_' . \App\Services\NfceConsultaNumero::nomeSerieNumero((int) key($faixas), reset($faixas)[0][0], reset($faixas)[0][1]) : '';
        $nomeZip = 'inutilizacoes_nfce' . $umaFaixa . ($faixas ? '_selecionadas' : '') . ($ie !== '' ? '_ie' . $ie : '')
            . ($request->filled('serie') ? '_serie' . (int) $request->serie : '') . '_' . date('Ymd_His') . '.zip';
        return response()->download($zipPath, $nomeZip, ['Content-Type' => 'application/zip'])->deleteFileAfterSend(true);
    }

    /**
     * Rotina: preenche IE/CNPJ nas inutilizacoes que ficaram sem (gravadas antes da coluna existir).
     * Por padrao usa o emissor da Config Nota; aceita outra IE e filtro por serie.
     */
    public function preencherIeInutilizacoes(Request $request)
    {
        if (!NfceInutilizacao::temColunaIe()) {
            return response()->json(['ok' => false, 'message' => 'Rode "php artisan migrate" antes (colunas IE/CNPJ).'], 400);
        }

        $emissor = NfceInutilizacao::emissorAtual();
        $ie = preg_replace('/\D/', '', (string) ($request->ie ?: $emissor['ie']));
        $cnpj = preg_replace('/\D/', '', (string) $request->cnpj);
        if ($cnpj === '' && $ie === $emissor['ie']) {
            $cnpj = $emissor['cnpj'];
        }
        if (strlen($ie) < 6) {
            return response()->json(['ok' => false, 'message' => 'Informe uma Inscrição Estadual válida.'], 400);
        }

        $q = NfceInutilizacao::where(function ($w) { $w->whereNull('ie')->orWhere('ie', ''); });
        if ($request->filled('serie')) {
            $q->where('serie', (int) $request->serie);
        }
        // opcional: so as inutilizacoes que cruzam estas faixas (lista "inicio-fim" ou inicio/fim)
        $faixas = [];
        if ($request->filled('inicio') && $request->filled('fim')) {
            $faixas[] = [(int) $request->inicio, (int) $request->fim];
        }
        foreach ((array) $request->input('faixas', []) as $f) {
            if (preg_match('/^(\d+)-(\d+)$/', (string) $f, $m)) {
                $faixas[] = [(int) $m[1], (int) $m[2]];
            }
        }
        if ($faixas) {
            $q->where(function ($w) use ($faixas) {
                foreach ($faixas as [$a, $b]) {
                    $w->orWhere(function ($x) use ($a, $b) {
                        $x->where('numero_inicio', '<=', $b)->where('numero_final', '>=', $a);
                    });
                }
            });
        }

        $dados = ['ie' => $ie];
        if ($cnpj !== '') {
            $dados['cnpj'] = $cnpj;
        }
        $total = $q->update($dados);

        return response()->json([
            'ok'      => true,
            'total'   => $total,
            'message' => $total . ' inutilização(ões) atualizada(s) com a IE ' . $ie
                . ($request->filled('serie') ? ' (série ' . (int) $request->serie . ')' : '') . '.',
        ]);
    }

    /**
     * Situacao de um numero de NFC-e pela serie e numero: inutilizado, autorizado, cancelado...
     * gravar=1 grava a chave na venda que ficou sem ela (a consulta e refeita aqui, nao vem da tela).
     */
    public function consultarNumeroNfce(Request $request)
    {
        @set_time_limit(120);
        $serie = (int) $request->serie;
        $numero = (int) $request->numero;
        $config = ConfigNota::first();
        if (!$config) {
            return response()->json(['ok' => false, 'message' => 'Configuração fiscal não encontrada.'], 400);
        }
        if (!$request->filled('serie') || $serie < 0 || $serie > 999 || $numero < 1 || $numero > 999999999) {
            return response()->json(['ok' => false, 'message' => 'Informe a série e o número da NFC-e.'], 400);
        }
        try {
            $brutos = [];
            [$consulta, $cnpj, $ie] = $this->criarConsultaNumero($request, $config, $brutos);
            $res = $consulta->consultar($serie, $numero, $cnpj, $ie);
            if ($res['chave'] && $res['situacao'] !== 'indefinida') {
                NfceInutilizacao::salvarConsultaUsado($serie, $numero, $ie, $res['protocolo'],
                    \App\Services\NfceConsultaNumero::retornoConsulta($brutos[$res['chave']] ?? ''));
            }
            if ($request->filled('gravar')) {
                $res = $consulta->gravarChave($res);
            }
            // nota que nao esta em nenhuma venda daqui: marca o numero como usado, para nao ser inutilizado
            if ($request->filled('gravar') && $res['chave'] && $res['situacao'] !== 'indefinida' && empty($res['gravada'])) {
                NfceInutilizacao::registrarUsado($serie, $numero, NfceInutilizacao::dadosEmissor($ie, $cnpj));
                NfceInutilizacao::salvarConsultaUsado($serie, $numero, $ie, $res['protocolo'],
                    \App\Services\NfceConsultaNumero::retornoConsulta($brutos[$res['chave']] ?? ''));
            }
            $res['tem_xml'] = $res['chave'] && $this->xmlCompletoNfce($res['chave'], $res['venda']['id'] ?? 0) !== null;
            return response()->json(array_merge(['ok' => true], $res));
        } catch (\Throwable $e) {
            Log::error('[NFC-e] consulta por numero', ['serie' => $serie, 'numero' => $numero, 'erro' => $e->getMessage()]);
            return response()->json(['ok' => false, 'message' => 'Não foi possível consultar: ' . $e->getMessage()], 500);
        }
    }

    /**
     * XML das NFC-e achadas por serie e numero. itens = [{serie, numero}] (ate 50).
     * Para cada nota: o XML original, se estiver neste servidor, e a resposta da SEFAZ
     * (retConsSitNFe com o protocolo). Nada e remontado: a nota so vale com a assinatura original.
     */
    public function xmlNumerosNfce(Request $request)
    {
        @set_time_limit(300);
        $config = ConfigNota::first();
        if (!$config) {
            return response('Configuração fiscal não encontrada.', 400);
        }
        $itens = array_slice((array) json_decode((string) $request->itens, true), 0, 50);
        $zipPath = null;
        try {
            $brutos = [];
            [$consulta, $cnpj, $ie] = $this->criarConsultaNumero($request, $config, $brutos);
            $arquivos = [];
            $csv = ['serie;numero;situacao;serie_na_chave;numero_na_chave;chave;protocolo;data_autorizacao;valor_venda;xml_completo'];
            foreach ($itens as $i => $item) {
                $serie = (int) ($item['serie'] ?? -1);
                $numero = (int) ($item['numero'] ?? 0);
                if ($serie < 0 || $serie > 999 || $numero < 1 || $numero > 999999999) {
                    continue;
                }
                if ($i > 0) {
                    usleep(500000); // a SEFAZ bloqueia excesso de consultas
                }
                $r = $consulta->consultar($serie, $numero, $cnpj, $ie);
                $completo = null;
                if ($r['chave']) {
                    $completo = $this->xmlCompletoNfce($r['chave'], $r['venda']['id'] ?? 0);
                    if ($completo !== null) {
                        $arquivos['xml_completo/' . \App\Services\NfceConsultaNumero::nomeArquivo($r['chave'])] = $completo;
                    }
                    $resposta = \App\Services\NfceConsultaNumero::retornoConsulta($brutos[$r['chave']] ?? '');
                    if ($resposta !== null) {
                        $arquivos['consulta_sefaz/' . \App\Services\NfceConsultaNumero::nomeArquivo($r['chave'], 'consulta')] = $resposta;
                    }
                }
                $csv[] = implode(';', [
                    $serie, $numero, $r['situacao'], $r['conferido']['serie'] ?? '', $r['conferido']['numero'] ?? '', $r['chave'] ? "'" . $r['chave'] : '', $r['protocolo'] ? "'" . $r['protocolo'] : '',
                    $r['data'], $r['venda'] ? number_format($r['venda']['valor'], 2, ',', '') : '', $completo !== null ? 'sim' : 'nao',
                ]);
            }
            if (!$arquivos) {
                return response('Nenhuma NFC-e encontrada na SEFAZ para os números escolhidos.', 404);
            }

            $zipPath = tempnam(sys_get_temp_dir(), 'nfce');
            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::OVERWRITE) !== true) {
                throw new \Exception('não foi possível criar o ZIP');
            }
            foreach ($arquivos as $nome => $conteudo) {
                $zip->addFromString($nome, $conteudo);
            }
            $zip->addFromString('resumo.csv', "\xEF\xBB\xBF" . implode("\r\n", $csv));
            $zip->close();
            return response()->download($zipPath, 'nfce_consultadas_' . (count($itens) === 1 ? \App\Services\NfceConsultaNumero::nomeSerieNumero((int) $itens[0]['serie'], (int) $itens[0]['numero']) . '_' : '') . date('Ymd_His') . '.zip', ['Content-Type' => 'application/zip'])
                ->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            if ($zipPath) {
                @unlink($zipPath);
            }
            Log::error('[NFC-e] xml por numero', ['erro' => $e->getMessage()]);
            return response('Não foi possível gerar: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Um ZIP so com tudo das faixas escolhidas: XML das inutilizacoes e das NFC-e (autorizadas e
     * canceladas). Usa apenas o que ja esta gravado aqui; nao consulta a SEFAZ.
     */
    public function exportarXmlGeral(Request $request)
    {
        @set_time_limit(600);
        $config = ConfigNota::first();
        if (!$config) {
            return response('Configuração fiscal não encontrada.', 400);
        }
        $faixas = [];
        foreach ((array) json_decode((string) $request->faixas, true) as $f) {
            $ini = (int) ($f['inicio'] ?? 0);
            $fim = (int) ($f['fim'] ?? 0);
            if ($ini > 0 && $fim >= $ini) {
                $faixas[] = ['serie' => (int) ($f['serie'] ?? 0), 'inicio' => $ini, 'fim' => $fim];
            }
        }
        if (!$faixas) {
            return response('Nenhuma faixa escolhida.', 400);
        }
        $cnpj = preg_replace('/\D/', '', (string) $request->cnpj_emissor);
        if (strlen($cnpj) !== 14) {
            $cnpj = preg_replace('/\D/', '', (string) $config->cnpj);
        }
        $ie = preg_replace('/\D/', '', (string) $request->ie_emissor);

        $zipPath = null;
        $inutPath = null;
        try {
            // 1) inutilizacoes: mesmo ZIP do botao proprio, numa pasta
            $soNotas = (bool) $request->so_notas;
            $parte = $soNotas ? response('', 404)
                : $this->xmlInutilizacoes(Request::create('/', 'POST', ['ie' => $ie, 'faixas' => json_encode($faixas)]));
            if ($parte instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse) {
                $inutPath = $parte->getFile()->getPathname();
            } elseif ($parte->getStatusCode() !== 404) { // 404 = nenhuma inutilizacao nestas faixas
                throw new \Exception($parte->getContent());
            }

            $zipPath = tempnam(sys_get_temp_dir(), 'geral');
            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::OVERWRITE) !== true) {
                throw new \Exception('não foi possível criar o ZIP');
            }
            $total = 0;
            $semXml = 0;
            if ($inutPath) {
                $zi = new \ZipArchive();
                if ($zi->open($inutPath) !== true) {
                    throw new \Exception('não foi possível ler os XMLs das inutilizações');
                }
                for ($i = 0; $i < $zi->numFiles; $i++) {
                    $zip->addFromString('inutilizacoes/' . $zi->getNameIndex($i), (string) $zi->getFromIndex($i));
                    $total++;
                }
                $zi->close();
            }

            // 2) notas com chave gravada na venda
            $csv = ['serie;numero;situacao;chave;protocolo;data_venda;valor;xml_completo'];
            $porNumero = $this->vendasComNumeroNfce($faixas);
            ksort($porNumero);
            $vistas = [];
            foreach ($porNumero as $numero => $vendas) {
                foreach ($vendas as $v) {
                    $estado = strtoupper($v['estado']);
                    if (isset($vistas[$v['chave']]) || !in_array($estado, ['APROVADO', 'CANCELADO'], true)
                        || substr($v['chave'], 6, 14) !== $cnpj || !$this->numeroNasFaixas($v['serie'], $numero, $faixas)) {
                        continue;
                    }
                    $vistas[$v['chave']] = true;
                    $xml = $this->xmlCompletoNfce($v['chave'], $v['tabela'] === 'venda_caixas' ? (int) $v['id'] : 0);
                    $semXml += $xml === null ? 1 : 0;
                    if ($xml !== null) {
                        $zip->addFromString(($estado === 'CANCELADO' ? 'notas_canceladas/' : 'notas/') . \App\Services\NfceConsultaNumero::nomeArquivo($v['chave']), $xml);
                    }
                    if ($estado === 'CANCELADO') {
                        foreach ([public_path('xml_nfce_cancelada/'), public_path('public/xml_nfce_cancelada/')] as $dir) {
                            if (is_file($dir . $v['chave'] . '.xml')) {
                                $zip->addFromString('notas_canceladas/' . \App\Services\NfceConsultaNumero::nomeArquivo($v['chave'], 'cancelamento'), (string) file_get_contents($dir . $v['chave'] . '.xml'));
                                break;
                            }
                        }
                    }
                    $prot = $xml !== null && preg_match('#<nProt>(\d+)</nProt>#', $xml, $m) ? $m[1] : '';
                    $csv[] = implode(';', [
                        $v['serie'], $numero, $estado, "'" . $v['chave'], $prot !== '' ? "'" . $prot : '', $v['data'],
                        number_format($v['valor'], 2, ',', ''), $xml !== null ? 'sim' : 'nao encontrado neste servidor',
                    ]);
                    $total++;
                }
            }

            // 3) numeros ja usados: resposta salva da SEFAZ, e aviso dos que faltam consultar
            foreach (NfceInutilizacao::usadosSefaz($ie !== '' ? $ie : null) as $k => $u) {
                [$serie, $numero] = array_map('intval', explode('-', $k));
                if (!$this->numeroNasFaixas($serie, $numero, $faixas)) {
                    continue;
                }
                $c = \App\Services\NfceConsultaNumero::daConsultaSalva($u['xml'], $serie, $numero);
                if ($c) {
                    $zip->addFromString('consulta_sefaz/' . \App\Services\NfceConsultaNumero::nomeArquivo($c['chave'], 'consulta'), $u['xml']);
                    $total++;
                }
                if ($c ? !isset($vistas[$c['chave']]) : !$this->numeroTemNota($vistas, $cnpj, $serie, $numero)) {
                    $csv[] = implode(';', [
                        $serie, $numero, $c ? $c['situacao'] : 'usado na SEFAZ: falta consultar', $c ? "'" . $c['chave'] : '',
                        $c && $c['protocolo'] ? "'" . $c['protocolo'] : '', '', '', $c ? 'chave nao esta na venda' : 'nao',
                    ]);
                    $total++;
                }
            }

            if (!$total) {
                $zip->addFromString('vazio.txt', '');
                $zip->close();
                @unlink($zipPath);
                return response('Nenhuma inutilização ou nota nas faixas escolhidas.', 404);
            }
            if (count($csv) > 1) {
                $zip->addFromString('resumo_notas.csv', "\xEF\xBB\xBF" . implode("\r\n", $csv));
            }
            if (!$zip->close()) {
                throw new \Exception('não foi possível gravar o ZIP');
            }
            return response()->download($zipPath, ($soNotas ? 'xml_notas_' : 'xml_geral_') . (count($faixas) === 1 ? \App\Services\NfceConsultaNumero::nomeSerieNumero($faixas[0]['serie'], $faixas[0]['inicio'], $faixas[0]['fim']) . '_' : '') . $cnpj . '_' . date('Ymd_His') . '.zip', ['Content-Type' => 'application/zip', 'X-Notas-Sem-Xml' => (string) $semXml])
                ->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            if ($zipPath) {
                @unlink($zipPath);
            }
            Log::error('[NFC-e] exportar XML geral', ['erro' => $e->getMessage()]);
            return response('Não foi possível exportar: ' . $e->getMessage(), 500);
        } finally {
            if ($inutPath) {
                @unlink($inutPath);
            }
        }
    }

    private function numeroNasFaixas(int $serie, int $numero, array $faixas): bool
    {
        foreach ($faixas as $f) {
            if ($f['serie'] === $serie && $numero >= $f['inicio'] && $numero <= $f['fim']) {
                return true;
            }
        }
        return false;
    }

    private function numeroTemNota(array $chaves, string $cnpj, int $serie, int $numero): bool
    {
        $miolo = $cnpj . '65' . str_pad((string) $serie, 3, '0', STR_PAD_LEFT) . str_pad((string) $numero, 9, '0', STR_PAD_LEFT);
        foreach ($chaves as $chave => $x) {
            if (substr((string) $chave, 6, 28) === $miolo) {
                return true;
            }
        }
        return false;
    }

    /** Devolve [NfceConsultaNumero, cnpj, ie]. $brutos recebe a resposta original por chave consultada. */
    private function criarConsultaNumero(Request $request, $config, array &$brutos = []): array
    {
        $cnpj = preg_replace('/\D/', '', (string) $request->cnpj_emissor);
        if (strlen($cnpj) !== 14) {
            $cnpj = preg_replace('/\D/', '', (string) $config->cnpj);
        }
        $ie = preg_replace('/\D/', '', (string) $request->ie_emissor);

        // o NFCeService liga display_errors ao carregar, o que sujaria a resposta
        $nivel = error_reporting();
        $display = (string) ini_get('display_errors');
        try {
            $nfce = new \App\Services\NFCeService([
                "atualizacao" => date('Y-m-d h:i:s'),
                "tpAmb" => (int) $config->ambiente,
                "razaosocial" => $config->razao_social,
                "siglaUF" => $config->UF,
                "cnpj" => $cnpj,
                "schemes" => "PL_009_V4",
                "versao" => "4.00",
                "tokenIBPT" => "AAAAAAA",
                "CSC" => $config->csc,
                "CSCid" => $config->csc_id
            ]);
        } finally {
            error_reporting($nivel);
            ini_set('display_errors', $display);
        }

        $consulta = new \App\Services\NfceConsultaNumero(function ($chave) use ($nfce, &$brutos) {
            $xml = (string) $nfce->consultarNFCeRetXML((object) ['chave' => $chave]);
            $brutos[$chave] = $xml;
            return $xml === '' ? [] : (new \NFePHP\NFe\Common\Standardize($xml))->toArray();
        }, (string) $config->UF);

        return [$consulta, $cnpj, $ie !== '' ? $ie : null];
    }

    /** XML original (assinado) da NFC-e gravado neste servidor, se existir e for mesmo desta chave. */
    private function xmlCompletoNfce(string $chave, int $vendaId = 0): ?string
    {
        // com SERVIDOR_WEB=1 o sistema pode ter gravado em public/public/xml_nfce
        foreach ([public_path('xml_nfce/'), public_path('public/xml_nfce/'), base_path('xml_nfce/')] as $dir) {
            foreach (array_filter([$chave, $vendaId ?: null]) as $nome) {
                $xml = is_file($dir . $nome . '.xml') ? (string) @file_get_contents($dir . $nome . '.xml') : '';
                if (\App\Services\NfceConsultaNumero::xmlConfere($xml, $chave)) {
                    return $xml;
                }
            }
        }
        return null;
    }

    public function gravarInutilizadosNfce(Request $request)
    {
        $serie        = (int) $request->serie;
        $ano          = (int) $request->ano;
        $justificativa = (string) $request->justificativa;
        $intervalos   = $request->intervalos ?? [];

        if (!$serie || !$ano || strlen($justificativa) < 15) {
            return response()->json(['ok' => false, 'message' => 'Informe serie, ano e justificativa (minimo 15 caracteres).'], 400);
        }

        if (empty($intervalos)) {
            return response()->json(['ok' => false, 'message' => 'Nenhum intervalo informado.'], 400);
        }

        $gravados = 0;
        foreach ($intervalos as $intervalo) {
            $inicio = (int) ($intervalo['inicio'] ?? 0);
            $fim    = (int) ($intervalo['fim'] ?? 0);
            if ($inicio < 1 || $fim < $inicio) {
                continue;
            }
            NfceInutilizacao::create(array_merge([
                'serie'         => $serie,
                'numero_inicio' => $inicio,
                'numero_final'  => $fim,
                'ano'           => $ano,
                'justificativa' => $justificativa,
                'status'        => 'inutilizado',
            ], NfceInutilizacao::dadosEmissor(
                $request->filled('ie_emissor') ? (string) $request->ie_emissor : null,
                $request->filled('cnpj_emissor') ? (string) $request->cnpj_emissor : null
            )));
            $gravados++;
        }

        return response()->json([
            'ok'      => true,
            'message' => $gravados . ' intervalo(s) gravado(s) como inutilizado(s).',
        ]);
    }

    /**
     * Vendas (PDV e venda normal) que ja usam algum numero de NFC-e das faixas.
     * Retorna [numero => [[tabela, id, estado, serie], ...]].
     */
    /**
     * NFC-e do sistema por numero: so vendas COM chave de NFC-e (modelo 65).
     * Serie e numero vem da propria chave; a faixa compara serie + numero.
     * Venda sem chave nao gerou NFC-e, entao nao entra.
     */
    private function vendasComNumeroNfce(array $ranges): array
    {
        if (empty($ranges)) {
            return [];
        }

        $min = min(array_column($ranges, 'inicio'));
        $max = max(array_column($ranges, 'fim'));

        $out = [];
        foreach (['venda_caixas', 'vendas'] as $tabela) {
            try {
                $rows = DB::table($tabela)
                    ->whereRaw('LENGTH(chave) = 44')
                    ->whereRaw("SUBSTRING(chave, 21, 2) = '65'")
                    ->whereRaw('CAST(SUBSTRING(chave, 26, 9) AS UNSIGNED) BETWEEN ? AND ?', [$min, $max])
                    ->get(['id', 'estado', 'chave', 'created_at', 'valor_total']);
            } catch (\Exception $e) {
                continue;
            }

            foreach ($rows as $row) {
                $chave = (string) $row->chave;
                $numero = (int) substr($chave, 25, 9);
                $out[$numero][] = [
                    'tabela' => $tabela,
                    'id'     => $row->id,
                    'serie'  => (int) substr($chave, 22, 3),
                    'numero' => $numero,
                    'estado' => (string) $row->estado,
                    'data'   => $row->created_at ? date('d/m/Y H:i', strtotime((string) $row->created_at)) : null,
                    'chave'  => $chave,
                    'valor'  => (float) $row->valor_total,
                    // NFC-e de PDV ainda nao autorizada: pode ser enviada de novo com a mesma chave
                    'pode_reenviar' => $tabela === 'venda_caixas'
                        && !in_array(strtoupper((string) $row->estado), ['APROVADO', 'REJEITADO', 'CANCELADO'], true),
                ];
            }
        }

        return $out;
    }

    private function verificarJaInutilizados(array $numbers, array $series, ?string $ieEmissor = null): array
    {
        if (empty($numbers)) {
            return [];
        }

        $min = min($numbers);
        $max = max($numbers);

        $query = NfceInutilizacao::doEmissorAtual($ieEmissor)->where('numero_inicio', '<=', $max)
            ->where('numero_final', '>=', $min);

        if (!empty($series)) {
            $query->whereIn('serie', $series);
        }

        // junta as faixas que se cruzam, para percorrer numeros e faixas uma vez so
        // (comparar cada numero com cada faixa estourava o tempo com faixas grandes)
        $juntas = [];
        foreach ($query->orderBy('numero_inicio')->toBase()->get(['numero_inicio', 'numero_final']) as $r) {
            $ini = (int) $r->numero_inicio;
            $fim = (int) $r->numero_final;
            $ult = count($juntas) - 1;
            if ($ult >= 0 && $ini <= $juntas[$ult][1] + 1) {
                $juntas[$ult][1] = max($juntas[$ult][1], $fim);
            } else {
                $juntas[] = [$ini, $fim];
            }
        }

        $jaInutilizados = [];
        $pos = 0;
        $total = count($juntas);
        sort($numbers, SORT_NUMERIC);
        foreach ($numbers as $number) {
            while ($pos < $total && $juntas[$pos][1] < $number) {
                $pos++;
            }
            if ($pos >= $total) {
                break;
            }
            if ($number >= $juntas[$pos][0]) {
                $jaInutilizados[] = $number;
            }
        }

        return $jaInutilizados;
    }

    private function extrairTextoArquivoInutilizacao(string $content, string $extension, string $path = ''): string
    {
        if ($extension !== 'pdf') {
            return $content;
        }

        $pdftotext = $this->extrairPdfComPdftotext($path);
        if ($pdftotext !== '') {
            return $pdftotext;
        }

        $text = $content;

        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $content, $matches)) {
            foreach ($matches[1] as $stream) {
                $decoded = @gzuncompress(trim($stream));
                if ($decoded === false) {
                    $decoded = @gzdecode(trim($stream));
                }
                if ($decoded !== false) {
                    $text .= "\n" . $decoded;
                }
            }
        }

        $text = preg_replace('/\\\\([0-7]{3})/', ' ', $text);
        $text = preg_replace('/[^0-9A-Za-zÀ-ÿ\.\,\;\:\-\s\/]/u', ' ', $text);

        return (string) $text;
    }

    private function extrairPdfComPdftotext(string $path): string
    {
        if ($path === '' || !is_file($path)) {
            return '';
        }

        $candidates = [
            'C:\\laragon\\bin\\git\\mingw64\\bin\\pdftotext.exe',
            'pdftotext',
        ];

        $tmp = tempnam(sys_get_temp_dir(), 'nfce_pdf_');
        if ($tmp === false) {
            return '';
        }

        foreach ($candidates as $binary) {
            @unlink($tmp);

            $command = '"' . $binary . '" -layout -enc UTF-8 '
                . escapeshellarg($path) . ' '
                . escapeshellarg((string) $tmp);

            $output = [];
            $exitCode = 1;
            @exec($command, $output, $exitCode);

            if ($exitCode === 0 && is_file($tmp)) {
                $text = @file_get_contents($tmp);
                if (is_string($text) && trim($text) !== '') {
                    @unlink($tmp);
                    return $text;
                }
            }
        }

        @unlink($tmp);

        return '';
    }

    private function extrairNumerosInutilizacao(string $text): array
    {
        $numbers = [];
        $series = [];
        $ranges = [];
        $naoLidas = []; // linhas com numero que nao batem com nenhum formato
        $colunas = null;
        $incluir = function (int $start, int $end, int $serie) use (&$numbers, &$series, &$ranges) {
            for ($number = $start; $number <= $end; $number++) {
                $numbers[$number] = $number;
            }
            $series[$serie] = $serie;
            $ranges[$serie . '-' . $start . '-' . $end] = ['inicio' => $start, 'fim' => $end, 'serie' => $serie];
        };

        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            // Cabecalho com os nomes das colunas (inicial;final;serie;especie, em qualquer ordem)
            $campos = array_map('trim', preg_split('/[;,|\t]/', $line));
            if (!preg_match('/\d/', $line) && count($campos) >= 3) {
                $mapa = [];
                foreach ($campos as $pos => $nome) {
                    foreach (['inicio' => '/inici/i', 'fim' => '/fina|^fim/i', 'serie' => '/s.{1,2}rie/i', 'especie' => '/esp.{1,2}cie|modelo/i'] as $k => $re) {
                        if (!isset($mapa[$k]) && preg_match($re, $nome)) {
                            $mapa[$k] = $pos;
                        }
                    }
                }
                $colunas = isset($mapa['inicio'], $mapa['fim'], $mapa['serie']) ? $mapa : $colunas;
                continue;
            }
            if ($colunas && count($campos) > max($colunas)) {
                $start = $campos[$colunas['inicio']];
                $end = $campos[$colunas['fim']];
                $serie = $campos[$colunas['serie']];
                $especie = isset($colunas['especie']) ? $campos[$colunas['especie']] : '';
                if (preg_match('/^\d{1,9}$/', $start) && preg_match('/^\d{1,9}$/', $end) && preg_match('/^\d{1,3}$/', $serie)
                    && (int) $start > 0 && (int) $end >= (int) $start && (int) $end - (int) $start < 100000
                    && ($especie === '' || preg_match('/nf[\s-]*c|65/i', $especie))) {
                    $incluir((int) $start, (int) $end, (int) $serie);
                } elseif (trim($line) !== '') {
                    $naoLidas[] = trim($line);
                }
                continue;
            }
            // Anexo I da notificacao SEFAZ-MT: SERIE INICIAL FINAL QUANT_PULO
            // (aceita ; , tab ou espaco). Valida pela quantidade para nao confundir colunas.
            if (preg_match('/^\s*(\d{1,4})[\s;,|]+(\d{1,9})[\s;,|]+(\d{1,9})[\s;,|]+(\d{1,9})[\s;,|]*$/', $line, $match)) {
                $serie = (int) $match[1];
                $start = (int) $match[2];
                $end   = (int) $match[3];
                $qtd   = (int) $match[4];

                if ($start > 0 && $end >= $start && ($end - $start + 1) === $qtd && $qtd <= 100000) {
                    for ($number = $start; $number <= $end; $number++) {
                        $numbers[$number] = $number;
                    }
                    $series[$serie] = $serie;
                    $ranges[$serie . '-' . $start . '-' . $end] = [
                        'inicio' => $start,
                        'fim'    => $end,
                        'serie'  => $serie,
                    ];
                    continue;
                }
            }

            // Faixa digitada: "150 a 158", "150-158", "150 ate 158"
            if (preg_match('/^\s*(\d{1,9})(?:\s*(?:a|ao|ate|até|-)\s*(\d{1,9}))?\s*$/iu', $line, $match)) {
                $start = (int) $match[1];
                $end   = isset($match[2]) && $match[2] !== '' ? (int) $match[2] : $start;
                if ($start > 0 && $end >= $start && ($end - $start) < 100000) {
                    for ($number = $start; $number <= $end; $number++) {
                        $numbers[$number] = $number;
                    }
                    $ranges['x-' . $start . '-' . $end] = [
                        'inicio' => $start,
                        'fim'    => $end,
                        'serie'  => null,
                    ];
                    continue;
                }
            }

            // Relatorio "Notas nao lancadas": INICIAL FINAL SERIE ESPECIE (NFC-e / nfc eletronica)
            if (preg_match('/^\s*(\d{1,9})[\s;,|]+(\d{1,9})[\s;,|]+(\d{1,3})[\s;,|]+nf[\s-]*c/i', $line, $match)) {
                if ((int) $match[1] > 0 && (int) $match[2] >= (int) $match[1] && (int) $match[2] - (int) $match[1] < 100000) {
                    $incluir((int) $match[1], (int) $match[2], (int) $match[3]);
                    continue;
                }
            }

            if (preg_match('/\d/', $line)) {
                $naoLidas[] = trim($line);
            }
        }

        if (!empty($numbers)) {
            sort($numbers, SORT_NUMERIC);
            sort($series, SORT_NUMERIC);

            $ranges = array_values($ranges);
            usort($ranges, function ($a, $b) {
                return [$a['serie'], $a['inicio']] <=> [$b['serie'], $b['inicio']];
            });

            return [
                'numbers' => array_values($numbers),
                'series' => array_values($series),
                'ranges' => $ranges,
                'nao_lidas' => $naoLidas,
            ];
        }

        if (stripos($text, '%PDF-') !== false) {
            return [
                'numbers' => [],
                'series' => [],
                'ranges' => [],
            ];
        }

        // So aceita lista simples de numeros (150, 151, 152). Linha com texto ou fora de ordem pode ser
        // tabela com serie no meio: adivinhar aqui ja fez inutilizar numero na serie errada
        foreach ($naoLidas as $linha) {
            preg_match_all('/\d+/', $linha, $m);
            $ordem = array_map('intval', $m[0]);
            $certa = array_values(array_unique($ordem));
            sort($certa, SORT_NUMERIC);
            if (preg_match('/[^\d\s;,|]/', $linha) || $ordem !== $certa) {
                return ['numbers' => [], 'series' => [], 'ranges' => [], 'nao_lidas' => $naoLidas];
            }
        }

        preg_match_all('/\b\d{1,9}\b/', $text, $matches);

        foreach ($matches[0] ?? [] as $number) {
            $value = (int) $number;
            if ($value < 1 || $value > 999999999) {
                continue;
            }

            $numbers[$value] = $value;
        }

        sort($numbers, SORT_NUMERIC);
        $numbers = array_values($numbers);

        // Sem o layout da notificacao: agrupa numeros consecutivos em faixas
        foreach ($numbers as $number) {
            $last = count($ranges) - 1;
            if ($last >= 0 && $ranges[$last]['fim'] === $number - 1) {
                $ranges[$last]['fim'] = $number;
                continue;
            }
            $ranges[] = ['inicio' => $number, 'fim' => $number, 'serie' => null];
        }

        return [
            'numbers' => $numbers,
            'series' => [],
            'ranges' => $ranges,
        ];
    }
}
