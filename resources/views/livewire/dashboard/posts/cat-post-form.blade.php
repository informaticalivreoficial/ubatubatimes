<div>
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10';
        $normalInput = 'border-slate-200 focus:border-teal-500 focus:ring-teal-500/10';
        $errorInput = 'border-red-300 focus:border-red-500 focus:ring-red-500/10';
        $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500';
        $errorClass = 'mt-1 block text-xs text-red-600';
    @endphp

    <form wire:submit.prevent="save" class="space-y-5 p-6">
        <div class="flex items-start gap-3 border-b border-slate-100 pb-4">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                <i class="fas fa-folder-plus text-sm"></i>
            </span>
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-800">
                    {{ $this->modalTitle }}
                </h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    {{ $parentId ? 'A subcategoria herda o tipo da categoria principal.' : 'Defina o título, o tipo de conteúdo e se a categoria será exibida.' }}
                </p>
            </div>
        </div>

        {{-- Título --}}
        <div>
            <label for="title" class="{{ $labelClass }}">Título da categoria</label>
            <input
                id="title"
                type="text"
                wire:model="title"
                placeholder="Ex.: Marketing Digital"
                class="{{ $inputClass }} {{ $errors->has('title') ? $errorInput : $normalInput }}"
            >
            @error('title')
                <span class="{{ $errorClass }}">{{ $message }}</span>
            @enderror
        </div>

        {{-- Tipo --}}
        <div>
            <label for="type" class="{{ $labelClass }}">Tipo</label>
            @if($parentId)
                <input
                    type="text"
                    value="{{ $type }}"
                    disabled
                    class="{{ $inputClass }} {{ $normalInput }} cursor-not-allowed opacity-70"
                >
            @else
                <select
                    id="type"
                    wire:model="type"
                    class="{{ $inputClass }} {{ $errors->has('type') ? $errorInput : $normalInput }}"
                >
                    <option value="">Selecione</option>
                    <option value="artigo">Artigo</option>
                    <option value="noticia">Notícia</option>
                    <option value="pagina">Página</option>
                </select>
                @error('type')
                    <span class="{{ $errorClass }}">{{ $message }}</span>
                @enderror
            @endif
        </div>

        {{-- Exibir --}}
        <div>
            <label for="status" class="{{ $labelClass }}">Exibir?</label>
            <select
                id="status"
                wire:model="status"
                class="{{ $inputClass }} {{ $errors->has('status') ? $errorInput : $normalInput }}"
            >
                <option value="1">Sim</option>
                <option value="0">Não</option>
            </select>
            @error('status')
                <span class="{{ $errorClass }}">{{ $message }}</span>
            @enderror
        </div>

        {{-- Salvar --}}
        <div class="flex justify-end border-t border-slate-100 pt-4">
            <button
                type="submit"
                wire:loading.attr="disabled"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70"
            >
                <span wire:loading.remove>
                    <i class="fas fa-save mr-1.5 text-xs"></i>
                    @if($id && $parentId)
                        Atualizar Subcategoria
                    @elseif($id)
                        Atualizar Categoria
                    @elseif($parentId)
                        Cadastrar Subcategoria
                    @else
                        Cadastrar Categoria
                    @endif
                </span>
                <span wire:loading>
                    <i class="fas fa-spinner fa-spin mr-1.5 text-xs"></i> Salvando...
                </span>
            </button>
        </div>
    </form>
</div>
