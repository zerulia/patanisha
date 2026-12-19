<?php

namespace App\Console\Commands;

use App\Reconciliation\Synthetic\Generator;
use Illuminate\Console\Command;

class GenerateCommand extends Command
{
    protected $signature = 'patanisha:generate {directory=storage/app/synthetic} {--payments=500} {--seed=1}';

    protected $description = 'Create invented invoices and payments with known answers';

    public function handle(): int
    {
        $payments = filter_var($this->option('payments'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $seed = filter_var($this->option('seed'), FILTER_VALIDATE_INT);
        if ($payments === false || $seed === false) {
            $this->error('--payments must be a positive whole number and --seed a whole number.');

            return self::INVALID;
        }

        (new Generator($seed))->write($this->argument('directory'), $payments);
        $this->info("Wrote invoices.csv, payments.csv and answers.json to {$this->argument('directory')}");

        return self::SUCCESS;
    }
}
