@extends('layouts.app')

@push('head')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
@endpush

@php
    $t = fn (string $k) => __('frontend.home.ix.' . $k);
    $arrow = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M2 8h11M9 4l4 4-4 4"/></svg>';
    $catUrl = fn ($cat) => lroute('category.show', ['slug' => $cat->slug ?: (collect($cat->getTranslations('slug'))->first() ?: 'category')]);
    $validBanners = isset($banners) ? $banners->filter(fn ($b) => !empty($b->pc_image_url))->values() : collect();

@endphp

@section('content')

{{-- ========== HERO ========== --}}
@if($validBanners->count() > 0)
<section class="ix-banner" id="top">
    <div class="swiper banner-swiper">
        <div class="swiper-wrapper">
            @foreach($validBanners as $index => $banner)
            <div class="swiper-slide">
                @if($banner->link_url)<a href="{{ $banner->link_url }}">@endif
                <picture>
                    @if($banner->mobile_image_url)
                    <source media="(max-width: 768px)" srcset="{{ $banner->mobile_image_url }}">
                    @endif
                    <img src="{{ $banner->pc_image_url }}" alt="{{ $banner->title }}" class="w-full h-auto"
                         {{ $index === 0 ? 'loading=eager fetchpriority=high' : 'loading=lazy' }}>
                </picture>
                @if($banner->link_url)</a>@endif
            </div>
            @endforeach
        </div>
        @if($validBanners->count() > 1)
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
        <div class="swiper-pagination"></div>
        @endif
    </div>
</section>
@else
<section class="ix-hero ix-dark" id="top">
    <div class="ix-ph" style="position:absolute;inset:0" aria-hidden="true">
        <svg viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" fill="none" style="position:absolute;inset:0;width:100%;height:100%">
            <g stroke="rgba(214,226,238,.34)" stroke-width="1.2">
                <path d="M640 760 H1400"/><rect x="760" y="610" width="560" height="150"/>
                <path d="M760 650 H1320 M790 760 v-150 M1290 760 v-150"/>
                <rect x="1080" y="150" width="200" height="460"/><path d="M1110 150 v460 M1250 150 v460"/>
                <rect x="960" y="210" width="170" height="210"/><path d="M960 260 H1130 M960 380 H1130"/>
                <rect x="1010" y="420" width="70" height="56"/><path d="M1030 476 h30 l-6 62 h-18 z"/>
                <path d="M880 540 h320 v40 h-320 z"/><rect x="860" y="500" width="34" height="110"/><rect x="1186" y="500" width="34" height="110"/>
                <ellipse cx="1040" cy="540" rx="118" ry="22"/><rect x="996" y="508" width="88" height="32"/>
            </g>
            <g stroke="#168BD2" stroke-width="1.4"><circle cx="1045" cy="540" r="34" stroke-dasharray="4 6"/><path d="M1045 492 v-20 M1045 588 v20 M997 540 h-20 M1093 540 h20"/></g>
            <g fill="rgba(214,226,238,.55)" font-family="IBM Plex Mono, monospace" font-size="13" letter-spacing="2">
                <text x="1110" y="104">X — 1,000</text><text x="1356" y="384">Z</text><text x="1160" y="700">C 360°</text><text x="1226" y="530">A ±120°</text><text x="1054" y="600" fill="#168BD2">TCP</text>
            </g>
        </svg>
    </div>
    <div class="ix-hero-scrim"></div>
    <div class="ix-wrap ix-hero-body">
        <div class="ix-hero-copy">
            <p class="ix-eyebrow" style="color:#C3D3E3">{{ $t('hero_eyebrow') }}</p>
            <h1 style="margin:0;display:flex;flex-direction:column;gap:22px">
                <span class="ix-d-xl" lang="en">{{ $t('hero_a') }}<br>{{ $t('hero_b') }}<span style="color:#168BD2">.</span></span>
                <span class="ix-h-zh" style="font-size:clamp(24px,2.6vw,38px);font-weight:500;color:#E3EAF1">{{ $t('hero_sub') }}</span>
            </h1>
            <p class="ix-body-lg" style="color:#A9B6C4;max-width:560px">{{ $site?->meta_description ?: $t('hero_desc') }}</p>
            <div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:8px">
                <a href="{{ lroute('products.index') }}" class="ix-btn ix-btn-p">{{ $t('hero_cta1') }} {!! $arrow !!}</a>
                <a href="{{ lroute('contact') }}" class="ix-btn ix-btn-gd">{{ $t('hero_cta2') }}</a>
            </div>
        </div>
    </div>
    <div style="position:relative;z-index:2;border-top:1px solid rgba(255,255,255,.14)">
        <div class="ix-wrap" style="display:flex;justify-content:space-between;align-items:center;min-height:72px;gap:24px">
            <span class="ix-mono" style="font-size:11px;letter-spacing:.14em;color:#7F8FA1;text-transform:uppercase">{{ $site?->name ?? config('app.name') }}</span>
            <a href="#machines" class="ix-mono" style="display:inline-flex;align-items:center;gap:12px;font-size:11px;letter-spacing:.18em;text-transform:uppercase;color:#C3D3E3;text-decoration:none;min-height:44px">
                {{ $t('scroll') }}
                <svg width="14" height="22" viewBox="0 0 14 22" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><rect x="1" y="1" width="12" height="20" rx="6"/><path d="M7 5v4" stroke="#168BD2"/></svg>
            </a>
        </div>
    </div>
