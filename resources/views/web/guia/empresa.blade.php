@extends('web.master.master')

@section('content')

@php
    $url = urlencode(request()->fullUrl());
    $title = urlencode($empresa->alias_name);
    $contact = fn (string $type): string => route('web.guiaContato', ['slug' => $empresa->slug, 'type' => $type]);

    $plan = $empresa->effectivePlan();
    $isPaidPlan = $plan && ! $plan->isFree();
    $whatsappLink = $empresa->whatsappNumber() ? $contact('whatsapp') : null;
    $phoneHref = $empresa->phoneLink() ? $contact('phone') : null;
    $emailHref = $empresa->email ? $contact('email') : null;
    $siteHref = ! empty($empresa->url) ? $contact('site') : null;
    $routeHref = $contact('route');
    $addressLine = $empresa->addressLine();
    $descriptionPlain = trim(preg_replace('/\s+/', ' ', strip_tags((string) $empresa->content)));

    $heroImage = $empresa->images->first();
    $galleryImages = $empresa->images->slice(1);

    $videoEmbed = null;
    if (! empty($empresa->video_url)) {
        if (preg_match('~youtube\.com/watch\?v=([\w-]+)|youtu\.be/([\w-]+)~', $empresa->video_url, $m)) {
            $videoEmbed = 'https://www.youtube.com/embed/' . ($m[1] ?: $m[2]);
        } elseif (preg_match('~vimeo\.com/(\d+)~', $empresa->video_url, $m)) {
            $videoEmbed = 'https://player.vimeo.com/video/' . $m[1];
        }
    }

    $socials = [
        'facebook' => ['icon' => 'fa-brands fa-facebook', 'hover' => 'hover:bg-blue-600', 'label' => 'Facebook'],
        'instagram' => ['icon' => 'fa-brands fa-instagram', 'hover' => 'hover:bg-pink-600', 'label' => 'Instagram'],
        'linkedin' => ['icon' => 'fa-brands fa-linkedin', 'hover' => 'hover:bg-blue-700', 'label' => 'LinkedIn'],
        'twitter' => ['icon' => 'fa-brands fa-x-twitter', 'hover' => 'hover:bg-sky-500', 'label' => 'X/Twitter'],
    ];
    $sameAs = [];
    foreach (array_keys($socials) as $field) {
        $link = $empresa->socialUrl($field);
        if ($link) {
            $sameAs[] = $link;
        }
    }

    $jsonLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'LocalBusiness',
        'name' => $empresa->alias_name,
        'description' => $descriptionPlain,
        'url' => route('web.guiaEmpresa', ['slug' => $empresa->slug]),
        'telephone' => $empresa->phone ?: $empresa->cell_phone,
        'email' => $empresa->email,
        'image' => $empresa->getmetaimg(),
        'logo' => $empresa->getlogo(),
        'address' => array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => trim(($empresa->street ?? '') . ' ' . ($empresa->number ?? '')),
            'addressLocality' => $empresa->city ?: 'Ubatuba',
            'addressRegion' => $empresa->state ?: 'SP',
            'postalCode' => $empresa->zipcode,
            'addressCountry' => 'BR',
        ]),
        'openingHours' => $empresa->opening_hours,
        'sameAs' => $sameAs,
    ], fn ($value) => ! empty($value));
@endphp

