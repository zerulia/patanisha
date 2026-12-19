<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Payment;
use App\Reconciliation\Import\ImportException;
use App\Reconciliation\Import\InvoiceCsvImporter;
use App\Reconciliation\Import\MpesaCsvImporter;
use App\Reconciliation\Money;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportCommand extends Command
{
    protected $signature = 'patanisha:import {invoices : Invoice CSV} {payments : M-Pesa statement CSV}';

    protected $description = 'Import invoices and payments. Records already imported are left unchanged';

    public function handle(InvoiceCsvImporter $invoices, MpesaCsvImporter $payments): int
    {
        try {
            $newInvoices = $invoices->read($this->argument('invoices'));
            $newPayments = $payments->read($this->argument('payments'));
        } catch (ImportException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $warnings = [];
        [$i, $p, $confirmed] = DB::transaction(function () use ($newInvoices, $newPayments, &$warnings) {
            $i = $p = $confirmed = 0;
            foreach ($newInvoices as $d) {
                $i += (int) Invoice::firstOrCreate(['number' => $d->number], [
                    'customer' => $d->customer, 'phones' => $d->phones, 'amount' => $d->amount, 'issued_on' => $d->issuedOn,
                ])->wasRecentlyCreated;
            }
            foreach ($newPayments as $d) {
                $values = [
                    'paid_at' => $d->paidAt, 'amount' => $d->amount, 'phone' => $d->phone,
                    'payer' => $d->payer, 'reference' => $d->reference, 'confirmed' => true,
                ];
                $payment = Payment::firstOrCreate(['receipt' => $d->receipt], $values);

                if ($payment->wasRecentlyCreated) {
                    $p++;
                } elseif (! $payment->confirmed) {
                    // The statement is the authority, so it replaces what the SMS said.
                    if ($payment->amount !== $d->amount) {
                        $warnings[] = "{$d->receipt}: the SMS said ".Money::format($payment->amount).', the statement says '.Money::format($d->amount).'. Using the statement.';
                    }
                    $payment->update([...$values, 'phone' => $d->phone ?? $payment->phone]);
                    $confirmed++;
                }
            }

            return [$i, $p, $confirmed];
        });

        foreach ($warnings as $warning) {
            $this->warn($warning);
        }
        $this->info("Added {$i} invoices and {$p} payments. Confirmed {$confirmed} SMS payments. Skipped "
            .(count($newInvoices) - $i).' invoices and '.(count($newPayments) - $p - $confirmed).' payments already imported.');

        return self::SUCCESS;
    }
}
