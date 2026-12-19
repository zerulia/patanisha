<?php

namespace App\Reconciliation\Import;

use App\Reconciliation\Data\Invoice;
use App\Reconciliation\Money;
use App\Reconciliation\Phone;
use InvalidArgumentException;

final class InvoiceCsvImporter
{
    private const COLUMNS = ['invoice', 'customer', 'phones', 'amount', 'issued_on'];

    /** @return list<Invoice> */
    public function read(string $path): array
    {
        $invoices = [];

        foreach (CsvTable::read($path, self::COLUMNS) as $record => $row) {
            if (! preg_match('/^INV[\s\-_.#\/]*0*(\d+)$/i', $row['invoice'], $m)) {
                throw new ImportException("Record {$record}: invoice numbers must look like INV1043");
            }
            $number = 'INV'.$m[1];
            if (isset($invoices[$number])) {
                throw new ImportException("Record {$record}: {$number} appears twice");
            }

            $phones = [];
            foreach (array_filter(array_map('trim', explode(';', $row['phones']))) as $phone) {
                $phones[] = Phone::normalise($phone) ?? throw new ImportException("Record {$record}: invalid phone \"{$phone}\"");
            }

            try {
                $amount = Money::parse($row['amount']);
            } catch (InvalidArgumentException $e) {
                throw new ImportException("Record {$record}: {$e->getMessage()}");
            }
            if ($amount === 0) {
                throw new ImportException("Record {$record}: amount must be more than zero");
            }

            $invoices[$number] = new Invoice($number, $row['customer'], $phones, $amount, CsvTable::date($row['issued_on'], 'Y-m-d', $record));
        }

        return array_values($invoices);
    }
}
