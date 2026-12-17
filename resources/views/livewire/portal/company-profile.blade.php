<div>
    @if ($saved)
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">
            <i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>
            Dados atualizados com sucesso.
        </div>
    @endif

    {{-- Dados controlados pela redação --}}
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Empresa no Guia</p>
                <h2 class="mt-1 text-xl font-extrabold text-slate-900">{{ $company->alias_name }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $company->categoriaObject?->title ?? 'Categoria não informada' }}
                    @if ($company->subcategoriaObject)
                        • {{ $company->subcategoriaObject->title }}
                    @endif
                </p>
                <p class="mt-1 text-sm text-slate-500">
                    Plano atual: <strong class="text-slate-700">{{ $effectivePlan?->name ?? 'Gratuito' }}</strong>
                    @if ($company->plan_expires_at && $effectivePlan && ! $effectivePlan->isFree())
                        • válido até {{ $company->plan_expires_at->format('d/m/Y') }}
                    @endif
                </p>
            </div>

            <div class="flex flex-col items-start gap-2 sm:items-end">
                @if ($company->status)
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                        Publicada
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-700">
                        <i class="fa-regular fa-clock" aria-hidden="true"></i>
                        Em análise
                    </span>
                @endif

                @if ($company->status)
                    <a href="{{ route('web.guiaEmpresa', ['slug' => $company->slug]) }}"
                       class="inline-flex items-center gap-1.5 text-xs font-bold text-red-600 hover:underline">
                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                        Ver página pública
                    </a>
                @endif
            </div>
        </div>

        <p class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-500">
            Nome fantasia, categoria, plano e selo de verificação são gerenciados pela equipe do Guia.
            Para alterar esses itens, fale com a redação do Ubatuba Times.
        </p>
    </div>

    <form wire:submit="save" class="mt-6 space-y-6">
        {{-- Responsável e contato --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h3 class="text-base font-extrabold text-slate-900">Responsável e contato</h3>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="portal-responsable-name" class="mb-1 block text-xs font-bold text-slate-600">Responsável pelo cadastro *</label>
                    <input id="portal-responsable-name" type="text" wire:model="responsable_name"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('responsable_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="portal-responsable-email" class="mb-1 block text-xs font-bold text-slate-600">E-mail do responsável *</label>
                    <input id="portal-responsable-email" type="email" wire:model="responsable_email"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('responsable_email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="portal-email" class="mb-1 block text-xs font-bold text-slate-600">E-mail da empresa *</label>
                    <input id="portal-email" type="email" wire:model="email"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    <p class="mt-1 text-[11px] text-slate-400">Também é um dos e-mails aceitos para entrar nesta área.</p>
                    @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="portal-additional-email" class="mb-1 block text-xs font-bold text-slate-600">E-mail adicional</label>
                    <input id="portal-additional-email" type="email" wire:model="additional_email"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('additional_email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="portal-phone" class="mb-1 block text-xs font-bold text-slate-600">Telefone fixo</label>
                    <input id="portal-phone" type="text" wire:model="phone"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="portal-cell-phone" class="mb-1 block text-xs font-bold text-slate-600">Celular</label>
                    <input id="portal-cell-phone" type="text" wire:model="cell_phone"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('cell_phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="portal-whatsapp" class="mb-1 block text-xs font-bold text-slate-600">WhatsApp</label>
                    <input id="portal-whatsapp" type="text" wire:model="whatsapp"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('whatsapp') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="portal-url" class="mb-1 block text-xs font-bold text-slate-600">Site</label>
                    <input id="portal-url" type="text" wire:model="url" placeholder="https://"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Endereço --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h3 class="text-base font-extrabold text-slate-900">Endereço e horário</h3>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-6">
                <div class="sm:col-span-2">
                    <label for="portal-zipcode" class="mb-1 block text-xs font-bold text-slate-600">CEP</label>
                    <input id="portal-zipcode" type="text" wire:model="zipcode"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('zipcode') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-4">
                    <label for="portal-street" class="mb-1 block text-xs font-bold text-slate-600">Rua</label>
                    <input id="portal-street" type="text" wire:model="street"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('street') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="portal-number" class="mb-1 block text-xs font-bold text-slate-600">Número</label>
                    <input id="portal-number" type="text" wire:model="number"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-4">
                    <label for="portal-complement" class="mb-1 block text-xs font-bold text-slate-600">Complemento</label>
                    <input id="portal-complement" type="text" wire:model="complement"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('complement') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-3">
                    <label for="portal-neighborhood" class="mb-1 block text-xs font-bold text-slate-600">Bairro</label>
                    <input id="portal-neighborhood" type="text" wire:model="neighborhood"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('neighborhood') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="portal-city" class="mb-1 block text-xs font-bold text-slate-600">Cidade</label>
                    <input id="portal-city" type="text" wire:model="city"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('city') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-1">
                    <label for="portal-state" class="mb-1 block text-xs font-bold text-slate-600">UF</label>
                    <input id="portal-state" type="text" wire:model="state" maxlength="2"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm uppercase focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('state') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-6">
                    <label for="portal-opening-hours" class="mb-1 block text-xs font-bold text-slate-600">Horário de funcionamento</label>
                    <input id="portal-opening-hours" type="text" wire:model="opening_hours"
                           placeholder="Ex.: Segunda a sábado, das 8h às 18h"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('opening_hours') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Apresentação e redes --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h3 class="text-base font-extrabold text-slate-900">Apresentação e redes sociais</h3>

            <div class="mt-4 space-y-4">
                <div>
                    <label for="portal-content" class="mb-1 block text-xs font-bold text-slate-600">Descrição da empresa</label>
                    <textarea id="portal-content" wire:model="content" rows="5"
                              class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30"></textarea>
                    <p class="mt-1 text-[11px] text-slate-400">Mínimo de 30 caracteres. Evite links e telefones no texto.</p>
                    @error('content') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="portal-video-url" class="mb-1 block text-xs font-bold text-slate-600">Vídeo de apresentação (YouTube ou Vimeo)</label>
                    <input id="portal-video-url" type="text" wire:model="video_url" placeholder="https://www.youtube.com/watch?v=..."
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('video_url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="portal-instagram" class="mb-1 block text-xs font-bold text-slate-600">Instagram (link)</label>
                        <input id="portal-instagram" type="text" wire:model="instagram" placeholder="https://instagram.com/suaempresa"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                        @error('instagram') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="portal-facebook" class="mb-1 block text-xs font-bold text-slate-600">Facebook (link)</label>
                        <input id="portal-facebook" type="text" wire:model="facebook" placeholder="https://facebook.com/suaempresa"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                        @error('facebook') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="portal-linkedin" class="mb-1 block text-xs font-bold text-slate-600">LinkedIn (link)</label>
                        <input id="portal-linkedin" type="text" wire:model="linkedin"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                        @error('linkedin') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="portal-twitter" class="mb-1 block text-xs font-bold text-slate-600">X / Twitter (link)</label>
                        <input id="portal-twitter" type="text" wire:model="twitter"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                        @error('twitter') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('web.portal.dashboard') }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
                Voltar ao início
            </a>
            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-red-700 disabled:opacity-60">
                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                <span wire:loading.remove wire:target="save">Salvar alterações</span>
                <span wire:loading wire:target="save">Salvando...</span>
            </button>
        </div>
    </form>
</div>
