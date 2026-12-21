@extends('layouts.app')
@section('title', 'Direktori Karyawan')
@push('meta')
<meta name="robots" content="noindex">
@endpush
@section('content')
<section class="sec directory" data-sec="directory" aria-labelledby="h-directory">
  @include('partials.section-head', ['id' => 'directory', 'tag' => 'h1', 'title' => 'Direktori Karyawan', 'hint' => 'Cari rekan kerja, lalu salin alamat emailnya.'])
  <label class="search" for="employee-search">
    <svg aria-hidden="true"><use href="#i-search"/></svg>
    <span class="sr">Cari nama atau email karyawan</span>
    <input id="employee-search" type="search" data-url="{{ route('directory.search') }}" placeholder="Cari nama atau email karyawan" autocomplete="off" maxlength="255" aria-describedby="directory-status">
  </label>
  <noscript>Aktifkan JavaScript untuk mencari karyawan.</noscript>
  <p id="directory-status" role="status" tabindex="-1"></p>
  <div class="card docs" id="directory-results" hidden></div>
  <nav class="pager" id="directory-pager" aria-label="Halaman direktori" hidden>
    <button type="button" class="btn ghost" id="directory-prev">Sebelumnya</button>
    <span aria-current="page"></span>
    <button type="button" class="btn ghost" id="directory-next">Berikutnya</button>
  </nav>
  <template id="employee-row">
    <article class="doc">
      <span class="initials" aria-hidden="true"></span>
      <div><h2></h2><span class="email"></span></div>
      <button class="btn ghost" type="button">Salin</button>
    </article>
  </template>
</section>
<script src="{{ asset('js/directory.js') }}?v={{ filemtime(public_path('js/directory.js')) }}" defer></script>
@endsection
