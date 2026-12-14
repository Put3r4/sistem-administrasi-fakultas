@props([
    'daftarLayanan',
])

@php
    $urut = request('urut') === 'terlama' ? 'terlama' : 'terbaru';
    $adaSaringan = request()->anyFilled(['cari', 'kategori', 'status', 'layanan', 'dari', 'sampai']);
    $kelasBidang = 'w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]';
@endphp

<form
    method="GET"
    action="{{ url()->current() }}"
    {{ $attributes->merge(['class' => 'bg-white rounded-2xl border border-[#C9C5BE] p-3.5 shadow-xs']) }}
>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-8 items-end">
        <div class="min-w-0 sm:col-span-2">
            <label for="cari-arsip" class="block text-[11px] font-semibold text-[#66625C] mb-1">Kata kunci</label>
            <input id="cari-arsip" type="search" name="cari" value="{{ request('cari') }}" placeholder="Nomor surat, tiket, nama, NIM..." class="{{ $kelasBidang }}">
        </div>

        <div class="min-w-0">
            <label for="kategori-arsip" class="block text-[11px] font-semibold text-[#66625C] mb-1">Kategori</label>
            <select id="kategori-arsip" name="kategori" onchange="this.form.requestSubmit()" class="{{ $kelasBidang }}">
                <option value="">Semua kategori</option>
                @foreach(\App\Enums\KategoriNomorSurat::cases() as $kategori)
                    <option value="{{ $kategori->value }}" @selected(request('kategori') === $kategori->value)>{{ $kategori->label() }}</option>
                @endforeach
            </select>
        </div>

        <div class="min-w-0">
            <label for="layanan-arsip" class="block text-[11px] font-semibold text-[#66625C] mb-1">Jenis dokumen</label>
            <select id="layanan-arsip" name="layanan" onchange="this.form.requestSubmit()" class="{{ $kelasBidang }}">
                <option value="">Semua jenis</option>
                @foreach($daftarLayanan as $layanan)
                    <option value="{{ $layanan->id }}" @selected((string) request('layanan') === (string) $layanan->id)>{{ $layanan->nama }}</option>
                @endforeach
            </select>
        </div>

        <div class="min-w-0">
            <label for="status-arsip" class="block text-[11px] font-semibold text-[#66625C] mb-1">Status</label>
            <select id="status-arsip" name="status" onchange="this.form.requestSubmit()" class="{{ $kelasBidang }}">
                <option value="">Semua status</option>
                <option value="Sah" @selected(request('status') === 'Sah')>Sah</option>
                <option value="Dibatalkan" @selected(request('status') === 'Dibatalkan')>Dibatalkan</option>
            </select>
        </div>

        <div class="min-w-0">
            <label for="urut-arsip" class="block text-[11px] font-semibold text-[#66625C] mb-1">Urutan</label>
            <select id="urut-arsip" name="urut" onchange="this.form.requestSubmit()" class="{{ $kelasBidang }}">
                <option value="terbaru" @selected($urut === 'terbaru')>Terbaru</option>
                <option value="terlama" @selected($urut === 'terlama')>Terlama</option>
            </select>
        </div>

        <div class="min-w-0">
            <label for="dari-arsip" class="block text-[11px] font-semibold text-[#66625C] mb-1">Terbit dari</label>
            <input id="dari-arsip" type="text" name="dari" value="{{ request('dari') }}" x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el)" onchange="this.form.requestSubmit()" class="{{ $kelasBidang }}">
        </div>

        <div class="min-w-0">
            <label for="sampai-arsip" class="block text-[11px] font-semibold text-[#66625C] mb-1">Terbit sampai</label>
            <input id="sampai-arsip" type="text" name="sampai" value="{{ request('sampai') }}" x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el)" onchange="this.form.requestSubmit()" class="{{ $kelasBidang }}">
        </div>

        <div class="min-w-0 flex flex-wrap items-center gap-2 sm:col-span-2 lg:col-span-4 xl:col-span-1">
            <button type="submit" class="min-h-[40px] px-4 py-1.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">Cari</button>
            @if($adaSaringan || $urut === 'terlama')
                <a href="{{ url()->current() }}" class="min-h-[40px] inline-flex items-center px-3.5 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-[#191919] hover:bg-[#E8E5DF]">Atur ulang</a>
            @endif
        </div>
    </div>
</form>
