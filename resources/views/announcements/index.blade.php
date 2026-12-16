@extends('layouts.app')
@section('title', 'Pengumuman')
@section('content')
@php $pt = request('pt'); @endphp
<section class="sec" data-sec="ann-all" aria-labelledby="h-ann-all">
  @include('partials.section-head', ['id' => 'ann-all', 'tag' => 'h1', 'title' => 'Pengumuman', 'hint' => 'Arsip pengumuman resmi dari perusahaan, urut dari yang terbaru. Pilih PT untuk menyaring.'])

  @if (count($entities))
    <ul class="chips" aria-label="Saring menurut PT">
      <li><a class="chip" href="{{ route('announcements.index') }}" @if (! $pt) aria-current="true" @endif>Semua PT</a></li>
      @foreach ($entities as $e)
        <li><a class="chip" href="{{ route('announcements.index', ['pt' => $e['id']]) }}" @if ((string) $pt === (string) $e['id']) aria-current="true" @endif>{{ $e['name'] }}</a></li>
      @endforeach
    </ul>
  @endif

  <div class="card @if ($announcements->count()) list @endif">
    @forelse ($announcements as $a)
      @include('partials.announcement-card', ['a' => $a, 'full' => true])
    @empty
      @include('partials.empty', $pt
        ? ['title' => 'Belum ada pengumuman untuk PT ini.', 'link' => route('announcements.index'), 'linkLabel' => 'Lihat semua PT']
        : ['title' => 'Belum ada pengumuman.', 'text' => 'Pengumuman dari perusahaan akan muncul di sini.'])
    @endforelse
  </div>

  @if ($announcements->hasPages())
    <nav class="pager" aria-label="Halaman">
      <a class="btn ghost" @if ($announcements->previousPageUrl()) href="{{ $announcements->previousPageUrl() }}" rel="prev" @else aria-disabled="true" @endif>&larr; Sebelumnya</a>
      <span class="num">Halaman {{ $announcements->currentPage() }} dari {{ $announcements->lastPage() }}</span>
      <a class="btn ghost" @if ($announcements->nextPageUrl()) href="{{ $announcements->nextPageUrl() }}" rel="next" @else aria-disabled="true" @endif>Berikutnya &rarr;</a>
    </nav>
  @endif
</section>
@endsection
