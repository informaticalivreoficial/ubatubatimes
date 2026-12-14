<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="theme-color" content="#ec0000">
    <meta name="msvalidate.01" content="AB238289F13C246C5E386B6770D9F10E" />

    <meta name="copyright" content="{{ $config->init_date }} - {{ $config->app_name }}">
    <meta name="language" content="pt-br" />
    <meta name="author" content="{{ env('DESENVOLVEDOR') }}"/>
    <meta name="designer" content="Renato Montanari">
    <meta name="publisher" content="Renato Montanari">
    <meta name="url" content="{{ $config->domain }}" />
    <meta name="keywords" content="{{ $config->metatags }}">
    <meta name="distribution" content="web">
    <meta name="rating" content="general">
    <meta name="date" content="{{ \Carbon\Carbon::now()->format('M Y') }}">

    {!! $head ?? '' !!}

	<!-- STYLE  -->
	<link rel="stylesheet" type="text/css" href="{{ asset('frontend/assets/css/bootstrap.min.css') }}">
	<link rel="stylesheet" type="text/css" href="{{ asset('frontend/assets/css/style.css') }}">
	<link rel="stylesheet" type="text/css" href="{{ asset('frontend/assets/css/responsive.css') }}">
	<link rel="stylesheet" type="text/css" href="{{ asset('frontend/assets/css/owl.theme.default.min.css') }}">
	<link rel="stylesheet" type="text/css" href="{{ asset('frontend/assets/css/renato.css') }}">

	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

	<!-- Google Fonts -->
	<link href="https://fonts.googleapis.com/css?family=Nunito:300,400,500,600,700,800&display=swap" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css?family=Open+Sans:400,500,600,700,800&display=swap" rel="stylesheet">

	<!-- Favicon and touch icons  -->
	<link href="{{ $config->getfaveicon() }}" rel="apple-touch-icon-precomposed" sizes="144x144">
	<link href="{{ $config->getfaveicon() }}" rel="apple-touch-icon-precomposed" sizes="114x114">
	<link href="{{ $config->getfaveicon() }}" rel="apple-touch-icon-precomposed" sizes="72x72">
	<link href="{{ $config->getfaveicon() }}" rel="apple-touch-icon-precomposed">
	<link href="{{ $config->getfaveicon() }}" rel="shortcut icon">

	<!--[if lt IE 9]>
		<script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
		<script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
	<![endif]-->

	<style>
		body { font-family: "Nunito", "HelveticaNeue", "Helvetica Neue", Helvetica, Arial, sans-serif; }
		html { scroll-behavior: smooth; }
		[id] { scroll-margin-top: 90px; }
	</style>

	@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 text-slate-700 antialiased">
	@php
		$site = $site ?? ['available' => false];
		$monthly = $monthly ?? ['labels' => [], 'users' => [], 'pageViews' => []];
		$geography = $geography ?? [];
		$devices = $devices ?? [];
		$topArticles = $topArticles ?? [];
		$social = $social ?? [];
		$networks = $networks ?? [];
		$offers = $offers ?? [];
		$contentCount = $contentCount ?? 0;

		$fmt = fn ($value) => number_format((int) $value, 0, ',', '.');

		$compact = function ($value) use ($fmt) {
			$value = (int) $value;

			if ($value >= 1000000) {
				return rtrim(rtrim(number_format($value / 1000000, 1, ',', '.'), '0'), ',') . ' mi';
			}

			if ($value >= 1000) {
				return rtrim(rtrim(number_format($value / 1000, 1, ',', '.'), '0'), ',') . ' mil';
			}

			return $fmt($value);
		};

		$duration = function (int $seconds): string {
			if ($seconds <= 0) {
				return '—';
			}

			$minutes = intdiv($seconds, 60);
			$rest = $seconds % 60;

			return $minutes > 0 ? "{$minutes}m " . str_pad((string) $rest, 2, '0', STR_PAD_LEFT) . 's' : "{$rest}s";
		};

		$growthBadge = function ($value): array {
			if ($value === null) {
				return ['label' => null, 'classes' => '', 'icon' => ''];
			}

			return $value >= 0
				? ['label' => '+' . number_format((float) $value, 1, ',', '.') . '%', 'classes' => 'bg-emerald-50 text-emerald-700', 'icon' => 'fa-arrow-trend-up']
				: ['label' => number_format((float) $value, 1, ',', '.') . '%', 'classes' => 'bg-rose-50 text-rose-700', 'icon' => 'fa-arrow-trend-down'];
		};

		$whatsappDigits = preg_replace('/\D+/', '', (string) ($config->whatsapp ?: $config->cell_phone ?: $config->phone));

		if (strlen($whatsappDigits) >= 10 && strlen($whatsappDigits) <= 11) {
			$whatsappDigits = '55' . $whatsappDigits;
		}

		$whatsappUrl = fn (string $message = 'Olá! Quero anunciar no portal e receber o mídia kit com os valores.') => $whatsappDigits !== ''
			? 'https://wa.me/' . $whatsappDigits . '?text=' . rawurlencode($message)
			: '#contato';

		$totalFollowers = collect($networks)->sum(fn ($network) => (int) ($network['followers'] ?? 0));
		$networksWithFollowers = collect($networks)->filter(fn ($network) => $network['followers'] !== null)->count();

		$hasSite = (bool) ($site['available'] ?? false);
		$hasMonthly = collect($monthly['users'] ?? [])->sum() > 0 || collect($monthly['pageViews'] ?? [])->sum() > 0;
		$hasGeography = count($geography) > 0;
		$hasDevices = count($devices) > 0;
		$hasArticles = count($topArticles) > 0;

		$hasSocialPanel = ($social['reach_30d'] ?? null) !== null
			|| ($social['views_30d'] ?? null) !== null
			|| ($social['reels_views_30d'] ?? null) !== null
			|| ($social['stories_views_30d'] ?? null) !== null
			|| ($social['accounts_engaged_30d'] ?? null) !== null;

		$mobileShare = collect($devices)->firstWhere('label', 'Celular')['share'] ?? null;
		$maxCityShare = collect($geography)->max('share') ?: 1;
		$newReadersShare = $hasSite && (int) ($site['users'] ?? 0) > 0
			? (int) round(((int) $site['newUsers'] / (int) $site['users']) * 100)
			: null;
		$usersGrowth = $growthBadge($site['growth']['users'] ?? null);
		$viewsGrowth = $growthBadge($site['growth']['pageViews'] ?? null);
		$socialUpdatedAt = $social['updated_at'] ?? null;
	@endphp

	<div class="body-inner pb-20 md:pb-0">

		{{-- TOPO --}}
		<header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur">
			<div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
				<a href="{{ route('web.home') }}" class="flex items-center gap-3">
					<img src="{{ $config->getlogo() }}" alt="{{ $config->app_name }}" class="h-9 w-auto object-contain">
				</a>

				<div class="flex items-center gap-3">
					<span class="hidden text-sm font-medium text-slate-500 sm:inline">Mídia kit {{ now()->year }}</span>
					<a href="#contato" class="rounded-full bg-red-600 px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-red-700">
						Quero anunciar
					</a>
				</div>
			</div>
		</header>

		{{-- HERO --}}
		<section class="relative overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-red-950 text-white">
			<div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-red-600/20 blur-3xl"></div>
			<div class="pointer-events-none absolute -bottom-32 -left-20 h-80 w-80 rounded-full bg-blue-500/10 blur-3xl"></div>

			<div class="relative mx-auto grid max-w-6xl items-center gap-12 px-4 py-14 md:grid-cols-[1.1fr_0.9fr] md:py-20">
				<div>
					<span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-red-200">
						<i class="fa-solid fa-chart-line" aria-hidden="true"></i>
						Mídia kit {{ now()->year }} · dados reais
					</span>

					<h1 class="mt-5 text-3xl font-extrabold leading-tight text-white sm:text-4xl lg:text-5xl">
						Sua marca no centro das notícias de
						<span class="text-red-400">Ubatuba e Litoral Norte</span>
					</h1>

					<p class="mt-5 max-w-xl text-base leading-relaxed text-slate-300 sm:text-lg">
						Conecte sua empresa a uma audiência local qualificada, que acompanha o portal todos os dias
						em busca de notícias, serviços e informações da região.
					</p>

					<div class="mt-8 flex flex-col gap-3 sm:flex-row">
						<a href="{{ $whatsappUrl() }}" target="_blank" rel="noopener"
						   class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-red-900/30 transition hover:bg-red-700">
							<i class="fa-brands fa-whatsapp text-lg" aria-hidden="true"></i>
							Falar com o comercial
						</a>
						<a href="#audiencia"
						   class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/5 px-6 py-3 text-sm font-bold text-white transition hover:bg-white/10">
							<i class="fa-solid fa-chart-simple" aria-hidden="true"></i>
							Ver a audiência
						</a>
					</div>

					<dl class="mt-8 grid max-w-lg grid-cols-3 gap-4 border-t border-white/10 pt-6 text-sm">
						<div>
							<dt class="text-slate-400">Visitantes/mês</dt>
							<dd class="mt-1 text-xl font-bold text-white">{{ $hasSite ? $compact($site['users']) : '—' }}</dd>
						</div>
						<div>
							<dt class="text-slate-400">Páginas vistas</dt>
							<dd class="mt-1 text-xl font-bold text-white">{{ $hasSite ? $compact($site['pageViews']) : '—' }}</dd>
						</div>
						<div>
							<dt class="text-slate-400">{{ $networksWithFollowers > 0 ? 'Seguidores' : 'Conteúdos' }}</dt>
							<dd class="mt-1 text-xl font-bold text-white">
								@if ($networksWithFollowers > 0)
									{{ $compact($totalFollowers) }}
								@elseif ($contentCount > 0)
									{{ $compact($contentCount) }}
								@else
									—
								@endif
							</dd>
						</div>
					</dl>
				</div>

				{{-- Mockup de posições --}}
				<div class="mx-auto w-full max-w-sm rounded-3xl border border-white/10 bg-white/5 p-4 backdrop-blur">
					<div class="rounded-2xl bg-white p-3 shadow-2xl">
						<div class="mb-3 flex items-center gap-1.5">
							<span class="h-2.5 w-2.5 rounded-full bg-rose-400"></span>
							<span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
							<span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
							<div class="ml-2 h-5 flex-1 rounded-full bg-slate-100"></div>
						</div>

						<div class="rounded-lg border-2 border-dashed border-red-300 bg-red-50 px-3 py-5 text-center">
							<span class="text-[11px] font-extrabold uppercase tracking-wider text-red-600">Seu banner 728 × 90</span>
						</div>

						<div class="mt-3 grid grid-cols-[1fr_78px] gap-3">
							<div class="space-y-2">
								<div class="rounded-md bg-slate-100 p-2">
									<div class="h-2 w-3/4 rounded bg-slate-300"></div>
									<div class="mt-1.5 h-2 w-full rounded bg-slate-200"></div>
									<div class="mt-1 h-2 w-5/6 rounded bg-slate-200"></div>
								</div>
								<div class="rounded-md bg-slate-100 p-2">
									<div class="h-2 w-2/3 rounded bg-slate-300"></div>
									<div class="mt-1.5 h-2 w-full rounded bg-slate-200"></div>
								</div>
							</div>

							<div class="flex items-center justify-center rounded-lg border-2 border-dashed border-slate-300 bg-slate-50 p-2 text-center">
								<span class="text-[10px] font-bold uppercase leading-tight text-slate-500">Banner<br>300 × 250</span>
							</div>
						</div>
					</div>

					<p class="mt-3 text-center text-[11px] font-semibold uppercase tracking-[0.2em] text-white/50">
						Exemplos de posições
					</p>
				</div>
			</div>
		</section>

		{{-- NÚMEROS PRINCIPAIS --}}
		<section class="relative z-10 mx-auto -mt-8 max-w-6xl px-4">
			<div class="grid gap-4 sm:grid-cols-2 {{ $networksWithFollowers > 0 ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }}">
				{{-- Visitantes únicos --}}
				<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-200/60">
					<div class="flex items-start justify-between">
						<span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
							<i class="fa-solid fa-users" aria-hidden="true"></i>
						</span>
						@if ($usersGrowth['label'])
							<span class="inline-flex items-center gap-1 rounded-full px-2 py-1 text-xs font-bold {{ $usersGrowth['classes'] }}">
								<i class="fa-solid {{ $usersGrowth['icon'] }}" aria-hidden="true"></i>
								{{ $usersGrowth['label'] }}
							</span>
						@endif
					</div>
					<p class="mt-4 text-3xl font-extrabold text-slate-900">{{ $hasSite ? $fmt($site['users']) : '—' }}</p>
					<p class="mt-1 text-sm font-semibold text-slate-600">Visitantes únicos</p>
					<p class="text-xs text-slate-400">últimos 30 dias</p>
				</div>

				{{-- Páginas vistas --}}
				<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-200/60">
					<div class="flex items-start justify-between">
						<span class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50 text-red-600">
							<i class="fa-solid fa-eye" aria-hidden="true"></i>
						</span>
						@if ($viewsGrowth['label'])
							<span class="inline-flex items-center gap-1 rounded-full px-2 py-1 text-xs font-bold {{ $viewsGrowth['classes'] }}">
								<i class="fa-solid {{ $viewsGrowth['icon'] }}" aria-hidden="true"></i>
								{{ $viewsGrowth['label'] }}
							</span>
						@endif
					</div>
					<p class="mt-4 text-3xl font-extrabold text-slate-900">{{ $hasSite ? $fmt($site['pageViews']) : '—' }}</p>
					<p class="mt-1 text-sm font-semibold text-slate-600">Visualizações de páginas</p>
					<p class="text-xs text-slate-400">últimos 30 dias</p>
				</div>

				{{-- Seguidores --}}
				@if ($networksWithFollowers > 0)
					<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-200/60">
						<div class="flex items-start justify-between">
							<span class="flex h-10 w-10 items-center justify-center rounded-xl bg-fuchsia-50 text-fuchsia-600">
								<i class="fa-solid fa-heart" aria-hidden="true"></i>
							</span>
							<span class="rounded-full bg-slate-50 px-2 py-1 text-xs font-bold text-slate-500">
								{{ $networksWithFollowers }} {{ $networksWithFollowers === 1 ? 'rede' : 'redes' }}
							</span>
						</div>
						<p class="mt-4 text-3xl font-extrabold text-slate-900">{{ $compact($totalFollowers) }}</p>
						<p class="mt-1 text-sm font-semibold text-slate-600">Seguidores nas redes</p>
						<p class="text-xs text-slate-400">Instagram, Facebook e mais</p>
					</div>
				@endif

				{{-- Alcance ou conteúdo --}}
				<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-200/60">
					<div class="flex items-start justify-between">
						<span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
							<i class="fa-solid {{ ($social['reach_30d'] ?? null) !== null ? 'fa-bullhorn' : 'fa-newspaper' }}" aria-hidden="true"></i>
						</span>
					</div>

					@if (($social['reach_30d'] ?? null) !== null)
						<p class="mt-4 text-3xl font-extrabold text-slate-900">{{ $compact($social['reach_30d']) }}</p>
						<p class="mt-1 text-sm font-semibold text-slate-600">Alcance nas redes</p>
						<p class="text-xs text-slate-400">últimos 30 dias</p>
					@else
						<p class="mt-4 text-3xl font-extrabold text-slate-900">{{ $contentCount > 0 ? $fmt($contentCount) : '—' }}</p>
						<p class="mt-1 text-sm font-semibold text-slate-600">Conteúdos publicados</p>
						<p class="text-xs text-slate-400">notícias e artigos no portal</p>
					@endif
				</div>
			</div>
		</section>

		{{-- AUDIÊNCIA DO PORTAL --}}
		<section id="audiencia" class="mx-auto mt-16 max-w-6xl px-4">
			<div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
				<div>
					<p class="text-xs font-bold uppercase tracking-[0.2em] text-red-600">Audiência</p>
					<h2 class="mt-2 text-2xl font-extrabold text-slate-900 sm:text-3xl">Crescimento do portal</h2>
					<p class="mt-2 max-w-2xl text-sm text-slate-500 sm:text-base">
						Dados oficiais do Google Analytics 4. Números atualizados automaticamente todos os dias.
					</p>
				</div>

				@if ($hasSite)
					<span class="inline-flex w-fit items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-500">
						<span class="h-2 w-2 rounded-full bg-emerald-500"></span>
						Últimos 30 dias
					</span>
				@endif
			</div>

			<div class="mt-6 grid min-w-0 grid-cols-1 gap-6 lg:grid-cols-[1.6fr_1fr]">
				<div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
					<div class="mb-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
						<h3 class="text-sm font-bold text-slate-700">Últimos 12 meses</h3>
						<div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-semibold text-slate-500">
							<span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-red-500"></span> Páginas vistas</span>
							<span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-slate-800"></span> Visitantes</span>
						</div>
					</div>

					@if ($hasMonthly)
						<div class="relative h-64 w-full min-w-0 sm:h-72">
							<canvas id="trafficChart" class="block" aria-label="Gráfico de audiência dos últimos 12 meses" role="img"></canvas>
						</div>
					@else
						<div class="flex h-64 flex-col items-center justify-center rounded-xl bg-slate-50 text-center sm:h-72">
							<i class="fa-solid fa-chart-line text-3xl text-slate-300" aria-hidden="true"></i>
							<p class="mt-3 text-sm font-semibold text-slate-500">Dados de audiência sendo consolidados</p>
						</div>
					@endif
				</div>

				<div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
					<h3 class="text-sm font-bold text-slate-700">Qualidade da audiência</h3>

					<ul class="mt-4 space-y-4">
						<li class="flex items-start gap-3">
							<span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
								<i class="fa-solid fa-clock" aria-hidden="true"></i>
							</span>
							<div>
								<p class="text-lg font-extrabold leading-tight text-slate-900">{{ $hasSite ? $duration((int) $site['avgDuration']) : '—' }}</p>
								<p class="text-xs text-slate-500">Tempo médio de leitura por visita</p>
							</div>
						</li>

						<li class="flex items-start gap-3">
							<span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
								<i class="fa-solid fa-hand-pointer" aria-hidden="true"></i>
							</span>
							<div>
								<p class="text-lg font-extrabold leading-tight text-slate-900">{{ $hasSite ? number_format((float) $site['engagementRate'], 1, ',', '.') . '%' : '—' }}</p>
								<p class="text-xs text-slate-500">Taxa de engajamento</p>
							</div>
						</li>

						<li class="flex items-start gap-3">
							<span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
								<i class="fa-solid fa-mobile-screen" aria-hidden="true"></i>
							</span>
							<div>
								<p class="text-lg font-extrabold leading-tight text-slate-900">{{ $mobileShare !== null ? number_format((float) $mobileShare, 0, ',', '.') . '%' : '—' }}</p>
								<p class="text-xs text-slate-500">Acesso pelo celular</p>
							</div>
						</li>

						<li class="flex items-start gap-3">
							<span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
								<i class="fa-solid fa-file-lines" aria-hidden="true"></i>
							</span>
							<div>
								<p class="text-lg font-extrabold leading-tight text-slate-900">{{ $hasSite ? number_format((float) $site['pagesPerSession'], 2, ',', '.') : '—' }}</p>
								<p class="text-xs text-slate-500">Páginas por visita</p>
							</div>
						</li>

						<li class="flex items-start gap-3">
							<span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
								<i class="fa-solid fa-user-plus" aria-hidden="true"></i>
							</span>
							<div>
								<p class="text-lg font-extrabold leading-tight text-slate-900">{{ $newReadersShare !== null ? $newReadersShare . '%' : '—' }}</p>
								<p class="text-xs text-slate-500">Novos visitantes no mês</p>
							</div>
						</li>
					</ul>
				</div>
			</div>
		</section>

		{{-- GEOGRAFIA + DISPOSITIVOS --}}
		@if ($hasGeography || $hasDevices)
			<section class="mx-auto mt-14 max-w-6xl px-4">
				<div class="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
					@if ($hasGeography)
						<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
							<div class="flex items-center justify-between">
								<div>
									<h3 class="text-sm font-bold text-slate-700">Perfil geográfico da audiência</h3>
									<p class="mt-1 text-xs text-slate-500">Cidades com mais acessos nos últimos 30 dias</p>
								</div>
								<i class="fa-solid fa-location-dot text-lg text-red-500" aria-hidden="true"></i>
							</div>

							<ul class="mt-5 space-y-3">
								@foreach ($geography as $city)
									<li>
										<div class="flex items-center justify-between text-sm">
											<span class="font-semibold text-slate-700">{{ $city['city'] }}</span>
											<span class="text-xs font-bold text-slate-500">{{ number_format((float) $city['share'], 1, ',', '.') }}%</span>
										</div>
										<div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
											<div class="h-full rounded-full bg-gradient-to-r from-red-500 to-rose-400"
											     style="width: {{ max(2, min(100, ($city['share'] / $maxCityShare) * 100)) }}%"></div>
										</div>
									</li>
								@endforeach
							</ul>

							<p class="mt-4 text-[11px] leading-relaxed text-slate-400">
								Percentual sobre o total de sessões com cidade identificada.
							</p>
						</div>
					@endif

					@if ($hasDevices)
						<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
							<div class="flex items-center justify-between">
								<div>
									<h3 class="text-sm font-bold text-slate-700">Como a audiência acessa</h3>
									<p class="mt-1 text-xs text-slate-500">Dispositivos nos últimos 30 dias</p>
								</div>
								<i class="fa-solid fa-mobile-screen-button text-lg text-blue-500" aria-hidden="true"></i>
							</div>

							<div class="mt-4 space-y-4">
								@foreach ($devices as $device)
									@php
										$deviceColors = [
											'Celular' => 'bg-blue-500',
											'Computador' => 'bg-slate-700',
											'Tablet' => 'bg-amber-500',
										];
										$barColor = $deviceColors[$device['label']] ?? 'bg-emerald-500';
									@endphp
									<div>
										<div class="flex items-center justify-between text-sm">
											<span class="font-semibold text-slate-700">{{ $device['label'] }}</span>
											<span class="text-xs font-bold text-slate-500">{{ number_format((float) $device['share'], 1, ',', '.') }}%</span>
										</div>
										<div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
											<div class="h-full rounded-full {{ $barColor }}" style="width: {{ max(2, min(100, $device['share'])) }}%"></div>
										</div>
									</div>
								@endforeach
							</div>

							<p class="mt-5 rounded-xl bg-blue-50 px-3 py-2 text-xs font-semibold leading-relaxed text-blue-700">
								<i class="fa-solid fa-lightbulb mr-1" aria-hidden="true"></i>
								@if ($mobileShare !== null && $mobileShare >= 50)
									A maioria da audiência está no celular: anúncios pensados para telas pequenas performam melhor.
								@else
									O portal é responsivo e entrega a experiência certa para cada tela, do celular ao computador.
								@endif
							</p>
						</div>
					@endif
				</div>
			</section>
		@endif

		{{-- REDES SOCIAIS --}}
		@if (count($networks) > 0)
			<section class="mx-auto mt-14 max-w-6xl px-4">
				<div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
					<div>
						<p class="text-xs font-bold uppercase tracking-[0.2em] text-red-600">Redes sociais</p>
						<h2 class="mt-2 text-2xl font-extrabold text-slate-900 sm:text-3xl">Audiência que vai além do portal</h2>
						<p class="mt-2 max-w-2xl text-sm text-slate-500 sm:text-base">
							Sua marca pode aparecer também nos nossos perfis, com conteúdo pensado para cada canal.
						</p>
					</div>
					@if ($socialUpdatedAt)
						<span class="text-xs text-slate-400">
							Atualizado em {{ \Carbon\Carbon::parse($socialUpdatedAt)->translatedFormat('d/m/Y') }}
						</span>
					@endif
				</div>

				<div class="mt-6 grid gap-4 sm:grid-cols-2 {{ count($networks) >= 5 ? 'lg:grid-cols-5' : 'lg:grid-cols-4' }}">
					@foreach ($networks as $network)
						<a href="{{ $network['url'] ?? '#' }}" @if ($network['url']) target="_blank" rel="noopener" @endif
						   class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-md">
							<span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br {{ $network['color'] }} text-lg text-white shadow-sm">
								<i class="{{ $network['icon'] }}" aria-hidden="true"></i>
							</span>

							<p class="mt-4 text-sm font-bold text-slate-700">{{ $network['label'] }}</p>
							@if ($network['followers'] !== null)
								<p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $compact($network['followers']) }}</p>
								<p class="text-xs text-slate-400">seguidores</p>
							@else
								<p class="mt-1 text-base font-bold text-slate-500">{{ $network['url'] ? 'Ver perfil' : 'Em breve' }}</p>
								<p class="text-xs text-slate-400">{{ $network['url'] ? 'Acompanhe nosso conteúdo' : 'Novo canal' }}</p>
							@endif
						</a>
					@endforeach
				</div>

				@if ($hasSocialPanel)
					<div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
						<div class="flex flex-wrap items-center justify-between gap-2">
							<h3 class="text-sm font-bold text-slate-700">Alcance e engajamento nas redes — últimos 30 dias</h3>
							<span class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-500">Fonte: Meta Insights</span>
						</div>

						<div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
							@if (($social['reach_30d'] ?? null) !== null)
								<div class="rounded-xl bg-slate-50 p-4">
									<p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Alcance</p>
									<p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $compact($social['reach_30d']) }}</p>
									<p class="text-xs text-slate-400">pessoas alcançadas</p>
								</div>
							@endif

							@if (($social['impressions_30d'] ?? null) !== null)
								<div class="rounded-xl bg-slate-50 p-4">
									<p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Impressões</p>
									<p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $compact($social['impressions_30d']) }}</p>
									<p class="text-xs text-slate-400">visualizações no período</p>
								</div>
							@endif

							@if (($social['reels_views_30d'] ?? null) !== null)
								<div class="rounded-xl bg-slate-50 p-4">
									<p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Views em Reels</p>
									<p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $compact($social['reels_views_30d']) }}</p>
									<p class="text-xs text-slate-400">últimos 30 dias</p>
								</div>
							@endif

							@if (($social['stories_views_30d'] ?? null) !== null)
								<div class="rounded-xl bg-slate-50 p-4">
									<p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Views em Stories</p>
									<p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $compact($social['stories_views_30d']) }}</p>
									<p class="text-xs text-slate-400">últimos 30 dias</p>
								</div>
							@endif

							@if (($social['accounts_engaged_30d'] ?? null) !== null)
								<div class="rounded-xl bg-slate-50 p-4">
									<p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Contas engajadas</p>
									<p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $compact($social['accounts_engaged_30d']) }}</p>
									<p class="text-xs text-slate-400">interagiram com o conteúdo</p>
								</div>
							@endif
						</div>
					</div>
				@endif
			</section>
		@endif

		{{-- CONTEÚDO COM BOM DESEMPENHO --}}
		@if ($hasArticles)
			<section class="mx-auto mt-14 max-w-6xl px-4">
				<div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
					<div>
						<p class="text-xs font-bold uppercase tracking-[0.2em] text-red-600">Conteúdo</p>
						<h2 class="mt-2 text-2xl font-extrabold text-slate-900 sm:text-3xl">Matérias que performam</h2>
						<p class="mt-2 max-w-2xl text-sm text-slate-500 sm:text-base">
							Exemplos reais de conteúdos que atraem leitores e geram visualizações no portal.
						</p>
					</div>
					<a href="{{ route('web.noticias') }}" class="inline-flex w-fit items-center gap-1.5 text-sm font-bold text-red-600 hover:text-red-700">
						Ver todas as notícias
						<i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
					</a>
				</div>

				<div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
					@foreach ($topArticles as $article)
						<a href="{{ $article['url'] }}"
						   class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
							<div class="relative h-44 overflow-hidden bg-slate-100">
								<img src="{{ $article['cover'] }}" alt="{{ $article['title'] }}"
								     class="h-full w-full object-cover transition duration-300 group-hover:scale-105" loading="lazy">
								<span class="absolute left-3 top-3 rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-slate-700 shadow-sm">
									{{ $article['type'] }}
								</span>
							</div>

							<div class="p-4">
								<h3 class="line-clamp-2 text-base font-bold leading-snug text-slate-800 group-hover:text-red-600">
									{{ $article['title'] }}
								</h3>
								<p class="mt-3 flex items-center gap-1.5 text-xs font-semibold text-slate-400">
									<i class="fa-solid fa-eye" aria-hidden="true"></i>
									{{ $compact($article['views']) }} visualizações
								</p>
							</div>
						</a>
					@endforeach
				</div>
			</section>
		@endif

		{{-- FORMATOS E PREÇOS --}}
		@if (count($offers) > 0)
			<section id="formatos" class="mx-auto mt-16 max-w-6xl px-4">
				<div class="text-center">
					<p class="text-xs font-bold uppercase tracking-[0.2em] text-red-600">Invista no que funciona</p>
					<h2 class="mt-2 text-2xl font-extrabold text-slate-900 sm:text-3xl">Formatos e valores</h2>
					<p class="mx-auto mt-2 max-w-2xl text-sm text-slate-500 sm:text-base">
						Escolha o formato ideal para o seu objetivo. A disponibilidade é confirmada pelo nosso comercial.
					</p>
				</div>

				<div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
					@foreach ($offers as $offer)
						<div class="relative flex flex-col rounded-2xl border bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md {{ $offer['highlight'] ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }}">
							@if ($offer['badge'])
								<span class="absolute -top-3 left-5 rounded-full bg-red-600 px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-white shadow">
									{{ $offer['badge'] }}
								</span>
							@endif

							<span class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50 text-red-600">
								<i class="{{ $offer['icon'] }}" aria-hidden="true"></i>
							</span>

							<h3 class="mt-4 text-base font-extrabold leading-snug text-slate-900">{{ $offer['name'] }}</h3>

							@if ($offer['size'])
								<p class="mt-1 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $offer['size'] }}</p>
							@endif

							<p class="mt-3 text-sm leading-relaxed text-slate-500">{{ $offer['description'] }}</p>

							<div class="mt-4 flex-1"></div>

							<p class="text-2xl font-extrabold text-slate-900">
								@if ($offer['price'] !== null)
									R$ {{ number_format((float) $offer['price'], 0, ',', '.') }}
									<span class="text-xs font-semibold text-slate-400">/mês</span>
								@else
									<span class="text-lg">Sob consulta</span>
								@endif
							</p>

							<a href="{{ $whatsappUrl('Olá! Tenho interesse no formato "' . $offer['name'] . '" anunciado no portal. Pode me enviar mais detalhes?') }}"
							   target="_blank" rel="noopener"
							   class="mt-4 inline-flex items-center justify-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-bold text-red-700 transition hover:bg-red-100">
								<i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
								Quero este formato
							</a>
						</div>
					@endforeach
				</div>

				<p class="mx-auto mt-6 max-w-3xl text-center text-xs leading-relaxed text-slate-400">
					Valores de referência mensais. Condições, prazos e disponibilidade de cada posição são confirmados pelo comercial.
					Matéria patrocinada e conteúdo em redes sociais têm valores personalizados conforme o escopo.
				</p>
			</section>
		@endif

		{{-- POR QUE ANUNCIAR --}}
		<section class="mx-auto mt-16 max-w-6xl px-4">
			<div class="rounded-3xl bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 px-6 py-10 text-white sm:px-10">
				<div class="grid gap-8 lg:grid-cols-[1fr_1.4fr] lg:items-center">
					<div>
						<p class="text-xs font-bold uppercase tracking-[0.2em] text-white">Por que anunciar aqui</p>
						<h2 class="mt-3 text-2xl font-extrabold leading-tight text-white sm:text-3xl">Credibilidade local e alcance multicanal</h2>
						<p class="mt-3 text-sm leading-relaxed text-slate-300">
							O portal reúne notícias, serviços e informações da cidade. Sua marca aparece para quem está decidindo,
							consumindo e vivendo Ubatuba todos os dias.
						</p>
						<a href="#contato" class="mt-6 inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-slate-900 transition hover:bg-slate-100">
							Receber uma proposta
							<i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
						</a>
					</div>

					<div class="grid gap-4 sm:grid-cols-2">
						@foreach ([
							['icon' => 'fa-solid fa-bullseye', 'title' => 'Audiência local', 'text' => 'Seu anúncio fala com quem vive e consome em Ubatuba e no Litoral Norte.'],
							['icon' => 'fa-solid fa-shield-halved', 'title' => 'Credibilidade', 'text' => 'Associar a marca a um veículo de notícias reconhecido aumenta a confiança.'],
							['icon' => 'fa-solid fa-share-nodes', 'title' => 'Multicanal', 'text' => 'Portal, Instagram, Facebook e demais redes trabalhando juntos pela sua marca.'],
							['icon' => 'fa-solid fa-chart-line', 'title' => 'Dados reais', 'text' => 'Métricas oficiais de audiência para você acompanhar o retorno da campanha.'],
						] as $benefit)
							<div class="rounded-2xl border border-white/10 bg-white/5 p-4">
								<i class="{{ $benefit['icon'] }} text-lg text-red-400" aria-hidden="true"></i>
								<h3 class="mt-3 text-sm font-bold text-white">{{ $benefit['title'] }}</h3>
								<p class="mt-1 text-xs leading-relaxed text-slate-300">{{ $benefit['text'] }}</p>
							</div>
						@endforeach
					</div>
				</div>
			</div>
		</section>

		{{-- CONTATO --}}
		<section id="contato" class="mx-auto mt-16 max-w-6xl px-4">
			<div class="grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
				<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
					<p class="text-xs font-bold uppercase tracking-[0.2em] text-red-600">Fale com a gente</p>
					<h2 class="mt-2 text-2xl font-extrabold text-slate-900">Peça uma proposta personalizada</h2>
					<p class="mt-2 text-sm text-slate-500">
						Conte o objetivo da sua campanha e nossa equipe monta uma proposta com os melhores formatos e posições.
					</p>

					<div class="mt-6">
						<livewire:web.contact-form />
					</div>
				</div>

				<aside class="flex flex-col gap-4">
					<div class="rounded-2xl bg-gradient-to-br from-red-600 to-rose-600 p-6 text-white shadow-lg shadow-red-200">
						<i class="fa-brands fa-whatsapp text-3xl" aria-hidden="true"></i>
						<h3 class="mt-3 text-lg font-extrabold">Prefere falar agora?</h3>
						<p class="mt-1 text-sm text-red-50">
							Atendimento rápido pelo WhatsApp para tirar dúvidas e consultar disponibilidade.
						</p>
						<a href="{{ $whatsappUrl() }}" target="_blank" rel="noopener"
						   class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-bold text-red-700 transition hover:bg-red-50">
							<i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
							Chamar no WhatsApp
						</a>
					</div>

					<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
						<h3 class="text-sm font-bold text-slate-700">Outros canais</h3>

						<ul class="mt-4 space-y-3 text-sm">
							@if ($config->email)
								<li>
									<a href="mailto:{{ $config->email }}" class="flex items-center gap-3 text-slate-600 hover:text-red-600">
										<span class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100"><i class="fa-solid fa-envelope" aria-hidden="true"></i></span>
										<span class="break-all">{{ $config->email }}</span>
									</a>
								</li>
							@endif

							@if ($config->phone || $config->cell_phone)
								<li>
									<a href="tel:{{ preg_replace('/\D+/', '', $config->phone ?: $config->cell_phone) }}" class="flex items-center gap-3 text-slate-600 hover:text-red-600">
										<span class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100"><i class="fa-solid fa-phone" aria-hidden="true"></i></span>
										<span>{{ $config->phone ?: $config->cell_phone }}</span>
									</a>
								</li>
							@endif

							<li class="flex items-center gap-3 text-slate-600">
								<span class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100"><i class="fa-solid fa-clock" aria-hidden="true"></i></span>
								<span>Resposta em até 1 dia útil</span>
							</li>
						</ul>
					</div>
				</aside>
			</div>
		</section>

		{{-- FOOTER --}}
		<footer class="mt-16 bg-slate-950 py-8 text-slate-400">
			<div class="mx-auto flex max-w-6xl flex-col items-center gap-4 px-4 text-center">
				<img src="{{ $config->getlogo() }}" alt="{{ $config->app_name }}" class="h-8 w-auto object-contain opacity-90">
				<p class="text-sm">
					© {{ $config->init_date }} {{ $config->app_name }}. Todos os direitos reservados.
				</p>
				<p class="text-xs text-slate-500">
					Feito com <i class="fa-solid fa-heart text-red-500" aria-hidden="true"></i> por
					<a target="_blank" rel="noopener" href="{{ config('app.desenvolvedor_url') }}" class="text-slate-300 transition hover:text-white">
						{{ config('app.desenvolvedor') }}
					</a>
				</p>
			</div>
		</footer>

		{{-- CTA fixo no mobile --}}
		<div class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 p-3 backdrop-blur md:hidden">
			<div class="flex gap-2">
				<a href="{{ $whatsappUrl() }}" target="_blank" rel="noopener"
				   class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-red-600 px-4 py-3 text-sm font-bold text-white">
					<i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
					Falar com o comercial
				</a>
				<a href="#formatos" class="flex items-center justify-center rounded-xl border border-slate-300 px-4 py-3 text-sm font-bold text-slate-700">
					Valores
				</a>
			</div>
		</div>

		<button id="back-to-top"
				type="button"
				title="Voltar ao topo"
				aria-label="Voltar ao topo"
				class="fixed bottom-24 right-6 z-40 hidden h-11 w-11 items-center justify-center rounded-full bg-slate-900 text-white shadow-lg transition hover:bg-slate-800 md:bottom-6">
			<i class="fa-solid fa-angle-up" aria-hidden="true"></i>
		</button>
	</div>

	@if ($hasMonthly)
		<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.9/dist/chart.umd.min.js"></script>
		<script>
			document.addEventListener('DOMContentLoaded', function () {
				const canvas = document.getElementById('trafficChart');

				if (!canvas) {
					return;
				}

				const labels = @json($monthly['labels']);
				const users = @json($monthly['users']);
				const pageViews = @json($monthly['pageViews']);
				const smallScreen = () => window.matchMedia('(max-width: 640px)').matches;

				const chart = new Chart(canvas, {
					data: {
						labels: labels,
						datasets: [
							{
								type: 'bar',
								label: 'Páginas vistas',
								data: pageViews,
								backgroundColor: 'rgba(239, 68, 68, 0.75)',
								borderRadius: 6,
								maxBarThickness: 26,
								order: 2,
							},
							{
								type: 'line',
								label: 'Visitantes',
								data: users,
								borderColor: '#0f172a',
								backgroundColor: '#0f172a',
								borderWidth: 2,
								tension: 0.35,
								spanGaps: true,
								pointRadius: 3,
								pointBackgroundColor: '#0f172a',
								order: 1,
							},
						],
					},
					options: {
						responsive: true,
						maintainAspectRatio: false,
						resizeDelay: 100,
						interaction: {
							mode: 'index',
							intersect: false,
						},
						plugins: {
							legend: { display: false },
							tooltip: {
								callbacks: {
									label: function (context) {
										return context.dataset.label + ': ' + Number(context.parsed.y).toLocaleString('pt-BR');
									},
								},
							},
						},
						scales: {
							x: {
								grid: { display: false },
								ticks: {
									color: '#94a3b8',
									autoSkip: true,
									maxRotation: 0,
									minRotation: 0,
									maxTicksLimit: smallScreen() ? 6 : 12,
									font: { size: smallScreen() ? 10 : 11 },
								},
							},
							y: {
								beginAtZero: true,
								grid: { color: 'rgba(148, 163, 184, 0.18)' },
								ticks: {
									color: '#94a3b8',
									maxTicksLimit: smallScreen() ? 5 : 8,
									font: { size: smallScreen() ? 10 : 11 },
									callback: function (value) {
										return Number(value).toLocaleString('pt-BR');
									},
								},
							},
						},
					},
				});

				// Ajusta rótulos e quantidade de marcas ao girar o celular ou
				// redimensionar a janela.
				const breakpoint = window.matchMedia('(max-width: 640px)');
				const applyBreakpoint = function () {
					const small = breakpoint.matches;

					chart.options.scales.x.ticks.maxTicksLimit = small ? 6 : 12;
					chart.options.scales.x.ticks.font.size = small ? 10 : 11;
					chart.options.scales.y.ticks.maxTicksLimit = small ? 5 : 8;
					chart.options.scales.y.ticks.font.size = small ? 10 : 11;
					chart.update('none');
				};

				breakpoint.addEventListener('change', applyBreakpoint);
			});
		</script>
	@endif

	<script>
		(function () {
			var backToTop = document.getElementById('back-to-top');

			if (backToTop) {
				window.addEventListener('scroll', function () {
					if (window.scrollY > 500) {
						backToTop.classList.remove('hidden');
						backToTop.classList.add('flex');
					} else {
						backToTop.classList.add('hidden');
						backToTop.classList.remove('flex');
					}
				});

				backToTop.addEventListener('click', function () {
					window.scrollTo({ top: 0, behavior: 'smooth' });
				});
			}
		})();
	</script>

	@livewireScripts
</body>
</html>
