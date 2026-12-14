<?php

namespace Tests\Feature;

use App\Support\UrutanTabel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class UrutanTabelTest extends TestCase
{
    public function test_terapkan_menggunakan_whitelist_dan_arah_asc(): void
    {
        $request = Request::create('/tes', 'GET', ['sort' => 'nama', 'dir' => 'asc']);

        $query = Mockery::mock(Builder::class);
        $query->shouldReceive('orderBy')
            ->once()
            ->with('nama', 'asc')
            ->andReturnSelf();

        $hasil = UrutanTabel::terapkan($query, $request, [
            'nama' => 'nama',
            'dibuat' => 'created_at',
        ], 'dibuat', 'desc');

        $this->assertSame($query, $hasil);
    }

    public function test_terapkan_jatuh_ke_bawaan_bila_kolom_tidak_diizinkan(): void
    {
        $request = Request::create('/tes', 'GET', ['sort' => 'injection', 'dir' => 'asc']);

        $query = Mockery::mock(Builder::class);
        $query->shouldReceive('orderBy')
            ->once()
            ->with('created_at', 'desc')
            ->andReturnSelf();

        UrutanTabel::terapkan($query, $request, [
            'nama' => 'nama',
            'dibuat' => 'created_at',
        ], 'dibuat', 'desc');
    }

    public function test_url_toggle_asc_desc_untuk_kolom_sama(): void
    {
        $request = Request::create('/akun', 'GET', ['sort' => 'nama', 'dir' => 'asc', 'q' => 'frs']);

        $url = UrutanTabel::url('nama', $request);

        $this->assertStringContainsString('sort=nama', $url);
        $this->assertStringContainsString('dir=desc', $url);
        $this->assertStringContainsString('q=frs', $url);
    }

    public function test_aria_sort_mengembalikan_ascending_descending_atau_none(): void
    {
        $aktif = Request::create('/akun', 'GET', ['sort' => 'nama', 'dir' => 'asc']);
        $this->assertSame('ascending', UrutanTabel::ariaSort('nama', $aktif));
        $this->assertSame('none', UrutanTabel::ariaSort('email', $aktif));

        $desc = Request::create('/akun', 'GET', ['sort' => 'nama', 'dir' => 'desc']);
        $this->assertSame('descending', UrutanTabel::ariaSort('nama', $desc));
    }
}
