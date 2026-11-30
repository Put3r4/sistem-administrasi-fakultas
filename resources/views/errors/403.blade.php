@extends('errors.layout')

@php
    $pengguna = auth()->user();
    $peranNama = $pengguna ? \App\Support\MenuHelper::namaPeranAktif() : null;
@endphp

@section('title', '403 Akses Ditolak')
@section('kode', '403')
@section('judul', 'Akses Tidak Diizinkan')

@section('ikon')
<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
</svg>
@endsection

@section('pesan')
{{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses atau otorisasi untuk membuka halaman ini. Silakan hubungi Super Admin jika membutuhkan peningkatan wewenang.' }}
@endsection

@section('tombol')
<a 
    href="{{ url()->previous() ?: route('dasbor') }}" 
    class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors flex items-center justify-center gap-1.5 shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
>
    <svg class="w-4 h-4 text-[#66625C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
    <span>Halaman Sebelumnya</span>
</a>

<a 
    href="{{ route('dasbor') }}" 
    class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors flex items-center justify-center gap-1.5 shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
>
    <span>Kembali ke Dasbor{{ $peranNama ? " ({$peranNama})" : '' }}</span>
</a>
@endsection
