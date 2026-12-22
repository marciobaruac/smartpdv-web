@extends('default.layout')
@section('content')
<div class="card card-custom gutter-b">
	<div class="card-body">

		<div class="" id="kt_user_profile_aside" style="margin-left: 10px; margin-right: 10px;">

			<input type="hidden" id="_token" value="{{ csrf_token() }}">
			<form method="get" action="/vendas/filtro">
				<div class="row align-items-center">

					<div class="form-group col-lg-3 col-md-4 col-sm-6">
						<label class="col-form-label">Cliente</label>
						<div class="">
							<div class="input-group">
								<input type="text" name="cliente" class="form-control" value="{{{isset($cliente) ? $cliente : ''}}}" />
							</div>
						</div>
					</div>

					<div class="form-group col-lg-2 col-md-4 col-sm-6">
						<label class="col-form-label">Data Inicial</label>
						<div class="">
							<div class="input-group date">
								<input type="text" name="data_inicial" class="form-control" readonly value="{{{isset($dataInicial) ? $dataInicial : ''}}}" id="kt_datepicker_3" />
								<div class="input-group-append">
									<span class="input-group-text">
										<i class="la la-calendar"></i>
									</span>
								</div>
							</div>
						</div>
					</div>

					<div class="form-group col-lg-2 col-md-4 col-sm-6">
						<label class="col-form-label">Data Final</label>
						<div class="">
							<div class="input-group date">
								<input type="text" name="data_final" class="form-control" readonly value="{{{isset($dataFinal) ? $dataFinal : ''}}}" id="kt_datepicker_3" />
								<div class="input-group-append">
									<span class="input-group-text">
										<i class="la la-calendar"></i>
									</span>
								</div>
							</div>
						</div>
					</div>

					<div class="form-group col-lg-2 col-md-4 col-sm-6">
						<label class="col-form-label">Estado</label>
						<div class="">
							<div class="input-group date">
								<select class="custom-select form-control" id="estado" name="estado">
									<option @if(isset($estado) && $estado=='TODOS' ) selected @endif value="TODOS">TODOS</option>
									<option @if(isset($estado) && $estado=='DISPONIVEL' ) selected @endif value="DISPONIVEL">DISPONIVEIS</option>
									<option @if(isset($estado) && $estado=='REJEITADO' ) selected @endif value="REJEITADO">REJEITADAS</option>
									<option @if(isset($estado) && $estado=='CANCELADO' ) selected @endif value="CANCELADO">CANCELADAS</option>
									<option @if(isset($estado) && $estado=='APROVADO' ) selected @endif value="APROVADO">APROVADAS</option>

								</select>
							</div>
						</div>
					</div>

					<div class="col-lg-2 col-xl-2 mt-2 mt-lg-0">
						<button style="margin-top: 15px;" class="btn btn-light-primary px-6 font-weight-bold">Pesquisa</button>
					</div>
				</div>
			</form>
			<br>
			<h4>Lista de Vendas</h4>

			<label>Registros: <strong class="text-success">{{sizeof($vendas)}}</strong></label>
			<div class="row">
				<div class="form-group col-lg-3 col-md-4 col-sm-6">
					<a href="/vendas/nova" class="btn btn-success">
						<i class="la la-plus"></i>
						Nova Venda
					</a>
				</div>
			</div>


		</div>

		<div class="row">
			<div class="col-sm-12 col-lg-12 col-md-12 col-xl-12">

				<div class="wizard wizard-3" id="kt_wizard_v3" data-wizard-state="between" data-wizard-clickable="true">
					<!--begin: Wizard Nav-->

					<div class="wizard-nav">

						<div class="wizard-steps px-8 py-8 px-lg-15 py-lg-3">
							<!--begin::Wizard Step 1 Nav-->
							<div class="wizard-step" data-wizard-type="step" data-wizard-state="done">

								<div class="wizard-label">
									<table class="table table-bordered yajra-datatable">
										<h3 class="wizard-title">
											<span>
												<i style="font-size: 40px" class="la la-table"></i>
												Tabela
											</span>
										</h3>
									</table>
									<div class="wizard-bar"></div>
								</div>
							</div>
							<!--end::Wizard Step 1 Nav-->
							<!--begin::Wizard Step 2 Nav-->
							<div class="wizard-step" data-wizard-type="step" data-wizard-state="current">
								<div class="wizard-label" id="grade">
									<h3 class="wizard-title">
										<span>
											<i style="font-size: 40px" class="la la-tablet"></i>
											Grade
										</span>
									</h3>
									<div class="wizard-bar"></div>
								</div>
							</div>

						</div>
					</div>


					<div class="col-sm-12 col-lg-12 col-md-12 col-xl-12">

						<!--begin: Wizard Form-->
						<form class="form fv-plugins-bootstrap fv-plugins-framework" id="kt_form">
							<!--begin: Wizard Step 1-->
							<div class="pb-5" data-wizard-type="step-content">

								<!-- Inicio da tabela -->

								<div class="col-sm-12 col-lg-12 col-md-12 col-xl-12">
									<div class="row">
										<div class="col-xl-12">

											<div id="kt_datatable" class="datatable datatable-bordered datatable-head-custom datatable-default datatable-primary datatable-loaded">

												<table class="datatable-table" style="max-width: 100%; overflow: scroll">
													<thead class="datatable-head">
														<tr class="datatable-row" style="left: 0px;">
															<th data-field="OrderID" class="datatable-cell datatable-cell-sort"><span style="width: 60px;">#</span></th>
															<th data-field="OrderID" class="datatable-cell datatable-cell-sort"><span style="width: 70px;">ID</span></th>
															<th data-field="OrderID" class="datatable-cell datatable-cell-sort"><span style="width: 200px;">Cliente</span></th>
															<th data-field="Country" class="datatable-cell datatable-cell-sort"><span style="width: 100px;">Data</span></th>
															<th data-field="ShipDate" class="datatable-cell datatable-cell-sort"><span style="width: 100px;">Tipo de pagamento</span></th>

															<th data-field="CompanyName" class="datatable-cell datatable-cell-sort"><span style="width: 100px;">Status</span></th>

															<th data-field="CompanyName" class="datatable-cell datatable-cell-sort"><span style="width: 100px;">NF-e</span></th>
															<th data-field="CompanyName" class="datatable-cell datatable-cell-sort"><span style="width: 100px;">NFc-e</span></th>

															<th data-field="CompanyName" class="datatable-cell datatable-cell-sort"><span style="width: 100px;">Usuário</span></th>
															<th data-field="CompanyName" class="datatable-cell datatable-cell-sort"><span style="width: 100px;">Valor</span></th>
															<!-- <th data-field="CompanyName" class="datatable-cell datatable-cell-sort"><span style="width: 100px;">Pedido Ecommerce</span></th>-->
															<th data-field="CompanyName" class="datatable-cell datatable-cell-sort"><span style="width: 280px;">Ações teste</span></th>
														</tr>
													</thead>

													<tbody id="body" class="datatable-body">
														<?php $total = 0; ?>
														@foreach($vendas as $v)

														<tr class="datatable-row">
															<td id="checkbox">

																@if(!$v->status)
																<p style="width: 70px;">
																	<input type="checkbox" class="check" id="test_{{$v->id}}" />
																	<label for="test_{{$v->id}}"></label>
																</p>
																@endif

															</td>
															<td class="datatable-cell"><span class="codigo" style="width: 70px;" id="id">{{$v->id}}</span>
															</td>
															<td class="datatable-cell"><span class="codigo" style="width: 200px;">{{ $v->cliente->razao_social ?? 'NAO IDENTIFCADO' }}</span>
															</td>
															<td class="datatable-cell"><span class="codigo" style="width: 100px;">{{ \Carbon\Carbon::parse($v->created_at)->format('d/m/Y H:i:s')}}</span>
															</td>
															<td class="datatable-cell">
																<span class="codigo" style="width: 100px;">

																	{{$v->getTipoPagamento($v->tipo_pagamento)}}

																</span>
															</td>
															<td class="datatable-cell"><span class="codigo" style="width: 100px;" id="estado_{{$v->id}}">{{ $v->estado }}</span>
															</td>
															<td class="datatable-cell"><span class="codigo" style="width: 100px;" id="numeroNf">{{ $v->NfNumero > 0 ? $v->NfNumero : '--' }}</span>
															</td>
															<td class="datatable-cell"><span class="codigo" style="width: 100px;" id="numeroNf">{{ $v->NFcNumero > 0 ? $v->NFcNumero : '--' }}</span>
															</td>

															<td class="datatable-cell"><span class="codigo" style="width: 100px;">{{ $v->usuario->nome }}</span>
															</td>
															<td class="datatable-cell"><span class="codigo" style="width: 100px;">{{ number_format($v->valor_total, 2, ',', '.') }}</span>
															</td>

															<!--  <td class="datatable-cell">
																<span class="codigo" style="width: 100px;">
																	@if($v->pedido_ecommerce_id > 0)
																	<a href="/pedidosEcommerce/detalhar/{{$v->pedido_ecommerce_id}}" class="btn btn-info">{{$v->pedido_ecommerce_id}}</a>
																	@else
																	--
																	@endif
																</span>
															</td> -->


															<td>
																<div class="row">
																	<span style="width: 280px;">
																		@if($v->estado == 'DISPONIVEL' || $v->estado == 'CANCELADO' )
																		<a title="Informações Adicionais da NFE" onclick="modalinfnfe({{$v->id}})" class="btn btn-primary">
																			<i class="la la-comment"></i>
																		</a>


																		<a class="btn btn-danger" onclick='swal("Atenção!", "Deseja cancelar essa venda?", "warning").then((sim) => {if(sim){ location.href="/vendas/delete/{{ $v->id }}" }else{return false} })' href="#!">
																			<i class="la la-trash"></i>
																		</a>
																		<a class="btn btn-light" target="_blank" title="Ver XML" href="/vendas/gerarXml/{{ $v->id }}">
																			<i class="las la-file-excel"></i>
																		</a>

																		@endif

																		<!-- @if($v->estado == 'DISPONIVEL' || $v->estado == 'REJEITADO')

																		<a class="btn btn-warning" onclick='swal("Atenção!", "Deseja editar este registro?", "warning").then((sim) => {if(sim){ location.href="/vendas/edit/{{ $v->id }}" }else{return false} })' href="#!">
																			<i class="la la-edit"></i>
																		</a>
																		@endif
																		 -->

																		<a class="btn btn-info" href="/vendas/detalhar/{{ $v->id }}">
																			<i class="la la-file"></i>
																		</a>
																		@if($v->NFcNumero && $v->estado == 'APROVADO')

																		<a title="CUPOM FISCAL" target="_blank" href="/nfce/imprimirvenda/{{$v->id}}" class="btn btn-success">
																			<i class="la la-print"></i>
																		</a>

																		<a id="btn_consulta_{{$v->id}}" title="CONSULTAR NFCE" onclick="consultarNFCe('{{$v->id}}')" href="#!" class="btn btn-warning spinner-white spinner-right">
																			<i class="la la-check"></i>
																		</a>

																		<a title="BAIXAR XML" target="_blank" href="/nfce/baixarXml/{{$v->id}}" class="btn btn-danger">
																			<i class="la la-download"></i>
																		</a>
																		<a title="Cancelar NFC-e" href="#!" onclick="modalCancelar({{$v->id}})" class="btn btn-warning ">
																			<i class="la la-close"></i>
																		</a>



																		@endif

																		<!--<a title="gerarteste" target="_blank" href="/nf/gerarNf/{{$v->id}}" class="btn btn-danger">
																		      <i class="la la-download"></i>
																	       </a> -->


																		@if(!$v->NFcNumero)
																		<a title="GERAR NFCE" id="btn_envia_{{$v->id}}" class="btn btn-warning spinner-white spinner-right" onclick='swal("Atenção!", "Deseja enviar esta venda para Sefaz?", "warning").then((sim) => {if(sim){ emitirNFCe({{$v->id}}) }else{return false} })' href="#!">
																			<i class="las la-file-invoice"></i>
																		</a>
																		@endif

																		<!--<a class="btn btn-primary" title="Clonar venda" href="/vendas/clone/{{ $v->id }}">
																			<i class="la la-copy"></i>
																		</a> -->


																	</span>
																</div>
															</td>

														</tr>
														<?php
														$total += $v->valor_total;
														?>
														@endforeach

													</tbody>
												</table>
											</div>
										</div>
										@if($certificado != null)
										<div class="col-sm-12 col-lg-12 col-md-12 col-xl-12">
											<div class="row">

												<div class="col-sm-4 col-lg-4 col-md-4 col-xl-2 col-6">
													<a id="btn-enviar" onclick="enviar()" style="width: 100%" class="btn btn-success spinner-white spinner-right" href="#!">Enviar</a>
												</div>

												<div class="col-sm-4 col-lg-4 col-md-4 col-xl-2 col-6">
													<a id="btn-imprimir" onclick="imprimir()" style="width: 100%" class="btn btn-secondary" href="#!">Imprimir</a>
												</div>

												<div class="col-sm-4 col-lg-4 col-md-4 col-xl-2 col-6">
													<a id="btn-consultar" onclick="consultar()" style="width: 100%" class="btn btn-info spinner-white spinner-right" href="#!">Consultar</a>
												</div>

												<div class="col-sm-4 col-lg-4 col-md-4 col-xl-2 col-6">
													<a id="btn-cancelar" data-toggle="modal" data-target="#modal1" onclick="setarNumero()" style="width: 100%" class="btn btn-danger" href="#modal1">Cancelar</a>
												</div>

												<div class="col-sm-4 col-lg-4 col-md-4 col-xl-2 col-6">
													<a id="btn-correcao" onclick="setarNumero()" style="width: 100%" class="btn btn-warning" data-toggle="modal" data-target="#modal4">CC-e</a>
												</div>

												<div class="col-sm-4 col-lg-4 col-md-4 col-xl-2 col-6">
													<a id="btn-inutilizar" style="width: 100%" class="btn btn-secondary" data-toggle="modal" data-target="#modal3">Inutilizar</a>
												</div>

											</div>


											<div class="row" style="margin-top: 5px;">

												<div class="col-sm-4 col-lg-4 col-md-4 col-xl-2 col-6">
													<a id="btn-danfe" target="_blank" style="width: 100%" class="btn btn-primary">Simular Danfe</a>
												</div>

												<div class="col-sm-4 col-lg-4 col-md-4 col-xl-2 col-6">
													<a id="btn-baixar-xml" onclick="baixarXml()" target="_blank" style="width: 100%" class="btn btn-success">Baixar XML</a>
												</div>


												<div class="col-sm-4 col-lg-4 col-md-4 col-xl-2 col-6">
													<a id="btn-xml" onclick="setarNumero(true)" style="width: 100%" class="btn btn-info" data-toggle="modal" data-target="#modal5">Enviar XML</a>
												</div>

												<div class="col-sm-4 col-lg-4 col-md-4 col-xl-2 col-6">
													<a onclick="modalWhatsApp()" style="width: 100%" class="btn btn-success" href="#!">WhatsApp</a>
												</div>

												<div class="col-sm-4 col-lg-4 col-md-4 col-xl-2 col-6">
													<a id="btn-imprimir-cce" onclick="imprimirCCe()" style="width: 100%" class="btn btn-warning" href="#!">Imprimir CC-e</a>
												</div>

												<div class="col-sm-4 col-lg-4 col-md-4 col-xl-2 col-6">
													<a id="btn-imprimir-cancelar" onclick="imprimirCancela()" style="width: 100%" class="btn btn-danger" href="#!">Imprimir Cancela</a>
												</div>


											</div>
                                            <div class="row" style="margin-top: 5px;">
                                            <div class="col-sm-4 col-lg-4 col-md-4 col-xl-2 col-6">
													<a id="btn-inutilizarnfce" style="width: 100%" class="btn btn-secondary" data-toggle="modal" data-target="#modalnfce">Inutilizar NFCE</a>
												</div>
                                            <div class="col-sm-4 col-lg-4 col-md-4 col-xl-2 col-6">
													<a id="btn-verificar-cancelamento" onclick="verificarCancelamento()" style="width: 100%" class="btn btn-dark spinner-white spinner-right" href="#!">Verificar Cancelamento</a>
												</div>
                                            </div>

										</div>
										@else
										<input type="hidden" id="semCertificado" value="true" name="">
										@endif
									</div>
								</div>
								<!-- Fim da tabela -->
							</div>

							<!--end: Wizard Step 1-->
							<!--begin: Wizard Step 2-->
							<div class="pb-5" data-wizard-type="step-content">

								<!-- Inicio do card -->

								<div class="col-sm-12 col-lg-12 col-md-12 col-xl-12">
									<div class="row">

										@foreach($vendas as $v)
										<div class="col-sm-6 col-lg-6 col-md-6 col-xl-6">

											<div class="card card-custom gutter-b example example-compact">
												<div class="card-header">
													<div class="card-title">
														<h3 style="width: 230px; font-size: 15px; height: 10px;" class="card-title">
															<strong class="text-success"> </strong>

															{{$v->cliente->razao_social}}

														</h3>

													</div>
													<div class="card-toolbar">
														<div class="dropdown dropdown-inline" data-toggle="tooltip" title="" data-placement="left" data-original-title="Ações">
															<a href="#" class="btn btn-hover-light-primary btn-sm btn-icon" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
																<i class="fa fa-ellipsis-h"></i>
															</a>
															<div class="dropdown-menu p-0 m-0 dropdown-menu-md dropdown-menu-right">
																<!--begin::Navigation-->
																<ul class="navi navi-hover">
																	<li class="navi-header font-weight-bold py-4">
																		<span class="font-size-lg">Ações:</span>
																	</li>
																	<li class="navi-separator mb-3 opacity-70"></li>

																	@if($v->estado == 'DISPONIVEL' || $v->estado == 'REJEITADO')
																	<!-- <li class="navi-item">
																		<a onclick='swal("Atenção!", "Deseja editar este registro?", "warning").then((sim) => {if(sim){ location.href="/vendas/edit/{{ $v->id }}" }else{return false} })' href="#!" class="navi-link">
																			<span class="navi-text">
																				<span class="label label-xl label-inline label-light-primary">Editar</span>
																			</span>
																		</a>
																	</li>

																	<li class="navi-item">
																		<a onclick='swal("Atenção!", "Deseja remover este registro?", "warning").then((sim) => {if(sim){ location.href="/vendas/delete/{{ $v->id }}" }else{return false} })' href="#!" class="navi-link">
																			<span class="navi-text">
																				<span class="label label-xl label-inline label-light-danger">Remover</span>
																			</span>
																		</a>
																	</li>-->
																	@endif

																	<li class="navi-item">
																		<a href="/vendas/detalhar/{{ $v->id }}" class="navi-link">
																			<span class="navi-text">
																				<span class="label label-xl label-inline label-light-info">
																					Detalhar
																				</span>
																			</span>
																		</a>
																	</li>

																	<li class="navi-item">
																		<a href="/vendas/clone/{{ $v->id }}" class="navi-link">
																			<span class="navi-text">
																				<span class="label label-xl label-inline label-light-warning">
																					Copiar
																				</span>
																			</span>
																		</a>
																	</li>

																	<li class="navi-item">
																		<a target="_blank" href="/vendas/gerarXml/{{ $v->id }}" class="navi-link">
																			<span class="navi-text">
																				<span class="label label-xl label-inline label-light">
																					Ver Xml
																				</span>
																			</span>
																		</a>
																	</li>



																</ul>
																<!--end::Navigation-->
															</div>
														</div>

													</div>
												</div>

												<div class="card-body">

													<div class="kt-widget__info">
														<span class="kt-widget__label">Valor:</span>
														<a target="_blank" class="kt-widget__data text-success">
															R$ {{ number_format($v->valor_total, 2, ',', '.') }}
														</a>
													</div>

													<div class="kt-widget__info">
														<span class="kt-widget__label">Data:</span>
														<a target="_blank" class="kt-widget__data text-success">
															{{ \Carbon\Carbon::parse($v->created_at)->format('d/m/Y H:i:s')}}
														</a>
													</div>

													<div class="kt-widget__info">
														<span class="kt-widget__label">NFe:</span>
														<a target="_blank" class="kt-widget__data text-success">
															{{ $v->NfNumero > 0 ? $v->NfNumero : '--' }}
														</a>
													</div>

													<div class="kt-widget__info">
														<span class="kt-widget__label">Estado:</span>
														<a target="_blank" class="kt-widget__data text-success">

															@if($v->estado == 'DISPONIVEL')
															<span class="label label-xl label-inline label-light-primary">Disponível</span>

															@elseif($v->estado == 'APROVADO')
															<span class="label label-xl label-inline label-light-success">Aprovado</span>
															@elseif($v->estado == 'CANCELADO')
															<span class="label label-xl label-inline label-light-danger">Cancelado</span>
															@else
															<span class="label label-xl label-inline label-light-warning">Rejeitado</span>
															@endif
														</a>
													</div>

													<div class="kt-widget__info">
														<span class="kt-widget__label">Usuário:</span>
														<a target="_blank" class="kt-widget__data text-success">
															{{ $v->usuario->nome }}
														</a>
													</div>

													<hr>

													<div class="row">


														@if($v->estado == 'APROVADO')

														<div class="col-sm-12 col-lg-12 col-md-12 col-xl-6">
															<a style="width: 100%; margin-top: 5px;" target="_blank" href="/nf/imprimir/{{$v->id}}" class="btn btn-success">
																<i class="la la-print"></i>
																Imprimir
															</a>
														</div>

														@if($v->sequencia_cce > 0)
														<div class="col-sm-12 col-lg-12 col-md-12 col-xl-6">
															<a style="width: 100%; margin-top: 5px;" target="_blank" href="/nf/imprimirCce/{{$v->id}}" class="btn btn-warning">
																<i class="la la-print"></i>
																Imprimir CC-e
															</a>
														</div>
														@endif

														<div class="col-sm-12 col-lg-12 col-md-6 col-xl-6">
															<a id="btn_consulta_grid_{{$v->id}}" style="width: 100%; margin-top: 5px;" href="#!" onclick="consultarNFe('{{$v->id}}')" class="btn btn-info spinner-white spinner-right">
																<i class="la la-check"></i>
																Consultar NFe
															</a>
														</div>


														<div class="col-sm-12 col-lg-12 col-md-12 col-xl-6">
															<a id="btn_consulta_grid_{{$v->id}}" style="width: 100%; margin-top: 5px;" href="#!" onclick="cancelarNFe('{{$v->id}}', '{{$v->NfNumero}}')" class="btn btn-danger spinner-white spinner-right">
																<i class="la la-check"></i>
																Cancelar NFe
															</a>
														</div>

														<div class="col-sm-12 col-lg-12 col-md-12 col-xl-6">
															<a style="width: 100%; margin-top: 5px;" href="#!" onclick="corrigirrNFe('{{$v->id}}', '{{$v->NfNumero}}')" class="btn btn-warning spinner-white spinner-right">
																<i class="la la-check"></i>
																Corrigir NFe
															</a>
														</div>

														<div class="col-sm-12 col-lg-12 col-md-12 col-xl-6">
															<a style="width: 100%; margin-top: 5px;" target="_blank" href="/vendas/baixarXml/{{$v->id}}" class="btn btn-danger">
																<i class="la la-download"></i>
																Baixar XML
															</a>
														</div>

														@endif

														@if($v->estado == 'REJEITADO')

														<div class="col-sm-12 col-lg-12 col-md-12 col-xl-6">
															<a id="btn_trnasmitir_grid_{{$v->id}}" style="width: 100%; margin-top: 5px;" href="#!" onclick="transmitirNFe('{{$v->id}}')" class="btn btn-success spinner-white spinner-right">
																<i class="la la-check"></i>
																Transmitir NFe
															</a>
														</div>

														@endif

														@if($v->estado == 'DISPONIVEL')

														<div class="col-sm-12 col-lg-12 col-md-12 col-xl-6">
															<a id="btn_trnasmitir_grid_{{$v->id}}" style="width: 100%; margin-top: 5px;" href="#!" onclick="transmitirNFe('{{$v->id}}')" class="btn btn-success spinner-white spinner-right">
																<i class="la la-check"></i>
																Transmitir NFe
															</a>
														</div>

														<div class="col-sm-12 col-lg-12 col-md-12 col-xl-6">
															<a style="width: 100%; margin-top: 5px;" href="/vendas/rederizarDanfe/{{$v->id}}" class="btn btn-primary" target="_blank">
																<i class="la la-file"></i>
																Renderizar DANFE
															</a>
														</div>

														@endif


														@if($v->estado == 'CANCELADO')
														<div class="col-sm-12 col-lg-12 col-md-12 col-xl-6">
															<a style="width: 100%; margin-top: 5px;" target="_blank" href="/nf/imprimirCancela/{{$v->id}}" class="btn btn-danger">
																<i class="la la-print"></i>
																Imprimir Cancelamento
															</a>
														</div>
														@endif

													</div>
												</div>
											</div>

										</div>
										@endforeach

									</div>
								</div>
							</div>
							<!--end: Wizard Step 2-->
							<div class="d-flex justify-content-between align-items-center flex-wrap">
								<div class="d-flex flex-wrap py-2 mr-3">
									@if(isset($links))
									{{$vendas->links()}}
									@endif
								</div>
							</div>
						</form>

					</div>
				</div>
			</div>
		</div>
	</div>

