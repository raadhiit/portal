{{-- $id, $title, $hint, optional: $tag (h1|h2), $more (url), $moreLabel --}}
@php $tag = $tag ?? 'h2'; @endphp
<div class="sec-h"><div>
  <div class="hrow"><{{ $tag }} id="h-{{ $id }}">{{ $title }}</{{ $tag }}><button type="button" class="info" aria-expanded="true" aria-controls="t-{{ $id }}" aria-label="Tampilkan atau sembunyikan penjelasan {{ $title }}"><svg aria-hidden="true"><use href="#i-down"/></svg></button></div>
  <div class="hint" id="t-{{ $id }}"><div class="hint-in"><p>{{ $hint }}</p></div></div>
</div>@isset($more)<a class="more" href="{{ $more }}">{{ $moreLabel ?? 'Lihat semua' }} <span aria-hidden="true">&rarr;</span></a>@endisset</div>
