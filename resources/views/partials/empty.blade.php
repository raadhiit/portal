{{-- $title, optional $text, $link (url), $linkLabel --}}
<div class="empty">
  <b>{{ $title }}</b>
  @isset($text){{ $text }}@endisset
  @isset($link) <a href="{{ $link }}">{{ $linkLabel ?? 'Lihat semua' }}</a>@endisset
</div>