</div>


<div class="modal fade" id="modal1" data-backdrop="static" tabindex="-1" role="dialog" aria-labelledby="staticBackdrop" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">CANCELAR NFe <strong class="text-danger" id="numero_cancelamento"></strong></h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					x
				</button>
			</div>
			<div class="modal-body">
				<div class="row">

					<div class="form-group validated col-sm-12 col-lg-12">
						<label class="col-form-label" id="">Justificativa</label>
						<div class="">
							<input type="text" id="justificativa" placeholder="Justificativa minimo de 15 caracteres" name="justificativa" class="form-control" value="">
						</div>
					</div>
				</div>

			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-light-danger font-weight-bold" data-dismiss="modal">Fechar</button>
				<button type="button" id="btn-cancelar-2" onclick="cancelar()" class="btn btn-light-success font-weight-bold spinner-white spinner-right">Cancelar NFe</button>
			</div>
		</div>
	</div>
</div>


<div class="modal fade" id="modal1_aux" data-backdrop="static" tabindex="-1" role="dialog" aria-labelledby="staticBackdrop" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">CANCELAR NFe <strong class="text-danger" id="numero_cancelamento2"></strong></h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					x
				</button>
			</div>
			<div class="modal-body">
				<div class="row">
					<input type="hidden" id="id_cancela" name="">
					<div class="form-group validated col-sm-12 col-lg-12">
						<label class="col-form-label" id="">Justificativa</label>
						<div class="">
							<input type="text" id="justificativa2" placeholder="Justificativa minimo de 15 caracteres" name="justificativa" class="form-control" value="">
						</div>
					</div>
				</div>

			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-light-danger font-weight-bold" data-dismiss="modal">Fechar</button>
				<button type="button" id="btn-cancelar-3" onclick="cancelar2()" class="btn btn-light-success font-weight-bold spinner-white spinner-right">Cancelar NFe</button>
			</div>
		</div>
	</div>
</div>

<div class="modal fade" id="modal-whatsApp" data-backdrop="static" tabindex="-1" role="dialog" aria-labelledby="staticBackdrop" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					x
				</button>
			</div>
			<div class="modal-body">
				<div class="row">
					<input type="hidden" id="id_cancela" name="">
					<div class="form-group validated col-sm-6 col-lg-6">
						<label class="col-form-label" id="">Celular</label>
						<div class="">
							<input type="text" id="celular" name="celular" class="form-control" value="">
						</div>
					</div>

					<div class="form-group validated col-sm-12 col-lg-12">
						<label class="col-form-label" id="">Texto</label>
						<div class="">
							<input type="text" id="texto" name="texto" class="form-control" value="">
						</div>
					</div>
				</div>

			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-light-danger font-weight-bold" data-dismiss="modal">Fechar</button>
				<button type="button" id="btn-cancelar-3" onclick="enviarWhatsApp()" class="btn btn-light-success font-weight-bold spinner-white spinner-right">Ok</button>
			</div>
		</div>
	</div>
</div>


<div class="modal fade" id="modal2" data-backdrop="static" tabindex="-1" role="dialog" aria-labelledby="staticBackdrop" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">CONSULTA DE NFe</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					x
				</button>
			</div>
			<div class="modal-body">
				<h5>Chave: <strong id="chave"></strong></h5>
				<h5>Motivo: <strong id="motivo"></strong></h5>
				<h5>Protocolo: <strong id="protocolo"></strong></h5>

			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-light-danger font-weight-bold" data-dismiss="modal">Fechar</button>
			</div>
		</div>
	</div>
</div>

<div class="modal fade" id="modal3" data-backdrop="static" tabindex="-1" role="dialog" aria-labelledby="staticBackdrop" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">INUTILIZAÇÃO DE NÚMERO(s) DE NFe </h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					x
				</button>
			</div>
			<div class="modal-body">
				<div class="row">
					<div class="form-group validated col-sm-6 col-Numero NF Inicial-6">
						<label class="col-form-label" id="">Numero NFe Inicial</label>
						<div class="">
							<input type="text" id="nInicio" placeholder="" name="nInicio" class="form-control" value="">
						</div>
					</div>
					<div class="form-group validated col-sm-6 col-lg-6">
						<label class="col-form-label" id="">Numero NFe Final</label>
						<div class="">
							<input type="text" id="nFinal" placeholder="" name="nFianal" class="form-control" value="">
						</div>
					</div>
					<div class="form-group validated col-sm-12 col-lg-12">
						<label class="col-form-label" id="">Justificativa</label>
						<div class="">
							<input type="text" id="justificativa_inut" placeholder="" name="justificativa" class="form-control" value="">
						</div>
					</div>
				</div>

			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-light-danger font-weight-bold" data-dismiss="modal">Fechar</button>
				<button type="button" id="btn-inut-2" onclick="inutilizar()" class="btn btn-light-success font-weight-bold spinner-white spinner-right">Inutilizar</button>
			</div>
		</div>
	</div>
</div>
@php
	$cfgInutNfce = \App\Models\ConfigNota::first();
	$serieInutNfce = $cfgInutNfce ? $cfgInutNfce->numero_serie_nfce : '';
@endphp
<style>#lista_inutnfce tr.inut-apagada > td:not(:last-child) { opacity: .55; }</style>
<div class="modal fade" id="modalnfce" data-backdrop="static" tabindex="-1" role="dialog" aria-labelledby="staticBackdrop" aria-hidden="true">
	<div class="modal-dialog modal-xl" role="document" style="max-width: 96vw; margin: 1.5vh auto;">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">INUTILIZAÇÃO DE NÚMERO(s) DE NFC-e <small class="text-muted" style="font-size:11px" title="Se aparecer outra versão, o servidor não foi atualizado: git pull e php artisan view:clear">versão 22/12 — verificação automática</small></h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					x
				</button>
			</div>
			<div class="modal-body">
				<div id="emissor_inutnfce" class="alert alert-light-primary py-2 mb-3" style="display:none">
					<div class="form-inline">
						<strong class="mr-2">Emissor desta inutilização:</strong>
						<span id="emissor_razao_inutnfce" class="mr-3"></span>
						<label class="mr-1 mb-0">CNPJ</label>
						<input type="text" id="cnpj_emissor_inutnfce" class="form-control form-control-sm mr-3" style="width:170px" maxlength="18" oninput="vInutEmissorAlterado()">
						<label class="mr-1 mb-0">IE</label>
						<input type="text" id="ie_emissor_inutnfce" class="form-control form-control-sm mr-3" style="width:140px" maxlength="20" oninput="vInutEmissorAlterado()">
						<button type="button" class="btn btn-sm btn-light-primary" onclick="vInutRestaurarEmissor()" title="Voltar para o CNPJ e a IE da Config Nota">Usar da Config Nota</button>
					</div>
					<small class="text-muted d-block mt-1">Vale só para a inutilização (a Config Nota não é alterada). O CNPJ vai para a SEFAZ e CNPJ/IE ficam gravados em cada inutilização. O certificado usado é o cadastrado no sistema.</small>
					<small id="aviso_emissor_inutnfce" class="d-block mt-1"></small>
				</div>
				<div class="alert alert-light-info py-2 mb-3">
					<div class="d-flex flex-wrap align-items-center">
						<strong class="mr-3">Levar inutilizações para outro servidor</strong>
						<button type="button" id="btn-transf-exportar" class="btn btn-sm btn-primary mr-2" onclick="vInutTransfExportar()" title="Baixa um ZIP com todas as inutilizações gravadas neste banco (todos os CNPJs) e os XMLs">
							<i class="la la-download"></i> 1. Exportar tudo (dados + XML)
						</button>
						<button type="button" id="btn-transf-importar" class="btn btn-sm btn-success" onclick="$('#arquivo_transf_inut').val('').click()" title="No outro servidor, escolha o ZIP baixado no passo 1. Mostra os CNPJs para conferir antes de gravar">
							<i class="la la-upload"></i> 2. Importar dados
						</button>
						<input type="file" id="arquivo_transf_inut" accept=".zip" style="display:none" onchange="vInutTransfPrevia()">
					</div>
					<small class="text-muted d-block mt-1">Só copia o que já foi feito; não envia nada à SEFAZ. Importar de novo não duplica.</small>
					<div id="box_transf_inut" class="mt-2" style="display:none"></div>
				</div>
				<div id="box_consulta_numero" class="alert alert-light-primary py-2 mb-3">
					<div class="form-inline">
						<strong class="mr-3">Consultar número na SEFAZ</strong>
						<label class="mr-1 mb-0">Série</label>
						<input type="number" id="consulta_serie_nfce" class="form-control form-control-sm mr-2" style="width:80px" min="0" max="999" value="{{ $serieInutNfce }}">
						<label class="mr-1 mb-0">Número</label>
						<input type="number" id="consulta_numero_nfce" class="form-control form-control-sm mr-2" style="width:130px" min="1" onkeydown="if (event.key === 'Enter') { event.preventDefault(); vInutConsultarDigitado(); }">
						<button type="button" id="btn-consulta-numero" class="btn btn-sm btn-primary" onclick="vInutConsultarDigitado()"><i class="la la-search"></i> Foi inutilizado ou virou NFC-e?</button>
					</div>
					<small class="text-muted d-block mt-1">Não emite nem inutiliza nada. Se a nota estiver autorizada e a venda estiver sem a chave, a chave é gravada e a venda fica como APROVADO.</small>
					<div id="resultado_consulta_numero" class="mt-2" style="display:none"></div>
				</div>
				<div id="box_semie_inutnfce" class="alert alert-light-warning py-2 mb-3" style="display:none">
					<div id="texto_semie_inutnfce" class="mb-2"></div>
					<div class="form-inline">
						<label class="mr-2 mb-0">IE:</label>
						<input type="text" id="ie_preencher_inutnfce" class="form-control form-control-sm mr-3" style="width:150px">
						<label class="mr-2 mb-0">Série:</label>
						<select id="serie_preencher_inutnfce" class="form-control form-control-sm mr-3" style="width:auto"><option value="">Todas</option></select>
						<button type="button" id="btn_preencher_ie_inutnfce" class="btn btn-sm btn-warning spinner-white spinner-right" onclick="vInutPreencherIe()">Preencher IE nas inutilizações sem IE</button>
					</div>
				</div>
				<div class="row">
					<div class="form-group validated col-sm-3 col-lg-2">
						<label class="col-form-label">Série <small class="text-muted">(configurada: {{ $serieInutNfce }})</small></label>
						<input type="text" id="serie_inutnfce" class="form-control" value="{{ $serieInutNfce }}" data-serie-config="{{ $serieInutNfce }}" title="Usada no intervalo digitado e nas faixas coladas sem série. Faixas importadas usam a série do arquivo.">
					</div>
					<div class="form-group validated col-sm-3 col-lg-2">
						<label class="col-form-label">Ano</label>
						<input type="text" id="ano_inutnfce" class="form-control" value="{{ date('Y') }}">
					</div>
					<div class="form-group validated col-sm-3 col-lg-2">
						<label class="col-form-label" title="Faixas maiores que isso são quebradas em partes. Se a SEFAZ rejeitar com 201 (limite ultrapassado) o sistema divide e tenta de novo, ajustando este valor.">Máx. números por envio</label>
						<input type="number" id="max_envio_inutnfce" class="form-control" min="1" step="1" value="10000" onchange="vInutSalvarMax()">
					</div>
					<div class="form-group validated col-sm-3 col-lg-4">
						<label class="col-form-label" id="">Numero NFC-e Inicial</label>
						<div class="">
							<input type="text" id="nInicionfce" placeholder="" name="nInicio" class="form-control" value="">
						</div>
					</div>
					<div class="form-group validated col-sm-3 col-lg-4">
						<label class="col-form-label" id="">Numero NFC-e Final</label>
						<div class="">
							<input type="text" id="nFinalnfce" placeholder="" name="nFianal" class="form-control" value="">
						</div>
					</div>
					<div class="form-group validated col-sm-12 col-lg-12">
						<label class="col-form-label" id="">Justificativa <small class="text-muted">(padrão, mínimo 15 caracteres)</small></label>
						<div class="input-group">
							<input type="text" id="justificativa_inutnfce" placeholder="" name="justificativa" class="form-control" value="" maxlength="255">
							<div class="input-group-append">
								<button type="button" class="btn btn-light-primary" onclick="vInutSalvarJustificativaPadrao()" title="Usar este texto como padrão nas próximas vezes">Salvar como padrão</button>
							</div>
						</div>
					</div>
				</div>

				<hr>
				<h6 class="font-weight-bold">Importar notificação com faixas</h6>
				<div class="row">
					<div class="form-group col-sm-12 col-lg-6">
						<label class="col-form-label">Arquivo da notificação (PDF, TXT ou CSV)</label>
						<input type="file" id="arquivo_inutnfce" class="form-control" accept=".txt,.csv,.pdf">
						<small class="text-muted" id="info_arquivo_inutnfce">Envie a notificação da SEFAZ ou cole as faixas ao lado.</small>
					</div>
					<div class="form-group col-sm-12 col-lg-6">
						<label class="col-form-label">Ou cole as faixas</label>
						<textarea id="texto_inutnfce" class="form-control" rows="3" placeholder="Uma faixa por linha. Ex.: 150 a 158 &#10;200-205 &#10;310"></textarea>
					</div>
					<div class="form-group col-sm-12">
						<button type="button" id="btn-processar-inutnfce" class="btn btn-light-success btn-sm spinner-white spinner-right" onclick="vInutProcessar()">
							<i class="la la-search"></i> Gerar prévia das faixas
						</button>
						<button type="button" id="btn-inutilizar-sel-inutnfce" class="btn btn-warning btn-sm spinner-white spinner-right" onclick="vInutSelecionadas()" style="display:none">
							Inutilizar selecionadas (<span id="qtd_sel_inutnfce">0</span>)
						</button>
						<button type="button" id="btn-xml-sel-inutnfce" class="btn btn-primary btn-sm" onclick="vInutXmlSelecionadas()" style="display:none" title="Baixa um ZIP só com o XML das faixas já inutilizadas que estão marcadas na lista">
							<i class="la la-file-archive"></i> Exportar XML das selecionadas (<span id="qtd_xml_sel_inutnfce">0</span>)
						</button>
						<button type="button" id="btn-xml-filtro-inutnfce" class="btn btn-light-primary btn-sm" onclick="vInutXmlFiltradas()" style="display:none" title="Baixa um ZIP com o XML de todas as faixas inutilizadas que aparecem na lista com o filtro atual, sem precisar marcar">
							<i class="la la-file-archive"></i> Gerar XML das faixas filtradas (<span id="qtd_xml_filtro_inutnfce">0</span>)
						</button>
						<button type="button" id="btn-inutilizar-todas-inutnfce" class="btn btn-light-warning btn-sm spinner-white spinner-right" onclick="vInutTodas()" style="display:none">
							Inutilizar todas as pendentes
						</button>
						<button type="button" id="btn-inutilizar-semnfce-inutnfce" class="btn btn-success btn-sm spinner-white spinner-right" onclick="vInutSemNfce()" style="display:none" title="Só as faixas pendentes em que nenhuma NFC-e do sistema tem a mesma série e número">
							Inutilizar pendentes sem NFC-e (<span id="qtd_semnfce_inutnfce">0</span>)
						</button>
						<button type="button" id="btn-parar-inutnfce" class="btn btn-danger btn-sm" onclick="vInutPararLote()" style="display:none">
							Parar após a atual
						</button>
					</div>
				</div>

				<div id="box_previa_inutnfce" style="display:none">
					<div id="analise_inutnfce" class="alert alert-light-warning py-2 mb-2" style="display:none"></div>
					<div class="d-flex flex-wrap align-items-center mb-2">
						<div id="resumo_inutnfce" class="text-primary mr-3"></div>
						<button type="button" id="btn_preencher_ie_lote" class="btn btn-sm btn-light-warning spinner-white spinner-right mr-3" style="display:none" onclick="vInutPreencherIeTodasSemIe()">
							Preencher IE das já inutilizadas sem IE (<span id="qtd_semie_lote">0</span>)
						</button>
						<div class="ml-auto d-flex align-items-center">
							<label class="mb-0 mr-3" style="white-space:nowrap"><input type="checkbox" id="chk_ja_inutnfce" checked onchange="vInutDesenhar()"> ver já inutilizadas</label>
							<input type="text" id="busca_inutnfce" class="form-control form-control-sm mr-3" style="width:210px" placeholder="Buscar número, chave ou protocolo" oninput="vInutDesenhar()">
							<label class="mb-0 mr-2">Série:</label>
							<select id="filtro_serie_inutnfce" class="form-control form-control-sm mr-3" style="width:auto" onchange="vInutDesenhar()"><option value="">Todas</option></select>
							<label class="mb-0 mr-2">Mostrar:</label>
							<select id="filtro_inutnfce" class="form-control form-control-sm" style="width:auto" onchange="vInutDesenhar()">
								<option value="">Todas</option>
								<option value="com_xml">Todas as inutilizadas (para gerar XML)</option>
								<option value="pendente">Pendentes</option>
								<option value="erro">Com erro</option>
								<option value="nota">Com nota aprovada (não inutilizar)</option>
								<option value="usada">Já usadas em nota na SEFAZ (241)</option>
								<option value="nota_ok">Já usadas: nota autorizada encontrada</option>
								<option value="nota_falta">Já usadas: falta consultar</option>
								<option value="ok">Inutilizadas agora</option>
								<option value="ja">Já inutilizadas antes</option>
								<option value="conflito">Com conflito (aprovada / próximo do PDV)</option>
								<option value="pendente_sem_nfce">Pendentes sem NFC-e (série + número)</option>
								<option value="sem_venda">Sem NFC-e no sistema</option>
								<option value="com_venda">Com NFC-e no sistema</option>
								<option value="nfce:PENDENTE">NFC-e PENDENTE</option>
								<option value="nfce:REJEITADO">NFC-e REJEITADO</option>
								<option value="nfce:APROVADO">NFC-e APROVADO</option>
								<option value="nfce:CANCELADO">NFC-e CANCELADO</option>
							</select>
						</div>
					</div>
					<div class="mb-2">
						<button type="button" id="btn-inutilizar-livres" class="btn btn-danger btn-sm" onclick="vInutInutilizarLivres()" style="display:none" title="Envia para a SEFAZ só as linhas com números livres que saíram da separação">
							Inutilizar os números livres (<span id="qtd_livres_inutnfce">0</span>)
						</button>
						<button type="button" id="btn-xml-geral" class="btn btn-success btn-sm" onclick="vInutXmlGeral()" style="display:none" title="Um ZIP só, com o XML das inutilizações e das notas de venda (autorizadas e canceladas). Vale para as linhas marcadas, ou todas as que aparecem na lista se nenhuma estiver marcada">
							<i class="la la-file-archive"></i> <span id="txt_xml_geral">Exportar XML de tudo</span> (<span id="qtd_xml_geral">0</span>)
						</button>
						<button type="button" id="btn-consultar-usadas" class="btn btn-warning btn-sm" onclick="vInutConsultarUsadas()" style="display:none" title="Consulta na SEFAZ as linhas já usadas que estão marcadas (ou todas, se nenhuma estiver marcada)">
							<i class="la la-search"></i> <span id="txt_consultar_usadas">Consultar NFC-e em lote</span> (<span id="qtd_consultar_usadas">0</span>)
						</button>
						<button type="button" id="btn-xml-usadas" class="btn btn-primary btn-sm" onclick="vInutXmlConsultadas()" style="display:none" title="Consulta a SEFAZ e baixa um ZIP com o XML completo (se estiver neste servidor) e a resposta da SEFAZ. Vale para as linhas já usadas marcadas, ou todas se nenhuma estiver marcada">
							<i class="la la-file-archive"></i> <span id="txt_xml_usadas">Gerar XML das notas</span> (<span id="qtd_xml_usadas">0</span>)
						</button>
						<button type="button" id="btn-csv-usadas" class="btn btn-light-success btn-sm" onclick="vInutCsvConsultadas()" style="display:none" title="Baixa uma planilha com série, número, situação, chave e protocolo das notas consultadas">
							<i class="la la-file-excel"></i> Lista para o contador (<span id="qtd_csv_usadas">0</span>)
						</button>
					</div>
					<div style="height: calc(100vh - 470px); min-height: 320px; overflow-y: auto; border: 1px solid #e4e6ef; border-radius: 4px;">
						<table class="table table-sm table-hover mb-0">
							<thead style="position: sticky; top: 0; background: #fff; z-index: 1;">
								<tr>
									<th style="width:40px">
										<input type="checkbox" id="chk_todas_inutnfce" title="Marcar/desmarcar todas as faixas visíveis (respeita o filtro Mostrar). Pendentes marcadas podem ser inutilizadas; já inutilizadas marcadas podem ter o XML exportado" onchange="vInutMarcarTodas(this.checked)">
									</th>
									<th style="width:60px; cursor:pointer" onclick="vInutOrdenar('idx')"># <span class="inut-sort" data-campo="idx"></span></th>
									<th style="width:80px">Série</th>
									<th style="width:120px" title="Inscrição Estadual: nas pendentes, a do emissor atual (que será usada); nas inutilizadas, a que ficou gravada">IE</th>
									<th style="cursor:pointer" onclick="vInutOrdenar('inicio')">Faixa <span class="inut-sort" data-campo="inicio"></span></th>
									<th style="width:90px; cursor:pointer" onclick="vInutOrdenar('quantidade')" title="Clique para ordenar pela quantidade">Qtd <span class="inut-sort" data-campo="quantidade"></span></th>
									<th style="width:200px; cursor:pointer" onclick="vInutOrdenar('vendasChave')" title="NFC-e do sistema com a mesma SÉRIE e NÚMERO da faixa (tirados da chave). Clique para ordenar">NFC-e no sistema <span class="inut-sort" data-campo="vendasChave"></span></th>
									<th style="width:150px" title="Protocolo da inutilização na SEFAZ">Protocolo</th>
									<th style="width:38%; cursor:pointer" onclick="vInutOrdenar('status')">Status <span class="inut-sort" data-campo="status"></span></th>
									<th style="width:130px"></th>
								</tr>
							</thead>
							<tbody id="lista_inutnfce"></tbody>
						</table>
					</div>
				</div>

			</div>
			<div class="modal-footer">
				<div class="mr-auto d-flex align-items-center">
					<label class="mb-0 mr-2 text-muted" for="xml_inut_serie">XML das inutilizadas — série:</label>
					<input type="number" id="xml_inut_serie" class="form-control form-control-sm mr-2" style="width:80px" placeholder="todas" min="1">
					<button type="button" class="btn btn-light-primary font-weight-bold" onclick="vInutBaixarXml(null)" title="Baixa um ZIP com o XML (procInutNFe) de cada faixa já inutilizada da IE informada acima, mais um resumo em CSV. Faixas antigas sem XML salvo são montadas a partir do protocolo.">Baixar XML (ZIP)</button>
				</div>
				<button type="button" class="btn btn-light-danger font-weight-bold" data-dismiss="modal">Fechar</button>
				<button type="button" id="btn-inut-3" onclick="inutilizarnfce()" class="btn btn-light-success font-weight-bold spinner-white spinner-right" title="Inutiliza o intervalo inicial/final digitado acima">Inutilizar intervalo digitado</button>
			</div>
		</div>
	</div>
