@extends('layouts.app')

@php
    $developerName = $housing->developer_name ?: 'Sulthan Property';
    $certificateLabel = $housing->certificate_type ?: 'SHM & PBG';
    $locationLabel = $housing->location ?: 'Brebes, Jawa Tengah';
    $featuredImageUrl = $housing->featured_image ? get_image_url($housing->featured_image) : asset('images/og-image.jpg');

    // Hitung range harga, angsuran terendah, dan daftar tipe secara dinamis
    $minPrice = $housing->types->min('price');
    $maxPrice = $housing->types->max('price');
    $priceDisplay = $minPrice ? 'Mulai Rp ' . number_format($minPrice, 0, ',', '.') : 'Hubungi Marketing';

    $minInstallment = $housing->types->flatMap->installmentPlans->min('monthly_payment');
    $installmentDisplay = $minInstallment
        ? 'Mulai Rp ' . number_format($minInstallment, 0, ',', '.') . '/bln'
        : 'Simulasi KPR Tersedia';

    $typeSummary = $housing->types->count() > 0
        ? $housing->types->pluck('name')->take(2)->implode(' & ') . ($housing->types->count() > 2 ? ' +' . ($housing->types->count() - 2) : '')
        : 'Hubungi Marketing';

    $nearestAccess = $housing->accessPoints->sortBy('duration_minutes')->first();
    $nearestAccessDisplay = $nearestAccess
        ? $nearestAccess->duration_minutes . ' Menit ke ' . $nearestAccess->destination
        : $locationLabel;

    $metaTitle = $housing->meta_title ?: ($housing->name . ' - Hunian di ' . $locationLabel . ' | Sulthan Property');
    $metaDescription = $housing->meta_description ?: ('Informasi lengkap ' . $housing->name . ' di ' . $locationLabel . ' oleh ' . $developerName . '. Legalitas ' . $certificateLabel . ', ' . $priceDisplay . '.');
    $metaKeywords = $housing->meta_keywords ?: ('perumahan ' . $housing->name . ', rumah di ' . $locationLabel . ', ' . $developerName . ', sulthan property');
@endphp

@section('title', $metaTitle)
@section('meta_description', $metaDescription)
@section('meta_keywords', $metaKeywords)
@section('og_title', $metaTitle)
@section('og_description', $metaDescription)
@section('og_image', $featuredImageUrl)
@section('twitter_title', $metaTitle)
@section('twitter_description', $metaDescription)
@section('twitter_image', $featuredImageUrl)

@push('styles')
<style>
    @media (prefers-reduced-motion: reduce) {
        .housing-transition,
        .housing-transition * {
            transition-duration: 0.01ms !important;
            animation-duration: 0.01ms !important;
        }
    }
</style>
@endpush

@push('seo')
{{-- Structured Data: BreadcrumbList + SingleFamilyResidence + FAQPage --}}
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@graph": [
        {
            "@@type": "BreadcrumbList",
            "itemListElement": [
                {
                    "@@type": "ListItem",
                    "position": 1,
                    "name": "Beranda",
                    "item": "{{ route('home') }}"
                },
                {
                    "@@type": "ListItem",
                    "position": 2,
                    "name": "Pilihan Perumahan",
                    "item": "{{ route('housing.index') }}"
                },
                {
                    "@@type": "ListItem",
                    "position": 3,
                    "name": "{{ $housing->name }}",
                    "item": "{{ url()->current() }}"
                }
            ]
        },
        {
            "@@type": ["SingleFamilyResidence", "RealEstateListing"],
            "@@id": "{{ url()->current() }}#residence",
            "name": "{{ $housing->name }}",
            "description": "{{ addslashes($metaDescription) }}",
            "url": "{{ url()->current() }}",
            "image": "{{ $featuredImageUrl }}",
            "telephone": "+6287849759572",
            @if($housing->developer_name)
            "provider": {
                "@@type": "RealEstateAgent",
                "name": "{{ $housing->developer_name }}",
                "url": "{{ url('/') }}"
            },
            @endif
            @if($housing->latitude && $housing->longitude)
            "geo": {
                "@@type": "GeoCoordinates",
                "latitude": {{ (float) $housing->latitude }},
                "longitude": {{ (float) $housing->longitude }}
            },
            @endif
            "address": {
                "@@type": "PostalAddress",
                "streetAddress": "{{ $locationLabel }}",
                "addressLocality": "Brebes",
                "addressRegion": "Jawa Tengah",
                "postalCode": "52212",
                "addressCountry": "ID"
            },
            @if($minPrice)
            "offers": {
                "@@type": "AggregateOffer",
                "priceCurrency": "IDR",
                "lowPrice": {{ (int) $minPrice }},
                @if($maxPrice && $maxPrice > $minPrice)
                "highPrice": {{ (int) $maxPrice }},
                @endif
                "offerCount": "{{ $housing->types->count() }}",
                "availability": "https://schema.org/InStock"
            },
            @endif
            "amenityFeature": [
                @foreach($housing->facilities as $index => $facility)
                {
                    "@@type": "LocationFeatureSpecification",
                    "name": "{{ $facility->name }}",
                    "value": true
                }@if(!$loop->last),@endif
                @endforeach
            ]
        },
        {
            "@@type": "FAQPage",
            "mainEntity": [
                {
                    "@@type": "Question",
                    "name": "Berapa kisaran harga dan cicilan di {{ $housing->name }}?",
                    "acceptedAnswer": {
                        "@@type": "Answer",
                        "text": "Harga unit di {{ $housing->name }} {{ $priceDisplay }}. {{ $minInstallment ? 'Estimasi angsuran KPR tersedia ' . $installmentDisplay . '.' : 'Simulasi angsuran KPR menyesuaikan DP dan tenor bank pilihan Anda.' }}"
                    }
                },
                {
                    "@@type": "Question",
                    "name": "Bagaimana status legalitas dan sertifikat tanah di {{ $housing->name }}?",
                    "acceptedAnswer": {
                        "@@type": "Answer",
                        "text": "Unit di {{ $housing->name }} dilengkapi legalitas {{ $certificateLabel }} untuk memastikan keamanan proses akad kredit dan balik nama."
                    }
                },
                {
                    "@@type": "Question",
                    "name": "Apa saja syarat utama pengajuan KPR?",
                    "acceptedAnswer": {
                        "@@type": "Answer",
                        "text": "Syarat umum pengajuan KPR antara lain WNI usia minimal 21 tahun atau sudah menikah, memiliki penghasilan tetap atau usaha berjalan, serta lolos verifikasi SLIK OJK. Untuk KPR Subsidi FLPP berlaku syarat belum pernah memiliki rumah dan batas penghasilan sesuai ketentuan pemerintah."
                    }
                },
                {
                    "@@type": "Question",
                    "name": "Bagaimana cara melakukan survei lokasi dan konsultasi berkas?",
                    "acceptedAnswer": {
                        "@@type": "Answer",
                        "text": "Anda dapat menghubungi tim marketing Sulthan Property melalui WhatsApp untuk membuat jadwal kunjungan lokasi tanpa biaya serta mendapatkan pendampingan pemeriksaan berkas KPR."
                    }
                }
            ]
        }
    ]
}
</script>
@endpush

