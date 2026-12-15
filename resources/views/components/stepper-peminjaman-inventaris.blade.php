@props(['peminjaman'])

@php
    $aktif = $peminjaman->status?->langkahStepper() ?? 1;
    $langkah = [
        ['nomor' => 1, 'judul' => 'Diajukan', 'deskripsi' => 'Form, berkas, selfie'],
        ['nomor' => 2, 'judul' => 'Dipinjam', 'deskripsi' => 'Setelah verifikasi 1'],
        ['nomor' => 3, 'judul' => 'Dikembalikan', 'deskripsi' => 'Selfie pengembalian'],
        ['nomor' => 4, 'judul' => 'Selesai', 'deskripsi' => 'Setelah verifikasi 2'],
    ];
@endphp

<div {{ $attributes->class(['p-4 rounded-2xl bg-white border border-[#C9C5BE]']) }}>
    <x-stepper :langkah="$langkah" :langkah-aktif="$aktif" />
</div>
