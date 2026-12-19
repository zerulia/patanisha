<?php

namespace App\Reconciliation;

use App\Reconciliation\Data\Invoice;
use App\Reconciliation\Data\Payment;
use InvalidArgumentException;

/** Invoices and what is still owed on each while payments are applied. */
final class Ledger
{
    /** @var array<string, Invoice> */
    private array $invoices = [];

    /** @var array<string, int> */
    private array $balances = [];

    /** @param iterable<Invoice> $invoices */
    public function __construct(iterable $invoices)
    {
        foreach ($invoices as $invoice) {
            if (isset($this->invoices[$invoice->number])) {
                throw new InvalidArgumentException("Duplicate invoice number: {$invoice->number}");
            }
            $this->invoices[$invoice->number] = $invoice;
            $this->balances[$invoice->number] = $invoice->amount;
        }
    }

    public function find(string $number): ?Invoice
    {
        return $this->invoices[$number] ?? null;
    }

    public function balance(string $number): int
    {
        return $this->balances[$number];
    }

    public function apply(string $number, int $amount): void
    {
        if ($amount <= 0 || $amount > $this->balances[$number]) {
            throw new InvalidArgumentException("Cannot apply {$amount} to {$number}");
        }
        $this->balances[$number] -= $amount;
    }

/** The customer this phone belongs to, or null if nobody on record uses it. */
    public function customerFor(?string $phone): ?string
    {
        foreach ($this->invoices as $invoice) {
            if ($phone !== null && in_array($phone, $invoice->phones, true)) {
                return $invoice->customer;
            }
        }

        return null;
    }

    /**
     * Unpaid invoices of the customer who owns the paying phone, issued by the payment date.
     *
     * @return list<Invoice>
     */
    public function openForPayer(Payment $payment): array
    {
        if ($payment->phone === null) {
            return [];
        }

        return array_values(array_filter(
            $this->invoices,
            fn (Invoice $i) => $this->balances[$i->number] > 0
                && in_array($payment->phone, $i->phones, true)
                && $i->issuedOn->format('Y-m-d') <= $payment->paidAt->format('Y-m-d'),
        ));
    }
}
