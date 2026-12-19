<?php

namespace App\Reconciliation\Rules;

use App\Reconciliation\Data\Decision;
use App\Reconciliation\Data\Invoice;
use App\Reconciliation\Data\Payment;
use App\Reconciliation\Ledger;
use App\Reconciliation\Money;

/** Uses the paying phone and the amount when there is no usable invoice number. */
final class PayerAmountRule implements Rule
{
    private const NAME = 'payer-amount';

    public function decide(Payment $payment, Ledger $ledger): ?Decision
    {
        $open = $ledger->openForPayer($payment);

        if ($open === []) {
            return null;
        }

        $numbers = fn (array $invoices) => array_map(fn (Invoice $i) => $i->number, $invoices);
        $exact = array_values(array_filter($open, fn (Invoice $i) => $ledger->balance($i->number) === $payment->amount));
        $customer = $open[0]->customer;
        $paid = Money::format($payment->amount);

        if (count($exact) === 1) {
            return Decision::matched(self::NAME, $exact[0]->number, "The phone belongs to {$customer} and {$exact[0]->number} is their only open invoice with exactly {$paid} owed.");
        }
        if (count($exact) > 1) {
            return Decision::review(self::NAME, $numbers($exact), "{$customer} has ".count($exact)." open invoices with exactly {$paid} owed.");
        }

        return Decision::review(self::NAME, $numbers($open), "The phone belongs to {$customer}, but {$paid} does not equal any open invoice.");
    }
}
