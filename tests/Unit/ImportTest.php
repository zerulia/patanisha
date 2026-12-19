<?php

namespace Tests\Unit;

use App\Reconciliation\Import\ImportException;
use App\Reconciliation\Import\MpesaCsvImporter;
use App\Reconciliation\Money;
use App\Reconciliation\Phone;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ImportTest extends TestCase
{
    private const HEADER = "Receipt No.,Completion Time,Transaction Status,Paid In,Other Party Info,A/C No.\n";

    private string $file;

    protected function setUp(): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'patanisha');
    }

    protected function tearDown(): void
    {
        unlink($this->file);
    }

    private function import(string $csv): array
    {
        file_put_contents($this->file, $csv);

        return (new MpesaCsvImporter)->read($this->file);
    }

    public function test_reads_completed_incoming_payments_below_a_preamble(): void
    {
        $payments = $this->import("Account,Example Ltd\n\n".self::HEADER
            ."r1,05-01-2026 10:30:00,Completed,\"450,000.00\",255600000001 - ASHA DUKA,INV1\n"
            ."r2,05-01-2026 10:31:00,Failed,\"450,000.00\",255600000001 - ASHA DUKA,INV1\n"
            ."r3,05-01-2026 10:32:00,Completed,,255600000001 - ASHA DUKA,\n");

        $this->assertCount(1, $payments);
        $this->assertSame(['R1', 45000000, '255600000001', 'ASHA DUKA', 'INV1'],
            [$payments[0]->receipt, $payments[0]->amount, $payments[0]->phone, $payments[0]->payer, $payments[0]->reference]);
    }

    public function test_repeated_row_counts_once_but_a_conflict_is_refused(): void
    {
        $row = "R1,05-01-2026 10:30:00,Completed,1000.00,255600000001 - ASHA,INV1\n";
        $this->assertCount(1, $this->import(self::HEADER.$row.$row));

        $this->expectException(ImportException::class);
        $this->import(self::HEADER.$row.str_replace('1000.00', '2000.00', $row));
    }

    public function test_impossible_date_is_refused(): void
    {
        $this->expectException(ImportException::class);
        $this->import(self::HEADER."R1,31-02-2026 10:30:00,Completed,1000.00,255600000001 - ASHA,INV1\n");
    }

    public function test_money_is_parsed_exactly(): void
    {
        $this->assertSame(45000050, Money::parse('450,000.50'));
        $this->assertSame('450,000.50', Money::format(45000050));

        $this->expectException(InvalidArgumentException::class);
        Money::parse('-100');
    }

    #[DataProvider('phones')]
    public function test_phones_are_normalised(string $input, ?string $expected): void
    {
        $this->assertSame($expected, Phone::normalise($input));
    }

    public static function phones(): array
    {
        return [
            ['0600 000 001', '255600000001'],
            ['+255600000001', '255600000001'],
            ['255600***001', null],
            ['12345', null],
        ];
    }
}
