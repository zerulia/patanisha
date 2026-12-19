<?php

namespace App\Reconciliation\Rules;

use App\Reconciliation\Data\Decision;
use App\Reconciliation\Data\Payment;
use App\Reconciliation\Ledger;

interface Rule
{
    /** Returns null when the rule has nothing to say about this payment. */
    public function decide(Payment $payment, Ledger $ledger): ?Decision;
}
