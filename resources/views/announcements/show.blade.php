@extends('layouts.app')
@section('title', $announcement['title'])
@push('meta')
<meta name="description" content="{{ $announcement['excerpt'] }}">
<meta property="og:type" content="article">
<meta property="og:title" content="{{ $announcement['title'] }}">
<meta property="og:description" content="{{ $announcement['excerpt'] }}">
<meta property="og:url" content="{{ $announcement['url'] }}">
@endpush
@section('content')
@php $d = \Illuminate\Support\Carbon::parse($announcement['date'])->locale('id'); @endphp
<div>
  <a class="back" href="{{ route('announcements.index') }}">&larr; Semua pengumuman</a>
  <article class="card art">
    <div class="meta"><time datetime="{{ $d->toDateString() }}">{{ $d->translatedFormat('j F Y') }}</time><i aria-hidden="true"></i><span>{{ $announcement['sender_unit'] }}</span><i aria-hidden="true"></i><span class="pt">{{ $announcement['entity'] ?? 'Semua PT' }}</span></div>
    <h1>{{ $announcement['title'] }}</h1>
    <p class="lead">{{ $announcement['excerpt'] }}</p>
    @if (! empty($announcement['body']))
      <div class="body">{!! nl2br(e($announcement['body'])) !!}</div>
    @endif

    @if (! empty($announcement['attachments']))
      <h2>Lampiran</h2>
      <ul class="files card">
        @foreach ($announcement['attachments'] as $f)
          <li><a href="{{ $f['url'] }}" target="_blank" rel="noopener noreferrer"><svg aria-hidden="true"><use href="#i-file"/></svg><span class="nmf">{{ $f['name'] }}<span class="sr"> (buka di tab baru)</span></span><small class="num">{{ \Illuminate\Support\Number::fileSize($f['size'], 1) }}</small></a></li>
        @endforeach
      </ul>
      @include('partials.file-help')
    @endif
  </article>
</div>
@endsection