</div>

<script>
	var vInutJustificativaDefault = 'Numeracao nao utilizada por falha no sistema emissor de NFC-e';
	var vInutFaixas = [];
	var vInutProcessando = false;

	function vInutJustificativaPadrao() {
		try {
			return localStorage.getItem('inut_nfce_justificativa') || vInutJustificativaDefault;
		} catch (e) {
			return vInutJustificativaDefault;
		}
	}

	function vInutSalvarJustificativaPadrao() {
		var txt = $.trim($('#justificativa_inutnfce').val());
		if (txt.length < 15) {
			swal("Atenção", "A justificativa deve ter pelo menos 15 caracteres.", "warning");
			return;
		}
		try { localStorage.setItem('inut_nfce_justificativa', txt); } catch (e) {}
		swal("Pronto", "Justificativa salva como padrão.", "success");
	}

	function vInutEsc(v) {
		return $('<div>').text(v == null ? '' : String(v)).html();
	}

	// Lê faixas coladas: "150 a 158", "150-158", "150 ate 158", ou números soltos
	function vInutProcessar() {
		if (vInutProcessando) return;
		var serie = $.trim($('#serie_inutnfce').val());
		var input = document.getElementById('arquivo_inutnfce');
		var file = input && input.files && input.files[0] ? input.files[0] : null;
		var texto = $.trim($('#texto_inutnfce').val());

		if (!file && !texto) {
			swal("Atenção", "Escolha o arquivo da notificação ou cole as faixas.", "warning");
			return;
		}

		var formData = new FormData();
		if (file) {
			formData.append('arquivo', file, file.name);
		} else {
			// texto colado tambem passa pelo servidor para conferir vendas/inutilizacoes
			file = new File([texto], 'faixas_coladas.txt', {type: 'text/plain'});
			formData.append('arquivo', file, file.name);
		}
		formData.append('_token', $('#_token').val());
		formData.append('ie_emissor', vInutIeTela());
		formData.append('serie', serie);

		$('#btn-processar-inutnfce').addClass('spinner');
		var ehPdf = /\.pdf$/i.test(file.name || '');
		$('#info_arquivo_inutnfce').text(ehPdf
			? 'Lendo ' + file.name + '... Se o PDF for escaneado o sistema faz a leitura por OCR, pode levar até 1 a 2 minutos. Não feche a tela.'
			: 'Lendo ' + file.name + '...');

		$.ajax({
			type: 'POST',
			url: path + 'frenteCaixa/importarNumerosInutilizacao',
			data: formData,
			processData: false,
			contentType: false,
			dataType: 'json',
			success: function (res) {
				$('#btn-processar-inutnfce').removeClass('spinner');
				var faixas = (res && res.ranges) ? res.ranges : [];
				vInutEmissorIe = vInutIeTela() || (res && res.emissor ? res.emissor.ie : '') || '';
				vInutPdv = (res && res.pdv) ? res.pdv : null;
				$('#info_arquivo_inutnfce').text(file.name + ': ' + (res && res.message ? res.message : '') + (res && res.via_ocr ? ' (lido por OCR)' : ''));
				var lista = '';
				if (res && res.avisos && res.avisos.length && faixas.length) {
					lista = res.avisos.slice(0, 15).join('\n');
					if (res.avisos.length > 15) lista += '\n... e mais ' + (res.avisos.length - 15) + ' aviso(s).';
					swal("Confira o arquivo", lista, "warning");
				}
				var serieCfg = String($('#serie_inutnfce').data('serie-config') || '');
				if (res && res.series && res.series.length === 1) {
					$('#serie_inutnfce').val(res.series[0]);
				}
				if (res && res.series && res.series.length) {
					var difs = res.series.filter(function (x) { return String(x) !== serieCfg; });
					if (difs.length) {
						swal("Confira a série",
							"O arquivo é da série " + res.series.join(', ') + " e a série configurada no sistema é " + (serieCfg || '(vazia)') +
							". Cada faixa será inutilizada na série que aparece na coluna Série da prévia." + (lista ? "\n\n" + lista : ""), "warning");
					}
				}
				faixas.forEach(function (f) {
					if (f.serie === null || f.serie === undefined || f.serie === '') f.serie = $.trim($('#serie_inutnfce').val());
				});
				vInutRenderizar(faixas);
			},
			error: function (e) {
				$('#btn-processar-inutnfce').removeClass('spinner');
				var msg = e.responseJSON && e.responseJSON.message ? e.responseJSON.message : 'Não foi possível ler o arquivo.';
				$('#info_arquivo_inutnfce').text(msg);
				swal("Prévia não gerada", msg, "error");
			}
		});
	}

	var vInutOrdem = {campo: 'idx', dir: 1};
	var vInutEmissorIe = '';
	var vInutPdv = null;

	function vInutValor(v) {
		if (v.valor === null || v.valor === undefined) return '-';
		return 'R$ ' + Number(v.valor).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
	}

	// XML salvo da NFC-e (so venda do PDV com chave)
	function vInutLinkXml(v) {
		if (v.tabela !== 'venda_caixas' || !v.chave) return '';
		return '<a href="' + path + 'nfce/baixarXml/' + v.id + '" target="_blank">baixar XML</a>';
	}

	function vInutVendasHtml(f) {
		if (!f.temVenda) return '<span class="text-muted">nenhuma</span>';
		var partes = [], semChave = 0;
		var pe = f.vendas_por_estado || {};
		Object.keys(pe).forEach(function (e) {
			if (/sem chave/i.test(e)) semChave += pe[e]; else partes.push(vInutBadgeEstado(e, pe[e]));
		});
		if (!partes.length) partes.push('<span class="text-muted">nenhuma NFC-e</span>');
		var lista = f.vendas_lista || [];
		// periodo: das NFC-e com chave (se houver), menor e maior data
		var comChave = lista.filter(function (v) { return v.chave; });
		var base = comChave.length ? comChave : lista;
		var ts = base.map(function (v) {
			var m = /^(\d{2})\/(\d{2})\/(\d{4}) (\d{2}:\d{2})/.exec(v.data || '');
			return m ? {k: m[3] + m[2] + m[1] + m[4], t: v.data} : null;
		}).filter(Boolean).sort(function (x, y) { return x.k < y.k ? -1 : (x.k > y.k ? 1 : 0); });
		var dataTxt = '';
		if (f.periodo) ts = f.periodo.qtd === 1 ? [{t: f.periodo.de}] : [{t: f.periodo.de}, {t: f.periodo.ate}];
		if (ts.length) {
			var d1 = ts[0].t, d2 = ts[ts.length - 1].t;
			dataTxt = ts.length === 1 ? d1 : (d1.substr(0, 10) === d2.substr(0, 10) ? d1.substr(0, 10) : d1.substr(0, 10) + ' a ' + d2.substr(0, 10));
		}
		var reenv = lista.filter(function (v) { return v.pode_reenviar; });
		var btn = '';
		if (reenv.length === 1) {
			btn = ' <button type="button" class="btn btn-xs btn-light-danger py-0 px-2 ml-1 inut-reenv-' + reenv[0].id + '" style="font-size:11px" onclick="vInutReenviarChave(' + f.idx + ',' + reenv[0].id + ')" title="Enviar para a SEFAZ a NFC-e antiga com a mesma chave">enviar chave antiga</button>' +
				'<br><small>Nº ' + reenv[0].numero + ' · <strong>' + vInutValor(reenv[0]) + '</strong> · ' + vInutLinkXml(reenv[0]) + '</small>';
		} else if (reenv.length > 1) {
			btn = ' <button type="button" class="btn btn-xs btn-light-danger py-0 px-2 ml-1" style="font-size:11px" onclick="vInutVerVendas(' + f.idx + ')">enviar chaves antigas (' + reenv.length + ')</button>';
		}
		return partes.join(' ') + ' <a href="javascript:;" class="ml-1" style="font-size:11px" onclick="vInutVerVendas(' + f.idx + ')">ver</a>' + btn +
			(dataTxt ? '<br><small class="text-muted">' + ((f.periodo ? f.periodo.nfce : comChave.length) ? 'NFC-e' : 'venda') + ': ' + vInutEsc(dataTxt) + '</small>' : '') +
			(semChave ? '<br><small class="text-muted" title="Vendas que só reservaram o número e nunca geraram NFC-e (rejeitadas sem chave). Não usam o número na SEFAZ.">+ ' + semChave + ' venda(s) sem NFC-e</small>' : '');
	}

	function vInutBadgeEstado(estado, qtd) {
		var e = String(estado || '').toUpperCase(), cls = 'badge-light-dark';
		var semChave = e.indexOf('SEM CHAVE') !== -1;
		if (e.indexOf('APROVADO') === 0) cls = semChave ? 'badge-light-success' : 'badge-danger';
		else if (e.indexOf('PENDENTE') === 0) cls = semChave ? 'badge-light-warning' : 'badge-warning';
		else if (e.indexOf('CANCELADO') === 0) cls = 'badge-light-info';
		else if (e.indexOf('REJEITADO') === 0) cls = 'badge-light-dark';
		return '<span class="badge ' + cls + ' mr-1" title="' + vInutEsc(estado) + '">' + qtd + ' ' + vInutEsc(estado) + '</span>';
	}

	var vInutChavesStatus = [];

	function vInutVerJa() {
		return $('#chk_ja_inutnfce').is(':checked');
	}

	function vInutMostrarTodas() {
		$('#filtro_inutnfce').val('');
		vInutDesenhar();
	}

	// clique numa linha do quadro: mostra so as faixas daquela serie e status
	function vInutFiltrarStatus(i) {
		var p = vInutChavesStatus[i].split('|');
		var valor = 'nfce:' + p[1].toUpperCase() + ':' + p[0];
		var sel = $('#filtro_inutnfce');
		if (!sel.find('option').filter(function () { return this.value === valor; }).length) {
			sel.append($('<option>').val(valor).text('NFC-e ' + p[1] + ' — série ' + p[0]));
		}
		sel.val(valor);
		vInutDesenhar();
	}

	// Quadro: vendas do sistema nas faixas, por serie e status
	function vInutAnalise() {
		var tab = {}, faixasPor = {}, conflitos = 0, proximo = null;
		vInutFaixas.forEach(function (f) {
			if (f.status === 'ja' && !vInutVerJa()) return;
			if (f.conflito) conflitos++;
			if (f.contemProximo && f.status !== 'ja' && f.status !== 'ok') proximo = f;
			var pe = f.vendas_por_estado || {};
			Object.keys(pe).forEach(function (e) {
				var k = f.serie + '|' + e;
				tab[k] = (tab[k] || 0) + pe[e];
				faixasPor[k] = (faixasPor[k] || 0) + 1;
			});
		});
		var chaves = Object.keys(tab).sort();
		if (!chaves.length && !proximo) { $('#analise_inutnfce').hide(); return; }
		var h = '<strong>NFC-e do sistema com a mesma série e número das faixas</strong>' +
			'<table class="table table-sm table-bordered mb-1 mt-1" style="max-width:720px;background:#fff"><thead><tr><th>Série</th><th>Status da NFC-e</th><th>NFC-e</th><th>Faixas</th><th>O que significa</th></tr></thead><tbody>';
		vInutChavesStatus = chaves;
		chaves.forEach(function (k, i) {
			var p = k.split('|'), e = p[1].toUpperCase(), sig = '';
			if (e === 'APROVADO') sig = '<span class="text-danger">número USADO (NFC-e autorizada): não inutilizar</span>';
			else if (e === 'PENDENTE') sig = 'gerada e não autorizada: enviar chave antiga ou inutilizar';
			else if (e.indexOf('REJEITADO') === 0) sig = 'rejeitada: pode inutilizar';
			else if (e.indexOf('CANCELADO') === 0) sig = '<span class="text-danger">cancelada (número usado): não inutilizar</span>';
			h += '<tr style="cursor:pointer" onclick="vInutFiltrarStatus(' + i + ')" title="Clique para ver só estas faixas"><td>' + vInutEsc(p[0]) + '</td><td>' + vInutBadgeEstado(p[1], '') + '</td><td>' + tab[k] + '</td><td>' + faixasPor[k] + '</td><td><small>' + sig + '</small></td></tr>';
		});
		h += '</tbody></table><small class="d-block">Clique numa linha para filtrar a lista. <a href="javascript:;" onclick="vInutMostrarTodas()">Mostrar todas</a></small>';
		if (vInutPdv) h += '<small>Numeração atual do PDV: série <strong>' + vInutPdv.serie + '</strong>, último número <strong>' + vInutPdv.ultimo + '</strong>.</small>';
		if (proximo) {
			h += '<div class="text-danger mt-1"><strong>ATENÇÃO:</strong> a faixa ' + proximo.inicio + ' a ' + proximo.fim + ' (série ' + proximo.serie + ') tem número que o PDV ainda vai usar (próximo: ' + vInutPdv.proximo +
				'). Inutilizar essa faixa bloqueia as próximas vendas (a SEFAZ rejeita número inutilizado).</div>';
		}
		if (conflitos) h += '<div class="text-danger"><strong>' + conflitos + ' faixa(s) com conflito</strong> (NFC-e aprovada ou próximo número do PDV): ficam fora do lote; use "Mostrar: Com conflito" para ver.</div>';
		$('#analise_inutnfce').html(h).show();
	}

	/**
	 * Faixa em conflito: deixa para inutilizar so os numeros livres, tirando os que tem
	 * NFC-e com chave (aprovada/pendente/cancelada) e, se a faixa contem o proximo numero
	 * do PDV, tudo dali para frente (senao as proximas vendas seriam rejeitadas).
	 */
	// Faixas que a SEFAZ recusou com 241: verifica sozinho, uma por vez, quais numeros tem nota.
	// So consulta; nao inutiliza nada.
	var vInutAutoFila = [], vInutAutoAtivo = false, vInutAutoResumo = [];

	function vInutHtml241(idx, msg) {
		return '<span class="badge badge-warning">Tem número com nota nesta faixa</span> <small>A SEFAZ recusou (241), mas não diz qual.</small>' +
			'<br><button type="button" class="btn btn-xs btn-warning py-0 px-2 mt-1" style="font-size:11px" onclick="vInutSepararLivres(' + idx + ', true)">verificar quais têm nota</button>' +
			'<br><small class="text-muted">' + vInutEsc(msg || '') + '</small>';
	}

	function vInutVerificarFila() {
		if (vInutAutoAtivo || vInutProcessando || vInutLoteAtivo) return;
		var f = vInutAutoFila.shift();
		if (!f) {
			if (vInutAutoResumo.length) {
				swal("Verificação automática", vInutAutoResumo.join("\n\n") + "\n\nNada foi inutilizado. Os números livres ficaram com o botão Inutilizar.", "info");
				vInutAutoResumo = [];
			}
			return;
		}
		if (vInutFaixas[f.idx] !== f) { vInutVerificarFila(); return; } // a linha ja foi trocada
		vInutAutoAtivo = f;
		vInutSepararLivres(f.idx, true);
	}

	// fim de uma separacao (com ou sem sucesso): segue a fila automatica
	function vInutSeparou() {
		var f = vInutAutoAtivo;
		if (!f) return;
		vInutAutoAtivo = false;
		// nao separou (sem resposta, faixa grande...): a linha volta a ter o botao para tentar na mao
		if (vInutFaixas[f.idx] === f) {
			f.statusHtml = vInutHtml241(f.idx, f.msg241);
			$('#inut_row_' + f.idx).find('.inut-status').html(f.statusHtml);
		}
		setTimeout(vInutVerificarFila, 300);
	}

	// todos: consulta a faixa inteira (a SEFAZ respondeu 241, mas nao diz qual numero tem nota)
	function vInutSepararLivres(idx, todos) {
		var f = vInutFaixas[idx];
		if (!f || vInutProcessando || vInutLoteAtivo) return;
		var usados = {}, maior = 0;
		(f.vendas_bloqueio || []).forEach(function (v) { if (v.numero) usados[v.numero] = true; });
		(f.numeros_aprovados || []).forEach(function (n) { usados[n] = true; });
		Object.keys(usados).forEach(function (n) { maior = Math.max(maior, parseInt(n, 10)); });
		if (todos) maior = f.fim;
		var base = (f.pendentes && f.pendentes.length) ? f.pendentes : [[f.inicio, f.fim]];

		// numero sem nota no meio dos usados: a venda pode estar "rejeitada" aqui e autorizada na SEFAZ
		var duvidas = [];
		base.forEach(function (p) {
			for (var n = p[0]; n <= Math.min(p[1], maior); n++) if (!usados[n]) duvidas.push(n);
		});
		if (!duvidas.length) { vInutSepararLivresFim(f, usados, []); return; }
		if (todos && duvidas.length > 60) {
			if (vInutAutoAtivo) { vInutSeparou(); return; } // grande demais para consultar sozinho: fica o botao
			swal("Faixa grande", "São " + duvidas.length + " números para consultar um a um. Mude \"Máx. números por envio\" para 50 e clique em Tentar de novo: a SEFAZ aceita os pedaços livres e para no pedaço que tem nota.", "warning");
			return;
		}
		if (duvidas.length > 60) {
			swal("Atenção", "Há " + duvidas.length + " números sem nota no meio dos já usados, e são muitos para consultar um a um. Eles serão enviados como livres; a SEFAZ recusa os que já tiverem nota.", "warning")
				.then(function () { vInutSepararLivresFim(f, usados, []); });
			return;
		}
		vInutProcessando = true;
		var achadas = [], i = 0, celula = $('#inut_row_' + idx).find('.inut-status');
		(function proxima() {
			if (i >= duvidas.length) {
				vInutProcessando = false;
				vInutDesenhar();
				vInutSepararLivresFim(f, usados, achadas);
				return;
			}
			var n = duvidas[i++];
			celula.html('<span class="badge badge-light-info">Consultando na SEFAZ o número ' + n + ' (' + i + ' de ' + duvidas.length + ')...</span>');
			vInutConsultarNumero(f.serie, n, true, function (c) {
				// sem certeza nao separa: inutilizar nao tem volta
				if (!c || !c.ok || (!c.chave && c.situacao !== 'nao_encontrada' && c.situacao !== 'inutilizada')) {
					vInutProcessando = false;
					vInutDesenhar();
					swal("Não separado", "Não deu para confirmar o número " + n + " na SEFAZ. " + (c ? c.message : '') + " Tente de novo.", "error");
					vInutSeparou();
					return;
				}
				if (c.chave || c.situacao === 'inutilizada') usados[n] = c.chave ? true : 'inutilizada';
				if (c.chave) {
					achadas.push(n);
					if (c.gravada) f.numeros_aprovados = (f.numeros_aprovados || []).concat([n]);
					else usados[n] = 'usada'; // nota sem venda neste sistema
				}
				setTimeout(proxima, 1000);
			});
		})();
	}

	function vInutSepararLivresFim(f, usados, achadas) {
		var tipos = {};
		Object.keys(usados).forEach(function (n) { tipos[n] = usados[n] === 'inutilizada' ? 'avulsa' : (usados[n] === 'usada' ? 'usada' : 'chave'); });
		(f.vendas_bloqueio || []).forEach(function (v) { if (/^CANCELADO$/i.test(v.estado)) tipos[v.numero] = 'nota'; });
		(f.numeros_aprovados || []).forEach(function (n) { tipos[n] = 'nota'; });
		var base = (f.pendentes && f.pendentes.length) ? f.pendentes : [[f.inicio, f.fim]];

		// uma linha para cada trecho seguido do mesmo tipo
		var partes = [], b = 0;
		for (var n = f.inicio; n <= f.fim; n++) {
			while (b < base.length && base[b][1] < n) b++;
			var falta = b < base.length && n >= base[b][0];
			var tipo = !falta ? 'ja' : (tipos[n] || (f.contemProximo && n >= vInutPdv.proximo ? 'pdv' : 'livre'));
			var ult = partes[partes.length - 1];
			if (ult && ult.tipo === tipo && tipo !== 'usada') ult.fim = n; else partes.push({ inicio: n, fim: n, tipo: tipo });
		}
		function soma(t) { return partes.reduce(function (s, p) { return s + (p.tipo === t ? p.fim - p.inicio + 1 : 0); }, 0); }
		var txtAchadas = achadas.length ? "\n\nA consulta na SEFAZ achou nota em: " + achadas.join(', ') + "." : "";
		if (!soma('livre') && !soma('avulsa') && !soma('nota') && !soma('usada')) {
			swal("Nada livre", "Não sobrou número livre para inutilizar nesta faixa" + (f.contemProximo ? " (o restante é a numeração atual do PDV; corrija o contador da série " + f.serie + " e gere a prévia de novo)." : "."), "warning");
			vInutSeparou();
			return;
		}

		// o servidor devolve vendas, protocolos e XML de cada trecho
		var fd = new FormData();
		fd.append('arquivo', new File([partes.map(function (p) {
			return [f.serie, p.inicio, p.fim, p.fim - p.inicio + 1].join(';');
		}).join('\n')], 'separadas.txt', { type: 'text/plain' }));
		fd.append('_token', $('#_token').val());
		fd.append('ie_emissor', vInutIeTela());
		vInutProcessando = true;
		$('#inut_row_' + f.idx).find('.inut-status').html('<span class="badge badge-light-info">Separando...</span>');
		$.ajax({
			type: 'POST', url: path + 'frenteCaixa/importarNumerosInutilizacao', data: fd,
			processData: false, contentType: false, dataType: 'json',
			success: function (res) {
				vInutProcessando = false;
				var porFaixa = {};
				((res && res.ranges) || []).forEach(function (r) { porFaixa[r.serie + '-' + r.inicio + '-' + r.fim] = r; });
				var linhas = partes.map(function (p) {
					var r = porFaixa[f.serie + '-' + p.inicio + '-' + p.fim];
					if (r) r.tipo = p.tipo;
					return r;
				});
				if (linhas.some(function (r) { return !r; })) {
					vInutDesenhar();
					swal("Não separado", "O servidor não devolveu todos os trechos. Tente de novo.", "error");
					vInutSeparou();
					return;
				}
				// a primeira fica no lugar da original e as outras vao para o fim do array: nao muda o indice de ninguem
				var rotulo = f.rotulo || String(f.idx + 1), ordem = f.ordem;
				linhas.forEach(function (r, i) {
					var idx = i === 0 ? f.idx : vInutFaixas.length;
					r.rotulo = rotulo + '.' + (i + 1);
					r.ordem = ordem + '.' + ('0000' + (i + 1)).slice(-5);
					vInutFaixas[idx] = r;
					vInutPreparar(r, idx);
				});
				$('#filtro_inutnfce, #busca_inutnfce, #filtro_serie_inutnfce').val('');
				vInutOrdem = {campo: 'idx', dir: 1};
				vInutDesenhar();
				var tr = document.getElementById('inut_row_' + f.idx);
				if (tr && tr.scrollIntoView) tr.scrollIntoView({ block: 'nearest' });
				var livres = soma('livre') + soma('avulsa');
				if (vInutAutoAtivo) {
					vInutAutoResumo.push("Faixa " + f.inicio + " a " + f.fim + " (série " + f.serie + "): " + (achadas.length ? "nota em " + achadas.join(', ') : "nenhuma nota achada") +
						"; " + livres + " número(s) livre(s).");
					vInutSeparou();
					return;
				}
				swal("Separado", "A faixa " + f.inicio + " a " + f.fim + " virou " + linhas.length + " linhas (" + rotulo + ".1 a " + rotulo + "." + linhas.length + "):\n" +
					"• " + livres + " número(s) livre(s): botão Inutilizar\n" +
					"• " + (soma('nota') + soma('usada')) + " número(s) com nota: botão de XML na linha" +
					(soma('chave') ? "\n• " + soma('chave') + " número(s) com NFC-e ainda não autorizada" : "") +
					(soma('pdv') ? "\n• " + soma('pdv') + " número(s) da numeração atual do PDV" : "") +
					(soma('ja') ? "\n• " + soma('ja') + " número(s) já inutilizado(s)" : "") +
					txtAchadas + "\n\nAinda não foi inutilizado nada.", "success");
			},
			error: function () {
				vInutProcessando = false;
				vInutDesenhar();
				swal("Não separado", "O servidor não respondeu. Tente de novo.", "error");
				vInutSeparou();
			}
		});
	}

	// Numeros livres que sairam de uma separacao e ainda faltam inutilizar
	function vInutLivresSeparados() {
		return vInutFaixas.filter(function (f) { return (f.tipo === 'livre' || f.tipo === 'avulsa') && vInutSelecionavel(f); });
	}

	function vInutInutilizarLivres() {
		vInutLote(vInutLivresSeparados().map(function (f) { return f.idx; }), "Inutilizar os números livres?");
	}

	// XML das notas de uma linha; ate 20 consulta tambem a SEFAZ (traz o protocolo), acima disso so os arquivos salvos
	function vInutXmlNotasLinha(idx, btn) {
		var f = vInutFaixas[idx], itens = [];
		if (!f) return;
		if (f.quantidade > 20) { vInutXmlGeral([f]); return; }
		for (var n = f.inicio; n <= f.fim; n++) itens.push({ serie: f.serie, numero: n });
		vInutXmlNotas(itens, btn);
	}



	function vInutVerVendas(idx) {
		var f = vInutFaixas[idx];
		if (!f) return;
		var div = document.createElement('div');
		div.style.cssText = 'text-align:left;max-height:55vh;overflow:auto;font-size:12px';
		var t = '<table class="table table-sm mb-0"><thead><tr><th>Nº</th><th>Série</th><th>Data</th><th>Origem</th><th>Valor</th><th>Situação</th><th></th></tr></thead><tbody>';
		var grupo = null;
		(f.vendas_lista || []).forEach(function (v) {
			var g = v.chave ? 'c' : 's';
			if (g !== grupo) {
				grupo = g;
				t += '<tr><td colspan="7" class="font-weight-bold ' + (g === 'c' ? 'text-dark' : 'text-muted') + '" style="background:#f3f6f9">' +
					(g === 'c' ? 'NFC-e com chave (número usado na série ' + f.serie + ')' : 'Vendas sem NFC-e (só reservaram o número; não usam o número na SEFAZ)') + '</td></tr>';
			}
			t += '<tr' + (v.chave ? '' : ' class="text-muted"') + '><td>' + v.numero + '</td><td>' + (v.serie == null ? '?' : v.serie) + '</td><td>' + vInutEsc(v.data || '-') + '</td>' +
				'<td>' + (v.tabela === 'venda_caixas' ? 'PDV' : 'Venda') + ' #' + v.id + '</td>' +
				'<td style="white-space:nowrap"><strong>' + vInutValor(v) + '</strong></td>' +
				'<td class="inut-vst-' + v.id + '">' + vInutEsc(v.estado || '-') + '</td>' +
				'<td>' + (v.pode_reenviar ? '<button type="button" class="btn btn-xs btn-light-danger py-0 px-2 inut-reenv-' + v.id + '" onclick="vInutReenviarChave(' + idx + ',' + v.id + ')">enviar chave antiga</button>' : '') + '</td></tr>' +
				(v.chave ? '<tr><td colspan="7" class="text-muted pt-0" style="font-size:10px;border-top:0">chave ' + v.chave + ' ' + vInutLinkXml(v) + '</td></tr>' : '');
		});
		if ((f.vendas_total || 0) > (f.vendas_lista || []).length) t += '<tr><td colspan="7">... e mais ' + (f.vendas_total - f.vendas_lista.length) + '</td></tr>';
		var pe = f.vendas_por_estado || {}, notas = Object.keys(pe).reduce(function (s, e) { return s + (/^(APROVADO|CANCELADO)$/i.test(e) ? pe[e] : 0); }, 0);
		div.innerHTML = (notas ? '<button type="button" class="btn btn-success btn-sm mb-2" onclick="vInutXmlGeral([vInutFaixas[' + idx + ']], true)"><i class="la la-download"></i> Baixar todos os XML das notas (' + notas + ')</button>' : '') +
			t + '</tbody></table>';
		swal({
			title: 'Vendas na faixa ' + (f.inicio === f.fim ? f.inicio : f.inicio + ' a ' + f.fim) + ' (série ' + f.serie + ')',
			text: 'NFC-e do sistema com a mesma série e número (da chave). "Enviar chave antiga" transmite a mesma NFC-e para a SEFAZ.',
			content: div,
			buttons: 'Fechar'
		});
	}

	// Envia a NFC-e pendente com a MESMA chave (sem gerar numero novo)
	function vInutReenviarChave(idx, vendaId) {
		var f = vInutFaixas[idx];
		if (!f) return;
		var v = (f.vendas_lista || []).filter(function (x) { return x.id === vendaId; })[0];
		if (!v) return;
		var enviar = function () {
			var btns = $('.inut-reenv-' + vendaId);
			btns.prop('disabled', true).text('enviando...');
			$.ajax({
				type: 'POST',
				url: path + 'nfce/reenviarChaveAntiga',
				dataType: 'json',
				data: {id: vendaId, _token: $('#_token').val()},
				success: function (r) { fim(r); },
				error: function (x) { fim(x.responseJSON || {ok: false, message: 'Erro de comunicação'}); }
			});
		};
		var fim = function (r) {
			if (r && r.estado) v.estado = r.estado;
			if (r && r.aprovado) {
				v.pode_reenviar = false;
				(f.vendas_bloqueio || []).forEach(function (b) { if (b.id === vendaId) b.estado = 'APROVADO'; });
			}
			$('.inut-vst-' + vendaId).text(v.estado || '-');
			$('.inut-reenv-' + vendaId).prop('disabled', !!(r && r.aprovado)).text(r && r.aprovado ? 'aprovada' : 'enviar chave antiga');
			$('#inut_row_' + idx).children('td').eq(6).html(vInutVendasHtml(f));
			var msg = (r && r.message) ? r.message : 'Sem resposta.';
			if (r && r.aprovado) msg += '\n\nO número ' + v.numero + ' (série ' + v.serie + ') agora está USADO: não inutilize esse número (se for faixa, inutilize só o restante).';
			msg = 'Nº ' + v.numero + ' série ' + v.serie + ' — ' + vInutValor(v) + '\nChave ' + v.chave + '\n\n' + msg;
			swal(r && r.aprovado ? 'Autorizada' : 'Não autorizada', msg, r && r.aprovado ? 'success' : 'error');
		};
		swal({
			title: 'Enviar chave antiga?',
			text: 'Nº ' + v.numero + ' série ' + v.serie + ' — venda PDV #' + v.id + ' de ' + (v.data || '-') + '.\nValor: ' + vInutValor(v) + '\nChave ' + v.chave +
				'\n\nPrimeiro consulta a chave na SEFAZ; se não estiver autorizada, transmite o XML assinado salvo (mesma chave). A SEFAZ pode rejeitar por data de emissão antiga.',
			icon: 'warning',
			buttons: ['Cancelar', 'Enviar']
		}).then(function (ok) { if (ok) enviar(); });
	}

	function vInutIeHtml(f) {
		if (f.status === 'ja') {
			var semIe = !f.ie_gravada || String(f.ie_gravada).indexOf('sem IE') !== -1;
			return '<strong>' + vInutEsc(f.ie_gravada || 'sem IE') + '</strong>' +
				(semIe ? ' <button type="button" class="btn btn-xs btn-light-warning py-0 px-2 ml-1" style="font-size:11px" onclick="vInutPreencherIeLinhas([' + f.idx + '])" title="Gravar a IE nesta inutilização">preencher IE</button>' : '');
		}
		if (f.status === 'ok') return '<strong>' + vInutEsc(f.ieUsada || vInutEmissorIe || '-') + '</strong>';
		return '<span class="text-muted">' + vInutEsc(vInutEmissorIe || '-') + '</span>';
	}

	// SEFAZ respondeu 241: o numero ja tem NFC-e, entao nao da para inutilizar
	function vInutUsadaHtml(data) {
		return '<span class="badge badge-warning">Número já usado na SEFAZ</span> <small>Não pode ser inutilizado. Consulte a nota no portal da SEFAZ' +
			' (retorno 241' + (data ? ' em ' + vInutEsc(data) : '') + ').</small>';
	}

	// Ultima coluna: inutilizar (quando falta) e/ou baixar o XML da faixa
	function vInutAcaoHtml(f) {
		var h = '';
		if (f.status === 'usada') {
			h += '<button type="button" class="btn btn-sm btn-light-primary mb-1" onclick="vInutConsultarLinha(' + f.idx + ')" title="Busca na SEFAZ a nota com esta série e número e salva o resultado">' +
				(f.consulta && f.consulta.chave ? 'Consultar de novo' : 'Consultar NFC-e') + '</button>';
		}
		if (f.status === 'usada') {
			h += '<button type="button" class="btn btn-sm btn-primary mb-1" onclick="vInutXmlNotas([{ serie: ' + f.serie + ', numero: ' + f.inicio + ' }], this)" title="Baixa o XML desta nota"><i class="la la-download"></i> XML da nota</button>';
		}
		if (f.status === 'nota') {
			h += '<button type="button" class="btn btn-sm btn-primary" onclick="vInutXmlNotasLinha(' + f.idx + ', this)" title="Baixa um ZIP com o XML das notas desta linha"><i class="la la-download"></i> XML das notas (' + f.quantidade + ')</button>';
		}
		if (!vInutExportavel(f) && f.status !== 'nota' && f.status !== 'bloqueada' && !(f.consulta && f.consulta.chave)) {
			h += '<button type="button" class="btn btn-sm btn-light-success spinner-white spinner-right inut-btn' + (f.enviando ? ' spinner' : '') + '" ' +
				((f.btnDisabled || f.enviando) ? 'disabled ' : '') + 'onclick="vInutConfirmar(' + f.idx + ')">' + f.btnTexto + '</button>';
		}
		if (f.qtd_xml > 0) {
			h += '<button type="button" class="btn btn-sm btn-light-primary' + (h ? ' mt-1' : '') + '" onclick="vInutXmlLinha(' + f.idx + ', this)" title="Baixar o XML da inutilização desta faixa">' +
				'<i class="la la-download"></i> XML' + (f.qtd_xml > 1 ? ' (' + f.qtd_xml + ')' : '') + '</button>';
		} else if (vInutExportavel(f)) {
			h += '<button type="button" class="btn btn-sm btn-light-warning" onclick="vInutGerarXmlConsulta(' + f.idx + ')" title="Consulta a SEFAZ e salva a resposta, com o protocolo, em XML">Gerar XML</button>';
		}
		return h;
	}

	var vInutSituacoes = {
		autorizada: ['badge-success', 'NFC-e AUTORIZADA'], cancelada: ['badge-info', 'NFC-e CANCELADA'], denegada: ['badge-danger', 'NFC-e DENEGADA'],
		inutilizada: ['badge-dark', 'INUTILIZADO'], nao_encontrada: ['badge-light-dark', 'Nota não encontrada'], indefinida: ['badge-light-danger', 'Sem resposta conclusiva']
	};

	// Resultado da consulta por serie + numero. idx = linha da previa ('' = numero digitado)
	function vInutConsultaHtml(c, idx) {
		var s = vInutSituacoes[c.situacao] || vInutSituacoes.indefinida;
		var h = '<span class="badge ' + s[0] + '">' + s[1] + '</span> <small>';
		if (c.chave) {
			var k = c.conferido || {};
			if (Number(k.serie) === Number(c.serie) && Number(k.numero) === Number(c.numero)) {
				h += '<span class="text-success" title="CNPJ, modelo, série e número lidos de dentro da chave que a SEFAZ devolveu"><strong>✔ Série ' + vInutEsc(k.serie) + ' e número ' + vInutEsc(k.numero) + ' conferidos</strong></span> (CNPJ ' + vInutEsc(k.cnpj) + ', emissão ' + vInutEsc(k.mes) + ')<br>';
			}
			h += 'Chave <strong>' + vInutEsc(c.chave) + '</strong>' + (c.protocolo ? ' — Prot. ' + vInutEsc(c.protocolo) : '') +
				(c.data ? ' — ' + vInutEsc(String(c.data).replace(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}:\d{2}).*$/, '$3/$2/$1 $4')) : '');
		} else {
			h += vInutEsc(c.message);
		}
		if (c.venda) {
			h += '<br>Venda PDV #' + c.venda.id + ' de ' + vInutEsc(c.venda.data) + ', ' + vInutValor(c.venda) + ' (' + vInutEsc(c.venda.estado) + ')';
			if (c.gravada) h += ' — <strong class="text-success">chave gravada</strong>' + (c.estado_anterior && c.estado_anterior !== 'APROVADO' ? ' (estava ' + vInutEsc(c.estado_anterior) + ')' : '');
			else if (c.situacao === 'autorizada') h += ', está sem a chave.' + (c.aviso ? ' ' + vInutEsc(c.aviso) : '') + ' <a href="javascript:;" onclick="vInutGravarChave(' + c.serie + ',' + c.numero + ',\'' + idx + '\')">Gravar chave na venda</a>';
			if (c.gravada && c.tem_xml) h += ' · <a href="' + path + 'nfce/baixarXml/' + c.venda.id + '" target="_blank">baixar XML</a>';
		}
		return h + '</small>';
	}

	function vInutConsultarNumero(serie, numero, gravar, callback) {
		$.ajax({
			type: 'POST', url: path + 'frenteCaixa/consultarNumeroNfce', dataType: 'json',
			data: {
				serie: serie, numero: numero, gravar: gravar ? 1 : '',
				cnpj_emissor: vInutCnpjTela(), ie_emissor: vInutIeTela(), _token: $('#_token').val()
			},
			success: callback,
			error: function (x) { callback(x.responseJSON && x.responseJSON.message ? x.responseJSON : { ok: false, message: 'Erro de comunicação' }); }
		});
	}

	function vInutConsultarDigitado() {
		var serie = $.trim($('#consulta_serie_nfce').val()), numero = $.trim($('#consulta_numero_nfce').val());
		if (serie === '' || !(parseInt(numero, 10) > 0)) {
			swal("Atenção", "Informe a série e o número.", "warning");
			return;
		}
		$('#btn-consulta-numero').prop('disabled', true);
		$('#resultado_consulta_numero').text('Consultando...').show();
		vInutConsultarNumero(serie, numero, true, function (c) {
			$('#btn-consulta-numero').prop('disabled', false);
			$('#resultado_consulta_numero').html('Série ' + vInutEsc(serie) + ', número ' + vInutEsc(numero) + ': ' +
				(c && c.ok ? vInutConsultaHtml(c, '') : '<span class="text-danger">' + vInutEsc(c ? c.message : 'Sem resposta.') + '</span>'));
		});
	}

	function vInutAplicarConsulta(f, c) {
		if (c && c.ok) {
			f.consulta = c;
			f.statusHtml = vInutConsultaHtml(c, f.idx);
			if (c.protocolo) f.protocolos = [String(c.protocolo)];
			if (c.gravada && c.venda) {
				// a venda agora tem a chave: atualiza a coluna "NFC-e no sistema" sem gerar a previa de novo
				f.temVenda = true;
				f.periodo = null;
				f.vendas_total = 1;
				f.vendas_por_estado = {};
				f.vendas_por_estado[c.venda.estado] = 1;
				f.vendas_lista = [{ tabela: 'venda_caixas', id: c.venda.id, serie: c.serie, numero: c.numero, estado: c.venda.estado, data: c.venda.data, chave: c.chave, valor: c.venda.valor }];
			}
		} else {
			f.statusHtml = vInutUsadaHtml(f.usado_sefaz) + '<br><small class="text-danger">Consulta falhou: ' + vInutEsc(c ? c.message : '') + '</small>';
		}
		var row = $('#inut_row_' + f.idx);
		row.find('.inut-status').html(f.statusHtml);
		row.find('.inut-prot').html(vInutProtocoloHtml(f));
		row.find('.inut-acao').html(vInutAcaoHtml(f));
		row.children('td').eq(6).html(vInutVendasHtml(f));
		vInutResumo();
	}

	function vInutConsultarLinha(idx, callback) {
		var f = vInutFaixas[idx];
		if (!f) return;
		$('#inut_row_' + idx).find('.inut-acao button').prop('disabled', true);
		$('#inut_row_' + idx).find('.inut-status').html('<span class="badge badge-light-info">Consultando na SEFAZ...</span>');
		vInutConsultarNumero(f.serie, f.inicio, true, function (c) {
			vInutAplicarConsulta(f, c);
			if (callback) callback(c);
		});
	}

	function vInutUsadasSemConsulta() {
		return vInutFaixas.filter(vInutConsultavel);
	}

	// uma por vez, com intervalo, para a SEFAZ nao bloquear por excesso de consultas
	function vInutConsultarUsadas() {
		var fila = vInutUsadasSemConsulta(), marcadas = fila.filter(function (f) { return f.sel; });
		if (marcadas.length) fila = marcadas;
		var achadas = 0, total = fila.length, falhas = 0;
		if (!total || vInutProcessando || vInutLoteAtivo) return;
		$('#btn-consultar-usadas').prop('disabled', true);
		(function proxima() {
			var f = falhas < 3 ? fila.shift() : null;
			if (!f) {
				$('#btn-consultar-usadas').prop('disabled', false);
				vInutResumo();
				swal(falhas >= 3 ? "Interrompido" : "Concluído", achadas + " de " + total + " nota(s) localizada(s) na SEFAZ. Confira na lista.", achadas === total ? "success" : "warning");
				return;
			}
			vInutConsultarLinha(f.idx, function (c) {
				if (c && c.ok && c.chave) achadas++;
				falhas = c && c.ok ? 0 : falhas + 1;
				setTimeout(proxima, 1000);
			});
		})();
	}

	function vInutGravarChave(serie, numero, idx) {
		swal({
			title: "Gravar a chave na venda?",
			text: "Série " + serie + ", número " + numero + ". A chave confirmada na SEFAZ será gravada na venda do sistema que ficou sem ela, e a venda fica como APROVADO. Valor e itens não mudam.",
			icon: "info",
			buttons: ["Cancelar", "Gravar"]
		}).then(function (ok) {
			if (!ok) return;
			vInutConsultarNumero(serie, numero, true, function (c) {
				if (c && c.ok && c.gravada) {
					if (idx === '') $('#resultado_consulta_numero').html('Série ' + serie + ', número ' + numero + ': ' + vInutConsultaHtml(c, ''));
					else vInutAplicarConsulta(vInutFaixas[idx], c);
				}
				swal(c && c.gravada ? "Pronto" : "Não gravada", c ? (c.aviso || c.message) : 'Sem resposta.', c && c.gravada ? "success" : "error");
			});
		});
	}

	function vInutXmlNotas(itens, btn) {
		var fd = new FormData();
		fd.append('_token', $('#_token').val());
		fd.append('cnpj_emissor', vInutCnpjTela());
		fd.append('ie_emissor', vInutIeTela());
		fd.append('itens', JSON.stringify(itens));
		$(btn).prop('disabled', true);
		if (itens.length > 1) swal("Gerando XML", "Consultando " + itens.length + " notas na SEFAZ, cerca de 1 a 2 segundos cada. Aguarde o arquivo baixar.", "info");
		vInutBaixarZip('frenteCaixa/xmlNumerosNfce', fd, 'nfce_consultadas.zip')
			.then(function (nome) {
				swal("Pronto", "ZIP baixado: " + nome + ". A pasta xml_completo tem as notas originais que estavam neste servidor; consulta_sefaz tem a resposta da SEFAZ com o protocolo.", "success");
			})
			.catch(function (e) { swal("Erro", String(e.message || e).substring(0, 400), "error"); })
			.then(function () { $(btn).prop('disabled', false); });
	}

	function vInutXmlConsultadas() {
		var notas = vInutFaixas.filter(function (f) { return f.status === 'usada'; }), marcadas = notas.filter(function (f) { return f.sel; });
		var itens = (marcadas.length ? marcadas : notas).map(function (f) { return { serie: f.serie, numero: f.inicio }; });
		if (itens.length > 50) {
			swal("Atenção", "São " + itens.length + " notas; o limite é 50 por vez. Marque até 50 linhas.", "warning");
			return;
		}
		if (itens.length) vInutXmlNotas(itens, '#btn-xml-usadas');
	}

	function vInutCsvConsultadas() {
		var linhas = ['serie;numero;situacao;chave;protocolo;data_autorizacao;venda;data_venda;valor'];
		vInutFaixas.forEach(function (f) {
			var c = f.consulta;
			if (!c || !c.chave) return;
			// apostrofo: sem ele o Excel arredonda a chave e o protocolo
			linhas.push([c.serie, c.numero, c.situacao, "'" + c.chave, "'" + (c.protocolo || ''), c.data || '',
				c.venda ? c.venda.id : '', c.venda ? c.venda.data : '', c.venda ? Number(c.venda.valor).toFixed(2).replace('.', ',') : ''].join(';'));
		});
		var a = document.createElement('a');
		a.href = URL.createObjectURL(new Blob(['﻿' + linhas.join('\r\n')], { type: 'text/csv;charset=utf-8' }));
		a.download = 'nfce_ja_usadas.csv';
		document.body.appendChild(a); a.click(); a.remove();
	}

	function vInutXmlLinha(idx, btn) {
		var f = vInutFaixas[idx];
		if (!f) return;
		var fd = new FormData();
		fd.append('_token', $('#_token').val());
		fd.append('ie', vInutIeTela());
		fd.append('avulso', '1');
		fd.append('faixas', JSON.stringify([{ serie: f.serie, inicio: f.inicio, fim: f.fim }]));
		$(btn).prop('disabled', true);
		vInutBaixarZip('frenteCaixa/xmlInutilizacoes', fd, 'inutilizacao.xml')
			.catch(function (e) { swal("Erro", String(e.message || e).substring(0, 400), "error"); })
			.then(function () { $(btn).prop('disabled', false); });
	}

	// Ja estava inutilizada: repete o pedido, e a SEFAZ responde com o protocolo. Essa resposta vira o XML
	function vInutGerarXmlConsulta(idx) {
		var f = vInutFaixas[idx];
		if (!f || vInutProcessando) return;
		var just = vInutValidarJustificativa();
		if (!just || !vInutValidarEmissor()) return;
		swal({
			title: "Consultar na SEFAZ e gerar XML?",
			text: "Série " + f.serie + ", número " + (f.inicio === f.fim ? f.inicio : f.inicio + " a " + f.fim) + "." + vInutTextoEmissor() +
				"\n\nO sistema repete o pedido de inutilização. Como já está inutilizada, a SEFAZ responde informando o protocolo, e essa resposta é salva em XML.",
			icon: "info",
			buttons: ["Cancelar", "Consultar"]
		}).then(function (ok) {
			if (!ok) return;
			vInutProcessando = true;
			var acao = $('#inut_row_' + idx).find('.inut-acao');
			acao.find('button').prop('disabled', true).text('Consultando...');
			$.ajax({
				type: 'POST', url: path + 'nf/inutilizarnfce', dataType: 'json',
				data: {
					justificativa: just, serie: f.serie, ano: $.trim($('#ano_inutnfce').val()),
					nInicio: f.inicio, nFinal: f.fim, so_protocolo: 1,
					cnpj_emissor: vInutCnpjTela(), ie_emissor: vInutIeTela(), _token: $('#_token').val()
				},
				success: fim,
				error: function (x) { fim(x.responseJSON || 'Erro de comunicação'); }
			});
			function fim(e) {
				vInutProcessando = false;
				var temXml = e && (e.tem_xml || (e.infInut && String(e.infInut.cStat) === '102'));
				if (temXml) {
					f.qtd_xml = 1;
					var nProt = e.infInut.nProt ? String(e.infInut.nProt) : '';
					f.protocolos = f.protocolos || [];
					if (nProt && f.protocolos.indexOf(nProt) === -1) f.protocolos.push(nProt);
				}
				var row = $('#inut_row_' + idx);
				row.find('.inut-acao').html(vInutAcaoHtml(f));
				row.find('.inut-prot').html(vInutProtocoloHtml(f));
				vInutResumo();
				if (temXml) vInutXmlLinha(idx, row.find('.inut-acao button').last());
				else swal("XML não gerado", "Resposta: " + vInutRespostaMsg(e), "error");
			}
		});
	}

	function vInutProtocoloHtml(f) {
		var ps = f.protocolos || [];
		if (!ps.length) return '<span class="text-muted">-</span>';
		return '<strong title="' + vInutEsc(ps.join(', ')) + '">' + vInutEsc(ps[0]) + '</strong>' +
			(ps.length > 1 ? ' <small class="text-muted">+' + (ps.length - 1) + '</small>' : '');
	}

	var vInutPesoStatus = {pendente: 1, erro: 2, usada: 3, nota: 3, bloqueada: 3, ja: 4, ok: 5};

	// Situacao inicial de cada linha da previa
	function vInutPreparar(f, idx) {
		f.idx = idx;
		f.ordem = f.ordem || ('00000' + idx).slice(-6);
		f.quantidade = f.fim - f.inicio + 1;
		var jaTudo = f.ja_inutilizados && f.ja_inutilizados >= f.quantidade;
		var comNota = 0;
		if (!jaTudo && f.ja_inutilizados > 0) {
			var notas = {}, falta = f.quantidade - f.ja_inutilizados;
			(f.numeros_aprovados || []).forEach(function (n) { notas[n] = true; });
			(f.vendas_bloqueio || []).forEach(function (v) { if (String(v.estado).toUpperCase() === 'CANCELADO') notas[v.numero] = true; });
			comNota = Object.keys(notas).filter(function (n) {
				return (f.faltam || []).some(function (p) { return n >= Number(p[0]) && n <= Number(p[1]); });
			}).length;
			if (comNota === falta) jaTudo = true; else comNota = 0;
		}
		// Inutiliza exatamente o que a notificacao pede, na serie de cada faixa (sem bloqueio por vendas)
		f.status = jaTudo ? 'ja' : 'pendente';
		f.statusHtml = jaTudo
			? '<span class="badge badge-light-dark">Já inutilizada no sistema</span>' +
				(comNota ? '<br><small>' + f.ja_inutilizados + ' número(s) inutilizado(s) e ' + comNota + ' com nota (para lançar). Nada pendente.</small>' : '')
			: (f.ja_inutilizados > 0
				? '<span class="badge badge-light-warning">Pendente (' + f.ja_inutilizados + ' já inutilizado(s) na faixa)</span>'
				: '<span class="badge badge-light-primary">Pendente</span>');
		f.vendasChave = (f.vendas_bloqueio || []).length;
		f.temVenda = (f.vendas_total || 0) > 0;
		f.aprovadas = (f.numeros_aprovados || []).length;
		f.contemProximo = !!(vInutPdv && parseInt(f.serie, 10) === vInutPdv.serie && vInutPdv.proximo <= f.fim);
		f.conflito = !jaTudo && (f.aprovadas > 0 || f.contemProximo);
		if (f.conflito) {
			if (f.aprovadas > 0) f.statusHtml += '<br><span class="badge badge-danger mt-1">' + f.aprovadas + ' número(s) com NFC-e APROVADA</span>';
			if (f.contemProximo) f.statusHtml += '<br><span class="badge badge-danger mt-1">tem número que o PDV ainda vai usar (próximo: ' + vInutPdv.proximo + ')</span>';
			f.statusHtml += '<br><button type="button" class="btn btn-xs btn-warning py-0 px-2 mt-1" style="font-size:11px" onclick="vInutSepararLivres(' + idx + ')">separar só os números livres</button>';
			f.rowClass = 'table-danger';
		}
		f.rowClass = jaTudo ? 'inut-apagada' : '';
		// pedacos que faltam inutilizar (faixa que parou no meio vem com 'faltam' do servidor)
		f.pendentes = (f.faltam && f.faltam.length && f.ja_inutilizados > 0)
			? f.faltam.map(function (p) { return [parseInt(p[0], 10), parseInt(p[1], 10)]; })
			: [[f.inicio, f.fim]];
		f.btnTexto = 'Inutilizar';
		f.btnDisabled = jaTudo;
		if (!jaTudo && f.usado_sefaz) {
			f.status = 'usada';
			f.statusHtml = vInutUsadaHtml(f.usado_sefaz);
			f.btnTexto = 'Verificar de novo';
			f.conflito = false; // ja esta resolvida: e nota, nao vai ser inutilizada
			if (f.consulta) {
				f.statusHtml = vInutConsultaHtml(f.consulta, idx);
				if (f.consulta.protocolo) f.protocolos = [String(f.consulta.protocolo)];
			}
		}
		// todos os numeros da linha tem nota: nao ha o que inutilizar, so baixar o XML
		var todasNotas = {};
		(f.numeros_aprovados || []).forEach(function (n) { todasNotas[n] = true; });
		(f.vendas_bloqueio || []).forEach(function (v) { if (/^CANCELADO$/i.test(v.estado)) todasNotas[v.numero] = true; });
		if (f.status === 'pendente' && Object.keys(todasNotas).length >= f.quantidade) {
			f.status = 'nota';
			f.conflito = false;
			f.statusHtml = '<span class="badge badge-success">Com nota: lançar, não inutilizar</span>';
		} else if (f.status === 'pendente' && (f.tipo === 'chave' || f.tipo === 'pdv')) {
			f.status = 'bloqueada';
			f.conflito = false;
			f.statusHtml = '<span class="badge badge-light-warning">Fora da inutilização</span> <small>' + (f.tipo === 'pdv'
				? 'Numeração atual do PDV (próximo ' + vInutPdv.proximo + ').'
				: 'NFC-e com chave e ainda não autorizada: clique em "ver" para enviar a chave antiga.') + '</small>';
		} else if (f.status === 'pendente' && f.tipo === 'livre') {
			f.statusHtml = '<span class="badge badge-light-primary">Livre: pode inutilizar</span>';
		} else if (f.status === 'pendente' && f.tipo === 'avulsa') {
			f.statusHtml = '<span class="badge badge-light-primary">Já inutilizado na SEFAZ</span> <small>Clique em Inutilizar para gravar o protocolo aqui.</small>';
		}
	}

	function vInutRenderizar(faixas) {
		vInutFaixas = faixas || [];
		vInutOrdem = {campo: 'idx', dir: 1};
		$('#filtro_inutnfce, #busca_inutnfce').val('');

		if (!vInutFaixas.length) {
			$('#lista_inutnfce').html('');
			$('#box_previa_inutnfce').hide();
			$('#btn-inutilizar-todas-inutnfce').hide();
			swal("Atenção", "Nenhuma faixa encontrada.", "warning");
			return;
		}

		vInutFaixas.forEach(vInutPreparar);

		var selSerie = $('#filtro_serie_inutnfce').html('<option value="">Todas</option>'), seriesVistas = {};
		vInutFaixas.forEach(function (f) {
			if (seriesVistas[f.serie]) return;
			seriesVistas[f.serie] = true;
			selSerie.append($('<option>').val(f.serie).text(f.serie));
		});

		$('#box_previa_inutnfce').show();
		vInutDesenhar();
	}

	function vInutOrdenar(campo) {
		if (vInutOrdem.campo === campo) {
			vInutOrdem.dir = -vInutOrdem.dir;
		} else {
			// quantidade comeca da maior para a menor
			vInutOrdem = {campo: campo, dir: campo === 'quantidade' ? -1 : 1};
		}
		vInutDesenhar();
	}

	function vInutResumo() {
		var cont = {pendente: 0, erro: 0, usada: 0, nota: 0, bloqueada: 0, ok: 0, ja: 0}, total = 0;
		vInutFaixas.forEach(function (f) { cont[f.status] = (cont[f.status] || 0) + 1; total += f.quantidade; });
		var partes = [cont.pendente + ' pendente(s)'];
		if (cont.ok) partes.push(cont.ok + ' inutilizada(s)');
		if (cont.erro) partes.push(cont.erro + ' com erro');
		if (cont.nota) partes.push(cont.nota + ' com nota (não inutilizar)');
		if (cont.usada) partes.push(cont.usada + ' já usada(s) em nota na SEFAZ');
		var comCons = vInutFaixas.filter(function (f) { return f.consulta && f.consulta.chave; }).length;
		$('#qtd_csv_usadas').text(comCons);
		$('#btn-csv-usadas').toggle(comCons > 0);
		if (cont.ja) partes.push(cont.ja + ' já inutilizada(s) antes' + (vInutVerJa() ? '' : ' (ocultas)'));
		var comVenda = vInutFaixas.filter(function (f) { return f.vendasChave > 0 && (f.status === 'pendente' || f.status === 'erro'); }).length;
		if (comVenda) partes.push(comVenda + ' pendente(s) com venda com chave');
		$('#resumo_inutnfce').text(vInutFaixas.length + ' faixa(s), ' + total + ' número(s) — ' + partes.join(', ') + '.');
		$('#btn-inutilizar-todas-inutnfce').toggle(cont.pendente > 0 && !vInutLoteAtivo);
		var semNfce = vInutFaixas.filter(vInutPendenteSemNfce);
		$('#qtd_semnfce_inutnfce').text(semNfce.length + ' faixa(s), ' + semNfce.reduce(function (t, f) { return t + f.quantidade; }, 0) + ' nº');
		$('#btn-inutilizar-semnfce-inutnfce').toggle(semNfce.length > 0 && !vInutLoteAtivo);
		var livres = vInutLivresSeparados();
		$('#qtd_livres_inutnfce').text(livres.reduce(function (t, f) { return t + f.quantidade; }, 0));
		$('#btn-inutilizar-livres').toggle(livres.length > 0 && !vInutLoteAtivo);
		var semIe = vInutLinhasSemIe();
		$('#qtd_semie_lote').text(semIe.length);
		$('#btn_preencher_ie_lote').toggle(semIe.length > 0);
		vInutAtualizarSel();
		vInutAnalise();
	}

	// Pode selecionar: ainda nao inutilizada (pendente ou com erro) e nao esta sendo enviada
	function vInutSelecionavel(f) {
		return (f.status === 'pendente' || f.status === 'erro') && !f.enviando;
	}

	// Pode marcar para exportar o XML: faixa ja inutilizada (antes ou agora)
	function vInutExportavel(f) {
		return f.status === 'ja' || f.status === 'ok';
	}

	// Tem inutilizacao gravada na faixa, inteira ou so em parte
	function vInutTemXml(f) {
		return vInutExportavel(f) || f.ja_inutilizados > 0 || (f.partesOk || []).length > 0;
	}

	// faixas desenhadas com o filtro atual
	var vInutVisiveis = [];

	// Numero ja usado na SEFAZ e ainda sem a chave: pode marcar para consultar em lote
	function vInutConsultavel(f) {
		return f.status === 'usada' && !(f.consulta && f.consulta.chave);
	}

	// Linha que tem algo para o ZIP geral: inutilizacao, numero ja usado ou NFC-e autorizada/cancelada
	function vInutTemGeral(f) {
		var pe = f.vendas_por_estado || {};
		return vInutTemXml(f) || f.status === 'usada' || Object.keys(pe).some(function (e) { return /^(APROVADO|CANCELADO)$/i.test(e); });
	}

	// marcadas na lista ou, se nenhuma, todas as que aparecem com o filtro atual
	function vInutFaixasGeral() {
		var marcadas = vInutFaixas.filter(function (f) { return f.sel && vInutTemGeral(f); });
		return marcadas.length ? marcadas : vInutVisiveis.filter(vInutTemGeral);
	}

	function vInutXmlGeral(linhas, soNotas) {
		var faixas = (linhas || vInutFaixasGeral()).map(function (f) { return { serie: f.serie, inicio: f.inicio, fim: f.fim }; });
		if (!faixas.length) return;
		var fd = new FormData();
		fd.append('_token', $('#_token').val());
		fd.append('cnpj_emissor', vInutCnpjTela());
		fd.append('ie_emissor', vInutIeTela());
		fd.append('faixas', JSON.stringify(faixas));
		if (soNotas) fd.append('so_notas', '1');
		$('#btn-xml-geral').prop('disabled', true);
		swal("Gerando XML", "Juntando " + (soNotas ? "as notas" : "inutilizações e notas") + " de " + faixas.length + " linha(s). Aguarde o arquivo baixar.", "info");
		vInutBaixarZip('frenteCaixa/exportarXmlGeral', fd, 'xml_geral.zip')
			.then(function (nome) {
				swal(vInutSemXml ? "Baixado, mas faltou XML" : "Pronto", "ZIP baixado: " + nome + ".\n\n" + (vInutSemXml
					? vInutSemXml + " nota(s) não têm o XML salvo neste servidor. Veja quais são no resumo_notas.csv (coluna xml_completo)."
					: "Todas as notas com chave têm o XML no ZIP. A lista está no resumo_notas.csv."), vInutSemXml ? "warning" : "success");
			})
			.catch(function (e) { swal("Erro", String(e.message || e).substring(0, 400), "error"); })
			.then(function () { $('#btn-xml-geral').prop('disabled', false); });
	}

	function vInutAtualizarSel() {
		var geral = vInutFaixasGeral().length, geralSel = vInutFaixas.some(function (f) { return f.sel && vInutTemGeral(f); });
		$('#qtd_xml_geral').text(geral);
		$('#txt_xml_geral').text(geralSel ? 'Exportar XML das marcadas: inutilizações + notas' : 'Exportar XML de tudo: inutilizações + notas');
		$('#btn-xml-geral').toggle(geral > 0);
		var cons = vInutUsadasSemConsulta(), consSel = cons.filter(function (f) { return f.sel; }).length;
		$('#qtd_consultar_usadas').text(consSel || cons.length);
		$('#txt_consultar_usadas').text(consSel ? 'Consultar NFC-e selecionadas' : 'Consultar NFC-e em lote');
		$('#btn-consultar-usadas').toggle(cons.length > 0);
		var usadas = vInutFaixas.filter(function (f) { return f.status === 'usada'; }), usadasSel = usadas.filter(function (f) { return f.sel; }).length;
		$('#qtd_xml_usadas').text(usadasSel || usadas.length);
		$('#txt_xml_usadas').text(usadasSel ? 'Gerar XML das notas selecionadas' : 'Gerar XML das notas');
		$('#btn-xml-usadas').toggle(usadas.length > 0);
		var n = vInutFaixas.filter(function (f) { return f.sel && vInutSelecionavel(f); }).length;
		$('#qtd_sel_inutnfce').text(n);
		$('#btn-inutilizar-sel-inutnfce').toggle(n > 0 && !vInutLoteAtivo);
		var nx = vInutFaixas.filter(function (f) { return f.sel && vInutExportavel(f); }).length;
		$('#qtd_xml_sel_inutnfce').text(nx);
		$('#btn-xml-sel-inutnfce').toggle(nx > 0);
		var nf = vInutVisiveis.filter(vInutTemXml).length;
		$('#qtd_xml_filtro_inutnfce').text(nf);
		$('#btn-xml-filtro-inutnfce').toggle(nf > 0);
		var visiveis = $('.inut-chk:not(:disabled)');
		$('#chk_todas_inutnfce').prop('checked', visiveis.length > 0 && visiveis.filter(':checked').length === visiveis.length);
	}

	function vInutMarcar1(idx, marcado) {
		if (vInutFaixas[idx]) vInutFaixas[idx].sel = marcado;
		vInutAtualizarSel();
	}

	function vInutMarcarTodas(marcado) {
		// so as linhas visiveis (respeita o filtro "Mostrar")
		$('.inut-chk:not(:disabled)').each(function () {
			var f = vInutFaixas[parseInt($(this).data('idx'), 10)];
			if (f) f.sel = marcado;
			this.checked = marcado;
		});
		vInutAtualizarSel();
	}

	// Busca: numero dentro da faixa, ou parte da chave / do protocolo (a partir de 6 digitos)
	function vInutBate(f, busca) {
		var n = parseInt(busca, 10);
		if (busca.length <= 9 && n >= f.inicio && n <= f.fim) return true;
		if (busca.length < 6) return false;
		var textos = (f.protocolos || []).concat(f.consulta && f.consulta.chave ? [f.consulta.chave] : [])
			.concat((f.vendas_lista || []).map(function (v) { return v.chave || ''; }));
		return textos.some(function (t) { return String(t).indexOf(busca) !== -1; });
	}

	function vInutDesenhar() {
		var filtro = $('#filtro_inutnfce').val() || '';
		var serieFiltro = $('#filtro_serie_inutnfce').val() || '';
		var busca = String($('#busca_inutnfce').val() || '').replace(/\D/g, '');
		var campo = vInutOrdem.campo, dir = vInutOrdem.dir;
		var lista = vInutFaixas.filter(function (f) {
			if (serieFiltro && String(f.serie) !== serieFiltro) return false;
			if (busca && !vInutBate(f, busca)) return false;
			if (filtro === 'nota_ok') return f.status === 'usada' && !!f.consulta && f.consulta.situacao === 'autorizada';
			if (filtro === 'nota_falta') return vInutConsultavel(f);
			if (filtro === 'com_xml') return vInutTemXml(f);
			// ja inutilizada antes: some da lista se "ver ja inutilizadas" estiver desmarcado
			if (f.status === 'ja' && filtro !== 'ja' && !vInutVerJa()) return false;
			if (filtro.indexOf('nfce:') === 0) {
				// nfce:ESTADO ou nfce:ESTADO:SERIE
				var p = filtro.split(':');
				if (p[2] !== undefined && String(f.serie) !== p[2]) return false;
				return Object.keys(f.vendas_por_estado || {}).some(function (e) { return e.toUpperCase() === p[1]; });
			}
			if (filtro === 'com_venda') return f.temVenda;
			if (filtro === 'sem_venda') return !f.temVenda;
			if (filtro === 'pendente_sem_nfce') return vInutPendenteSemNfce(f);
			if (filtro === 'sem_venda_chave') return !(f.vendasChave > 0) && !(f.aprovadas > 0);
			if (filtro === 'conflito') return f.conflito;
			if (filtro === 'com_venda_chave') return f.vendasChave > 0;
			return !filtro || f.status === filtro;
		});

		lista.sort(function (a, b) {
			var va, vb;
			if (campo === 'idx') { va = a.ordem; vb = b.ordem; }
			else if (campo === 'status') { va = vInutPesoStatus[a.status] || 9; vb = vInutPesoStatus[b.status] || 9; }
			else { va = a[campo]; vb = b[campo]; }
			if (va !== vb) return (va < vb ? -1 : 1) * dir;
			return a.ordem < b.ordem ? -1 : 1;
		});
		vInutVisiveis = lista;

		var html = lista.map(function (f) {
			var faixaTxt = f.inicio === f.fim ? f.inicio : (f.inicio + ' a ' + f.fim);
			var podeSel = vInutSelecionavel(f) || vInutExportavel(f) || f.status === 'usada' || f.status === 'nota';
			return '<tr id="inut_row_' + f.idx + '" class="' + (f.rowClass || '') + '"' + '>' +
				'<td><input type="checkbox" class="inut-chk" data-idx="' + f.idx + '"' + (podeSel ? '' : ' disabled') + ((podeSel && f.sel) ? ' checked' : '') + ' onchange="vInutMarcar1(' + f.idx + ', this.checked)"></td>' +
				'<td>' + (f.rotulo || f.idx + 1) + '</td>' +
				'<td>' + vInutEsc(f.serie) + '</td>' +
				'<td>' + vInutIeHtml(f) + '</td>' +
				'<td><strong>' + vInutEsc(faixaTxt) + '</strong></td>' +
				'<td>' + (f.quantidade >= 100 ? '<strong class="text-danger">' + f.quantidade + '</strong>' : f.quantidade) + '</td>' +
				'<td>' + vInutVendasHtml(f) + '</td>' +
				'<td class="inut-prot">' + vInutProtocoloHtml(f) + '</td>' +
				'<td class="inut-status">' + f.statusHtml + '</td>' +
				'<td class="inut-acao">' + vInutAcaoHtml(f) + '</td>' +
			'</tr>';
		}).join('');
		$('#lista_inutnfce').html(html || '<tr><td colspan="10" class="text-center text-muted">Nenhuma faixa neste filtro.</td></tr>');

		$('.inut-sort').text('');
		$('.inut-sort[data-campo="' + campo + '"]').text(dir === 1 ? '▲' : '▼');
		vInutResumo();
	}

	function vInutValidarJustificativa() {
		var just = $.trim($('#justificativa_inutnfce').val());
		if (just.length < 15) {
			swal("Atenção", "A justificativa deve ter pelo menos 15 caracteres.", "warning");
			return null;
		}
		return just;
	}

	function vInutConfirmar(idx) {
		var f = vInutFaixas[idx];
		if (!f || (f.status !== 'pendente' && f.status !== 'erro' && f.status !== 'usada') || vInutProcessando) return;
		if (!vInutValidarJustificativa()) return;
		if (!vInutValidarEmissor()) return;
		if (!f.serie) {
			swal("Atenção", "Informe a série.", "warning");
			return;
		}

		var faixaTxt = f.inicio === f.fim ? f.inicio : (f.inicio + ' a ' + f.fim);
		swal({
			title: "Inutilizar faixa?",
			text: "Série " + f.serie + ", números " + faixaTxt + " (" + f.quantidade + " número(s))." + vInutTextoEmissor() +
				(f.vendasChave > 0 ? "\n\nATENÇÃO: existe(m) " + f.vendasChave + " venda(s) COM CHAVE nesta série/número no sistema." : "") +
				(f.aprovadas > 0 ? "\n\nPERIGO: " + f.aprovadas + " número(s) desta faixa têm NFC-e APROVADA (números usados). A SEFAZ deve rejeitar." : "") +
				(f.contemProximo ? "\n\nPERIGO: a faixa tem número que o PDV ainda vai usar na série " + f.serie + " (próximo: " + vInutPdv.proximo + "). Confira se a série está certa." : "") +
				" Isso não pode ser desfeito.",
			icon: "warning",
			buttons: ["Cancelar", "Inutilizar"],
			dangerMode: true
		}).then(function (ok) {
			if (ok) vInutEnviar(idx);
		});
	}

	function vInutMaxPorEnvio() {
		var v = parseInt($('#max_envio_inutnfce').val(), 10);
		return v > 0 ? v : 10000;
	}

	function vInutSalvarMax() {
		var v = vInutMaxPorEnvio();
		$('#max_envio_inutnfce').val(v);
		try { localStorage.setItem('inut_nfce_max', String(v)); } catch (e) {}
	}

	function vInutRespostaMsg(e) {
		if (e && e.infInut) return '[' + e.infInut.cStat + '] ' + e.infInut.xMotivo + (e.infInut.nProt ? ' — Prot. ' + e.infInut.nProt : '');
		return typeof e === 'string' ? e : JSON.stringify(e);
	}

	/**
	 * Envia a faixa para a SEFAZ. Faixa maior que o limite vai em partes; se a SEFAZ
	 * responder 201 (limite ultrapassado) a parte e dividida ao meio e reenviada.
	 * Se parar no meio, "Tentar de novo" continua de onde parou (f.pendentes).
	 */
	function vInutEnviar(idx, callback) {
		var f = vInutFaixas[idx];
		var just = vInutValidarJustificativa();
		if (!f || !just) { if (callback) callback(false); return; }

		if (!f.pendentes || !f.pendentes.length) f.pendentes = [[f.inicio, f.fim]];
		var feitos = f.partesOk || [];
		var ultimoProt = '';
		var total = f.fim - f.inicio + 1;
		var falhasRede = 0;

		vInutProcessando = true;
		f.enviando = true;
		$('#inut_row_' + idx).find('.inut-btn').addClass('spinner').prop('disabled', true);

		function status(txt) {
			f.statusHtml = '<span class="badge badge-light-info">' + vInutEsc(txt) + '</span>';
			$('#inut_row_' + idx).find('.inut-status').html(f.statusHtml);
		}

		function faixaTxt(p) { return p[0] === p[1] ? String(p[0]) : p[0] + ' a ' + p[1]; }
		function juntar(lista) {
			var out = [];
			lista.slice().sort(function (a, b) { return a[0] - b[0]; }).forEach(function (p) {
				var u = out[out.length - 1];
				if (u && p[0] <= u[1] + 1) u[1] = Math.max(u[1], p[1]); else out.push([p[0], p[1]]);
			});
			return out;
		}

		function terminar(ok, msg) {
			vInutProcessando = false;
			f.enviando = false;
			f.partesOk = feitos;
			if (!ok && feitos.length) {
				msg = 'Parcial: inutilizado ' + juntar(feitos).map(faixaTxt).join(', ') + '; falta ' + f.pendentes.map(faixaTxt).join(', ') + '. ' + msg;
			} else if (!ok && f.ja_inutilizados > 0) {
				msg = 'Falta ' + f.pendentes.map(faixaTxt).join(', ') + '. ' + msg;
			}
			if (ok && feitos.length > 1) {
				msg = 'Inutilizada em ' + feitos.length + ' partes. Último retorno: ' + msg;
			}
			vInutMarcar(idx, ok, msg);
			if (callback) callback(ok);
		}

		function parte() {
			if (!f.pendentes.length) {
				terminar(true, ultimoProt || 'Inutilização homologada');
				return;
			}
			var ini = f.pendentes[0][0];
			var fim = Math.min(f.pendentes[0][1], ini + vInutMaxPorEnvio() - 1);
			var feitosQtd = feitos.reduce(function (t, p) { return t + p[1] - p[0] + 1; }, 0) + (f.ja_inutilizados || 0);
			status(feitosQtd === 0 && ini === f.inicio && fim === f.fim
				? 'Enviando para a SEFAZ...'
				: 'Enviando parte ' + faixaTxt([ini, fim]) + ' (' + feitosQtd + ' de ' + total + ' já feitos)...');

			$.ajax({
				type: 'POST',
				url: path + 'nf/inutilizarnfce',
				dataType: 'json',
				data: {
					justificativa: just,
					serie: f.serie,
					ano: $.trim($('#ano_inutnfce').val()),
					nInicio: ini,
					nFinal: fim,
					cnpj_emissor: vInutCnpjTela(),
					ie_emissor: vInutIeTela(),
					_token: $('#_token').val()
				},
				success: function (e) { tratar(e, ini, fim); },
				error: function (x) { tratar(x.responseJSON || 'Erro de comunicação', ini, fim); }
			});
		}

		function tratar(e, ini, fim) {
			var cStat = e && e.infInut ? String(e.infInut.cStat) : '';
			if (cStat) falhasRede = 0;
			// falha de rede (sem resposta da SEFAZ): espera e tenta a mesma parte de novo, ate 3 vezes
			else if (/comunica|soap|connection|timed? ?out|recv failure/i.test(vInutRespostaMsg(e)) && falhasRede < 3) {
				falhasRede++;
				status('Sem resposta da SEFAZ. Nova tentativa ' + falhasRede + ' de 3 em ' + (falhasRede * 5) + ' segundos...');
				setTimeout(parte, falhasRede * 5000);
				return;
			}
			// ja_inutilizada: rejeicao 563/256, o servidor gravou a faixa com o protocolo do motivo
			if (cStat === '102' || e.ja_inutilizada) {
				feitos.push([ini, fim]);
				ultimoProt = e.ja_inutilizada
					? 'Já estava inutilizada na SEFAZ (retorno ' + cStat + ')'
					: vInutRespostaMsg(e);
				if (!e.ja_inutilizada || e.tem_xml) f.qtd_xml = (f.qtd_xml || 0) + 1;
				var nProt = e.infInut.nProt ? String(e.infInut.nProt) : '';
				f.protocolos = f.protocolos || [];
				if (nProt && f.protocolos.indexOf(nProt) === -1) f.protocolos.push(nProt);
				if (fim >= f.pendentes[0][1]) f.pendentes.shift(); else f.pendentes[0][0] = fim + 1;
				parte();
				return;
			}
			if (cStat === '201' && (fim - ini + 1) > 1) {
				// limite ultrapassado: divide a parte ao meio e guarda o novo limite
				$('#max_envio_inutnfce').val(Math.max(1, Math.floor((fim - ini + 1) / 2)));
				vInutSalvarMax();
				parte();
				return;
			}
			// 256: algum numero da faixa ja esta inutilizado e a SEFAZ recusa a faixa toda. Divide ao meio
			// ate isolar esse numero (sozinho, ele e gravado com o protocolo) e inutiliza os outros
			if (cStat === '256' && fim > ini) {
				var meio = Math.floor((ini + fim) / 2);
				f.pendentes.splice(0, 1, [ini, meio], [meio + 1, f.pendentes[0][1]]);
				parte();
				return;
			}
			if (e && e.numero_usado) f.usadaAgora = true;
			f.temUsado = cStat === '241' && fim > ini;
			// sem resposta mesmo apos as tentativas: para o lote para nao insistir na SEFAZ
			if (!cStat && falhasRede >= 3 && vInutLoteAtivo) vInutPararPedido = true;
			terminar(false, vInutRespostaMsg(e));
		}

		parte();
	}

	function vInutMarcar(idx, ok, msg) {
		var f = vInutFaixas[idx];
		f.enviando = false;
		f.status = ok ? 'ok' : 'erro';
		f.statusHtml = ok
			? '<span class="badge badge-light-success">Inutilizada</span> <small>' + vInutEsc(msg) + '</small>'
			: '<span class="badge badge-light-danger">Erro</span> <small>' + vInutEsc(msg) + '</small>';
		if (!ok && f.temUsado) {
			f.msg241 = msg;
			f.statusHtml = vInutHtml241(idx, msg);
		}
		if (!ok && f.temUsado && f.quantidade <= 60) {
			f.statusHtml = '<span class="badge badge-light-info">A SEFAZ recusou (241): verificando sozinho quais números têm nota...</span><br><small class="text-muted">' + vInutEsc(msg) + '</small>';
			f.verificarSozinho = true;
		}
		f.temUsado = false;
		f.btnTexto = ok ? 'OK' : 'Tentar de novo';
		f.btnDisabled = ok;
		f.rowClass = ok ? 'table-success' : '';
		if (!ok && f.usadaAgora) {
			f.status = 'usada';
			f.statusHtml = vInutUsadaHtml(new Date().toLocaleDateString('pt-BR'));
			f.btnTexto = 'Verificar de novo';
		}
		f.usadaAgora = false;
		if (ok) f.ieUsada = vInutEmissorIe;

		var row = $('#inut_row_' + idx);
		if (row.length) {
			row.attr('class', f.rowClass);
			row.find('.inut-status').html(f.statusHtml);
			row.find('.inut-prot').html(vInutProtocoloHtml(f));
			row.children('td').eq(3).html(vInutIeHtml(f));
			row.find('.inut-acao').html(vInutAcaoHtml(f));
			if (ok) f.sel = false;
			if (f.status === 'usada') f.sel = false;
			row.find('.inut-chk').prop('disabled', ok).prop('checked', !ok && !!f.sel);
		}
		vInutResumo();
		// depois de desenhar a linha: a verificacao troca a linha por outras
		if (f.verificarSozinho) {
			f.verificarSozinho = false;
			vInutAutoFila.push(f);
			setTimeout(vInutVerificarFila, 300);
		}
	}

	var vInutLoteAtivo = false;
	var vInutPararPedido = false;

	// Pendente (ou com erro) e nenhuma NFC-e do sistema com a mesma serie + numero da faixa
	function vInutPendenteSemNfce(f) {
		return (f.status === 'pendente' || f.status === 'erro') && !f.temVenda && !f.conflito && !f.enviando;
	}

	function vInutSemNfce() {
		var fila = [];
		vInutFaixas.forEach(function (f, i) { if (vInutPendenteSemNfce(f)) fila.push(i); });
		vInutLote(fila, "Inutilizar pendentes sem NFC-e?");
	}

	function vInutTodas() {
		var fila = [];
		vInutFaixas.forEach(function (f, i) { if (f.status === 'pendente' && !f.enviando) fila.push(i); });
		vInutLote(fila, "Inutilizar todas?");
	}

	function vInutSelecionadas() {
		var fila = [];
		// envia na ordem em que aparecem na tela
		$('.inut-chk:checked').each(function () { fila.push(parseInt($(this).data('idx'), 10)); });
		vInutFaixas.forEach(function (f, i) {
			if (f.sel && vInutSelecionavel(f) && fila.indexOf(i) === -1) fila.push(i);
		});
		fila = fila.filter(function (i) { return vInutFaixas[i] && vInutSelecionavel(vInutFaixas[i]); });
		vInutLote(fila, "Inutilizar selecionadas?");
	}

	function vInutPararLote() {
		vInutPararPedido = true;
		$('#btn-parar-inutnfce').prop('disabled', true).text('Parando...');
	}

	function vInutLote(fila, titulo) {
		if (vInutProcessando || vInutLoteAtivo) return;
		if (!vInutValidarJustificativa()) return;
		if (!vInutValidarEmissor()) return;
		var puladas = fila.filter(function (i) { return vInutFaixas[i].conflito; });
		fila = fila.filter(function (i) { return !vInutFaixas[i].conflito; });
		if (!fila.length) {
			swal("Atenção", puladas.length
				? "As faixas escolhidas têm conflito (NFC-e aprovada ou o próximo número do PDV) e não entram no lote. Se tiver certeza, inutilize uma por vez."
				: "Nenhuma faixa para inutilizar.", "warning");
			return;
		}
		var avisoPuladas = puladas.length
			? "\n\n" + puladas.length + " faixa(s) com conflito ficaram de fora: " + puladas.slice(0, 5).map(function (i) { var f = vInutFaixas[i]; return f.inicio + '-' + f.fim; }).join(', ') + (puladas.length > 5 ? '...' : '') + "."
			: "";
		var seriesFila = {}, numeros = 0;
		fila.forEach(function (i) { seriesFila[vInutFaixas[i].serie] = true; numeros += vInutFaixas[i].quantidade; });

		swal({
			title: titulo,
			text: fila.length + " faixa(s), " + numeros + " número(s) da SÉRIE " + Object.keys(seriesFila).join(', ') + " serão enviadas uma por vez para a SEFAZ." + vInutTextoEmissor() + " Isso não pode ser desfeito." + avisoPuladas,
			icon: "warning",
			buttons: ["Cancelar", "Inutilizar"],
			dangerMode: true
		}).then(function (ok) {
			if (!ok) return;
			var okCount = 0, errCount = 0, usadaCount = 0, pos = 0;
			vInutLoteAtivo = true;
			vInutPararPedido = false;
			$('#btn-inutilizar-sel-inutnfce, #btn-inutilizar-todas-inutnfce, #btn-inutilizar-semnfce-inutnfce, #btn-inutilizar-livres').hide();
			$('#btn-parar-inutnfce').prop('disabled', false).text('Parar após a atual').show();

			(function proxima() {
				if (pos >= fila.length || vInutPararPedido) {
					var parou = vInutPararPedido && pos < fila.length;
					vInutLoteAtivo = false;
					vInutPararPedido = false;
					$('#btn-parar-inutnfce').hide();
					vInutResumo();
					setTimeout(vInutVerificarFila, 300);
					swal(parou ? "Interrompido" : "Concluído",
						okCount + " faixa(s) inutilizada(s), " + errCount + " com erro" + (usadaCount ? ", " + usadaCount + " com número já usado na SEFAZ" : "") + (parou ? ", " + (fila.length - pos) + " não enviada(s)" : "") + ". Confira na lista.",
						(errCount || usadaCount || parou) ? "warning" : "success");
					return;
				}
				$('#resumo_inutnfce').text('Enviando ' + (pos + 1) + ' de ' + fila.length + '... (' + okCount + ' ok, ' + errCount + ' erro)');
				var idx = fila[pos++];
				vInutEnviar(idx, function (r) {
					var usada = vInutFaixas[idx].status === 'usada';
					if (r) okCount++; else if (usada) usadaCount++; else errCount++;
					r = r || usada; // nao ha o que tentar de novo
					vInutFaixas[idx].sel = !r; // deu erro: continua marcada para tentar de novo
					var chk = $('.inut-chk[data-idx="' + idx + '"]');
					chk.prop('checked', !r).prop('disabled', r && !usada);
					proxima();
				});
			})();
		});
	}

	// Emissor atual e inutilizacoes antigas sem IE
	function vInutCarregarEmissor() {
		$.get(path + 'frenteCaixa/inutilizacoesSemIe', function (res) {
			if (!res || !res.emissor) return;
			var e = res.emissor;
			vInutEmissorConfig = {cnpj: e.cnpj || '', ie: e.ie || '', razao: e.razao_social || ''};
			$('#emissor_razao_inutnfce').text(e.razao_social || '');
			if (!$('#cnpj_emissor_inutnfce').val()) $('#cnpj_emissor_inutnfce').val(e.cnpj || '');
			if (!$('#ie_emissor_inutnfce').val()) $('#ie_emissor_inutnfce').val(e.ie || '');
			vInutEmissorIe = vInutIeTela();
			vInutAvisoEmissor();
			$('#emissor_inutnfce').show();

			if (res.tem_coluna === false) {
				$('#texto_semie_inutnfce').html('<strong>Atenção:</strong> ' + vInutEsc(res.message || ''));
				$('#box_semie_inutnfce').show().find('.form-inline').hide();
				return;
			}
			$('#box_semie_inutnfce .form-inline').show();
			if (!res.sem_ie) {
				$('#box_semie_inutnfce').hide();
				return;
			}
			var partes = (res.por_serie || []).map(function (r) {
				return 'série ' + r.serie + ': ' + r.faixas + ' faixa(s) / ' + r.numeros + ' número(s) (' + String(r.de || '').substr(0, 10) + ' a ' + String(r.ate || '').substr(0, 10) + ')';
			});
			$('#texto_semie_inutnfce').html('<strong>' + res.sem_ie + ' inutilização(ões) gravada(s) sem Inscrição Estadual</strong> — ' + vInutEsc(partes.join('; ')) +
				'.<br><small>Preencha com a IE da empresa que fez essas inutilizações (padrão: emissor atual). Faça isso antes de trocar a Config Nota para a outra empresa.</small>');
			if (!$('#ie_preencher_inutnfce').val()) $('#ie_preencher_inutnfce').val(e.ie || '');
			var sel = $('#serie_preencher_inutnfce').html('<option value="">Todas</option>');
			(res.por_serie || []).forEach(function (r) { sel.append('<option value="' + vInutEsc(r.serie) + '">' + vInutEsc(r.serie) + '</option>'); });
			$('#box_semie_inutnfce').show();
		});
	}

	function vInutLinhasSemIe() {
		var idx = [];
		vInutFaixas.forEach(function (f, i) {
			if (f.status === 'ja' && (!f.ie_gravada || String(f.ie_gravada).indexOf('sem IE') !== -1)) idx.push(i);
		});
		return idx;
	}

	function vInutPreencherIeTodasSemIe() {
		vInutPreencherIeLinhas(vInutLinhasSemIe());
	}

	// Grava a IE nas inutilizacoes ja feitas que cruzam as faixas destas linhas
	function vInutPreencherIeLinhas(idxs) {
		idxs = (idxs || []).filter(function (i) { return vInutFaixas[i]; });
		if (!idxs.length) return;
		var input = document.createElement('input');
		input.className = 'swal-content__input';
		input.value = vInutIeTela() || vInutEmissorIe || '';
		swal({
			title: "Preencher IE",
			text: idxs.length + " inutilização(ões) já feita(s) sem IE. Informe a Inscrição Estadual da empresa que fez (padrão: emissor atual).",
			content: input,
			buttons: ["Cancelar", "Gravar IE"]
		}).then(function (ok) {
			if (!ok) return;
			var ie = String(input.value || '').replace(/\D/g, '');
			if (ie.length < 6) {
				swal("Atenção", "Informe uma Inscrição Estadual válida.", "warning");
				return;
			}
			// agrupa por serie (o servidor filtra por serie + faixas)
			var porSerie = {};
			idxs.forEach(function (i) {
				var f = vInutFaixas[i];
				(porSerie[f.serie] = porSerie[f.serie] || []).push(i);
			});
			var series = Object.keys(porSerie), total = 0;
			$('#btn_preencher_ie_lote').addClass('spinner');
			(function proxima() {
				if (!series.length) {
					$('#btn_preencher_ie_lote').removeClass('spinner');
					idxs.forEach(function (i) { vInutFaixas[i].ie_gravada = ie; });
					vInutDesenhar();
					vInutCarregarEmissor();
					swal("Pronto", total + " inutilização(ões) gravada(s) com a IE " + ie + ".", "success");
					return;
				}
				var serie = series.shift();
				$.ajax({
					type: 'POST',
					url: path + 'frenteCaixa/preencherIeInutilizacoes',
					dataType: 'json',
					data: {
						ie: ie,
						serie: serie,
						faixas: porSerie[serie].map(function (i) { return vInutFaixas[i].inicio + '-' + vInutFaixas[i].fim; }),
						_token: $('#_token').val()
					},
					success: function (res) { total += (res && res.total) ? res.total : 0; proxima(); },
					error: function (e) {
						$('#btn_preencher_ie_lote').removeClass('spinner');
						swal("Erro", (e.responseJSON && e.responseJSON.message) ? e.responseJSON.message : 'Não foi possível gravar a IE.', "error");
					}
				});
			})();
		});
	}

	var vInutEmissorConfig = {cnpj: '', ie: '', razao: ''};

	// XML de tudo que aparece na lista com o filtro atual (sem precisar marcar)
	function vInutXmlFiltradas() {
		var faixas = vInutVisiveis.filter(vInutTemXml)
			.map(function (f) { return { serie: f.serie, inicio: f.inicio, fim: f.fim }; });
		if (!faixas.length) {
			swal("Atenção", "Nenhuma faixa inutilizada neste filtro.", "warning");
			return;
		}
		vInutBaixarXml(faixas);
	}

	function vInutXmlSelecionadas() {
		var faixas = vInutFaixas.filter(function (f) { return f.sel && vInutExportavel(f); })
			.map(function (f) { return { serie: f.serie, inicio: f.inicio, fim: f.fim }; });
		if (!faixas.length) {
			swal("Atenção", "Marque na lista as faixas já inutilizadas que quer exportar.", "warning");
			return;
		}
		vInutBaixarXml(faixas);
	}

	// Baixa o ZIP devolvido pelo servidor (ou mostra o erro)
	var vInutSemXml = 0; // notas sem XML no ultimo ZIP, informado pelo servidor

	function vInutBaixarZip(url, fd, nomePadrao) {
		return fetch(path + url, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) {
				if (!r.ok) return r.text().then(function (t) { throw new Error(t || ('Erro ' + r.status)); });
				if ((r.headers.get('Content-Type') || '').search(/zip|application\/xml/) === -1) throw new Error('O servidor não devolveu o arquivo. Entre no sistema de novo e tente outra vez.');
				vInutSemXml = parseInt(r.headers.get('X-Notas-Sem-Xml'), 10) || 0;
				var m = (r.headers.get('Content-Disposition') || '').match(/filename="?([^";]+)"?/);
				return r.blob().then(function (b) { return { blob: b, nome: m ? m[1] : nomePadrao }; });
			})
			.then(function (res) {
				var a = document.createElement('a');
				a.href = URL.createObjectURL(res.blob);
				a.download = res.nome;
				document.body.appendChild(a); a.click(); a.remove();
				setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
				return res.nome;
			});
	}

	function vInutTransfExportar() {
		var fd = new FormData();
		fd.append('_token', $('#_token').val());
		$('#btn-transf-exportar').prop('disabled', true);
		vInutBaixarZip('frenteCaixa/exportarInutilizacoes', fd, 'inutilizacoes_dados.zip')
			.then(function (nome) { swal("Pronto", "Arquivo baixado: " + nome + ". No outro servidor, abra esta mesma tela e clique em Importar dados.", "success"); })
			.catch(function (e) { swal("Erro", String(e.message || e).substring(0, 400), "error"); })
			.then(function () { $('#btn-transf-exportar').prop('disabled', false); });
	}

	var vInutTransfGrupos = [];

	var vInutTransfXhr = null;

	function vInutTransfTamanho(bytes) {
		return bytes >= 1048576 ? (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.ceil(bytes / 1024) + ' KB';
	}

	// Envia o arquivo mostrando em que etapa esta: 1 enviando (com %), 2 conferindo ou gravando
	function vInutTransfEnviar(modo, chaves, sucesso) {
		var input = document.getElementById('arquivo_transf_inut');
		var file = input.files && input.files[0];
		if (!file || vInutTransfXhr) return;
		var gravar = modo === 'gravar', inicio = Date.now(), enviado = false, cancelado = false;
		var fd = new FormData();
		fd.append('_token', $('#_token').val());
		fd.append('arquivo', file, file.name);
		fd.append('modo', modo);
		(chaves || []).forEach(function (k) { fd.append('cnpjs[]', k); });
		$('#btn-transf-importar').prop('disabled', true);

		$('#box_transf_inut').html(
			'<div class="alert alert-light-primary py-3 mb-0" style="max-width:720px">' +
				'<div class="mb-1"><strong>' + (gravar ? 'Gravando os dados neste banco' : 'Conferindo o arquivo (ainda não grava nada)') + '</strong></div>' +
				'<div class="mb-2"><small>' + vInutEsc(file.name) + ' — ' + vInutTransfTamanho(file.size) + '</small></div>' +
				'<div class="progress" style="height:18px"><div id="barra_transf_inut" class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width:0%">0%</div></div>' +
				'<div class="mt-2"><span id="etapa_transf_inut"></span> <span id="tempo_transf_inut" class="text-muted"></span>' +
				(gravar ? '' : ' <button type="button" id="btn-transf-cancelar" class="btn btn-xs btn-light-danger py-0 px-2 ml-2">Cancelar</button>') + '</div>' +
			'</div>').show();
		$('#btn-transf-cancelar').on('click', function () { cancelado = true; if (vInutTransfXhr) vInutTransfXhr.abort(); });

		function etapa(txt, pct) {
			$('#etapa_transf_inut').text(txt);
			$('#barra_transf_inut').css('width', pct + '%').text(pct + '%');
		}
		function processando() {
			if (enviado) return;
			enviado = true;
			etapa(gravar ? 'Etapa 2 de 2: gravando no banco. Não feche a tela.' : 'Etapa 2 de 2: conferindo os registros.', 100);
			$('#barra_transf_inut').text('processando...');
		}
		etapa('Etapa 1 de 2: enviando o arquivo para o servidor.', 0);
		var relogio = setInterval(function () {
			var s = Math.round((Date.now() - inicio) / 1000);
			$('#tempo_transf_inut').text('(' + (s >= 60 ? Math.floor(s / 60) + ' min ' : '') + (s % 60) + ' s)');
		}, 1000);

		vInutTransfXhr = $.ajax({
			type: 'POST', url: path + 'frenteCaixa/importarInutilizacoes', data: fd,
			processData: false, contentType: false, dataType: 'json', timeout: 600000,
			xhr: function () {
				var x = $.ajaxSettings.xhr();
				if (x.upload) {
					x.upload.addEventListener('progress', function (e) {
						if (!e.lengthComputable) return;
						var pct = Math.floor(e.loaded * 100 / e.total);
						if (pct >= 100) processando();
						else etapa('Etapa 1 de 2: enviando o arquivo, ' + vInutTransfTamanho(e.loaded) + ' de ' + vInutTransfTamanho(e.total) + '.', pct);
					});
					x.upload.addEventListener('load', processando);
				}
				return x;
			},
			complete: function () {
				clearInterval(relogio);
				vInutTransfXhr = null;
				$('#btn-transf-importar').prop('disabled', false);
			},
			success: sucesso,
			error: function (e, tipo) {
				if (cancelado) {
					vInutTransfResultado('warning', 'Importação cancelada', 'Nada foi gravado.');
					return;
				}
				var msg = e.responseJSON && e.responseJSON.message ? e.responseJSON.message
					: (e.status === 413 ? 'O arquivo passa do limite de upload deste servidor.'
					: (e.status === 419 ? 'A sessão expirou. Aperte F5, entre no sistema de novo e repita.'
					: (tipo === 'timeout' || e.status === 0 || e.status === 502 || e.status === 504
						? 'O servidor não respondeu.' + (gravar ? ' Importe o mesmo arquivo de novo para conferir: o que já foi gravado não duplica.' : ' Tente de novo.')
						: 'Não foi possível importar o arquivo (erro ' + e.status + ').')));
				vInutTransfResultado('danger', 'A importação não terminou', msg);
				swal("Erro", msg, "error");
			}
		});
	}

	function vInutTransfResultado(cor, titulo, texto) {
		$('#box_transf_inut').html('<div class="alert alert-light-' + cor + ' py-3 mb-0" style="max-width:720px"><strong>' + vInutEsc(titulo) + '</strong><br>' + vInutEsc(texto) + '</div>').show();
	}

	function vInutTransfPrevia() {
		vInutTransfEnviar('previa', null, function (res) {
			vInutTransfGrupos = res.grupos || [];
			var total = 0, falta = 0;
			vInutTransfGrupos.forEach(function (g) { total += g.total; falta += g.novos + g.completados; });
			var sobre = 'Arquivo gerado em ' + (res.gerado_em || '?') + (res.origem ? ', no servidor ' + res.origem : '') + ', com ' + total + ' registro(s). Este banco tem ' + res.total_banco + '.';
			if (!falta) {
				vInutTransfResultado('warning', 'Nada novo neste arquivo', 'Tudo que está nele já está gravado aqui. ' + sobre +
					(res.mesmo_servidor ? ' Este arquivo foi exportado deste mesmo servidor.' : '') +
					' Se ainda falta inutilização aqui, exporte de novo no OUTRO servidor, onde ela aparece com protocolo, e importe esse arquivo novo.');
				return;
			}
			var h = '<div class="alert alert-light-warning py-2 mb-2" style="max-width:720px"><strong>Ainda não foi gravado: ' + falta + ' registro(s) para importar.</strong> Confira e clique no botão verde abaixo da tabela.<br><small>' + vInutEsc(sobre) + '</small></div>' +
				'<strong>Confira antes de gravar</strong> — CNPJ da Config Nota deste servidor: <strong>' + vInutEsc(res.cnpj_config || '(vazio)') + '</strong>' +
				'<table class="table table-sm table-bordered mb-2 mt-1" style="background:#fff"><thead><tr><th></th><th>CNPJ</th><th>IE</th><th>Séries</th><th>Registros</th><th>Com XML</th><th>Novos</th><th>Completar dados</th><th>Já existem</th></tr></thead><tbody>';
			vInutTransfGrupos.forEach(function (g, i) {
				h += '<tr><td><input type="checkbox" class="transf-chk" data-i="' + i + '"' + (g.igual_config ? ' checked' : '') + '></td>' +
					'<td><strong>' + vInutEsc(g.cnpj || 'sem CNPJ') + '</strong>' + (g.igual_config ? '' : '<br><small class="text-danger">diferente da Config Nota: marque só se for mesmo desta empresa</small>') + '</td>' +
					'<td>' + vInutEsc(g.ie || 'sem IE') + '</td><td>' + vInutEsc(g.series.join(', ')) + '</td>' +
					'<td>' + g.total + (g.usados ? '<br><small>' + g.usados + ' são números já usados (241)</small>' : '') + '</td><td>' + g.com_xml + '</td>' +
					'<td>' + g.novos + '</td><td>' + g.completados + '</td><td>' + g.ja_existem + '</td></tr>';
			});
			h += '</tbody></table><button type="button" id="btn-transf-gravar" class="btn btn-sm btn-success mr-2" onclick="vInutTransfGravar()">Gravar CNPJs marcados neste banco</button>' +
				'<button type="button" class="btn btn-sm btn-light" onclick="$(\'#box_transf_inut\').hide()">Cancelar</button>';
			$('#box_transf_inut').html(h).show();
		});
	}

	function vInutTransfGravar() {
		var chaves = $('.transf-chk:checked').map(function () { return vInutTransfGrupos[$(this).data('i')].chave; }).get();
		if (!chaves.length) {
			swal("Atenção", "Marque pelo menos um CNPJ.", "warning");
			return;
		}
		vInutTransfEnviar('gravar', chaves, function (res) {
			var n = 0, c = 0, j = 0;
			(res.grupos || []).forEach(function (g) { n += g.novos; c += g.completados; j += g.ja_existem; });
			var txt = n + " registro(s) gravado(s), " + c + " completado(s) e " + j + " já existia(m). Se a prévia estiver aberta, gere de novo.";
			vInutTransfResultado('success', 'Importação concluída', txt);
			vInutCarregarEmissor();
			swal("Importação concluída", txt, "success");
		});
	}

	function vInutBaixarXml(faixas) {
		var fd = new FormData();
		fd.append('_token', $('#_token').val());
		fd.append('ie', vInutIeTela());
		if (faixas && faixas.length) {
			fd.append('faixas', JSON.stringify(faixas));
		} else {
			fd.append('serie', String($('#xml_inut_serie').val() || '').replace(/\D/g, ''));
		}
		swal("Gerando XML", "Aguarde. Na primeira vez as faixas antigas são montadas pelo protocolo e pode levar alguns segundos.", "info");
		vInutBaixarZip('frenteCaixa/xmlInutilizacoes', fd, 'inutilizacoes_nfce.zip')
			.then(function (nome) {
				swal("Pronto", "ZIP baixado: " + nome + ". Dentro tem um XML por faixa e o resumo_inutilizacoes.csv (faixas que já estavam inutilizadas na SEFAZ só têm XML depois de clicar em Gerar XML na linha).", "success");
			})
			.catch(function (e) { swal("Erro", String(e.message || e).substring(0, 400), "error"); });
	}

	function vInutCnpjTela() { return String($('#cnpj_emissor_inutnfce').val() || '').replace(/\D/g, ''); }
	function vInutIeTela() { return String($('#ie_emissor_inutnfce').val() || '').replace(/\D/g, ''); }

	function vInutAvisoEmissor() {
		var cnpj = vInutCnpjTela(), cfg = vInutEmissorConfig.cnpj || '', msgs = [];
		if (cnpj && cnpj.length !== 14) msgs.push('<span class="text-danger">CNPJ deve ter 14 dígitos.</span>');
		if (cnpj.length === 14 && cfg.length === 14 && cnpj.substr(0, 8) !== cfg.substr(0, 8)) {
			msgs.push('<span class="text-danger"><strong>Atenção:</strong> a raiz do CNPJ (' + cnpj.substr(0, 8) + ') é diferente da Config Nota (' + cfg.substr(0, 8) + '). A SEFAZ só aceita se o certificado for dessa empresa.</span>');
		}
		if ((cnpj && cnpj !== cfg) || (vInutIeTela() && vInutIeTela() !== (vInutEmissorConfig.ie || ''))) {
			msgs.push('<span class="text-warning"><strong>Emissor diferente da Config Nota.</strong></span>');
		}
		$('#aviso_emissor_inutnfce').html(msgs.join(' '));
	}

	function vInutEmissorAlterado() {
		vInutEmissorIe = vInutIeTela();
		vInutAvisoEmissor();
		if (vInutFaixas.length) {
			vInutDesenhar();
			$('#info_arquivo_inutnfce').text('Emissor alterado: clique em "Gerar prévia das faixas" de novo para conferir as já inutilizadas desta IE.');
		}
	}

	function vInutRestaurarEmissor() {
		$('#cnpj_emissor_inutnfce').val(vInutEmissorConfig.cnpj);
		$('#ie_emissor_inutnfce').val(vInutEmissorConfig.ie);
		vInutEmissorAlterado();
	}

	function vInutValidarEmissor() {
		var cnpj = vInutCnpjTela();
		if (cnpj && cnpj.length !== 14) {
			swal("Atenção", "O CNPJ do emissor deve ter 14 dígitos.", "warning");
			return false;
		}
		return true;
	}

	function vInutTextoEmissor() {
		return ' Emissor: CNPJ ' + (vInutCnpjTela() || vInutEmissorConfig.cnpj) + ' / IE ' + (vInutIeTela() || vInutEmissorConfig.ie) + '.';
	}

	function vInutPreencherIe() {
		var ie = $.trim($('#ie_preencher_inutnfce').val()).replace(/\D/g, '');
		var serie = $('#serie_preencher_inutnfce').val();
		if (ie.length < 6) {
			swal("Atenção", "Informe a Inscrição Estadual.", "warning");
			return;
		}
		swal({
			title: "Preencher IE?",
			text: "As inutilizações sem IE" + (serie ? " da série " + serie : "") + " serão gravadas com a IE " + ie + ".",
			icon: "warning",
			buttons: ["Cancelar", "Preencher"]
		}).then(function (ok) {
			if (!ok) return;
			$('#btn_preencher_ie_inutnfce').addClass('spinner');
			$.ajax({
				type: 'POST',
				url: path + 'frenteCaixa/preencherIeInutilizacoes',
				dataType: 'json',
				data: {ie: ie, serie: serie, _token: $('#_token').val()},
				success: function (res) {
					$('#btn_preencher_ie_inutnfce').removeClass('spinner');
					swal("Pronto", res.message || 'Atualizado.', "success");
					vInutCarregarEmissor();
				},
				error: function (e) {
					$('#btn_preencher_ie_inutnfce').removeClass('spinner');
					swal("Erro", (e.responseJSON && e.responseJSON.message) ? e.responseJSON.message : 'Não foi possível atualizar.', "error");
				}
			});
		});
	}

	window.addEventListener('load', function () {
		$('#modalnfce').on('show.bs.modal', function () {
			vInutCarregarEmissor();
			try {
				var m = parseInt(localStorage.getItem('inut_nfce_max'), 10);
				if (m > 0) $('#max_envio_inutnfce').val(m);
			} catch (e) {}
			if (!$.trim($('#justificativa_inutnfce').val())) {
				$('#justificativa_inutnfce').val(vInutJustificativaPadrao());
			}
		});
	});
</script>

<div class="modal fade" id="modal4" data-backdrop="static" tabindex="-1" role="dialog" aria-labelledby="staticBackdrop" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">CARTA DE CORREÇÃO NFe <strong class="text-danger" id="numero_correcao"></strong></h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					x
				</button>
			</div>
			<div class="modal-body">
				<div class="row">
					<div class="form-group validated col-sm-12 col-lg-12">
						<label class="col-form-label" id="">Correção</label>
						<div class="">
							<input type="text" id="correcao" placeholder="Correção minimo de 15 caracteres" name="correcao" class="form-control" value="">
						</div>
					</div>
				</div>

			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-light-danger font-weight-bold" data-dismiss="modal">Fechar</button>
				<button type="button" id="btn-corrigir-2" onclick="cartaCorrecao()" class="btn btn-light-success font-weight-bold spinner-white spinner-right">Corrigir NFe</button>
			</div>
		</div>
	</div>
</div>

<div class="modal fade" id="modal4_aux" data-backdrop="static" tabindex="-1" role="dialog" aria-labelledby="staticBackdrop" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">CARTA DE CORREÇÃO NFe <strong class="text-danger" id="numero_correcao_aux"></strong></h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					x
				</button>
			</div>
			<div class="modal-body">
				<div class="row">
					<div class="form-group validated col-sm-12 col-lg-12">
						<label class="col-form-label" id="">Correção</label>
						<input type="hidden" id="id_correcao" name="">
						<div class="">
							<input type="text" id="correcao_aux" placeholder="Correção minimo de 15 caracteres" name="correcao" class="form-control" value="">
						</div>
					</div>
				</div>

			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-light-danger font-weight-bold" data-dismiss="modal">Fechar</button>
				<button type="button" id="btn-corrigir-2-aux" onclick="cartaCorrecaoAux()" class="btn btn-light-success font-weight-bold spinner-white spinner-right">Corrigir NFe</button>
			</div>
		</div>
	</div>
</div>

<div class="modal fade" id="modal5" data-backdrop="static" tabindex="-1" role="dialog" aria-labelledby="staticBackdrop" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">ENVIAR XML DA NFe <strong class="text-danger" id="numero_nf"></strong></h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					x
				</button>
			</div>
			<div class="modal-body">
				<div class="row">
					<div class="form-group validated col-sm-12 col-lg-12">
						<label class="col-form-label" id="">Email</label>
						<input type="hidden" id="id_correcao" name="">
						<div class="">
							<input type="text" id="email" placeholder="Email" name="email" class="form-control" value="">
						</div>
					</div>
				</div>
				<input type="hidden" id="venda_id">


			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-light-danger font-weight-bold" data-dismiss="modal">Fechar</button>
				<button type="button" id="btn-send" onclick="enviarEmailXMl()" class="btn btn-light-success font-weight-bold spinner-white spinner-right">Enviar</button>
			</div>
		</div>
	</div>
</div>

<div class="modal fade" id="modalcancelarnfce" data-backdrop="static" tabindex="-1" role="dialog" aria-labelledby="staticBackdrop" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">CANCELAMENTO DE NFCe</h5>

				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					x
				</button>
			</div>
			<input type="hidden" id="venda_id" name="">

			<div class="modal-body">
				<div class="row">
					<div class="form-group validated col-sm-12 col-lg-12 col-12">
						<label class="col-form-label" id="">Justificativa</label>
						<input type="text" placeholder="Justificativa" id="justificativanfce" name="justificativa" class="form-control" value="">
					</div>
				</div>
			</div>
			<div class="modal-footer">

				<button type="button" class="btn btn-light-danger font-weight-bold" data-dismiss="modal">Fechar</button>
				<button type="button" id="btn_cancelar_nfce" onclick="cancelarnfce()" class="btn btn-light-info font-weight-bold spinner-white spinner-right">Cancelar</button>
			</div>
		</div>
	</div>
</div>


<div class="modal fade" id="modalinf" data-backdrop="static" tabindex="-1" role="dialog" aria-labelledby="staticBackdrop" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Informações do NF</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					x
				</button>
			</div>
			<input type="hidden" id="obs_id" name="">
			<div class="modal-body">
				<div class="row">
					<div class="form-group validated col-sm-12 col-lg-12 col-12">
						<label class="col-form-label" id="">Informações do NF</label>
						<input type="text" placeholder="Observação" id="infnfe" class="form-control">
					</div>
				</div>

			</div>
			<div class="modal-footer">
				<button type="subit" id="salvar" onclick="atualizarinfvenda()" class="btn btn-success font-weight-bold spinner-white spinner-right">Salvar</button>

			</div>
		</div>
	</div>
</div>


@endsection
