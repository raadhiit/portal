{{-- $title (satu kalimat pendek), optional $link (url), $linkLabel --}}
<div class="empty">
  <b>{{ $title }}</b>
  @isset($link)<a href="{{ $link }}">{{ $linkLabel ?? 'Lihat semua' }}</a>@endisset
</div>
