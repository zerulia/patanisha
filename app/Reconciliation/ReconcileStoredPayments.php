<?php

namespace App\Reconciliation;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

/** Recalculates every stored payment and saves the decisions. */
final class ReconcileStoredPayments
{
    public function __construct(private Reconciler $reconciler) {}

    public function __invoke(): void
    {
        DB::transaction(function () {
            $invoices = Invoice::all();
            $payments = Payment::all();
            $ids = $invoices->pluck('id', 'number');
            $decisions = $this->reconciler->run(
                $payments->map(fn (Payment $p) => $p->toData())->all(),
                new Ledger($invoices->map(fn (Invoice $i) => $i->toData())),
            );

            foreach ($payments as $payment) {
                $d = $decisions[$payment->receipt];
                $payment->update([
                    'status' => $d->status,
                    'rule' => $d->rule,
                    'reason' => $d->reason,
                    'candidates' => $d->candidates,
                    'invoice_id' => $d->invoice === null ? null : $ids[$d->invoice],
                ]);
            }
        });
    }
}
