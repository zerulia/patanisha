<?php

namespace App\Reconciliation\Synthetic;

use App\Reconciliation\Import\MpesaCsvImporter as Mpesa;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Creates invented invoices and payments with known answers.
 * The same seed always gives the same files.
 */
final class Generator
{
    /** Scenario => share of payments, in percent. These shares are guesses, not field data. */
    private const MIX = [
        'clean-reference' => 35,
        'messy-reference' => 10,
        'no-invoice-number' => 20,
        'part-payment' => 10,
        'paid-by-someone-else' => 5,
        'mistyped-invoice' => 5,
        'several-invoices' => 7,
        'fee-deducted' => 5,
        'not-an-invoice' => 3,
    ];

    private Randomizer $random;

    private int $nextInvoice = 1001;

    private int $nextReceipt = 1;

    /** @var list<array{name: string, phones: list<string>}> */
    private array $customers = [];

    /** @var array<string, array{customer: array, amount: int, day: int}> */
    private array $invoices = [];

    private array $payments = [];

    private array $truth = [];

    public function __construct(int $seed)
    {
        $this->random = new Randomizer(new Mt19937($seed));
    }

    /** Writes invoices.csv, payments.csv and answers.json. */
    public function write(string $directory, int $count): void
    {
        $names = ['Asha', 'Juma', 'Neema', 'Baraka', 'Rehema', 'Musa', 'Zawadi', 'Hamisi', 'Upendo', 'Salum'];
        $shops = ['Duka', 'Grocery', 'Mini Market', 'Wholesale', 'Store', 'Traders'];
        for ($i = 0, $n = max(5, intdiv($count, 4)); $i < $n; $i++) {
            $phones = [$this->phone()];
            if ($this->random->getInt(1, 4) === 1) {
                $phones[] = $this->phone();
            }
            $this->customers[] = ['name' => $this->pick($names).' '.$this->pick($shops).' '.($i + 1), 'phones' => $phones];
        }

        for ($i = 0; $i < $count; $i++) {
            $this->{lcfirst(str_replace('-', '', ucwords($this->scenario(), '-')))}();
        }
        // Some invoices are never paid, as in real life.
        for ($i = 0, $n = intdiv($count, 5); $i < $n; $i++) {
            $this->invoice($this->pick($this->customers));
        }

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        $this->save($directory);
    }

    private function cleanReference(): void
    {
        $c = $this->pick($this->customers);
        $n = $this->invoice($c);
        $this->pay('clean-reference', $c, $this->invoices[$n]['amount'], $n, [$n]);
    }

    private function messyReference(): void
    {
        $c = $this->pick($this->customers);
        $n = $this->invoice($c);
        $digits = substr($n, 3);
        $text = $this->pick(["inv {$digits}", "Inv-{$digits}", "malipo INV{$digits}", "INV#{$digits} asante", $digits, "invoice {$digits}"]);
        $this->pay('messy-reference', $c, $this->invoices[$n]['amount'], $text, [$n]);
    }

    private function noInvoiceNumber(): void
    {
        $c = $this->pick($this->customers);
        $n = $this->invoice($c);
        $this->pay('no-invoice-number', $c, $this->invoices[$n]['amount'], $this->pick(['', $c['name'], 'malipo', 'bidhaa']), [$n]);
    }

    private function partPayment(): void
    {
        $c = $this->pick($this->customers);
        $n = $this->invoice($c);
        $amount = intdiv($this->invoices[$n]['amount'] * $this->random->getInt(3, 8), 10000) * 1000;
        $this->pay('part-payment', $c, $amount, $this->random->getInt(1, 3) === 1 ? '' : $n, [$n]);
    }

    private function paidBySomeoneElse(): void
    {
        $n = $this->invoice($this->pick($this->customers));
        $this->pay('paid-by-someone-else', ['name' => 'Third Party', 'phones' => [$this->phone()]], $this->invoices[$n]['amount'], $this->random->getInt(0, 1) ? $n : 'malipo', [$n]);
    }