@section('content')
<div class="housing-transition" x-data="floorPlanModal()" @keydown.escape.window="close()">
    {{-- Breadcrumb Navigation --}}
    <div class="bg-slate-100 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5">
            <nav class="flex items-center text-xs sm:text-sm font-medium text-slate-700 gap-1.5 overflow-x-auto no-scrollbar" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="inline-flex items-center min-h-[36px] px-1.5 rounded hover:text-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 transition shrink-0">Beranda</a>
                <svg class="w-4 h-4 text-slate-500 shrink-0" aria-hidden="true" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                <a href="{{ route('housing.index') }}" class="inline-flex items-center min-h-[36px] px-1.5 rounded hover:text-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 transition shrink-0">Pilihan Perumahan</a>
                <svg class="w-4 h-4 text-slate-500 shrink-0" aria-hidden="true" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                <span class="text-slate-900 font-semibold truncate px-1.5">{{ $housing->name }}</span>
            </nav>
        </div>
    </div>

    {{-- Hero Section (Editorial Dark Slate, High Contrast) --}}
    <section class="bg-slate-900 text-white pt-10 pb-12 sm:pt-12 sm:pb-14 border-b border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Metadata Line --}}
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs sm:text-sm text-slate-300 mb-4">
                @if($housing->badge_text)
                    <span class="inline-flex items-center px-3 py-1 rounded-md text-xs font-bold uppercase tracking-wider bg-primary-600 text-white">
                        {{ $housing->badge_text }}
                    </span>
                @elseif($housing->status === 'ready')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-bold bg-emerald-700 text-white">
                        <span class="w-2 h-2 rounded-full bg-emerald-200" aria-hidden="true"></span>
                        <span>Unit Tersedia</span>
                    </span>
                @else
                    <span class="inline-flex items-center px-3 py-1 rounded-md text-xs font-bold uppercase bg-rose-700 text-white">
                        Sold Out
                    </span>
                @endif

                @if($housing->developer_name)
                <span class="font-medium text-slate-200">
                    Developer: <strong class="text-white">{{ $housing->developer_name }}</strong>
                </span>
                @endif

                <span class="text-slate-500" aria-hidden="true">|</span>
                <span class="font-medium text-slate-200">Legalitas: <strong class="text-white">{{ $certificateLabel }}</strong></span>
            </div>

            {{-- Heading & Location --}}
            <div class="max-w-4xl">
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-white mb-4 leading-tight">
                    {{ $housing->name }}
                </h1>

                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm sm:text-base text-slate-200 mb-8">
                    @if($housing->location_url)
                    <a href="{{ $housing->location_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center min-h-[44px] text-slate-100 hover:text-primary-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 rounded transition underline decoration-slate-400 underline-offset-4">
                        <svg class="w-4 h-4 mr-2 text-primary-400 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>{{ $locationLabel }} (Buka di Google Maps)</span>
                    </a>
                    @else
                    <div class="inline-flex items-center text-slate-200">
                        <svg class="w-4 h-4 mr-2 text-primary-400 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>{{ $locationLabel }}</span>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Quick Fact Metrics Strip (Dynamic Data, High Contrast) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 pt-6 border-t border-slate-800">
                <div class="bg-slate-800/80 border border-slate-700 rounded-xl p-4">
                    <span class="block text-xs font-semibold text-slate-300 mb-1">Harga Unit</span>
                    <span class="text-base sm:text-lg font-extrabold text-white leading-tight block">{{ $priceDisplay }}</span>
                </div>

                <div class="bg-slate-800/80 border border-slate-700 rounded-xl p-4">
                    <span class="block text-xs font-semibold text-slate-300 mb-1">Estimasi Angsuran</span>
                    <span class="text-base sm:text-lg font-extrabold text-emerald-300 leading-tight block">{{ $installmentDisplay }}</span>
                </div>

                <div class="bg-slate-800/80 border border-slate-700 rounded-xl p-4">
                    <span class="block text-xs font-semibold text-slate-300 mb-1">Pilihan Tipe</span>
                    <span class="text-base sm:text-lg font-extrabold text-white leading-tight block">{{ $typeSummary }}</span>
                </div>

                <div class="bg-slate-800/80 border border-slate-700 rounded-xl p-4">
                    <span class="block text-xs font-semibold text-slate-300 mb-1">Akses Terdekat</span>
                    <span class="text-base sm:text-lg font-extrabold text-white leading-tight block truncate" title="{{ $nearestAccessDisplay }}">{{ $nearestAccessDisplay }}</span>
                </div>
            </div>
        </div>
    </section>

    {{-- Sticky Quick Anchor Navigation --}}
    <div class="sticky top-[72px] z-40 bg-white border-b border-slate-200 shadow-xs hidden md:block">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center space-x-2 overflow-x-auto py-1.5 text-sm font-semibold text-slate-700 no-scrollbar" aria-label="Navigasi bagian halaman">
                <a href="#tentang" class="inline-flex items-center min-h-[44px] px-3 rounded-lg hover:bg-slate-100 hover:text-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 whitespace-nowrap transition">Tentang Kawasan</a>
                @if($housing->types->count() > 0)
                <a href="#tipe-rumah" class="inline-flex items-center min-h-[44px] px-3 rounded-lg hover:bg-slate-100 hover:text-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 whitespace-nowrap transition">Tipe &amp; Angsuran</a>
                @endif
                @if(!empty($housing->siteplan_sip_id) || $housing->site_plan)
                <a href="#siteplan" class="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-lg hover:bg-slate-100 hover:text-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 whitespace-nowrap transition">
                    <span>Siteplan</span>
                    @if(!empty($housing->siteplan_sip_id))
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Live</span>
                    @endif
                </a>
                @endif
                @if($housing->facilities->count() > 0)
                <a href="#fasilitas" class="inline-flex items-center min-h-[44px] px-3 rounded-lg hover:bg-slate-100 hover:text-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 whitespace-nowrap transition">Fasilitas</a>
                @endif
                @if($housing->accessPoints->count() > 0)
                <a href="#akses" class="inline-flex items-center min-h-[44px] px-3 rounded-lg hover:bg-slate-100 hover:text-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 whitespace-nowrap transition">Akses Lokasi</a>
                @endif
                <a href="#bank-kpr" class="inline-flex items-center min-h-[44px] px-3 rounded-lg hover:bg-slate-100 hover:text-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 whitespace-nowrap transition">Bank Rekanan</a>
                <a href="#faq" class="inline-flex items-center min-h-[44px] px-3 rounded-lg hover:bg-slate-100 hover:text-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 whitespace-nowrap transition">Tanya Jawab</a>
            </nav>
        </div>
    </div>

    {{-- Main Content Body --}}
    <main class="py-10 sm:py-12" style="background-color: #f7f8fd;">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 lg:gap-10 items-start">

                {{-- Main Column (2 cols) --}}
                <div class="lg:col-span-2 space-y-10 sm:space-y-12">

                    {{-- Featured Image --}}
                    @if($housing->featured_image)
                    <figure class="relative bg-slate-900 rounded-2xl shadow-md overflow-hidden border border-slate-200">
                        <img src="{{ get_image_url($housing->featured_image) }}"
                             alt="{{ $housing->name }} - {{ $locationLabel }}"
                             class="w-full h-[260px] sm:h-[380px] lg:h-[430px] object-cover"
                             loading="eager"
                             fetchpriority="high"
                             width="1200"
                             height="600">

                        {{-- Strong Bottom Scrim for WCAG AA Contrast --}}
                        <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/95 via-slate-950/75 to-transparent pt-16 pb-6 px-6">
                            <span class="text-xs uppercase tracking-wider font-bold text-primary-300 block mb-1">Foto Kawasan</span>
                            <h2 class="text-xl sm:text-2xl font-bold text-white leading-tight">{{ $housing->name }}</h2>
                            <p class="text-xs sm:text-sm text-slate-200 mt-1">{{ $locationLabel }}</p>
                        </figcaption>

                        @if($housing->video_url)
                        <a href="{{ $housing->video_url }}" target="_blank" rel="noopener noreferrer" class="absolute top-4 right-4 inline-flex items-center gap-2 min-h-[44px] bg-slate-900/90 hover:bg-slate-900 text-white text-xs sm:text-sm font-bold px-4 py-2 rounded-full border border-white/20 shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white transition">
                            <svg class="w-4 h-4 text-rose-400" aria-hidden="true" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            <span>Tonton Video Tur</span>
                        </a>
                        @endif
                    </figure>
                    @endif

                    {{-- 1. Tentang Kawasan (Editorial Layout, Clean White Surface) --}}
                    <section id="tentang" class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 scroll-mt-32">
                        <div class="mb-5 pb-4 border-b border-slate-100">
                            <span class="text-xs font-bold uppercase tracking-wider text-primary-700 block mb-1">Profil Proyek</span>
                            <h2 class="text-2xl font-bold text-slate-900 leading-tight">Tentang {{ $housing->name }}</h2>
                        </div>

                        <div class="prose max-w-none text-slate-700 text-sm sm:text-base leading-relaxed space-y-4">
                            @if(!empty($housing->description))
                                {!! nl2br(e($housing->description)) !!}
                            @else
                                <p><strong>{{ $housing->name }}</strong> merupakan kawasan hunian yang dikembangkan oleh <strong>{{ $developerName }}</strong> di {{ $locationLabel }}. Kawasan ini dirancang dengan tata lingkungan yang tertata dan legalitas {{ $certificateLabel }} untuk memberikan kepastian hunian bagi keluarga maupun investasi jangka panjang.</p>
                            @endif
                        </div>

                        {{-- 4 Pilar Kepastian (Unified Slate + Primary Palette) --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-7 pt-6 border-t border-slate-100">
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <h3 class="text-sm font-bold text-slate-900 mb-1">Legalitas {{ $certificateLabel }}</h3>
                                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Dokumen kepemilikan jelas dan siap diproses untuk akad kredit maupun balik nama resmi.</p>
                            </div>

                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <h3 class="text-sm font-bold text-slate-900 mb-1">Infrastruktur Kawasan</h3>
                                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Didukung akses jalan lingkungan, saluran drainase, serta kesiapan jaringan listrik PLN.</p>
                            </div>

                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <h3 class="text-sm font-bold text-slate-900 mb-1">Pembiayaan KPR Resmi</h3>
                                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Didampingi penuh oleh tim marketing dalam pengurusan berkas hingga akad di bank rekanan.</p>
                            </div>

                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <h3 class="text-sm font-bold text-slate-900 mb-1">Lokasi Strategis</h3>
                                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Berada di {{ $locationLabel }} dengan kemudahan akses menuju fasilitas umum sekitar.</p>
                            </div>
                        </div>
                    </section>

                    {{-- 2. Pilihan Tipe Rumah & Simulasi KPR (Structured Comparison Cards) --}}
                    @if($housing->types->count() > 0)
                    <section id="tipe-rumah" class="scroll-mt-32">
                        <div class="flex items-end justify-between flex-wrap gap-4 mb-6">
                            <div>
                                <span class="text-xs font-bold uppercase tracking-wider text-primary-700 block mb-1">Pilihan Unit Hunian</span>
                                <h2 class="text-2xl font-bold text-slate-900 leading-tight">Tipe Rumah &amp; Skema Angsuran</h2>
                            </div>
                            <span class="text-xs font-semibold text-slate-700 bg-white border border-slate-200 px-3 py-1.5 rounded-lg">
                                {{ $housing->types->count() }} Pilihan Tipe
                            </span>
                        </div>

                        <div class="space-y-6">
                            @foreach($housing->types as $type)
                            <article class="border border-slate-200 rounded-2xl overflow-hidden bg-white shadow-xs">
                                {{-- Header Card Tipe --}}
                                <div class="p-5 sm:p-6 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-4">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2.5 mb-1">
                                            <h3 class="text-xl font-bold text-slate-900">Tipe {{ $type->name }}</h3>
                                            @if(stripos($type->name, 'subsidi') !== false)
                                            <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">KPR Subsidi FLPP</span>
                                            @else
                                            <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-primary-50 text-primary-700 border border-primary-200">Komersil</span>
                                            @endif
                                        </div>
                                        <p class="text-xs sm:text-sm text-slate-600">{{ $housing->name }} • {{ $locationLabel }}</p>
                                    </div>

                                    <div class="sm:text-right">
                                        <span class="text-xs font-medium text-slate-600 block">Harga Mulai</span>
                                        <span class="text-xl sm:text-2xl font-extrabold text-primary-700">
                                            {{ $type->price ? 'Rp ' . number_format($type->price, 0, ',', '.') : ($type->approximate_price ?: 'Hubungi Marketing') }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Body: Spesifikasi & Simulasi KPR --}}
                                <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
                                    {{-- Kolom Spesifikasi & Denah --}}
                                    <div class="space-y-4">
                                        <div class="grid grid-cols-2 gap-2.5">
                                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                                                <span class="text-xs font-semibold text-slate-600 block mb-0.5">Luas Tanah</span>
                                                <span class="text-sm sm:text-base font-bold text-slate-900">{{ $type->land_size ? $type->land_size . ' m²' : '-' }}</span>
                                            </div>
                                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                                                <span class="text-xs font-semibold text-slate-600 block mb-0.5">Luas Bangunan</span>
                                                <span class="text-sm sm:text-base font-bold text-slate-900">{{ $type->building_size ? $type->building_size . ' m²' : '-' }}</span>
                                            </div>
                                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                                                <span class="text-xs font-semibold text-slate-600 block mb-0.5">Kamar Tidur</span>
                                                <span class="text-sm sm:text-base font-bold text-slate-900">{{ $type->bedrooms }} Ruang</span>
                                            </div>
                                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                                                <span class="text-xs font-semibold text-slate-600 block mb-0.5">Kamar Mandi</span>
                                                <span class="text-sm sm:text-base font-bold text-slate-900">{{ $type->bathrooms }} Ruang</span>
                                            </div>
                                        </div>

                                        @if($type->promo_title)
                                        <div class="p-3.5 bg-amber-50 border border-amber-300 rounded-xl flex items-start gap-2.5 text-xs sm:text-sm text-amber-950">
                                            <svg class="w-4 h-4 text-amber-800 shrink-0 mt-0.5" aria-hidden="true" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/></svg>
                                            <div>
                                                <span class="font-bold">Promo Aktif:</span> {{ $type->promo_title }}
                                                @if($type->promo_description)
                                                <p class="text-amber-900 mt-0.5">{{ $type->promo_description }}</p>
                                                @endif
                                            </div>
                                        </div>
                                        @endif

                                        @if($type->floor_plan)
                                        <figure class="border border-slate-200 rounded-xl overflow-hidden bg-slate-50 text-center group">
                                            <button type="button"
                                                    @click="open({
                                                        src: '{{ get_image_url($type->floor_plan) }}',
                                                        title: 'Denah Tata Ruang Tipe {{ addslashes($type->name) }}',
                                                        specs: '{{ $type->land_size ? 'LT ' . $type->land_size . ' m²' : '' }}{{ $type->building_size ? ' • LB ' . $type->building_size . ' m²' : '' }} • {{ $type->bedrooms }} KT • {{ $type->bathrooms }} KM'
                                                    })"
                                                    class="relative block w-full text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-600 cursor-zoom-in">
                                                <img src="{{ get_image_url($type->floor_plan) }}" alt="Denah Rumah Tipe {{ $type->name }}" class="w-full max-h-52 object-contain mx-auto p-2 transition-transform duration-200 group-hover:scale-[1.02]" loading="lazy" width="600" height="400">
                                                <span class="absolute top-2.5 right-2.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-900/85 text-white text-[11px] font-semibold shadow-xs group-hover:bg-primary-700 transition">
                                                    <svg class="w-3.5 h-3.5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                                                    <span>Perbesar</span>
                                                </span>
                                            </button>
                                            <figcaption class="py-2 px-3 text-xs font-semibold text-slate-700 bg-slate-100 border-t border-slate-200 flex items-center justify-between gap-2">
                                                <span>Denah Tata Ruang Tipe {{ $type->name }}</span>
                                                <span class="text-[11px] text-primary-700 font-bold">Klik untuk full screen</span>
                                            </figcaption>
                                        </figure>
                                        @endif
                                    </div>

                                    {{-- Kolom Simulasi Angsuran KPR --}}
                                    <div x-data="{ showInstallments: false }" class="bg-slate-50 border border-slate-200 rounded-xl p-4 sm:p-5 flex flex-col justify-between h-full">
                                        <div>
                                            <div class="flex items-center justify-between gap-2 mb-3">
                                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800">Estimasi Angsuran KPR</h4>
                                                @if(stripos($type->name, 'subsidi') !== false)
                                                <span class="text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded">FLPP 5% Flat</span>
                                                @endif
                                            </div>

                                            <button type="button"
                                                    @click="showInstallments = !showInstallments"
                                                    :aria-expanded="showInstallments.toString()"
                                                    aria-controls="installment-panel-{{ $type->id }}"
                                                    class="w-full min-h-[44px] mb-4 inline-flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-xs sm:text-sm font-semibold text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 transition cursor-pointer">
                                                <span x-text="showInstallments ? 'Sembunyikan Estimasi Angsuran' : 'Tampilkan Estimasi Angsuran'"></span>
                                                <svg class="w-4 h-4 text-slate-600 shrink-0 transition-transform duration-200" :class="showInstallments ? 'rotate-180' : ''" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                            </button>

                                            <div id="installment-panel-{{ $type->id }}"
                                                 x-show="showInstallments"
                                                 x-collapse
                                                 style="display: none;">
                                                @if($type->installmentPlans && $type->installmentPlans->count() > 0)
                                                <div class="space-y-2 mb-4">
                                                    @foreach($type->installmentPlans->sortBy('tenor_years') as $plan)
                                                    <div class="flex items-center justify-between p-3 rounded-lg bg-white border border-slate-200 text-xs sm:text-sm">
                                                        <span class="font-semibold text-slate-700">Tenor {{ $plan->tenor_years }} Tahun</span>
                                                        <div class="text-right">
                                                            <span class="font-bold text-slate-900">Rp {{ number_format($plan->monthly_payment, 0, ',', '.') }}</span>
                                                            <span class="text-xs text-slate-600 block">/ bulan</span>
                                                        </div>
                                                    </div>
                                                    @endforeach
                                                </div>
                                                @else
                                                <p class="text-xs sm:text-sm text-slate-600 mb-4 leading-relaxed">Simulasi angsuran KPR fleksibel menyesuaikan uang muka (DP) dan tenor bank pilihan Anda.</p>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="pt-3 border-t border-slate-200 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                                            <a href="{{ route('housing.type', [$housing->slug, $type->slug]) }}"
                                               class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-primary-700 hover:bg-primary-800 text-white px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 focus-visible:ring-offset-2 transition">
                                                <span>Lihat Spesifikasi</span>
                                                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                            </a>

                                            @php
                                                $typeMarketing = $rolledMarketing ?? (isset($marketings) ? $marketings->first() : null);
                                            @endphp
                                            @if($typeMarketing)
                                            <a href="{{ $typeMarketing->whatsapp_link }}?text={{ urlencode('Halo Sulthan Property, saya ingin konsultasi KPR Tipe ' . $type->name . ' di ' . $housing->name) }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-emerald-700 hover:bg-emerald-800 text-white px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 transition">
                                                <svg class="w-4 h-4" aria-hidden="true" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                                <span>Ajukan Tipe Ini</span>
                                            </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </article>
                            @endforeach
                        </div>
                    </section>
                    @endif

                    {{-- 3. Site Plan Interaktif Realtime --}}
                    @if(!empty($housing->siteplan_sip_id))
                    <section id="siteplan" x-data="siteplanViewer('{{ $housing->siteplan_sip_id }}')" class="bg-white rounded-2xl border border-slate-200 overflow-hidden scroll-mt-32">
                        <div class="px-5 sm:px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-4 bg-white">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-700 shrink-0" aria-hidden="true"></span>
                                    <h2 class="text-lg sm:text-xl font-bold text-slate-900 leading-tight">Siteplan Interaktif Realtime</h2>
                                </div>
                                <p class="text-xs sm:text-sm text-slate-600 mt-0.5">Status ketersediaan kavling terhubung langsung ke sistem database SIP</p>
                            </div>

                            <div class="flex items-center flex-wrap gap-2.5">
                                <template x-if="data && data.statusBloks">
                                    <div class="flex items-center flex-wrap gap-2">
                                        <template x-for="st in data.statusBloks" :key="st.id">
                                            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-semibold border"
                                                 :class="isWhite(st.warna) ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900'">
                                                <span class="w-2.5 h-2.5 rounded-full"
                                                      :class="isWhite(st.warna) ? 'bg-emerald-700' : 'bg-rose-700'"></span>
                                                <span x-text="st.nama"></span>
                                                <span x-show="data.stats && data.stats[st.id] !== undefined"
                                                      class="inline-flex items-center justify-center min-w-[22px] px-1.5 py-0.5 rounded text-xs font-bold text-white"
                                                      :class="isWhite(st.warna) ? 'bg-emerald-700' : 'bg-rose-700'"
                                                      x-text="data.stats[st.id]"></span>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <a href="https://sip.sulthanproperty.com/embed/siteplan/{{ $housing->siteplan_sip_id }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 min-h-[44px] text-xs sm:text-sm font-semibold text-slate-800 hover:text-primary-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 px-3.5 py-2 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 transition"
                                   title="Buka tampilan penuh di tab baru">
                                    <span>Buka Penuh</span>
                                    <svg class="w-4 h-4 text-slate-600" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                </a>
                            </div>
                        </div>

                        <div x-ref="siteplanContainer" class="relative w-full overflow-hidden bg-slate-950 flex items-center justify-center min-h-[380px] sm:min-h-[420px]">
                            <div x-show="loading" class="absolute inset-0 flex flex-col items-center justify-center bg-white/95 z-20">
                                <div class="w-10 h-10 border-4 border-primary-700 border-t-transparent rounded-full animate-spin mb-3"></div>
                                <span class="text-sm font-semibold text-slate-800">Menghubungkan ke server denah kavling...</span>
                            </div>

                            <div x-show="error && !loading" class="w-full bg-slate-100">
                                @if($housing->site_plan)
                                <img src="{{ get_image_url($housing->site_plan) }}" alt="Site Plan {{ $housing->name }}" class="w-full h-auto" loading="lazy" width="1200" height="800">
                                @else
                                <div class="p-12 text-center text-slate-700 text-sm font-medium">
                                    Denah siteplan sedang dalam sinkronisasi sistem.
                                </div>
                                @endif
                            </div>

                            <div x-show="!loading && !error && data" class="relative w-full">
                                <template x-if="data && data.proyek && data.proyek.siteplan">
                                    <img x-ref="siteplanImage"
                                         :src="data.proyek.siteplan"
                                         alt="Siteplan Denah {{ $housing->name }}"
                                         class="w-full h-auto block select-none pointer-events-none"
                                         @load="onImgLoad($event)">
                                </template>

                                <svg x-ref="svgOverlay"
                                     :viewBox="`0 0 ${imgDimensions.width} ${imgDimensions.height}`"
                                     class="absolute inset-0 w-full h-full pointer-events-auto"
                                     preserveAspectRatio="none">
                                </svg>

                                {{-- Floating Hover Tooltip (High Contrast) --}}
                                <div x-show="hoveredBlok"
                                     x-cloak
                                     class="absolute z-30 pointer-events-none bg-white border-2 shadow-xl rounded-xl p-3.5 min-w-[160px] text-left"
                                     :style="`left: ${tooltip.x}px; top: ${tooltip.y}px; border-color: ${hoveredBlok?.status_warna || '#64748b'};`">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Nomor Kavling</span>
                                        <span class="w-2.5 h-2.5 rounded-full" :style="`background-color: ${hoveredBlok?.status_warna || '#64748b'};`"></span>
                                    </div>
                                    <div class="text-xl font-extrabold text-slate-900 leading-none mb-2" x-text="hoveredBlok?.nama"></div>
                                    <div class="inline-block px-2 py-0.5 rounded text-xs font-bold text-white mb-2"
                                         :style="`background-color: ${isWhite(hoveredBlok?.status_warna) ? '#047857' : '#be123c'};`"
                                         x-text="hoveredBlok?.status_nama"></div>
                                    <div class="text-xs text-slate-700 border-t border-slate-200 pt-1.5 flex justify-between gap-3">
                                        <span>Tipe:</span>
                                        <span class="font-bold text-slate-900" x-text="hoveredBlok?.tipe || '-'"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                    @elseif($housing->site_plan)
                    <section id="siteplan" class="bg-white rounded-2xl border border-slate-200 overflow-hidden p-6 scroll-mt-32">
                        <h2 class="text-2xl font-bold text-slate-900 mb-4">Denah Kawasan (Siteplan)</h2>
                        <img src="{{ get_image_url($housing->site_plan) }}" alt="Site Plan {{ $housing->name }}" class="w-full h-auto rounded-xl border border-slate-200" loading="lazy" width="1200" height="800">
                    </section>
                    @endif

                    {{-- 4. Fasilitas Kawasan (Clean Grid) --}}
                    @if($housing->facilities->count() > 0)
                    <section id="fasilitas" class="scroll-mt-32">
                        <div class="mb-6">
                            <span class="text-xs font-bold uppercase tracking-wider text-primary-700 block mb-1">Lingkungan Kawasan</span>
                            <h2 class="text-2xl font-bold text-slate-900 leading-tight">Fasilitas Dalam Kawasan</h2>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 sm:gap-4">
                            @foreach($housing->facilities as $facility)
                            <div class="flex flex-col items-center text-center p-4 rounded-xl bg-white border border-slate-200">
                                @if($facility->icon)
                                <div class="w-12 h-12 mb-3 flex items-center justify-center">
                                    <img src="{{ get_image_url($facility->icon) }}" alt="{{ $facility->name }}" class="w-full h-full object-contain" loading="lazy" width="48" height="48">
                                </div>
                                @else
                                <div class="w-12 h-12 mb-3 bg-primary-50 text-primary-700 rounded-xl flex items-center justify-center border border-primary-100">
                                    <svg class="w-6 h-6" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                @endif
                                <p class="text-slate-900 font-bold text-xs sm:text-sm leading-snug">{{ $facility->name }}</p>
                            </div>
                            @endforeach
                        </div>
                    </section>
                    @endif

                    {{-- 5. Aksesibilitas (Clean Divided List — Distinct from Card Grid) --}}
                    @if($housing->accessPoints->count() > 0)
                    <section id="akses" class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 scroll-mt-32">
                        <div class="flex items-center justify-between flex-wrap gap-4 mb-6 pb-4 border-b border-slate-100">
                            <div>
                                <span class="text-xs font-bold uppercase tracking-wider text-primary-700 block mb-1">Aksesibilitas</span>
                                <h2 class="text-2xl font-bold text-slate-900 leading-tight">Waktu Tempuh ke Fasilitas Publik</h2>
                            </div>

                            @if($housing->location_url)
                            <a href="{{ $housing->location_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 min-h-[44px] text-xs sm:text-sm font-bold text-primary-700 hover:text-primary-800 bg-primary-50 hover:bg-primary-100 px-4 py-2 rounded-xl border border-primary-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 transition">
                                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                                <span>Buka Rute Navigasi</span>
                            </a>
                            @endif
                        </div>

                        <ul class="divide-y divide-slate-200">
                            @foreach($housing->accessPoints->sortBy('order') as $accessPoint)
                            <li class="flex items-center justify-between gap-4 py-3.5 first:pt-0 last:pb-0">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-8 h-8 rounded-lg bg-slate-100 text-primary-700 flex items-center justify-center shrink-0 border border-slate-200">
                                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                                    </span>
                                    <span class="text-sm sm:text-base font-semibold text-slate-800 truncate">{{ $accessPoint->destination }}</span>
                                </div>
                                <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs sm:text-sm font-bold bg-slate-100 text-slate-900 border border-slate-200 shrink-0">
                                    {{ $accessPoint->duration_minutes }} Menit
                                </span>
                            </li>
                            @endforeach
                        </ul>
                    </section>
                    @endif

                    {{-- 6. Bank Rekanan KPR --}}
                    <section id="bank-kpr" class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 scroll-mt-32">
                        <div class="mb-4">
                            <span class="text-xs font-bold uppercase tracking-wider text-primary-700 block mb-1">Pembiayaan KPR</span>
                            <h2 class="text-2xl font-bold text-slate-900 leading-tight">Bank Rekanan Resmi</h2>
                        </div>

                        <p class="text-sm text-slate-600 mb-6 leading-relaxed">
                            Sulthan Property bermitra dengan bank BUMN dan Bank Daerah resmi untuk memfasilitasi pengajuan KPR Subsidi FLPP maupun KPR Komersil dengan pendampingan berkas hingga akad kredit.
                        </p>

                        @php
                            $partnerBanks = $housing->types->flatMap->bankPartners->unique('id');
                        @endphp

                        @if($partnerBanks->count() > 0)
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
                            @foreach($partnerBanks as $bank)
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex flex-col items-center justify-center text-center min-h-[88px]">
                                @if($bank->logo)
                                <img src="{{ get_image_url($bank->logo) }}" alt="KPR {{ $bank->name }}" class="max-h-9 max-w-full object-contain mb-2" loading="lazy" width="120" height="36">
                                @endif
                                <span class="text-xs font-bold text-slate-800">{{ $bank->name }}</span>
                            </div>
                            @endforeach
                        </div>
                        @else
                        <p class="text-sm text-slate-600 italic">Informasi bank rekanan tersedia melalui konsultasi tim marketing.</p>
                        @endif
                    </section>

                    {{-- 7. Tanya Jawab (FAQ Accordion — Accessible & High Contrast) --}}
                    <section id="faq" class="bg-white rounded-2xl border border-slate-200 overflow-hidden scroll-mt-32">
                        <div class="p-6 sm:p-8 pb-4 border-b border-slate-100">
                            <span class="text-xs font-bold uppercase tracking-wider text-primary-700 block mb-1">Informasi Konsumen</span>
                            <h2 class="text-2xl font-bold text-slate-900 leading-tight">Tanya Jawab (FAQ)</h2>
                        </div>

                        <div x-data="{ activeAccordion: null }" class="divide-y divide-slate-200">
                            @php
                                $faqs = [
                                    [
                                        'id' => 1,
                                        'q' => 'Berapa kisaran harga dan cicilan KPR di ' . $housing->name . '?',
                                        'a' => 'Harga unit di ' . $housing->name . ' ' . $priceDisplay . '. ' . ($minInstallment ? 'Estimasi angsuran KPR tersedia ' . $installmentDisplay . ' tergantung tenor dan skema pembiayaan yang dipilih.' : 'Simulasi angsuran KPR menyesuaikan uang muka (DP) dan tenor bank pilihan Anda.'),
                                    ],
                                    [
                                        'id' => 2,
                                        'q' => 'Bagaimana kepastian legalitas dan status sertifikat tanah?',
                                        'a' => 'Seluruh unit di ' . $housing->name . ' memiliki legalitas ' . $certificateLabel . ' untuk memberikan kepastian hukum saat proses akad kredit dan balik nama.',
                                    ],
                                    [
                                        'id' => 3,
                                        'q' => 'Apa saja syarat utama pengajuan KPR?',
                                        'a' => 'Syarat umum antara lain WNI berusia minimal 21 tahun atau sudah menikah, memiliki penghasilan tetap atau usaha berjalan, dan riwayat kredit lancar (SLIK OJK bersih). Untuk KPR Subsidi FLPP berlaku syarat belum pernah memiliki rumah dan batas penghasilan sesuai aturan pemerintah.',
                                    ],
                                    [
                                        'id' => 4,
                                        'q' => 'Bagaimana cara melakukan survei lokasi dan booking unit?',
                                        'a' => 'Anda dapat menghubungi tim marketing Sulthan Property melalui tombol WhatsApp di halaman ini. Tim kami siap mendampingi survei lokasi tanpa biaya serta membantu memilih kavling dan memeriksa kelengkapan berkas KPR.',
                                    ],
                                ];
                            @endphp

                            @foreach($faqs as $faq)
                            <div>
                                <button type="button"
                                        @click="activeAccordion = (activeAccordion === {{ $faq['id'] }} ? null : {{ $faq['id'] }})"
                                        :aria-expanded="(activeAccordion === {{ $faq['id'] }}).toString()"
                                        aria-controls="faq-panel-{{ $faq['id'] }}"
                                        class="w-full min-h-[56px] flex items-center justify-between gap-4 px-6 sm:px-8 py-4 text-left font-bold text-sm sm:text-base text-slate-900 bg-white hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-600 cursor-pointer transition">
                                    <span>{{ $faq['q'] }}</span>
                                    <svg class="w-5 h-5 text-slate-600 shrink-0 transition-transform duration-200" :class="activeAccordion === {{ $faq['id'] }} ? 'rotate-180' : ''" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="faq-panel-{{ $faq['id'] }}"
                                     x-show="activeAccordion === {{ $faq['id'] }}"
                                     x-collapse
                                     class="px-6 sm:px-8 pb-5 pt-1 text-sm text-slate-700 leading-relaxed bg-slate-50/60">
                                    {{ $faq['a'] }}
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </section>

                </div>

                {{-- Sidebar Column (1 col, Sticky) --}}
                <aside class="lg:col-span-1 space-y-6 lg:sticky lg:top-28">

                    {{-- Card Aksi & Informasi Pembelian --}}
                    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
                        <div class="mb-5 pb-5 border-b border-slate-100">
                            <span class="text-xs font-bold uppercase tracking-wider text-primary-700 block mb-1">Informasi Harga</span>
                            <div class="text-2xl font-black text-slate-900 leading-tight">
                                {{ $priceDisplay }}
                            </div>
                            <p class="text-xs sm:text-sm text-slate-600 mt-1">{{ $installmentDisplay }}</p>
                        </div>

                        @php
                            $leadMarketing = $rolledMarketing ?? ((isset($marketings) && $marketings->isNotEmpty()) ? $marketings->first() : null);
                            $waUrl = $leadMarketing ? $leadMarketing->whatsapp_link : 'https://wa.me/6287849759572';
                            $waText = urlencode("Halo Sulthan Property, saya berminat dengan perumahan " . $housing->name . " di " . $locationLabel . ". Mohon info ketersediaan unit dan simulasi angsuran.");
                        @endphp

                        <div class="space-y-3 mb-6">
                            <a href="{{ $waUrl }}?text={{ $waText }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="w-full min-h-[48px] inline-flex items-center justify-center gap-2 bg-emerald-700 hover:bg-emerald-800 text-white font-bold py-3 px-4 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 transition text-sm">
                                <svg class="w-5 h-5" aria-hidden="true" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                <span>Konsultasi WhatsApp Cepat</span>
                            </a>

                            <a href="{{ route('marketing.index') }}"
                               class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold py-2.5 px-4 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-900 focus-visible:ring-offset-2 transition text-xs sm:text-sm">
                                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                <span>Pilih Tim Marketing</span>
                            </a>

                            @if($housing->brochure_file)
                            <a href="{{ get_image_url($housing->brochure_file) }}"
                               download
                               target="_blank"
                               class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold py-2.5 px-4 rounded-xl border border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 transition text-xs sm:text-sm">
                                <svg class="w-4 h-4 text-slate-700" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Unduh Brosur Resmi (PDF)</span>
                            </a>
                            @else
                            <a href="{{ route('home') }}#contact-form"
                               class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold py-2.5 px-4 rounded-xl border border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 transition text-xs sm:text-sm">
                                <svg class="w-4 h-4 text-slate-700" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                <span>Minta Brosur Lengkap</span>
                            </a>
                            @endif
                        </div>

                        <div class="text-xs text-slate-700 bg-slate-50 border border-slate-200 p-3.5 rounded-xl space-y-1.5">
                            <div class="flex items-center justify-between">
                                <span>Layanan Survei:</span>
                                <span class="font-bold text-slate-900">Senin - Minggu</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span>Jam Operasional:</span>
                                <span class="font-bold text-slate-900">08.00 - 17.00 WIB</span>
                            </div>
                            <p class="text-slate-600 pt-1.5 border-t border-slate-200 leading-relaxed">Gratis konsultasi berkas &amp; survei lokasi bersama tim marketing resmi.</p>
                        </div>
                    </div>

                    {{-- Card Tim Marketing --}}
                    @if(isset($marketings) && $marketings->count() > 0)
                    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-sm font-bold text-slate-900">Tim Marketing Resmi</h3>
                            <a href="{{ route('marketing.index') }}" class="inline-flex items-center min-h-[36px] px-2 text-xs font-semibold text-primary-700 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 rounded">Lihat Semua</a>
                        </div>

                        <div class="space-y-3">
                            @foreach($marketings as $member)
                            <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if($member->photo)
                                    <img src="{{ get_image_url($member->photo) }}" alt="{{ $member->name }}" class="w-10 h-10 rounded-full object-cover border border-slate-300 shrink-0" loading="lazy" width="40" height="40">
                                    @else
                                    <div class="w-10 h-10 rounded-full bg-primary-100 text-primary-800 flex items-center justify-center font-bold text-sm shrink-0">
                                        {{ substr($member->name, 0, 1) }}
                                    </div>
                                    @endif
                                    <div class="min-w-0">
                                        <h4 class="text-xs sm:text-sm font-bold text-slate-900 leading-tight truncate">{{ $member->name }}</h4>
                                        <p class="text-xs text-slate-600 truncate">{{ $member->position ?: 'Property Consultant' }}</p>
                                    </div>
                                </div>

                                <a href="{{ $member->whatsapp_link }}?text={{ $waText }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   aria-label="Chat WhatsApp {{ $member->name }}"
                                   title="Chat WhatsApp {{ $member->name }}"
                                   class="inline-flex items-center justify-center w-11 h-11 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 transition">
                                    <svg class="w-5 h-5" aria-hidden="true" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                </a>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                </aside>

            </div>
        </div>
    </main>
    {{-- Full-Page Interactive Modal Denah Tata Ruang --}}
    <div x-show="isOpen"
         x-transition.opacity.duration.200ms
         style="display: none;"
         @click.self="close()"
         role="dialog"
         aria-modal="true"
         aria-labelledby="floorplan-modal-title"
         class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-xs p-2 sm:p-5 flex items-center justify-center">
        <div class="w-full max-w-6xl h-[92vh] bg-white rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden">
            {{-- Modal Header --}}
            <div class="px-4 sm:px-6 py-3.5 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div class="min-w-0">
                    <h3 id="floorplan-modal-title" class="text-sm sm:text-lg font-bold text-slate-900 truncate" x-text="title"></h3>
                    <p class="text-xs text-slate-600 truncate" x-text="specs"></p>
                </div>

                {{-- Toolbar Interaktif --}}
                <div class="flex items-center gap-1.5 sm:gap-2">
                    <button type="button"
                            @click="zoomOut()"
                            :disabled="scale <= minScale"
                            aria-label="Perkecil denah"
                            title="Perkecil"
                            class="inline-flex items-center justify-center w-10 h-10 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 transition">
                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/></svg>
                    </button>

                    <button type="button"
                            @click="resetView()"
                            title="Reset zoom ke 100%"
                            class="inline-flex items-center justify-center min-w-[58px] h-10 px-2.5 rounded-lg border border-slate-300 bg-slate-50 hover:bg-slate-100 text-xs font-bold text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 transition"
                            x-text="Math.round(scale * 100) + '%'">
                    </button>

                    <button type="button"
                            @click="zoomIn()"
                            :disabled="scale >= maxScale"
                            aria-label="Perbesar denah"
                            title="Perbesar"
                            class="inline-flex items-center justify-center w-10 h-10 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 transition">
                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    </button>

                    <button type="button"
                            @click="rotate()"
                            aria-label="Putar denah 90 derajat"
                            title="Putar 90°"
                            class="inline-flex items-center justify-center w-10 h-10 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 transition">
                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </button>

                    <button type="button"
                            @click="close()"
                            aria-label="Tutup modal denah"
                            title="Tutup (Esc)"
                            class="inline-flex items-center justify-center w-10 h-10 rounded-lg bg-slate-900 hover:bg-slate-800 text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-900 transition ml-1">
                        <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            {{-- Interactive Viewport --}}
            <div class="flex-1 relative overflow-hidden bg-slate-100 select-none flex items-center justify-center touch-none"
                 :class="scale > 1 ? (isDragging ? 'cursor-grabbing' : 'cursor-grab') : 'cursor-zoom-in'"
                 @wheel.prevent="onWheel($event)"
                 @dblclick="toggleZoom()"
                 @pointerdown="startDrag($event)"
                 @pointermove="onDrag($event)"
                 @pointerup="endDrag()"
                 @pointercancel="endDrag()">
                <img :src="src"
                     :alt="title"
                     draggable="false"
                     class="max-w-full max-h-full object-contain p-4 transition-transform duration-150 ease-out"
                     :class="isDragging ? '!transition-none' : ''"
                     :style="`transform: translate(${panX}px, ${panY}px) scale(${scale}) rotate(${rotation}deg);`">
            </div>

            {{-- Modal Footer --}}
            <div class="px-4 sm:px-6 py-2.5 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 shrink-0">
                <span>Scroll atau klik 2x untuk zoom • Geser gambar saat diperbesar • Tekan Esc untuk menutup</span>
                <div class="flex items-center gap-2">
                    <button type="button" @click="resetView()" class="font-semibold text-primary-700 hover:underline px-2 py-1 rounded">Reset Tampilan</button>
                    <button type="button" @click="close()" class="font-semibold text-slate-800 hover:bg-slate-200 bg-slate-100 border border-slate-300 px-3 py-1 rounded-lg transition">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@if(!empty($housing->siteplan_sip_id))
