@extends('layouts.app')
@section('title', 'Tidak ditemukan')
@section('content')
<div class="err">
  <h1>Halaman atau berkas tidak ditemukan</h1>
  <p>Tautan mungkin salah, atau berkas sudah tidak berlaku.</p>
  @include('partials.file-help')
  <p><a class="btn" href="{{ route('home') }}">Kembali ke Beranda</a></p>
</div>
@endsection
