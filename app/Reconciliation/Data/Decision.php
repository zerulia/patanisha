<?php

namespace App\Reconciliation\Data;

/** What the engine decided for one payment, and why. */
final readonly class Decision
{
    /** @param list<string> $candidates invoice numbers a person should look at */
    private function __construct(
        public Status $status,
        public string $rule,
        public string $reason,
        public ?string $invoice = null,
        public array $candidates = [],
    ) {}

    public static function matched(string $rule, string $invoice, string $reason): self
    {
        return new self(Status::Matched, $rule, $reason, $invoice);
    }

    /** @param list<string> $candidates */
    public static function review(string $rule, array $candidates, string $reason): self
    {
        return new self(Status::Review, $rule, $reason, null, $candidates);
    }

    public static function unmatched(string $reason): self
    {
        return new self(Status::Unmatched, 'none', $reason);
    }
}
