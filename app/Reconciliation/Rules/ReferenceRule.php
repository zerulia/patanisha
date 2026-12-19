<?php

namespace App\Reconciliation\Rules;

use App\Reconciliation\Data\Decision;
use App\Reconciliation\Data\Payment;
use App\Reconciliation\Ledger;
use App\Reconciliation\Money;

/** Uses the invoice number the payer typed, checked against the amount and the payer. */
final class ReferenceRule implements Rule
{
    private const NAME = 'reference';

    public function decide(Payment $payment, Ledger $ledger): ?Decision
    {
        $numbers = array_values(array_filter(
            $this->numbersIn($payment->reference),
            fn (string $n) => $ledger->find($n) !== null,
        ));

        if ($numbers === []) {
            return null;
        }
        if (count($numbers) > 1) {
            return Decision::review(self::NAME, $numbers, 'The reference names more than one invoice.');
        }

        $number = $numbers[0];
        $invoice = $ledger->find($number);
        $balance = $ledger->balance($number);
        $samePayer = $payment->phone !== null && in_array($payment->phone, $invoice->phones, true);
        $paid = Money::format($payment->amount);
        $owed = Money::format($balance);

        if ($balance === 0) {
            return Decision::review(self::NAME, [$number], "The reference names {$number}, which is already fully paid.");
        }
        if ($payment->amount > $balance) {
            return Decision::review(self::NAME, [$number], "Paid {$paid}, but only {$owed} is owed on {$number}.");
        }
        $phoneOwner = $ledger->customerFor($payment->phone);
        if (! $samePayer && $phoneOwner !== null) {
            return Decision::review(self::NAME, [$number], "The reference names {$number}, but the phone belongs to {$phoneOwner}, not {$invoice->customer}.");
        }
        if ($payment->amount === $balance) {
            return Decision::matched(self::NAME, $number, "The reference names {$number} and the amount is exactly what is owed.");
        }
        if ($samePayer) {
            return Decision::matched(self::NAME, $number, "Part payment: the reference names {$number} and the phone belongs to {$invoice->customer}. Paid {$paid} of {$owed}.");
        }

        // Wrong amount and unknown payer together may mean a mistyped invoice number.
        return Decision::review(self::NAME, [$number], "The reference names {$number}, but the amount differs and the phone is not {$invoice->customer}'s.");
    }

    /** @return list<string> */
    private function numbersIn(string $reference): array
    {
        preg_match_all('/INV[\s\-_.#\/]*0*(\d+)(?!\d)/i', $reference, $m);

        return array_values(array_unique(array_map(fn (string $n) => 'INV'.$n, $m[1])));
    }
}