@push('scripts')
<script>
function siteplanViewer(sipId) {
    return {
        loading: true,
        error: false,
        data: null,
        hoveredBlok: null,
        tooltip: { x: 0, y: 0 },
        imgDimensions: { width: 1714, height: 2336 },
        init() {
            fetch('https://sip.sulthanproperty.com/api/public/siteplan/' + sipId)
                .then(res => {
                    if (!res.ok) throw new Error('Network error: ' + res.status);
                    return res.json();
                })
                .then(json => {
                    this.data = json;
                    this.loading = false;
                    this.$nextTick(() => {
                        this.syncDimensions();
                        this.renderSvg();
                        this.attachEvents();
                    });
                })
                .catch(err => {
                    console.warn('Gagal memuat API SIP siteplan:', err);
                    this.error = true;
                    this.loading = false;
                });
        },
        syncDimensions() {
            const img = this.$refs.siteplanImage;
            if (img && img.naturalWidth && img.naturalHeight) {
                this.imgDimensions = {
                    width: img.naturalWidth,
                    height: img.naturalHeight
                };
            }
        },
        onImgLoad(e) {
            if (e.target.naturalWidth && e.target.naturalHeight) {
                this.imgDimensions = {
                    width: e.target.naturalWidth,
                    height: e.target.naturalHeight
                };
            }
            this.renderSvg();
            this.attachEvents();
        },
        pathToPoints(path) {
            if (!path) return '';
            const nums = path.match(/-?[\d.]+/g);
            if (!nums || nums.length < 8) return '';
            return `${nums[0]},${nums[1]} ${nums[2]},${nums[3]} ${nums[4]},${nums[5]} ${nums[6]},${nums[7]}`;
        },
        getCenter(path) {
            if (!path) return { x: 0, y: 0 };
            const nums = path.match(/-?[\d.]+/g);
            if (!nums || nums.length < 8) return { x: 0, y: 0 };
            return {
                x: (parseFloat(nums[0]) + parseFloat(nums[2]) + parseFloat(nums[4]) + parseFloat(nums[6])) / 4,
                y: (parseFloat(nums[1]) + parseFloat(nums[3]) + parseFloat(nums[5]) + parseFloat(nums[7])) / 4
            };
        },
        isWhite(color) {
            return !color || color.toLowerCase() === '#ffffff' || color.toLowerCase() === '#fff' || color.toLowerCase() === 'white';
        },
        hexToRgba(hex, alpha) {
            if (!hex) return `rgba(239, 68, 68, ${alpha})`;
            const clean = hex.replace('#', '');
            const r = parseInt(clean.substring(0, 2), 16) || 239;
            const g = parseInt(clean.substring(2, 4), 16) || 68;
            const b = parseInt(clean.substring(4, 6), 16) || 68;
            return `rgba(${r}, ${g}, ${b}, ${alpha})`;
        },
        renderSvg() {
            const svg = this.$refs.svgOverlay;
            if (!svg || !this.data || !this.data.bloks) return;

            const width = this.imgDimensions.width;
            const height = this.imgDimensions.height;
            svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
            svg.setAttribute('preserveAspectRatio', 'none');

            const fontSize = Math.max(12, Math.round(width * 0.012));
            let html = '';

            this.data.bloks.forEach(blok => {
                const points = this.pathToPoints(blok.svg_path);
                if (!points) return;

                const isHovered = this.hoveredBlok && this.hoveredBlok.id === blok.id;
                const color = blok.status_warna || (blok.status_id === 1 ? '#ffffff' : '#ef4444');
                const isTersedia = this.isWhite(color);

                const fill = isHovered
                    ? (isTersedia ? 'rgba(255, 255, 255, 0.95)' : this.hexToRgba(color, 0.85))
                    : (isTersedia ? 'rgba(255, 255, 255, 0.50)' : this.hexToRgba(color, 0.60));

                const stroke = isHovered ? '#0f172a' : (isTersedia ? '#047857' : color);
                const strokeWidth = isHovered ? 2.5 : 1.5;
                const center = this.getCenter(blok.svg_path);

                html += `
                    <g class="cursor-pointer" data-blok-id="${blok.id}">
                        <polygon points="${points}"
                                 fill="${fill}"
                                 stroke="${stroke}"
                                 stroke-width="${strokeWidth}"
                                 stroke-linejoin="round"
                                 style="transition: all 0.15s ease;" />
                        <text x="${center.x}" y="${center.y + (fontSize * 0.35)}"
                              text-anchor="middle"
                              font-weight="800"
                              font-size="${fontSize}px"
                              fill="#0f172a"
                              style="font-family: inherit; paint-order: stroke; stroke: #ffffff; stroke-width: 3px; stroke-linejoin: round; pointer-events: none; user-select: none;">
                            ${blok.nama}
                        </text>
                    </g>
                `;
            });

            svg.innerHTML = html;
        },
        attachEvents() {
            const svg = this.$refs.svgOverlay;
            if (!svg) return;

            const handleEvent = (e) => {
                const group = e.target.closest('g[data-blok-id]');
                if (!group) {
                    if (e.type === 'mouseleave') {
                        this.hoveredBlok = null;
                        this.renderSvg();
                    }
                    return;
                }
                const id = parseInt(group.getAttribute('data-blok-id'));
                const blok = this.data.bloks.find(b => b.id === id);
                if (blok && (!this.hoveredBlok || this.hoveredBlok.id !== blok.id)) {
                    this.hoveredBlok = blok;
                    this.renderSvg();
                }

                if (blok && this.$refs.siteplanContainer) {
                    const rect = this.$refs.siteplanContainer.getBoundingClientRect();
                    const clientX = e.clientX || (e.touches && e.touches[0]?.clientX) || 0;
                    const clientY = e.clientY || (e.touches && e.touches[0]?.clientY) || 0;
                    this.tooltip = {
                        x: Math.min(Math.max(10, clientX - rect.left), rect.width - 220),
                        y: Math.max(10, clientY - rect.top - 100)
                    };
                }
            };

            svg.onmousemove = handleEvent;
            svg.onmouseleave = handleEvent;
            svg.onclick = handleEvent;
            svg.ontouchstart = (e) => {
                if (e.touches && e.touches[0]) handleEvent(e.touches[0]);
            };
        }
    };
}
</script>
@endpush
@endif

