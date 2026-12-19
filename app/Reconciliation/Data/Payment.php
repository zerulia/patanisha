<?php

namespace App\Reconciliation\Data;

use DateTimeImmutable;

final readonly class Payment
{
    public function __construct(
        public string $receipt,
        public DateTimeImmutable $paidAt,
        public int $amount,
        public ?string $phone,
        public string $payer,
        public string $reference,
    ) {}
}
