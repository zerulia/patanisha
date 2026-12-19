<?php

namespace App\Reconciliation\Data;

use DateTimeImmutable;

final readonly class Invoice
{
    /** @param list<string> $phones normalised phone numbers of the customer */
    public function __construct(
        public string $number,
        public string $customer,
        public array $phones,
        public int $amount,
        public DateTimeImmutable $issuedOn,
    ) {}
}
