{{-- Pesan jika PDF/lampiran gagal dibuka + kontak HR (dari site settings) --}}
@php
    $hrEmail = $site['hr_contact_email'] ?? null;
    $hrPhone = $site['hr_contact_phone'] ?? null;
@endphp
<p class="help"><svg aria-hidden="true"><use href="#i-info"/></svg>Berkas tidak terbuka? Muat ulang halaman, atau
  @if ($hrEmail || $hrPhone)
    hubungi HR:
    @if ($hrEmail)<a href="mailto:{{ $hrEmail }}">{{ $hrEmail }}</a>@endif
    @if ($hrEmail && $hrPhone) atau @endif
    @if ($hrPhone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $hrPhone) }}">{{ $hrPhone }}</a>@endif
  @else
    hubungi HR.
  @endif
</p>