@push('scripts')
<script>
function floorPlanModal() {
    return {
        isOpen: false,
        src: '',
        title: '',
        specs: '',
        scale: 1,
        minScale: 0.75,
        maxScale: 3.5,
        rotation: 0,
        panX: 0,
        panY: 0,
        isDragging: false,
        dragStartX: 0,
        dragStartY: 0,
        open(payload) {
            this.src = payload.src || '';
            this.title = payload.title || 'Denah Tata Ruang';
            this.specs = payload.specs || '';
            this.resetView();
            this.isOpen = true;
            document.body.classList.add('overflow-hidden');
        },
        close() {
            if (!this.isOpen) return;
            this.isOpen = false;
            this.isDragging = false;
            document.body.classList.remove('overflow-hidden');
        },
        resetView() {
            this.scale = 1;
            this.rotation = 0;
            this.panX = 0;
            this.panY = 0;
        },
        zoomIn() {
            this.scale = Math.min(this.maxScale, +(this.scale + 0.25).toFixed(2));
        },
        zoomOut() {
            this.scale = Math.max(this.minScale, +(this.scale - 0.25).toFixed(2));
            if (this.scale <= 1) {
                this.panX = 0;
                this.panY = 0;
            }
        },
        toggleZoom() {
            if (this.scale > 1) {
                this.scale = 1;
                this.panX = 0;
                this.panY = 0;
            } else {
                this.scale = 2;
            }
        },
        rotate() {
            this.rotation = (this.rotation + 90) % 360;
        },
        onWheel(e) {
            if (e.deltaY < 0) {
                this.zoomIn();
            } else {
                this.zoomOut();
            }
        },
        startDrag(e) {
            if (this.scale <= 1) return;
            this.isDragging = true;
            this.dragStartX = e.clientX - this.panX;
            this.dragStartY = e.clientY - this.panY;
            e.currentTarget.setPointerCapture?.(e.pointerId);
        },
        onDrag(e) {
            if (!this.isDragging) return;
            this.panX = e.clientX - this.dragStartX;
            this.panY = e.clientY - this.dragStartY;
        },
        endDrag() {
            this.isDragging = false;
        }
    };
}
</script>
@endpush
