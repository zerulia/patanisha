<?php

namespace App\Console\Commands;

use App\Reconciliation\Import\ImportException;
use App\Reconciliation\Import\InvoiceCsvImporter;
use App\Reconciliation\Import\MpesaCsvImporter;
use App\Reconciliation\Ledger;
use App\Reconciliation\Reconciler;
use App\Reconciliation\Scorecard;
use Illuminate\Console\Command;

class EvaluateCommand extends Command
{
    protected $signature = 'patanisha:evaluate {directory=storage/app/synthetic}';

    protected $description = 'Measure matching accuracy against known answers, without using the database';

    public function handle(InvoiceCsvImporter $invoices, MpesaCsvImporter $payments, Reconciler $reconciler): int
    {
        $dir = $this->argument('directory');
        if (! is_file("{$dir}/answers.json")) {
            $this->error("No answers.json in {$dir}. Run patanisha:generate first.");

            return self::FAILURE;
        }

        try {
            $decisions = $reconciler->run($payments->read("{$dir}/payments.csv"), new Ledger($invoices->read("{$dir}/invoices.csv")));
        } catch (ImportException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $score = new Scorecard($decisions, json_decode(file_get_contents("{$dir}/answers.json"), true, flags: JSON_THROW_ON_ERROR));
        $rows = [];
        foreach ($score->scenarios as $name => $row) {
            $rows[] = [$name, ...array_values($row)];
        }
        $this->table(['Scenario', 'Payments', 'Correct', 'Wrong', 'Review', 'Unmatched'], $rows);

        $precision = $score->precision();
        $this->line('Precision of automatic matches: '.($precision === null ? 'n/a' : number_format($precision * 100, 1).'%'));
        $this->line('Matched correctly without a person: '.number_format($score->automated() * 100, 1).'%');
        foreach ($score->wrong as $receipt) {
            $this->line("Wrong: {$receipt} -> {$decisions[$receipt]->invoice}. {$decisions[$receipt]->reason}");
        }

        return self::SUCCESS;
    }
}
