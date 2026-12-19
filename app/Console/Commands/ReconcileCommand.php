<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Reconciliation\ReconcileStoredPayments;
use Illuminate\Console\Command;

class ReconcileCommand extends Command
{
    protected $signature = 'patanisha:reconcile';

    protected $description = 'Match all imported payments to invoices. Recalculates everything each time';

    public function handle(ReconcileStoredPayments $reconcile): int
    {
        $reconcile();

        foreach (Payment::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->orderBy('status')->pluck('total', 'status') as $status => $total) {
            $this->line(ucfirst($status).": {$total}");
        }

        return self::SUCCESS;
    }
}
