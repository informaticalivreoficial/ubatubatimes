@props(['company', 'source' => 'busca'])

@php
    $plan = $company->effectivePlan();
    $isPaidPlan = $plan && ! $plan->isFree();
    $cover = $company->relationLoaded('images') ? $company->images->first() : null;
    $hasCover = $cover && ! empty($cover->path);
    $imageUrl = $hasCover ? \Illuminate\Support\Facades\Storage::url($cover->path) : $company->getlogo();
    $whatsappLink = $company->whatsappLink();
    $sub = $company->subcategoriaObject;
    $cat = $company->categoriaObject;
    $label = $sub?->title ?: $cat?->title;
    $location = array_filter([$company->neighborhood, $company->city]);
    $description = \Illuminate\Support\Str::limit(trim(strip_tags((string) $company->content)), 120);
    $url = route('web.guiaEmpresa', ['slug' => $company->slug]);
@endphp

<article class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
    <a href="{{ $url }}" class="relative block aspect-[16/10] overflow-hidden bg-slate-100">
        <img
            src="{{ $imageUrl }}"
            alt="{{ $company->alias_name }}"
            loading="lazy"
            class="h-full w-full transition duration-300 group-hover:scale-105 {{ $hasCover ? 'object-cover' : 'object-contain p-4' }}"
        >

        <div class="absolute left-3 top-3 flex flex-wrap gap-1.5">
            @if ($isPaidPlan)
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-400 px-2.5 py-1 text-[11px] font-extrabold uppercase tracking-wide text-slate-900 shadow">
                    <i class="fa-solid fa-star text-[10px]" aria-hidden="true"></i>
                    {{ $plan->name }}
                </span>
            @elseif ($company->isFeatured())
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-400 px-2.5 py-1 text-[11px] font-extrabold uppercase tracking-wide text-slate-900 shadow">
                    <i class="fa-solid fa-star text-[10px]" aria-hidden="true"></i>
                    Destaque
                </span>
            @endif

            @if ($company->isVerified())
                <span class="inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-bold text-sky-700 shadow">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    Verificado
                </span>
            @endif
        </div>
    </a>

    <div class="flex flex-1 flex-col p-4">
        @if ($label)
            <p class="text-[11px] font-bold uppercase tracking-wide text-red-600">{{ $label }}</p>
        @endif

        <h2 class="mt-1 text-base font-bold leading-snug text-slate-900">
            <a href="{{ $url }}" class="hover:text-red-700">{{ $company->alias_name }}</a>
        </h2>

        @if (! empty($location))
            <p class="mt-1 flex items-center gap-1.5 text-xs text-slate-500">
                <i class="fa-solid fa-location-dot text-slate-400" aria-hidden="true"></i>
                {{ implode(' • ', $location) }}
            </p>
        @endif

        @if ($description !== '')
            <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-slate-600">{{ $description }}</p>
        @endif

        <div class="mt-4 flex items-center gap-2 pt-1">
            @if ($whatsappLink)
                <a href="{{ route('web.guiaContato', ['slug' => $company->slug, 'type' => 'whatsapp', 'src' => $source]) }}"
                   target="_blank" rel="noopener"
                   class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-emerald-700">
                    <i class="fa-brands fa-whatsapp text-sm" aria-hidden="true"></i>
                    WhatsApp
                </a>
            @endif

            <a href="{{ $url }}"
               class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700 transition hover:border-red-200 hover:bg-red-50 hover:text-red-700">
                Ver perfil
                <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</article>
