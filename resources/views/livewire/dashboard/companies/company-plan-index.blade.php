<div>
    @section('title', $title)
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><i class="fas fa-layer-group mr-2"></i> Planos do Guia</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('admin') }}">Painel de Controle</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('companies.index') }}">Empresas</a></li>
                        <li class="breadcrumb-item active">Planos do Guia</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <p class="mb-0 text-muted">
                    Planos recorrentes das empresas do
                    <a href="{{ route('web.guiaUbatuba') }}" target="_blank" rel="noopener">Guia de Ubatuba</a>.
                    O cliente paga o plano e ganha os benefícios marcados abaixo até a data de validade.
                </p>
                <button type="button" wire:click="createPlan" class="btn btn-sm btn-default">
                    <i class="fas fa-plus mr-1"></i> Novo plano
                </button>
            </div>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr>
                            <th style="min-width: 150px;">Plano</th>
                            <th style="min-width: 200px;">Descrição</th>
                            <th style="width: 110px;">Preço (R$)</th>
                            <th style="width: 110px;">Período</th>
                            <th style="width: 90px;">Fotos</th>
                            <th class="text-center" style="width: 80px;">Destaque</th>
                            <th class="text-center" style="width: 80px;">Verificado</th>
                            <th class="text-center" style="width: 80px;">Topo</th>
                            <th class="text-center" style="width: 80px;">Relatório</th>
                            <th class="text-center" style="width: 70px;">Vídeo</th>
                            <th style="min-width: 220px;">Benefícios (um por linha)</th>
                            <th class="text-center" style="width: 70px;">Ativo</th>
                            <th style="width: 80px;">Ordem</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $index => $row)
                            <tr wire:key="company-plan-{{ $row['id'] }}">
                                <td>
                                    <input type="text"
                                           class="form-control form-control-sm @error('rows.' . $index . '.name') is-invalid @enderror"
                                           wire:model="rows.{{ $index }}.name">
                                    <div class="text-muted small mt-1">#{{ $row['id'] }}</div>
                                    @error('rows.' . $index . '.name')
                                        <span class="text-danger small">{{ $message }}</span>
                                    @enderror
                                </td>
                                <td>
                                    <textarea class="form-control form-control-sm" rows="2"
                                              wire:model="rows.{{ $index }}.description"></textarea>
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0"
                                           class="form-control form-control-sm @error('rows.' . $index . '.price') is-invalid @enderror"
                                           wire:model="rows.{{ $index }}.price">
                                    @error('rows.' . $index . '.price')
                                        <span class="text-danger small">{{ $message }}</span>
                                    @enderror
                                </td>
                                <td>
                                    <select class="form-control form-control-sm" wire:model="rows.{{ $index }}.period">
                                        <option value="free">Gratuito</option>
                                        <option value="monthly">Mensal</option>
                                        <option value="yearly">Anual</option>
                                    </select>
                                </td>
                                <td>
                                    <input type="number" min="1" max="200"
                                           class="form-control form-control-sm"
                                           wire:model="rows.{{ $index }}.max_photos">
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" wire:model="rows.{{ $index }}.featured">
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" wire:model="rows.{{ $index }}.verified">
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" wire:model="rows.{{ $index }}.top_home">
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" wire:model="rows.{{ $index }}.analytics">
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" wire:model="rows.{{ $index }}.video">
                                </td>
                                <td>
                                    <textarea class="form-control form-control-sm" rows="4"
                                              wire:model="rows.{{ $index }}.features_text"></textarea>
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" wire:model="rows.{{ $index }}.active">
                                </td>
                                <td>
                                    <input type="number" min="0" max="999"
                                           class="form-control form-control-sm"
                                           wire:model="rows.{{ $index }}.sort_order">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="text-right mt-3">
                <button type="button" wire:click="save" class="btn btn-success px-4" wire:loading.attr="disabled">
                    <i class="fas fa-check mr-2"></i>
                    <span wire:loading.remove wire:target="save">Salvar planos</span>
                    <span wire:loading wire:target="save">Salvando...</span>
                </button>
            </div>
        </div>
    </div>
</div>