    private function mistypedInvoice(): void
    {
        $c = $this->pick($this->customers);
        $n = $this->invoice($c);
        $wrong = $this->pick(array_keys($this->invoices));
        $wrong = $wrong === $n ? 'INV'.((int) substr($n, 3) - 1) : $wrong;
        $this->pay('mistyped-invoice', $c, $this->invoices[$n]['amount'], $wrong, [$n]);
    }

    private function severalInvoices(): void
    {
        $c = $this->pick($this->customers);
        $numbers = [$this->invoice($c), $this->invoice($c)];
        $total = array_sum(array_map(fn ($n) => $this->invoices[$n]['amount'], $numbers));
        $this->pay('several-invoices', $c, $total, $this->random->getInt(0, 1) ? implode(' ', $numbers) : '', $numbers);
    }

    private function feeDeducted(): void
    {
        $c = $this->pick($this->customers);
        $n = $this->invoice($c);
        $this->pay('fee-deducted', $c, $this->invoices[$n]['amount'] - $this->random->getInt(1, 6) * 500, $this->random->getInt(0, 1) ? $n : '', [$n]);
    }

    private function notAnInvoice(): void
    {
        $this->pay('not-an-invoice', ['name' => 'Unknown Sender', 'phones' => [$this->phone()]], $this->random->getInt(5, 200) * 1000, 'zawadi', []);
    }

    private function invoice(array $customer): string
    {
        $number = 'INV'.$this->nextInvoice++;
        // Round amounts make different invoices share the same total, which is what makes matching hard.
        $this->invoices[$number] = ['customer' => $customer, 'amount' => $this->random->getInt(2, 60) * 25000, 'day' => $this->random->getInt(0, 20)];

        return $number;
    }

    private function pay(string $scenario, array $payer, int $amount, string $reference, array $invoices): void
    {
        $day = $this->random->getInt(0, 20);
        foreach ($invoices as $n) {
            $day = max($day, $this->invoices[$n]['day']);
        }
        $time = (new \DateTimeImmutable('2026-01-01 08:00:00'))
            ->modify('+'.($day + $this->random->getInt(0, 9)).' days')
            ->modify('+'.$this->random->getInt(0, 36000).' seconds');
        $receipt = sprintf('SYN%06d', $this->nextReceipt++);

        $this->payments[] = [$receipt, $time->format(Mpesa::DATE_FORMAT), 'Completed', number_format($amount, 2), $this->pick($payer['phones']).' - '.strtoupper($payer['name']), $reference];
        $this->truth[$receipt] = ['scenario' => $scenario, 'invoices' => $invoices];
    }

    private function scenario(): string
    {
        $roll = $this->random->getInt(1, array_sum(self::MIX));
        foreach (self::MIX as $name => $share) {
            if (($roll -= $share) <= 0) {
                return $name;
            }
        }
        throw new \LogicException('Unreachable');
    }

    private function phone(): string
    {
        // 25560 is used so the numbers do not look like a specific operator's customers.
        return '25560'.str_pad((string) $this->random->getInt(0, 9999999), 7, '0', STR_PAD_LEFT);
    }

    private function pick(array $items): mixed
    {
        return $items[$this->random->getInt(0, count($items) - 1)];
    }

    private function save(string $directory): void
    {
        $invoices = [['invoice', 'customer', 'phones', 'amount', 'issued_on']];
        foreach ($this->invoices as $number => $i) {
            $issued = (new \DateTimeImmutable('2026-01-01'))->modify("+{$i['day']} days");
            $invoices[] = [$number, $i['customer']['name'], implode(';', $i['customer']['phones']), $i['amount'], $issued->format('Y-m-d')];
        }
        $this->csv("{$directory}/invoices.csv", $invoices);
        $this->csv("{$directory}/payments.csv", [[Mpesa::RECEIPT, Mpesa::TIME, Mpesa::STATUS, Mpesa::PAID_IN, Mpesa::PARTY, Mpesa::REFERENCE], ...$this->payments]);
        file_put_contents("{$directory}/answers.json", json_encode($this->truth, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");
    }

    private function csv(string $path, array $rows): void
    {
        $file = fopen($path, 'w');
        foreach ($rows as $row) {
            fputcsv($file, $row, escape: '', eol: "\n");
        }
        fclose($file);
    }
}
