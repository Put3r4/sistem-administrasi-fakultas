@php
    $peranKode = \App\Support\MenuHelper::peranAktif();
    $peranFolder = match($peranKode) {
        'super_admin', 'super-admin' => 'super-admin',
        'admin_fakultas', 'admin-fakultas' => 'admin-fakultas',
        'mahasiswa' => 'mahasiswa',
        'dosen' => 'dosen',
        'dekan' => 'dekan',
        'wakil_dekan', 'wakil-dekan' => 'wakil-dekan',
        default => 'super-admin',
    };
@endphp
@include("dasbor.{$peranFolder}.index", ['isPratinjau' => $isPratinjau ?? false])
