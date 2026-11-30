@extends('errors.layout')

@section('title', '404 Halaman Tidak Ditemukan')
@section('kode', '404')
@section('judul', 'Halaman Tidak Ditemukan')

@section('ikon')
<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
</svg>
@endsection

@section('pesan')
Halaman atau alamat URL yang Anda tuju tidak tersedia, telah dipindahkan, atau sedang dalam tahap integrasi modul administrasi FRS UTS.
@endsection

@section('tombol')
<a 
    href="{{ route('beranda') }}" 
    class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors flex items-center justify-center gap-1.5 shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
>
    <svg class="w-4 h-4 text-[#66625C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
    <span>Kembali ke Beranda</span>
</a>

<a 
    href="{{ route('dasbor') }}" 
    class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors flex items-center justify-center gap-1.5 shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
>
    <span>Buka Dasbor Saya</span>
</a>
@endsection
