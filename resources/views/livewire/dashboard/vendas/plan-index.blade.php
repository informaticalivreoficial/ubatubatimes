<div>
    @section('title', $title)
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><i class="fas fa-tags mr-2"></i> Formatos e Preços</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('admin') }}">Painel de Controle</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('vendas.ads.index') }}">Vendas</a></li>
                        <li class="breadcrumb-item active">Formatos e Preços</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <p class="mb-0 text-muted">
                Estes formatos aparecem na página pública
                <a href="{{ route('web.anunciar') }}" target="_blank" rel="noopener">Anuncie</a>.
                Deixe o preço em branco para exibir <b>Sob consulta</b>.
                Use <b>Destaque</b> para marcar o formato como “Mais procurado”.
            </p>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr>
                            <th style="min-width: 210px;">Formato</th>
                            <th>Tamanho</th>
                            <th style="min-width: 260px;">Descrição</th>
                            <th style="width: 150px;">Preço (R$)</th>
                            <th class="text-center" style="width: 90px;">Destaque</th>
                            <th class="text-center" style="width: 80px;">Ativo</th>
                            <th class="text-center" style="width: 90px;">Ordem</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $index => $row)
                            <tr wire:key="plan-{{ $row['id'] }}">
                                <td>
                                    <strong>{{ $row['name'] }}</strong>
                                    <div class="text-muted small">{{ $row['id'] }} • {{ $row['size'] }}</div>
                                </td>
                                <td class="text-muted">{{ $row['size'] === '—' ? '—' : $row['size'] . ' px' }}</td>
                                <td>
                                    <input type="text"
                                           class="form-control form-control-sm @error('rows.' . $index . '.description') is-invalid @enderror"
                                           placeholder="Ex.: primeira dobra da home"
                                           wire:model="rows.{{ $index }}.description"
                                           maxlength="255">
                                    @error('rows.' . $index . '.description')
                                        <span class="text-danger small">{{ $message }}</span>
                                    @enderror
                                </td>
                                <td>
                                    <input type="number"
                                           step="0.01"
                                           min="0"
                                           class="form-control form-control-sm @error('rows.' . $index . '.price') is-invalid @enderror"
                                           placeholder="Sob consulta"
                                           wire:model="rows.{{ $index }}.price">
                                    @error('rows.' . $index . '.price')
                                        <span class="text-danger small">{{ $message }}</span>
                                    @enderror
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" wire:model="rows.{{ $index }}.highlight">
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" wire:model="rows.{{ $index }}.active">
                                </td>
                                <td>
                                    <input type="number"
                                           min="0"
                                           max="999"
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
                    <span wire:loading.remove wire:target="save">Salvar formatos</span>
                    <span wire:loading wire:target="save">Salvando...</span>
                </button>
            </div>
        </div>
    </div>
</div>
