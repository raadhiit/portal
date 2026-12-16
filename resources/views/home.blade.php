@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
<h1 class="sr">{{ $site['name'] ?? 'Portal Karyawan' }}</h1>

@if (count($featured))
<section class="car" data-car aria-roledescription="carousel" aria-label="Informasi terbaru">
  <div class="car-t" tabindex="0" aria-live="off" aria-label="Pengumuman unggulan">
    @foreach ($featured as $a)
      @php $d = \Illuminate\Support\Carbon::parse($a['date'])->locale('id'); @endphp
      <article class="slide s{{ ($loop->index % 3) + 1 }}" role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} dari {{ $loop->count }}">
        <span class="tagl"><svg aria-hidden="true"><use href="#i-pin"/></svg>Disematkan &middot; {{ $a['sender_unit'] }} &middot; {{ $d->translatedFormat('j M') }}</span>
        <h3 class="clamp2">{{ $a['title'] }}</h3>
        <p class="clamp2">{{ $a['excerpt'] }}</p>
        <a class="cta" href="{{ $a['url'] }}">Baca selengkapnya <span aria-hidden="true">&nbsp;&rarr;</span><span class="sr">: {{ $a['title'] }}</span></a>
      </article>
    @endforeach
  </div>
  @if (count($featured) > 1)
    <div class="car-nav" hidden>
      <button type="button" class="car-prev" aria-label="Sebelumnya"><svg aria-hidden="true" style="transform:rotate(90deg)"><use href="#i-down"/></svg></button>
      <button type="button" class="car-next" aria-label="Berikutnya"><svg aria-hidden="true" style="transform:rotate(-90deg)"><use href="#i-down"/></svg></button>
    </div>
    <div class="car-ft" hidden>
      <span class="car-lab">1 dari {{ count($featured) }}</span><div class="dots"></div>
      <button type="button" class="car-pp" aria-label="Jeda carousel otomatis"><svg aria-hidden="true"><use href="#i-pause"/></svg><span>Jeda</span></button>
    </div>
  @endif
</section>
@endif

<section class="sec" data-sec="apps" aria-labelledby="h-apps">
  @include('partials.section-head', ['id' => 'apps', 'title' => 'Aplikasi', 'hint' => 'Pintasan ke aplikasi kantor. Klik satu aplikasi, dan akan terbuka di tab baru.'])
  @if (count($apps))
    <div class="apps">
      @foreach ($apps as $app)
        @include('partials.app-card', ['app' => $app, 'i' => $loop->index])
      @endforeach
    </div>
  @else
    <div class="card">@include('partials.empty', ['title' => 'Belum ada aplikasi.', 'text' => 'Daftar aplikasi akan muncul di sini.'])</div>
  @endif
</section>

<div class="cols">
  <section class="sec" data-sec="ann" aria-labelledby="h-ann">
    @include('partials.section-head', ['id' => 'ann', 'title' => 'Pengumuman', 'hint' => 'Kabar resmi dari perusahaan. Yang bertanda Disematkan paling penting, baca dulu.', 'more' => route('announcements.index')])
    <div class="card @if (count($latest)) list @endif">
      @forelse ($latest as $a)
        @include('partials.announcement-card', ['a' => $a])
      @empty
        @include('partials.empty', ['title' => 'Belum ada pengumuman.', 'text' => 'Pengumuman terbaru dari perusahaan akan muncul di sini.'])
      @endforelse
    </div>
  </section>

  <section class="sec" data-sec="pol" aria-labelledby="h-pol">
    @include('partials.section-head', ['id' => 'pol', 'title' => 'HR Policy', 'hint' => 'Aturan kepegawaian seperti cuti dan benefit. Cari kata kunci atau pilih kategori.'])
    <div class="card pol">
      <form action="{{ route('policies.index') }}" method="get" role="search" class="pol-f">
        <label class="search" for="q"><svg aria-hidden="true"><use href="#i-search"/></svg><span class="sr">Cari kebijakan</span><input id="q" name="q" type="search" placeholder="Cari kebijakan, contoh: cuti" autocomplete="off" maxlength="100"></label>
        <button class="btn" type="submit">Cari</button>
      </form>
      <div class="cats" id="cats">
        @foreach ($categories as $c)
          <a class="cat" href="{{ route('policies.index', ['kategori' => $c['slug']]) }}"><span class="ci"><svg aria-hidden="true"><use href="#i-{{ $c['icon_key'] }}"/></svg></span><span><b>{{ $c['name'] }}</b><small>{{ $c['documents_count'] }} dokumen</small></span><svg class="go" aria-hidden="true"><use href="#i-chev"/></svg></a>
        @endforeach
      </div>
      @if (! count($categories))
        @include('partials.empty', ['title' => 'Belum ada kategori.', 'text' => 'Kategori HR Policy akan muncul di sini.'])
      @endif
      <div class="empty" id="empty" hidden aria-live="polite"><b>Tidak ada hasil untuk &ldquo;<span id="eq"></span>&rdquo;.</b> Coba kata lain, atau pilih salah satu kategori.</div>
    </div>
  </section>
</div>
@endsection
