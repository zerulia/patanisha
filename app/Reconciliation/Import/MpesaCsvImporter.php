<?php

namespace App\Reconciliation\Import;

use App\Reconciliation\Data\Payment;
use App\Reconciliation\Money;
use App\Reconciliation\Phone;
use InvalidArgumentException;

/**
 * Reads completed incoming payments from an M-Pesa style statement.
 *
 * The column names and date format are ASSUMED and have not been checked against
 * a real export. Change the constants below once one is available.
 */
final class MpesaCsvImporter
{
    public const RECEIPT = 'Receipt No.';

    public const TIME = 'Completion Time';

    public const STATUS = 'Transaction Status';

    public const PAID_IN = 'Paid In';

    public const PARTY = 'Other Party Info';

    public const REFERENCE = 'A/C No.';

    public const DATE_FORMAT = 'd-m-Y H:i:s';

    /** @return list<Payment> */
    public function read(string $path): array
    {
        $payments = [];
        $columns = [self::RECEIPT, self::TIME, self::STATUS, self::PAID_IN, self::PARTY, self::REFERENCE];

        foreach (CsvTable::read($path, $columns) as $record => $row) {
            if (strcasecmp($row[self::STATUS], 'Completed') !== 0 || $row[self::PAID_IN] === '') {
                continue;
            }
            try {
                $amount = Money::parse($row[self::PAID_IN]);
            } catch (InvalidArgumentException $e) {
                throw new ImportException("Record {$record}: {$e->getMessage()}");
            }
            if ($amount === 0) {
                continue;
            }
            $receipt = strtoupper($row[self::RECEIPT]);
            if ($receipt === '') {
                throw new ImportException("Record {$record}: receipt number is missing");
            }

            $party = $row[self::PARTY];
            $payment = new Payment(
                $receipt,
                CsvTable::date($row[self::TIME], self::DATE_FORMAT, $record),
                $amount,
                Phone::find($party),
                trim(preg_replace('/^[\d+*]+\s*-\s*/', '', $party)),
                $row[self::REFERENCE],
            );

            // The same row twice is one payment. The same receipt with other details is an error.
            if (isset($payments[$receipt]) && $payments[$receipt] != $payment) {
                throw new ImportException("Record {$record}: receipt {$receipt} appears twice with different details");
            }
            $payments[$receipt] = $payment;
        }

        return array_values($payments);
    }
}
