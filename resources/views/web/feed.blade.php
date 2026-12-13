<?php echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL; ?>
<rss version="2.0"
     xmlns:atom="http://www.w3.org/2005/Atom"
     xmlns:dc="http://purl.org/dc/elements/1.1/"
     xmlns:media="http://search.yahoo.com/mrss/">
    <channel>
@php
$siteName = $config?->app_name ?? config('app.name', 'Ubatuba Times');
$cdata = static fn ($value): string => '<![CDATA['
    . str_replace(']]>', ']]]]><![CDATA[>', (string) $value)
    . ']]>';
@endphp
        <title>{!! $cdata($siteName) !!}</title>
        <link>{{ route('web.home') }}</link>
        <description>{!! $cdata($config?->information ?? $siteName) !!}</description>
        <language>pt-BR</language>
        <lastBuildDate>{{ now()->toRssString() }}</lastBuildDate>
        <generator>Ubatuba Times CMS</generator>
        <atom:link href="{{ route('web.feed') }}" rel="self" type="application/rss+xml" />
@foreach($posts as $post)
@php
$link = route(
    $post->type === 'noticia' ? 'web.noticia' : 'web.blog.artigo',
    ['slug' => $post->slug]
);
$description = trim(preg_replace('/\s+/u', ' ', (string) $post->excerpt) ?? '');
if ($description === '') {
    $plain = html_entity_decode(strip_tags((string) $post->content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $plain = trim(preg_replace('/\s+/u', ' ', $plain) ?? '');
    $description = \Illuminate\Support\Str::words($plain, 40, ' ...');
}
$image = $post->cover();
$imageType = str_ends_with((string) $image, '.webp') ? 'image/webp' : 'image/jpeg';
@endphp
        <item>
            <title>{!! $cdata($post->title) !!}</title>
            <link>{{ $link }}</link>
            <guid isPermaLink="true">{{ $link }}</guid>
            <pubDate>{{ $post->created_at?->toRssString() ?? now()->toRssString() }}</pubDate>
@if($post->categoryObject)
            <category>{!! $cdata($post->categoryObject->title) !!}</category>
@endif
@if($post->userObject)
            <dc:creator>{!! $cdata($post->userObject->name) !!}</dc:creator>
@endif
            <description>{!! $cdata($description) !!}</description>
@if($image)
            <media:content url="{{ $image }}" medium="image" type="{{ $imageType }}" />
@endif
        </item>
@endforeach
    </channel>
</rss>