</section>
@endif

{{-- ========== MACHINES (featured categories) ========== --}}
<section class="ix-sec bg-white" id="machines">
    <div class="ix-wrap">
        <div class="ix-sh">
            <!-- <div class="ix-sh-l">
                <p class="ix-eyebrow text-steel"><b>01</b> — {{ $t('m_eyebrow') }}</p>
                <h2 style="margin:0;display:flex;flex-direction:column;gap:18px">
                    <span class="ix-d-lg" lang="en">{{ $t('m_a') }}<br>{{ $t('m_b') }}</span>
                    <span class="ix-h-zh text-steel" style="font-size:clamp(20px,1.8vw,26px)">{{ $t('m_zh') }}</span>
                </h2>
            </div> -->
            <div class="ix-sh-r" style="grid-column:span 12">
                <div style="display:flex;flex-direction:column;gap:14px;font-size:20px;line-height:1.75;">
                    <p style="margin:0">With our fleet of <a href="https://www.taiwanexcellence.org/en/award/product/1110216" target="_blank" rel="noopener" style="color:inherit;text-decoration:underline;text-underline-offset:3px">award-winning</a> in-house 5-axis CNC machines, Pentacron by Hanretec is geared to meet challenging machining requirements. Our machines are developed, produced, and maintained in our own facility, and tried and tested by various partners.</p>
                    <p style="margin:0">We can machine punishing materials like ceramics and carbon fibre.</p>
                    <p style="margin:0">We can die cast parts to help cut down costs – we're not limited to billet machining.</p>
                    <p style="margin:0">We can deliver precise parts at scale, because that's what our machines are built and tested for.</p>
                </div>
                <a href="{{ lroute('products.index') }}" class="ix-alink text-ink">{{ $t('m_all') }} {!! $arrow !!}</a>
            </div>
        </div>

        @if($featuredCategories->isNotEmpty())
        <div class="ix-mgrid">
            @foreach($featuredCategories as $i => $cat)
                @php $cls = ['ix-m-a', 'ix-m-b', 'ix-m-c'][$i] ?? 'ix-m-b'; @endphp
                <a href="{{ $catUrl($cat) }}" class="ix-mcard ix-zoom {{ $cls }}">
                    <div class="ix-ph light" style="background-color:#EEF2F5">
                        @if($cat->image_path)
                        <img src="{{ asset('storage/' . $cat->image_path) }}" alt="{{ $cat->name }}" loading="lazy">
                        @endif
                    </div>
                    <div class="ix-m-meta">
                        <span class="ix-m-idx"><b>{{ sprintf('%02d', $i + 1) }}</b></span>
                        <h3 class="ix-m-name">{{ $cat->name }}</h3>
                        <span class="ix-alink">{{ $t('explore_series') }} {!! $arrow !!}</span>
                    </div>
                </a>
            @endforeach

        </div>
        @else
        <p class="text-center py-16 text-muted">{{ __('frontend.home.no_categories') }}</p>
        @endif
    </div>
</section>


@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var swiperEl = document.querySelector('.banner-swiper');
    if (swiperEl) {
        var slideCount = swiperEl.querySelectorAll('.swiper-slide').length;
        new Swiper('.banner-swiper', {
            loop: slideCount > 1,
            autoplay: slideCount > 1 ? { delay: 5000, disableOnInteraction: false } : false,
            navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
            pagination: { el: '.swiper-pagination', clickable: true },
        });
    }
});
</script>
@endpush

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => $site?->name ?? config('app.name'),
    'url' => url('/'),
    'logo' => $site?->logo_url ?? asset('images/logo.png'),
    'description' => $site?->meta_description ?? '',
    'contactPoint' => [
        '@type' => 'ContactPoint',
        'telephone' => $site?->contact_phone ?? '',
        'email' => $site?->contact_email ?? '',
        'contactType' => 'customer service',
    ],
    'sameAs' => array_values(array_filter($site?->social_links ?? [])),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
</script>
@endpush
