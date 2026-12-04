{{-- Header bersama untuk halaman Produk, Berita, Kontak. Param: $cur (products|news|contact), $brand ('img'|'logo') --}}
@php $brand = $brand ?? 'img'; $cur = $cur ?? ''; @endphp
<script>(function(){var d=document.documentElement;if(/Android.+Mobile|iPhone|iPod/i.test(navigator.userAgent))d.classList.add('hdr-phone');requestAnimationFrame(function(){requestAnimationFrame(function(){d.classList.add('hdr-ready')})})})();</script>
<header id="siteHeader">
  <div class="wrap nav">
    @if ($brand === 'logo')
      <a class="logo" href="{{ url('/') }}"><span class="logo-icon"></span>NEW ARMADA</a>
    @else
      <a class="brand" href="{{ url('/') }}" aria-label="New Armada">
        <img class="site-logo-horizontal" src="{{ \App\Models\Setting::headerLogoUrl() }}" alt="New Armada" width="200" height="28">
        <span class="brand-word" aria-hidden="true"><span class="brand-word-in"><img src="{{ asset('img/armada-wordmark.png') }}" alt="" width="180" height="30"></span></span>
      </a>
    @endif
    <nav>
      <div class="nav-links"><div class="nav-links-in"><div class="nav-links-row">
        <a href="{{ url('/') }}#produk" @class(['cur' => $cur === 'products'])>{{ __('site.products') }}</a>
        <a href="{{ url('/') }}#unit">{{ __('site.business_unit') }}</a>
        <a href="{{ route('news.index') }}" @class(['cur' => $cur === 'news'])>{{ __('site.news') }}</a>
        <a href="{{ url('/') }}#plant">{{ __('site.location') }}</a>
      </div></div></div>
      <a href="{{ route('about') }}" @class(['nav-about', 'cur' => $cur === 'about'])>{{ __('site.about_us') }}</a>
      <x-lang-switcher />
      <a class="btn btn-red" href="{{ url('/kontak') }}">{{ __('site.contact_us') }}</a>
    </nav>
  </div>
</header>
<script src="{{ asset('js/public-header.js') }}?v={{ @filemtime(public_path('js/public-header.js')) }}" defer></script>
