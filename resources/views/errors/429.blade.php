@extends('errors.layout')

@section('title', '429 Terlalu Banyak Permintaan')
@section('kode', '429')
@section('judul', 'Terlalu Banyak Permintaan')

@section('ikon')
<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13 10V3L4 14h7v7l9-11h-7z"/>
</svg>
@endsection

@section('pesan')
Sistem mendeteksi terlalu banyak permintaan dari alamat IP Anda dalam waktu singkat. Mohon tunggu beberapa saat sebelum mencoba memuat kembali.
@endsection

@section('tombol')
<a 
    href="javascript:window.location.reload()" 
    class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors flex items-center justify-center gap-1.5 shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
>
    <svg class="w-4 h-4 text-[#66625C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
    <span>Coba Lagi Nanti</span>
</a>

<a 
    href="{{ route('beranda') }}" 
    class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors flex items-center justify-center gap-1.5 shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
>
    <span>Kembali ke Beranda</span>
</a>
@endsection
