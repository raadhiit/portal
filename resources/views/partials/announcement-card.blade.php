{{-- $a = announcementCard, optional $full (tampilkan tahun) --}}
@php $d = \Illuminate\Support\Carbon::parse($a['date'])->locale('id'); @endphp
<a class="li" href="{{ $a['url'] }}">
  <div class="dt num"><time datetime="{{ $d->toDateString() }}">{{ $d->format('d') }}<small>{{ mb_strtoupper($d->translatedFormat('M')) }}</small>@if (! empty($full))<small>{{ $d->format('Y') }}</small>@endif</time></div>
  <div>
    <h3 class="clamp2">{{ $a['title'] }}</h3>
    <p class="ex clamp2">{{ $a['excerpt'] }}</p>
    <div class="meta"><span>{{ $a['sender_unit'] }}</span><i aria-hidden="true"></i><span class="pt">{{ $a['entity'] ?? 'Semua PT' }}</span></div>
  </div>
  <svg class="go" aria-hidden="true"><use href="#i-chev"/></svg>
</a>
