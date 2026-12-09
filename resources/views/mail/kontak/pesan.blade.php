<x-mail::message>
# Pesan Baru dari Portal Kontak FRS UTS

Terdapat pesan baru yang dikirim melalui halaman Kontak resmi Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa.

<x-mail::panel>
**Perihal / Keperluan:** {{ $perihal->label() }}  
**Nama Pengirim / PIC:** {{ $nama }}  
@if($instansi)
**Asal Instansi / Lembaga:** {{ $instansi }}  
@endif
**Alamat Surel (Reply-To):** {{ $surel }}  
**Waktu Kirim:** {{ now()->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA
</x-mail::panel>

## Isi Pesan / Rincian

{{ $pesan }}

---

Anda dapat membalas surel ini secara langsung untuk menghubungi **{{ $nama }}** di **{{ $surel }}**.

Hormat kami,  
Sistem Portal Fakultas Rekayasa Sistem UTS
</x-mail::message>
