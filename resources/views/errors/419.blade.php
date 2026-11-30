@extends('errors.layout')

@section('title', '419 Sesi Berakhir')
@section('kode', '419')
@section('judul', 'Sesi Keamanan Telah Kedaluwarsa')

@section('ikon')
<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
</svg>
@endsection

@section('pesan')
Sesi login atau token keamanan formulir (CSRF) Anda telah kedaluwarsa karena tidak ada aktivitas dalam waktu tertentu demi menjaga keamanan akun.
@endsection

@section('tombol')
<a 
    href="javascript:window.location.reload()" 
    class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors flex items-center justify-center gap-1.5 shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
>
    <svg class="w-4 h-4 text-[#66625C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
    <span>Muat Ulang Halaman</span>
</a>

<a 
    href="{{ route('login') }}" 
    class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors flex items-center justify-center gap-1.5 shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
>
    <span>Masuk Kembali</span>
</a>
@endsection