@push('head')
    <script type="application/ld+json">
        {!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endpush

{{-- Breadcrumb --}}
<div class="border-b border-slate-200 bg-slate-50 py-3">
    <div class="mx-auto max-w-7xl px-4">
        <ul class="flex flex-wrap items-center gap-2 text-sm text-slate-600">
            <li><a href="{{ route('web.home') }}" class="transition hover:text-red-600">Início</a></li>
            <li class="flex items-center gap-2">
                <i class="fa-solid fa-chevron-right text-xs text-slate-400" aria-hidden="true"></i>
                <a href="{{ route('web.guiaUbatuba') }}" class="transition hover:text-red-600">Guia</a>
            </li>

            @if ($empresa->categoriaObject)
                <li class="flex items-center gap-2">
                    <i class="fa-solid fa-chevron-right text-xs text-slate-400" aria-hidden="true"></i>
                    <a href="{{ route('web.guiaCategoria', $empresa->categoriaObject->slug) }}" class="transition hover:text-red-600">
                        {{ $empresa->categoriaObject->title }}
                    </a>
                </li>
            @endif

            @if ($empresa->subcategoriaObject)
                <li class="flex items-center gap-2">
                    <i class="fa-solid fa-chevron-right text-xs text-slate-400" aria-hidden="true"></i>
                    <a href="{{ route('web.guiaSubCategoria', $empresa->subcategoriaObject->slug) }}" class="transition hover:text-red-600">
                        {{ $empresa->subcategoriaObject->title }}
                    </a>
                </li>
            @endif

            <li class="flex max-w-xs items-center gap-2 truncate">
                <i class="fa-solid fa-chevron-right text-xs text-slate-400" aria-hidden="true"></i>
                <span class="truncate font-medium text-slate-800">{{ $empresa->alias_name }}</span>
            </li>
        </ul>
    </div>
</div>

<section class="bg-slate-50 py-8 pb-28 lg:pb-10">
    <div class="mx-auto max-w-7xl px-4">
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">

            {{-- Conteúdo principal --}}
            <div class="order-1 min-w-0 lg:col-span-8">
                <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    @if ($heroImage && ! empty($heroImage->path))
                        <a href="{{ $heroImage->url_image }}" class="glightbox block" data-gallery="empresa">
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($heroImage->path) }}"
                                 alt="{{ $empresa->alias_name }}"
                                 class="h-56 w-full object-cover sm:h-80">
                        </a>
                    @endif

                    <div class="p-5 sm:p-7">
                        <header>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($empresa->categoriaObject)
                                    <a href="{{ route('web.guiaCategoria', $empresa->categoriaObject->slug) }}"
                                       class="inline-block rounded-full bg-red-50 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-red-600 hover:bg-red-100">
                                        {{ $empresa->categoriaObject->title }}
                                    </a>
                                @endif

                                @if ($empresa->subcategoriaObject)
                                    <span class="text-xs font-semibold text-slate-500">{{ $empresa->subcategoriaObject->title }}</span>
                                @endif

                                @if ($isPaidPlan)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-400 px-2.5 py-1 text-[11px] font-extrabold uppercase tracking-wide text-slate-900">
                                        <i class="fa-solid {{ $plan->top_home ? 'fa-crown' : 'fa-star' }} text-[10px]" aria-hidden="true"></i>
                                        {{ $plan->name }}
                                    </span>
                                @endif

                                @if ($empresa->isVerified())
                                    <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-sky-700">
                                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                        Verificado
                                    </span>
                                @endif
                            </div>

                            <h1 class="mt-3 text-2xl font-extrabold leading-tight text-slate-900 sm:text-3xl">
                                {{ $empresa->alias_name }}
                            </h1>

                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-500">
                                @if ($addressLine !== '')
                                    <span class="inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-location-dot text-slate-400" aria-hidden="true"></i>
                                        {{ $addressLine }}
                                    </span>
                                @endif
                                @if ($empresa->opening_hours)
                                    <span class="inline-flex items-center gap-1.5">
                                        <i class="fa-regular fa-clock text-slate-400" aria-hidden="true"></i>
                                        {{ $empresa->opening_hours }}
                                    </span>
                                @endif
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-eye text-slate-400" aria-hidden="true"></i>
                                    {{ number_format((int) $empresa->views, 0, ',', '.') }} visualizações
                                </span>
                            </div>
                        </header>

                        {{-- CTAs principais --}}
                        @if ($whatsappLink || $phoneHref || $emailHref || $routeHref)
                            <div class="mt-5 flex flex-wrap gap-2.5">
                                @if ($whatsappLink)
                                    <a href="{{ $whatsappLink }}" target="_blank" rel="noopener"
                                       class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 sm:flex-none">
                                        <i class="fa-brands fa-whatsapp text-lg" aria-hidden="true"></i>
                                        Chamar no WhatsApp
                                    </a>
                                @endif
                                @if ($phoneHref)
                                    <a href="{{ $phoneHref }}"
                                       class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-700 transition hover:border-red-200 hover:bg-red-50 hover:text-red-700">
                                        <i class="fa-solid fa-phone" aria-hidden="true"></i>
                                        Ligar
                                    </a>
                                @endif
                                @if ($routeHref)
                                    <a href="{{ $routeHref }}" target="_blank" rel="noopener"
                                       class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-700 transition hover:border-red-200 hover:bg-red-50 hover:text-red-700">
                                        <i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i>
                                        Ver rota
                                    </a>
                                @endif
                                @if ($emailHref)
                                    <a href="{{ $emailHref }}"
                                       class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-700 transition hover:border-red-200 hover:bg-red-50 hover:text-red-700">
                                        <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                                        E-mail
                                    </a>
                                @endif
                            </div>
                        @endif

                        <div class="prose prose-slate mt-6 max-w-none leading-relaxed text-slate-700">
                            {!! $empresa->content !!}
                        </div>

                        @if ($empresa->opening_hours)
                            <div class="mt-5 flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                                <i class="fa-regular fa-clock mt-0.5 text-slate-500" aria-hidden="true"></i>
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Horário de funcionamento</p>
                                    <p class="mt-0.5 text-sm font-semibold text-slate-800">{{ $empresa->opening_hours }}</p>
                                </div>
                            </div>
                        @endif

                        @if ($videoEmbed)
                            <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-slate-900">
                                <div class="relative aspect-video">
                                    <iframe src="{{ $videoEmbed }}" title="Vídeo de {{ $empresa->alias_name }}"
                                            class="absolute inset-0 h-full w-full"
                                            loading="lazy" allowfullscreen
                                            referrerpolicy="strict-origin-when-cross-origin"></iframe>
                                </div>
                            </div>
                        @endif

                        @if ($empresa->metatags)
                            <div class="mt-5 flex flex-wrap gap-2">
                                @foreach ($empresa->metatags_array as $tag)
                                    <span class="rounded bg-slate-100 px-2 py-1 text-xs text-slate-600">
                                        #{{ trim($tag) }}
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        {{-- Galeria --}}
                        @if ($galleryImages->isNotEmpty())
                            <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                @foreach ($galleryImages as $image)
                                    <a href="{{ $image->url_image }}" class="glightbox block overflow-hidden rounded-xl bg-slate-100" data-gallery="empresa">
                                        <img src="{{ $image->url_cropped }}" alt="{{ $empresa->alias_name }}"
                                             loading="lazy"
                                             class="h-28 w-full object-cover transition hover:opacity-90 sm:h-36">
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        {{-- Compartilhar --}}
                        <div class="mt-8 border-t border-slate-200 pt-6">
                            <h3 class="mb-4 text-base font-bold text-slate-900">Compartilhe</h3>
                            <div class="flex flex-wrap gap-3">
                                <a href="https://www.facebook.com/sharer/sharer.php?u={{ $url }}" target="_blank" rel="noopener"
                                   class="flex h-10 w-10 items-center justify-center rounded-full bg-[#1877F2] text-white transition hover:scale-110" aria-label="Compartilhar no Facebook">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 fill-current" viewBox="0 0 24 24"><path d="M22 12a10 10 0 10-11.63 9.87v-6.99h-2.8V12h2.8V9.8c0-2.76 1.64-4.3 4.15-4.3 1.2 0 2.45.21 2.45.21v2.7h-1.38c-1.36 0-1.78.84-1.78 1.7V12h3.03l-.48 2.88h-2.55v6.99A10 10 0 0022 12z"/></svg>
                                </a>
                                <a href="https://twitter.com/intent/tweet?text={{ $title }}&url={{ $url }}" target="_blank" rel="noopener"
                                   class="flex h-10 w-10 items-center justify-center rounded-full bg-black text-white transition hover:scale-110" aria-label="Compartilhar no X">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 fill-current" viewBox="0 0 24 24"><path d="M18.244 2H21l-6.563 7.502L22 22h-6.828l-5.341-7.03L3.463 22H1l7.02-8.02L2 2h6.91l4.825 6.37L18.244 2z"/></svg>
                                </a>
                                <a href="#" data-share="whatsapp" target="_blank" rel="noopener"
                                   class="flex h-10 w-10 items-center justify-center rounded-full bg-[#25D366] text-white transition hover:scale-110" aria-label="Compartilhar no WhatsApp">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 fill-current" viewBox="0 0 24 24"><path d="M20.52 3.48A11.93 11.93 0 0012.04 0C5.43 0 .1 5.33.1 11.94c0 2.1.55 4.15 1.6 5.96L0 24l6.27-1.64a11.92 11.92 0 005.77 1.47h.01c6.61 0 11.94-5.33 11.94-11.94 0-3.19-1.24-6.19-3.47-8.41zM12.05 21.8h-.01a9.87 9.87 0 01-5.02-1.37l-.36-.21-3.72.97.99-3.63-.23-.37a9.87 9.87 0 01-1.51-5.24c0-5.46 4.45-9.9 9.91-9.9 2.65 0 5.14 1.03 7.01 2.91a9.84 9.84 0 012.89 7c0 5.46-4.45 9.9-9.91 9.9zm5.44-7.37c-.3-.15-1.76-.87-2.03-.97-.27-.1-.46-.15-.65.15-.2.3-.75.97-.92 1.17-.17.2-.34.22-.64.07-.3-.15-1.26-.46-2.4-1.46-.88-.79-1.48-1.76-1.66-2.06-.17-.3-.02-.46.13-.61.13-.13.3-.34.45-.5.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.65-1.57-.9-2.15-.24-.57-.49-.5-.65-.51h-.55c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.06 2.87 1.21 3.07.15.2 2.08 3.17 5.05 4.45.7.3 1.25.48 1.68.62.7.22 1.33.19 1.83.12.56-.08 1.76-.72 2.01-1.41.25-.7.25-1.3.17-1.41-.07-.1-.27-.17-.57-.32z"/></svg>
                                </a>
                                <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ $url }}" target="_blank" rel="noopener"
                                   class="flex h-10 w-10 items-center justify-center rounded-full bg-[#0A66C2] text-white transition hover:scale-110" aria-label="Compartilhar no LinkedIn">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 fill-current" viewBox="0 0 24 24"><path d="M4.98 3.5C4.98 4.88 3.86 6 2.49 6S0 4.88 0 3.5 1.12 1 2.49 1s2.49 1.12 2.49 2.5zM0 8h5v16H0V8zm7.5 0h4.78v2.16h.07c.67-1.27 2.3-2.6 4.73-2.6 5.06 0 6 3.33 6 7.66V24h-5v-7.84c0-1.87-.03-4.28-2.61-4.28-2.61 0-3.01 2.04-3.01 4.15V24h-5V8z"/></svg>
                                </a>
                                <a href="https://t.me/share/url?url={{ $url }}&text={{ $title }}" target="_blank" rel="noopener"
                                   class="flex h-10 w-10 items-center justify-center rounded-full bg-[#229ED9] text-white transition hover:scale-110" aria-label="Compartilhar no Telegram">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 fill-current" viewBox="0 0 24 24"><path d="M9.993 15.674l-.4 4.326c.573 0 .822-.246 1.123-.54l2.694-2.577 5.586 4.09c1.024.563 1.75.267 2.004-.95l3.63-17.037c.337-1.56-.563-2.17-1.558-1.8L1.357 9.63c-1.516.592-1.495 1.44-.258 1.823l5.66 1.77 13.148-8.29c.62-.41 1.184-.183.72.227"/></svg>
                                </a>
                                <a href="mailto:?subject={{ $title }}&body={{ $url }}"
                                   class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-600 text-white transition hover:scale-110" aria-label="Compartilhar por e-mail">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 fill-current" viewBox="0 0 24 24"><path d="M12 13.065L.015 4.5A2 2 0 012 3h20a2 2 0 011.985 1.5L12 13.065zM0 6.697V19a2 2 0 002 2h20a2 2 0 002-2V6.697l-12 8.25L0 6.697z"/></svg>
                                </a>
                            </div>
                        </div>

                        {{-- Formulário de contato --}}
                        @if ($empresa->email)
                            <div id="contato" class="mt-8 border-t border-slate-200 pt-6">
                                <h3 class="mb-4 text-base font-bold text-slate-900">Envie uma mensagem</h3>
                                <livewire:web.email.contact-company-form :empresa="$empresa" />
                            </div>
                        @endif
                    </div>
                </article>
            </div>

            {{-- Sidebar --}}
            <aside class="order-2 min-w-0 space-y-5 lg:col-span-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 text-center shadow-sm">
                    <img src="{{ $empresa->getlogo() }}" alt="{{ $empresa->alias_name }}" class="mx-auto max-h-32 object-contain">
                    <p class="mt-3 text-sm font-bold text-slate-800">{{ $empresa->alias_name }}</p>
                    @if ($empresa->isVerified())
                        <p class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-sky-700">
                            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                            Empresa verificada pelo Guia
                        </p>
                    @endif
                    @if ($empresa->first_year)
                        <p class="mt-1 text-xs text-slate-500">No mercado desde {{ $empresa->first_year }}</p>
                    @endif
                </div>

                {{-- Contato --}}
                @if ($whatsappLink || $phoneHref || $emailHref || $siteHref || $addressLine !== '')
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-4 border-b border-slate-100 pb-3 text-sm font-extrabold uppercase tracking-wide text-slate-800">
                            Contato e localização
                        </h3>

                        <div class="space-y-3 text-sm text-slate-700">
                            @if ($whatsappLink)
                                <a href="{{ $whatsappLink }}" target="_blank" rel="noopener"
                                   class="flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">
                                    <i class="fa-brands fa-whatsapp text-base" aria-hidden="true"></i>
                                    WhatsApp {{ $empresa->whatsapp }}
                                </a>
                            @endif

                            @if ($empresa->phone)
                                <p class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-phone w-4 text-slate-400" aria-hidden="true"></i>
                                    <a href="{{ $contact('phone') }}" class="hover:text-red-600">{{ $empresa->phone }}</a>
                                </p>
                            @endif

                            @if ($empresa->cell_phone && $empresa->cell_phone !== $empresa->phone)
                                <p class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-mobile-screen w-4 text-slate-400" aria-hidden="true"></i>
                                    <a href="{{ $contact('phone') }}" class="hover:text-red-600">{{ $empresa->cell_phone }}</a>
                                </p>
                            @endif

                            @if ($emailHref)
                                <p class="flex items-start gap-2.5">
                                    <i class="fa-solid fa-envelope mt-1 w-4 text-slate-400" aria-hidden="true"></i>
                                    <a href="{{ $emailHref }}" class="break-all hover:text-red-600">{{ $empresa->email }}</a>
                                </p>
                            @endif

                            @if ($siteHref)
                                <p class="flex items-start gap-2.5">
                                    <i class="fa-solid fa-globe mt-1 w-4 text-slate-400" aria-hidden="true"></i>
                                    <a href="{{ $siteHref }}" target="_blank" rel="noopener" class="break-all hover:text-red-600">{{ $empresa->url }}</a>
                                </p>
                            @endif

                            @if ($addressLine !== '')
                                <div class="flex items-start gap-2.5 border-t border-slate-100 pt-3">
                                    <i class="fa-solid fa-location-dot mt-1 w-4 text-slate-400" aria-hidden="true"></i>
                                    <div>
                                        <p class="leading-snug text-slate-700">{{ $addressLine }}</p>
                                        @if ($empresa->zipcode)
                                            <p class="mt-0.5 text-xs text-slate-500">CEP {{ $empresa->zipcode }}</p>
                                        @endif
                                        <a href="{{ $routeHref }}" target="_blank" rel="noopener"
                                           class="mt-1.5 inline-flex items-center gap-1.5 text-xs font-bold text-red-600 hover:underline">
                                            <i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i>
                                            Traçar rota no Google Maps
                                        </a>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Redes sociais --}}
                @if (count($sameAs) > 0)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-4 border-b border-slate-100 pb-3 text-sm font-extrabold uppercase tracking-wide text-slate-800">
                            Redes sociais
                        </h3>
                        <div class="flex flex-wrap gap-3">
                            @foreach ($socials as $field => $conf)
                                @if ($empresa->socialUrl($field))
                                    <a href="{{ $contact($field) }}" target="_blank" rel="noopener"
                                       aria-label="{{ $conf['label'] }}"
                                       class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-600 transition {{ $conf['hover'] }} hover:text-white">
                                        <i class="{{ $conf['icon'] }}" aria-hidden="true"></i>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Mapa --}}
                @if ($empresa->maps)
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        {!! $empresa->maps !!}
                    </div>
                @elseif ($addressLine !== '')
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <iframe
                            src="https://www.google.com/maps?q={{ urlencode($addressLine . ', Ubatuba - SP') }}&output=embed"
                            title="Mapa de localização de {{ $empresa->alias_name }}"
                            class="h-64 w-full border-0"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                @endif

                {{-- CTA Guia --}}
                <div class="rounded-2xl border border-red-100 bg-red-50 p-5 text-center">
                    <p class="text-sm font-extrabold text-slate-900">Sua empresa em Ubatuba?</p>
                    <p class="mt-1 text-xs leading-relaxed text-slate-600">Entre no Guia gratuitamente ou destaque-se com os planos Premium.</p>
                    <a href="{{ route('web.guiaPlanos') }}"
                       class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-red-700">
                        Ver planos para empresas
                    </a>
                </div>
            </aside>

        </div>

        {{-- Veja também --}}
        @if ($empresas->isNotEmpty())
            <div class="mt-12 border-t border-slate-200 pt-8">
                <h2 class="text-xl font-extrabold text-slate-900">Veja também em {{ $empresa->categoriaObject?->title ?? 'Ubatuba' }}</h2>
                <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($empresas as $item)
                        <x-guia.company-card :company="$item" source="empresa" />
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>

