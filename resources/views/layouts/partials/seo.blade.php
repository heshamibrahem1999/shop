@php($seoData = \App\Support\Seo\SeoData::make(
    title: $seo['title'] ?? ($title ?? (trim($__env->yieldContent('title')) ?: null)),
    description: $seo['description'] ?? null,
    canonical: $seo['canonical'] ?? null,
    image: $seo['image'] ?? null,
    type: $seo['type'] ?? 'website',
    jsonLd: $seo['jsonLd'] ?? [],
))
<meta name="description" content="{{ $seoData['description'] }}">
<link rel="canonical" href="{{ $seoData['canonical'] }}">
<meta property="og:site_name" content="{{ config('app.name', 'Shop') }}">
<meta property="og:type" content="{{ $seoData['type'] }}">
<meta property="og:title" content="{{ $seoData['title'] }}">
<meta property="og:description" content="{{ $seoData['description'] }}">
<meta property="og:url" content="{{ $seoData['canonical'] }}">
<meta property="og:locale" content="{{ app()->getLocale() === 'ar' ? 'ar_EG' : 'en_US' }}">
@if ($seoData['image'])
    <meta property="og:image" content="{{ $seoData['image'] }}">
@endif
<meta name="twitter:card" content="{{ $seoData['image'] ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $seoData['title'] }}">
<meta name="twitter:description" content="{{ $seoData['description'] }}">
@if ($seoData['image'])
    <meta name="twitter:image" content="{{ $seoData['image'] }}">
@endif
@foreach ($seoData['jsonLd'] as $jsonLdBlock)
    <script type="application/ld+json">@json($jsonLdBlock)</script>
@endforeach
