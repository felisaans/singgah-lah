@extends('layouts.app')

@section('title', 'Singgah Lah · Moderasi')
@section('description', 'Moderasi ulasan Singgah Lah.')
@section('body_attrs') data-page="admin" @endsection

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
<div class="wrap auth">
 <h1><span data-l="id">Moderasi ulasan</span><span data-l="en">Review moderation</span></h1>
 <p class="conf"><span data-l="id">Menyembunyikan ulasan tidak memengaruhi cap paspor pemiliknya. Ulasan tersembunyi tidak tampil publik maupun dalam rata-rata.</span><span data-l="en">Hiding a review does not affect its owner's passport stamps. Hidden reviews are excluded from the public list and the average.</span></p>
 <div class="ad-filters"><label for="fEtape"><span data-l="id">Etape</span><span data-l="en">Stage</span></label><select id="fEtape"></select><label><input type="checkbox" id="fHidden"> <span data-l="id">Hanya yang tersembunyi</span><span data-l="en">Hidden only</span></label><span class="conf"><b id="adCount">0</b> <span data-l="id">ulasan</span><span data-l="en">reviews</span></span></div>
 <ul class="rv-list" id="adList"></ul>
</div>
</main>
<footer class="foot"><div class="wrap"><span data-l="id">Proyek tugas RPL 2. Harga dan jam buka cepat berubah.</span><span data-l="en">RPL 2 course project. Prices and opening hours change often.</span></div></footer>
@endsection
