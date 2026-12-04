@extends('layouts.app')

@section('content')

{{-- ===== CATEGORY HEADER ===== --}}
<section class="ix-sec bg-white" style="padding-bottom:0">
    <div class="ix-wrap" style="padding-bottom:clamp(40px,5vw,72px)">

        {{-- Breadcrumb --}}
        <nav style="margin-bottom:clamp(28px,3vw,40px)">
            <ol style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;font-family:var(--font-mono);font-size:11px;text-transform:uppercase;letter-spacing:.12em;color:#7F8FA1;list-style:none;padding:0;margin:0">
                <li><a href="{{ lroute('home') }}" style="color:#7F8FA1;text-decoration:none;transition:color .15s" onmouseover="this.style.color='#168BD2'" onmouseout="this.style.color='#7F8FA1'">{{ __('frontend.common.home') }}</a></li>
                <li style="color:#C3D3E3">/</li>
                <li><a href="{{ lroute('products.index') }}" style="color:#7F8FA1;text-decoration:none;transition:color .15s" onmouseover="this.style.color='#168BD2'" onmouseout="this.style.color='#7F8FA1'">{{ __('frontend.product.title') }}</a></li>
                <li style="color:#C3D3E3">/</li>
                <li style="color:#071A2B;font-weight:600">{{ $category->name }}</li>
            </ol>
        </nav>

        {{-- Category name --}}
        <h1 style="margin:0 0 clamp(24px,3vw,40px);font-size:clamp(28px,4vw,56px);font-weight:800;font-stretch:112%;letter-spacing:-.02em;text-transform:uppercase;color:#071A2B;line-height:1">
            {{ $category->name }}
        </h1>

        {{-- Category description --}}
        @if($category->description)
        <div class="ix-cat-desc rich-content">
            {!! $category->description !!}
        </div>
        @endif
    </div>
</section>

{{-- ===== PRODUCTS GRID ===== --}}
<section class="ix-sec bg-off" style="padding-top:clamp(40px,5vw,64px)">
    <div class="ix-wrap">
        @if($products->isNotEmpty())
        <div class="ix-cat-grid">
            @foreach($products as $product)
            @php $primaryImg = $product->primaryImage ?? $product->images->first(); @endphp
            <article class="ix-cat-card">
                <div class="ix-cat-img">
                    @if($primaryImg)
                    <img src="{{ asset('storage/' . $primaryImg->paths['thumb']) }}"
                         alt="{{ $product->name }}"
                         loading="lazy">
                    @else
                    <div class="ix-cat-img-ph">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" opacity=".3" aria-hidden="true"><path d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    @endif
                </div>
                <div class="ix-cat-info">
                    <h2 class="ix-cat-name">{{ $product->name }}</h2>
                    @if($product->description)
                    <p class="ix-cat-text">{{ Str::limit(strip_tags($product->description), 120) }}</p>
                    @endif
                </div>
            </article>
            @endforeach
        </div>
        @else
        <div style="text-align:center;padding:80px 0;color:#7F8FA1">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" style="margin:0 auto 16px;display:block;opacity:.4" aria-hidden="true"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            <p style="margin:0;font-size:15px">{{ __('frontend.product.no_products') }}</p>
        </div>
        @endif
    </div>
</section>

@endsection

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => __('frontend.common.home'), 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => __('frontend.product.title'), 'item' => lroute('products.index')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $category->name],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
</script>
@endpush
