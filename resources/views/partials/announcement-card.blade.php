{{-- $a = announcementCard, optional $full (tampilkan tahun). excerpt dan sender_unit sengaja tidak dirender di daftar. --}}
@php $d = \Illuminate\Support\Carbon::parse($a['date'])->locale('id'); @endphp
<a class="li" href="{{ $a['url'] }}">
  <div class="dt num"><time datetime="{{ $d->toDateString() }}">{{ $d->format('d') }}<small>{{ mb_strtoupper($d->translatedFormat('M')) }}</small>@if (! empty($full))<small>{{ $d->format('Y') }}</small>@endif</time></div>
  <div>
    <h3 class="clamp2">{{ $a['title'] }}</h3>
    @if (! empty($a['entity']))<span class="pt">{{ $a['entity'] }}</span>@endif
  </div>
  <svg class="go" aria-hidden="true"><use href="#i-chev"/></svg>
</a>
