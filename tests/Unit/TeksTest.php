<?php

namespace Tests\Unit;

use App\Support\OptionText;
use App\Support\Phone;
use App\Support\SearchText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TeksTest extends TestCase
{
    public function test_angka_ditulis_cara_indonesia(): void
    {
        $this->assertSame('Rp1.225.000', rupiah(1225000));
        $this->assertSame('08.30', jam('08:30:00'));
        $this->assertSame('4,8', angka(4.8, 1));
        $this->assertSame("Rp1,25\u{00A0}jt", rupiah_singkat(1_250_000));
        $this->assertSame("Rp40\u{00A0}rb", rupiah_singkat(40_000));
        $this->assertSame('Rp500', rupiah_singkat(500));
    }

    #[DataProvider('phones')]
    public function test_nomor_telepon_diseragamkan(string $typed, string $stored, string $shown): void
    {
        $this->assertSame($stored, Phone::normalize($typed));
        $this->assertSame($shown, Phone::display($typed));
        $this->assertTrue(Phone::isMobile($typed));
    }

    public static function phones(): array
    {
        return [
            ['0812 3456 7890', '6281234567890', '0812-3456-7890'], ['+62 812-3456-7890', '6281234567890', '0812-3456-7890'],
            ['81234567890', '6281234567890', '0812-3456-7890'], ['0888-0555-7312', '6288805557312', '0888-0555-7312'],
        ];
    }

    public function test_nomor_rumah_bukan_nomor_ponsel(): void
    {
        $this->assertFalse(Phone::isMobile('(031) 8431855'));
        $this->assertFalse(Phone::isMobile(''));
        $this->assertSame('', Phone::display(null));
    }

    public function test_racikan_hanya_menyebut_yang_berbeda_dari_biasanya(): void
    {
        $option = fn (string $group, string $name, bool $default = false) => compact('group', 'name', 'default');
        $this->assertSame('', OptionText::from(null));
        $this->assertSame('', OptionText::from([$option('Gula', 'Normal', true)]));
        $this->assertSame('Panas, gula sedikit, 2x espresso', OptionText::from([
            $option('Suhu', 'Panas'), $option('Gula', 'Sedikit'), $option('Tambahan', 'Espresso'), $option('Tambahan', 'Espresso'),
        ]));
        $this->assertSame('Tanpa gula, es sedikit', OptionText::from([$option('Gula', 'Tanpa gula'), $option('Es', 'Sedikit')]));
        // "Es krim" di kelompok Tambahan tidak ikut diberi awalan.
        $this->assertSame('Es krim', OptionText::from([$option('Tambahan', 'Es krim')]));
    }

    public function test_pencarian_menyamakan_ejaan(): void
    {
        $this->assertSame(SearchText::normalize('Ice Chocolate'), SearchText::normalize('es coklat'));
        $this->assertSame(['teh', 'leci'], SearchText::words('  Tea,  LYCHEE! '));
        $this->assertSame([], SearchText::words(null));
    }
}
