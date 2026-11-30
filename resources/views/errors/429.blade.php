@extends('layouts.app')

@section('title', 'Singgah Lah · Terlalu banyak percobaan')
@section('description', 'Terlalu banyak percobaan')
@section('body_attrs') data-page="galat" data-kode="429" @endsection

@section('content')
<a class="skip" href="#main">Lompat ke isi / Skip to content</a>
<header class="bar"><div class="wrap">
 <a class="brand" href="{{ route('home', [], false) }}" aria-label="Singgah Lah"><i>SL</i><span>Singgah Lah</span></a>
 <nav aria-label="Utama">
  <a class="pill hide-s" href="{{ route('home', [], false) }}"><span data-l="id">Beranda</span><span data-l="en">Home</span></a>
  <button class="pill" type="button" data-setlang="id" aria-pressed="true">ID</button>
  <button class="pill" type="button" data-setlang="en" aria-pressed="false">EN</button>
 </nav></div></header>
<main id="main">
<div class="wrap auth" style="text-align:left">
 <div class="err-code" id="errCode">429</div>
 <h1 id="errTitle" style="margin-top:10px"></h1>
 <p id="errText" style="max-width:52ch"></p>
 <div class="rv-row"><a class="btn" href="{{ route('home', [], false) }}"><span data-l="id">Kembali ke peta</span><span data-l="en">Back to the map</span></a><button class="pill" type="button" data-open-auth="login"><span data-l="id">Masuk</span><span data-l="en">Sign in</span></button></div>
</div>
</main>
<footer class="foot"><div class="wrap"><span data-l="id">Proyek tugas RPL 2. Harga dan jam buka cepat berubah.</span><span data-l="en">RPL 2 course project. Prices and opening hours change often.</span></div></footer>
@endsection
