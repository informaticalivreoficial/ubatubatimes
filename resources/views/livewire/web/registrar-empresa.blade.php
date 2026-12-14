<div>
    @if ($sent)
        <div class="mx-auto max-w-2xl rounded-3xl border border-emerald-200 bg-white p-8 text-center shadow-sm">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-600">
                <i class="fa-solid fa-check" aria-hidden="true"></i>
            </span>
            <h2 class="mt-4 text-2xl font-extrabold text-slate-900">Cadastro recebido!</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                Sua empresa entrou na fila de revisão da nossa equipe. Em até 2 dias úteis ela estará publicada no Guia de Ubatuba
                com o plano Gratuito. Se precisar de ajuda, fale com a redação.
            </p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ route('web.guiaUbatuba') }}" class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white hover:bg-slate-800">
                    Voltar ao Guia
                </a>
                <a href="{{ route('web.guiaPlanos') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">
                    Ver planos de destaque
                </a>
            </div>
        </div>
    @else
        <form wire:submit="submit" class="mx-auto max-w-3xl rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <div class="space-y-8">
                {{-- Empresa --}}
                <div>
                    <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-red-50 text-xs text-red-600">1</span>
                        Dados da empresa
                    </h2>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="alias_name" class="mb-1 block text-xs font-bold text-slate-600">Nome fantasia *</label>
                            <input id="alias_name" type="text" wire:model="alias_name"
                                   placeholder="Ex.: Restaurante Mar Azul"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            @error('alias_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="category_id" class="mb-1 block text-xs font-bold text-slate-600">Categoria principal *</label>
                            <select id="category_id" wire:model.live="category_id"
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                                <option value="">Selecione...</option>
                                @foreach ($pillars as $pillar)
                                    <option value="{{ $pillar->id }}">{{ $pillar->title }}</option>
                                @endforeach
                            </select>
                            @error('category_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="sub_category_id" class="mb-1 block text-xs font-bold text-slate-600">Subcategoria</label>
                            <select id="sub_category_id" wire:model="sub_category_id" @disabled(!$category_id)
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm disabled:bg-slate-50 disabled:text-slate-400 focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                                <option value="">Selecione...</option>
                                @foreach ($subcategories as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->title }}</option>
                                @endforeach
                            </select>
                            @error('sub_category_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="logo" class="mb-1 block text-xs font-bold text-slate-600">Logomarca (opcional)</label>
                            <input id="logo" type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp"
                                   class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-slate-700">
                            @error('logo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="content" class="mb-1 block text-xs font-bold text-slate-600">Descrição da empresa *</label>
                            <textarea id="content" wire:model="content" rows="4"
                                      placeholder="Conte o que sua empresa oferece, diferenciais, produtos, serviços, formas de atendimento..."
                                      class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30"></textarea>
                            @error('content') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Contato --}}
                <div>
                    <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-red-50 text-xs text-red-600">2</span>
                        Contato e redes sociais
                    </h2>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="responsable_name" class="mb-1 block text-xs font-bold text-slate-600">Responsável pelo cadastro *</label>
                            <input id="responsable_name" type="text" wire:model="responsable_name"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            @error('responsable_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="responsable_email" class="mb-1 block text-xs font-bold text-slate-600">E-mail do responsável *</label>
                            <input id="responsable_email" type="email" wire:model="responsable_email"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            @error('responsable_email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="email" class="mb-1 block text-xs font-bold text-slate-600">E-mail público da empresa *</label>
                            <input id="email" type="email" wire:model="email"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="cell_phone" class="mb-1 block text-xs font-bold text-slate-600">Telefone/Celular *</label>
                                <input id="cell_phone" type="tel" wire:model="cell_phone" placeholder="(12) 99999-0000"
                                       class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                                @error('cell_phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="whatsapp" class="mb-1 block text-xs font-bold text-slate-600">WhatsApp</label>
                                <input id="whatsapp" type="tel" wire:model="whatsapp" placeholder="(12) 99999-0000"
                                       class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                                @error('whatsapp') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="instagram" class="mb-1 block text-xs font-bold text-slate-600">Instagram (link)</label>
                            <input id="instagram" type="text" wire:model="instagram" placeholder="https://instagram.com/suaempresa"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            @error('instagram') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="facebook" class="mb-1 block text-xs font-bold text-slate-600">Facebook (link)</label>
                            <input id="facebook" type="text" wire:model="facebook" placeholder="https://facebook.com/suaempresa"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            @error('facebook') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="url" class="mb-1 block text-xs font-bold text-slate-600">Site (opcional)</label>
                            <input id="url" type="text" wire:model="url" placeholder="https://www.suaempresa.com.br"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            @error('url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Localização --}}
                <div>
                    <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-red-50 text-xs text-red-600">3</span>
                        Localização
                    </h2>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-6">
                        <div class="sm:col-span-2">
                            <label for="street" class="mb-1 block text-xs font-bold text-slate-600">Rua/Avenida</label>
                            <input id="street" type="text" wire:model="street"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            @error('street') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-1">
                            <label for="number" class="mb-1 block text-xs font-bold text-slate-600">Número</label>
                            <input id="number" type="text" wire:model="number"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            @error('number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-3">
                            <label for="neighborhood" class="mb-1 block text-xs font-bold text-slate-600">Bairro</label>
                            <input id="neighborhood" type="text" wire:model="neighborhood" placeholder="Ex.: Centro"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            @error('neighborhood') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-4">
                            <label for="city" class="mb-1 block text-xs font-bold text-slate-600">Cidade *</label>
                            <input id="city" type="text" wire:model="city"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            @error('city') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="state" class="mb-1 block text-xs font-bold text-slate-600">UF</label>
                            <input id="state" type="text" wire:model="state" maxlength="2"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            @error('state') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div>
                    <label class="flex items-start gap-3 text-xs leading-relaxed text-slate-600">
                        <input type="checkbox" wire:model="accept_terms" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-red-600">
                        <span>
                            Autorizo a publicação dos dados da minha empresa no Guia de Ubatuba e concordo que o cadastro passe por revisão da redação antes de entrar no ar. *
                        </span>
                    </label>
                    @error('accept_terms') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">
                        Plano Gratuito: perfil completo, até 3 fotos e botões de contato.
                        Quer destaque? <a href="{{ route('web.guiaPlanos') }}" class="font-bold text-red-600 hover:underline">Veja os planos</a>.
                    </p>
                    <button type="submit" wire:loading.attr="disabled" wire:target="submit,logo"
                            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-red-600 px-6 py-3 text-sm font-bold text-white transition hover:bg-red-700 disabled:opacity-60">
                        <span wire:loading.remove wire:target="submit">Cadastrar minha empresa</span>
                        <span wire:loading wire:target="submit">Enviando...</span>
                    </button>
                </div>
            </div>
        </form>
    @endif
</div>