{{-- Barra fixa de contato no celular --}}
@if ($whatsappLink || $phoneHref)
    <div class="fixed bottom-0 left-0 right-0 z-30 border-t border-slate-200 bg-white/95 px-4 py-3 shadow-[0_-4px_16px_rgba(15,23,42,0.08)] backdrop-blur lg:hidden">
        <div class="mx-auto flex max-w-3xl items-center gap-2">
            @if ($whatsappLink)
                <a href="{{ $whatsappLink }}" target="_blank" rel="noopener"
                   class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white">
                    <i class="fa-brands fa-whatsapp text-lg" aria-hidden="true"></i>
                    WhatsApp
                </a>
            @endif
            @if ($phoneHref)
                <a href="{{ $phoneHref }}"
                   class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-3 text-sm font-bold text-white">
                    <i class="fa-solid fa-phone" aria-hidden="true"></i>
                    Ligar
                </a>
            @endif
        </div>
    </div>
@endif

@endsection

@section('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {

        if (window.GLightbox) {
            GLightbox({ selector: '.glightbox' });
        }

        const whatsappLink = document.querySelector('[data-share="whatsapp"]');

        if (whatsappLink) {
            whatsappLink.addEventListener('click', function (event) {
                event.preventDefault();

                const url = encodeURIComponent(window.location.href);
                const text = encodeURIComponent(document.title);
                const message = text + ' ' + url;

                const isMobile = /Android|iPhone|iPad|iPod|Opera Mini|IEMobile|WPDesktop/i.test(navigator.userAgent);

                const whatsappUrl = isMobile
                    ? `https://api.whatsapp.com/send?text=${message}`
                    : `https://web.whatsapp.com/send?text=${message}`;

                window.open(whatsappUrl, '_blank');
            });
        }
    });
</script>
@endsection
