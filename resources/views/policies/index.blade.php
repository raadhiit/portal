@extends('layouts.app')
@section('title', 'HR Policy')
@section('content')
<section class="sec" data-sec="pol-all" aria-labelledby="h-pol-all">
  @include('partials.section-head', ['id' => 'pol-all', 'tag' => 'h1', 'title' => 'HR Policy', 'hint' => 'Aturan kepegawaian yang berlaku saat ini. Cari berdasarkan judul atau kategori, lalu buka PDF-nya.'])

  <form action="{{ route('policies.index') }}" method="get" role="search" class="pol-f" style="margin-bottom:16px">
    @if ($kategori)<input type="hidden" name="kategori" value="{{ $kategori }}">@endif
    <label class="search" for="q"><svg aria-hidden="true"><use href="#i-search"/></svg><span class="sr">Cari kebijakan</span><input id="q" name="q" type="search" value="{{ $q }}" placeholder="Cari judul atau kategori" autocomplete="off" maxlength="100"></label>
    <button class="btn" type="submit">Cari</button>
  </form>

  @if (count($categories))
    <ul class="chips" aria-label="Kategori">
      <li><a class="chip" href="{{ route('policies.index', array_filter(['q' => $q])) }}" @if (! $kategori) aria-current="true" @endif>Semua</a></li>
      @foreach ($categories as $c)
        <li><a class="chip" href="{{ route('policies.index', array_filter(['kategori' => $c['slug'], 'q' => $q])) }}" @if ($kategori === $c['slug']) aria-current="true" @endif>{{ $c['name'] }}</a></li>
      @endforeach
    </ul>
  @endif

  <div class="card @if (count($documents)) docs @endif" aria-live="polite">
    @forelse ($documents as $doc)
      @php $ed = \Illuminate\Support\Carbon::parse($doc['effective_date'])->locale('id'); @endphp
      <article class="doc">
        <div>
          <h3 class="clamp2">{{ $doc['title'] }}</h3>
          <div class="meta"><span>{{ $doc['category'] }}</span><i aria-hidden="true"></i><span class="pt">{{ $doc['entity'] ?? 'Semua PT' }}</span><i aria-hidden="true"></i><span>Berlaku {{ $ed->translatedFormat('j M Y') }}</span><i aria-hidden="true"></i><span class="num">PDF {{ \Illuminate\Support\Number::fileSize($doc['size'], 1) }}</span></div>
        </div>
        <a class="btn" href="{{ route('files.document', $doc['version_id']) }}" target="_blank" rel="noopener noreferrer"><svg aria-hidden="true"><use href="#i-file"/></svg>Buka PDF<span class="sr">: {{ $doc['title'] }} (tab baru)</span></a>
      </article>
    @empty
      @if ($q !== '' && $q !== null)
        @include('partials.empty', ['title' => 'Tidak ada hasil untuk “'.$q.'”.', 'text' => 'Coba kata lain, atau pilih salah satu kategori.', 'link' => route('policies.index'), 'linkLabel' => 'Hapus pencarian'])
      @else
        @include('partials.empty', ['title' => 'Belum ada dokumen.', 'text' => 'Dokumen HR Policy yang berlaku akan muncul di sini.'])
      @endif
    @endforelse
  </div>

  @if (count($documents))
    @include('partials.file-help')
  @endif
</section>
@endsection
