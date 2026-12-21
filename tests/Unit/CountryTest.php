<?php

namespace Tests\Unit;

use App\Support\Country;
use PHPUnit\Framework\TestCase;

class CountryTest extends TestCase
{
    public function test_label_menampilkan_nama_negara_dalam_bahasa_indonesia(): void
    {
        $this->assertSame('Indonesia', Country::label('ID'));
        $this->assertSame('Indonesia', Country::label('id'));
        $this->assertSame('Belanda', Country::label('NL'));
        $this->assertSame('Polandia', Country::label('PL'));
        $this->assertSame('Jerman', Country::label('DE'));
        $this->assertSame('Amerika Serikat', Country::label('US'));
        $this->assertSame('Singapura', Country::label('SG'));
    }

    public function test_label_tidak_lagi_menghasilkan_varian_bahasa_asing(): void
    {
        $this->assertNotSame('Indonesië', Country::label('NL'));
        $this->assertNotSame('Indonezja', Country::label('PL'));
        $this->assertNotSame('Indonesien', Country::label('DE'));
    }

    public function test_nilai_khusus_dan_tidak_dikenal(): void
    {
        $this->assertSame('Lokal', Country::label('LOKAL'));
        $this->assertSame('Tidak diketahui', Country::label(null));
        $this->assertSame('Tidak diketahui', Country::label(''));
        $this->assertSame('XX', Country::label('XX'));
    }
}
