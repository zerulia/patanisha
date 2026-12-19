<?php

namespace App\Reconciliation;

use App\Reconciliation\Data\Decision;
use App\Reconciliation\Data\Payment;
use App\Reconciliation\Data\Status;
use App\Reconciliation\Rules\PayerAmountRule;
use App\Reconciliation\Rules\ReferenceRule;
use App\Reconciliation\Rules\Rule;

/**
 * Runs each rule over all remaining payments, strongest rule first, so a payment
 * that names its invoice claims it before one that is only inferred.
 */
final class Reconciler
{
    /** @var list<Rule> */
    private array $rules;

    public function __construct(Rule ...$rules)
    {
        $this->rules = array_values($rules) ?: [new ReferenceRule, new PayerAmountRule];
    }

    /**
     * @param  list<Payment>  $payments
     * @return array<string, Decision> keyed by receipt
     */
    public function run(array $payments, Ledger $ledger): array
    {
        usort($payments, fn (Payment $a, Payment $b) => [$a->paidAt, $a->receipt] <=> [$b->paidAt, $b->receipt]);
        $decisions = [];

        foreach ($this->rules as $rule) {
            foreach ($payments as $payment) {
                if (isset($decisions[$payment->receipt])) {
                    continue;
                }
                $decision = $rule->decide($payment, $ledger);
                if ($decision === null) {
                    continue;
                }
                if ($decision->status === Status::Matched) {
                    $ledger->apply($decision->invoice, $payment->amount);
                }
                $decisions[$payment->receipt] = $decision;
            }
        }

        foreach ($payments as $payment) {
            $decisions[$payment->receipt] ??= Decision::unmatched('No known invoice number, and the phone has no open invoice.');
        }

        return $decisions;
    }
}
