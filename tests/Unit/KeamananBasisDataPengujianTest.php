<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tests\TestCase as BaseAppTestCase;

class KeamananBasisDataPengujianTest extends TestCase
{
    /**
     * Memastikan hanya target basis data pengujian yang aman yang diizinkan oleh TestCase.
     */
    public function test_validasi_target_basis_data_pengujian(): void
    {
        $this->assertTrue(BaseAppTestCase::apakahTargetBasisDataPengujianAman('sqlite', ':memory:'));
        $this->assertTrue(BaseAppTestCase::apakahTargetBasisDataPengujianAman('sqlite', 'database/testing.sqlite'));
        $this->assertTrue(BaseAppTestCase::apakahTargetBasisDataPengujianAman('mysql', 'fakultas_test'));
        $this->assertTrue(BaseAppTestCase::apakahTargetBasisDataPengujianAman('mysql', 'fakultas_testing'));

        $this->assertFalse(BaseAppTestCase::apakahTargetBasisDataPengujianAman('mysql', 'fakultas'));
        $this->assertFalse(BaseAppTestCase::apakahTargetBasisDataPengujianAman('mysql', ':memory:'));
        $this->assertFalse(BaseAppTestCase::apakahTargetBasisDataPengujianAman('sqlite', 'database/database.sqlite'));
        $this->assertFalse(BaseAppTestCase::apakahTargetBasisDataPengujianAman('pgsql', 'fakultas'));
    }
}
