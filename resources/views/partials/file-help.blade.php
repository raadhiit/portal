{{-- Dipakai hanya di halaman error/404: berkas gagal dibuka + kontak HR (site settings) --}}
@php
    $hrEmail = $site['hr_contact_email'] ?? null;
    $hrPhone = $site['hr_contact_phone'] ?? null;
@endphp
<p class="help"><svg aria-hidden="true"><use href="#i-info"/></svg>Berkas tidak terbuka? Hubungi HR{{ $hrEmail || $hrPhone ? ':' : '.' }}
  @if ($hrEmail)<a href="mailto:{{ $hrEmail }}">{{ $hrEmail }}</a>@endif
  @if ($hrEmail && $hrPhone) atau @endif
  @if ($hrPhone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $hrPhone) }}">{{ $hrPhone }}</a>@endif
</p>
