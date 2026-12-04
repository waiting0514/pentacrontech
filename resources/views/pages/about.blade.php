@extends('layouts.app')

@push('head')
<style>
    /* ===== About Page Scoped Styles (Industrial Blue) ===== */
    .about-serif { font-family: var(--font-display); font-weight: 800; font-stretch: 108%; text-transform: uppercase; letter-spacing: -.01em; }
    .about-sans { font-family: var(--font-sans); }

    /* Scroll reveal */
    .reveal {
        opacity: 0;
        transform: translateY(24px);
        transition: opacity 0.7s cubic-bezier(0.16, 1, 0.3, 1),
                    transform 0.7s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .reveal.visible { opacity: 1; transform: translateY(0); }
    .reveal-delay-1 { transition-delay: 0.1s; }
    .reveal-delay-2 { transition-delay: 0.2s; }
    .reveal-delay-3 { transition-delay: 0.3s; }
    .reveal-delay-4 { transition-delay: 0.4s; }

    /* Hero parallax image */
    .about-hero {
        position: relative;
        min-height: 75vh;
        display: flex;
        align-items: center;
        overflow: hidden;
        background: var(--color-navy);
        padding: 96px 0 64px;
    }
    .about-hero::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(90deg, rgba(7,26,43,.95) 0%, rgba(7,26,43,.75) 45%, rgba(7,26,43,.3) 100%);
        z-index: 1;
    }
    .about-hero-img {
        position: absolute;
        inset: -10%;
        width: 120%;
        max-width: none;
        height: 120%;
        object-fit: cover;
        will-change: transform;
    }

    /* Editorial quote block */
    .editorial-quote {
        position: relative;
        padding-left: 1.5rem;
        border-left: 2px solid var(--color-eblue);
    }

    /* Values card */
    .value-card {
        position: relative;
        border-radius: 2px;
        transition: border-color .25s;
    }
    .value-card::before {
        content: '';
        position: absolute;
        bottom: 0; left: 0; right: 0;
        height: 2px;
        background: var(--color-pblue);
        transform: scaleX(0);
        transform-origin: left;
        transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .value-card:hover { border-color: var(--color-eblue); }
    .value-card:hover::before { transform: scaleX(1); }
    .value-icon { width: 48px; height: 48px; background: var(--color-eblue); border-radius: 2px; display: flex; align-items: center; justify-content: center; margin-bottom: 24px; }

    /* Image overlay */
    .img-overlay { position: relative; overflow: hidden; border-radius: 2px; }
    .img-overlay::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, transparent 50%, rgba(7,26,43,0.25) 100%);
        pointer-events: none;
    }

    /* Why-us feature box */
    .feature-ring { border: 1px solid var(--color-line); border-radius: 2px; transition: border-color .25s; }
    .feature-ring:hover { border-color: var(--color-eblue); }
    .feature-ico { width: 56px; height: 56px; background: #fff; border: 1px solid var(--color-line); border-radius: 2px; display: flex; align-items: center; justify-content: center; margin-bottom: 24px; }

    /* CTA section */
    .cta-mesh {
        background:
            radial-gradient(ellipse at 20% 50%, rgba(22,139,210,0.18) 0%, transparent 55%),
            var(--color-deep);
    }
</style>
@endpush

@section('content')
{{-- Breadcrumb --}}
<nav class="bg-white border-b border-line py-3">
    <div class="ix-wrap">
        <ol class="flex items-center space-x-2 text-sm font-mono">
            <li><a href="{{ lroute('home') }}" class="text-steel hover:text-eblue transition">{{ __('frontend.common.home') }}</a></li>
            <li class="text-line">/</li>
            <li class="text-ink font-medium">{{ __('frontend.about.title') }}</li>
        </ol>
    </div>
</nav>

{{-- ============================================ --}}
{{-- HERO --}}
{{-- ============================================ --}}
<section class="about-hero">
    <img src="{{ asset('images/about-hero_1.jpg') }}"
         alt="" class="about-hero-img" id="heroImg" loading="eager">
    <div class="relative z-10 ix-wrap w-full ix-dark">
        <div class="max-w-3xl">
            <p class="ix-eyebrow mb-6 reveal reveal-delay-1">
                <b>{{ __('frontend.about.story_label') }}</b>
            </p>
            <h1 class="ix-d-lg mb-8 reveal reveal-delay-2">
                {{ __('frontend.about.title') }}
            </h1>
            <p class="ix-body-lg ix-muted max-w-xl reveal reveal-delay-3">
                {{ __('frontend.about.hero_subtitle') }}
            </p>
        </div>
    </div>
</section>

{{-- ============================================ --}}
{{-- STORY --}}
{{-- ============================================ --}}
<section class="ix-sec bg-white relative overflow-hidden">
    <div class="ix-wrap relative">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-20 items-center">
            {{-- Text column --}}
            <div class="lg:col-span-5">
                <p class="ix-eyebrow mb-6 reveal">
                    <b>{{ __('frontend.about.story_label') }}</b>
                </p>
                <h2 class="ix-d-md mb-8 reveal reveal-delay-1">
                    {{ __('frontend.about.story_title') }}
                </h2>
                <div class="space-y-5 text-steel leading-[1.8] reveal reveal-delay-2">
                    <p>With our fleet of <a href="https://www.taiwanexcellence.org/en/award/product/1110216" target="_blank" rel="noopener" class="text-eblue hover:underline underline-offset-2">award-winning</a> in-house 5-axis CNC machines, Pentacron by Hanretec is geared to meet challenging machining requirements. Our machines are developed, produced, and maintained in our own facility, and tried and tested by various partners.</p>
                    <p>We can machine punishing materials like ceramics and carbon fibre.</p>
                    <p>We can die cast parts to help cut down costs – we're not limited to billet machining.</p>
                </div>
                <div class="editorial-quote mt-8 reveal reveal-delay-3">
                    <p class="text-lg text-ink font-medium leading-relaxed">
                        We can deliver precise parts at scale, because that's what our machines are built and tested for.
                    </p>
                </div>
            </div>

            {{-- Image column: two stacked images --}}
            <div class="lg:col-span-7 reveal reveal-delay-2">
                <div class="flex flex-col gap-4 h-[520px] md:h-[600px]">
                    <div class="img-overlay flex-1">
                        <img src="https://images.unsplash.com/photo-1556761175-5973dc0f32e7?w=800&q=80"
                             alt="{{ __('frontend.about.story_label') }}"
                             class="w-full h-full object-cover" loading="lazy">
                    </div>
                    <div class="img-overlay flex-1">
                        <img src="https://images.unsplash.com/photo-1600880292203-757bb62b4baf?w=800&q=80"
                             alt="{{ __('frontend.about.story_label') }}"
                             class="w-full h-full object-cover" loading="lazy">
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Scroll reveal with IntersectionObserver
    const reveals = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
        reveals.forEach(el => observer.observe(el));
    } else {
        reveals.forEach(el => el.classList.add('visible'));
    }

    // Subtle parallax on hero image
    const heroImg = document.getElementById('heroImg');
    if (heroImg && window.innerWidth > 768) {
        let ticking = false;
        window.addEventListener('scroll', function () {
            if (!ticking) {
                requestAnimationFrame(function () {
                    const scrolled = window.pageYOffset;
                    const heroH = heroImg.parentElement.offsetHeight;
                    if (scrolled < heroH) {
                        heroImg.style.transform = 'translateY(' + (scrolled * 0.25) + 'px) scale(1.05)';
                    }
                    ticking = false;
                });
                ticking = true;
            }
        });
    }
});
</script>
@endpush

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'AboutPage',
    'name' => __('frontend.about.title'),
    'description' => __('frontend.about.meta_description'),
    'url' => url()->current(),
    'mainEntity' => [
        '@type' => 'Organization',
        'name' => $site?->name ?? config('app.name'),
        'url' => url('/'),
        'logo' => $site?->logo_url ?? asset('images/logo.png'),
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
</script>
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => __('frontend.common.home'), 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => __('frontend.about.title')],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
</script>
@endpush
