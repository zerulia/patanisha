<?php

namespace App\Reconciliation;

use App\Reconciliation\Data\Decision;
use App\Reconciliation\Data\Status;

/** Compares decisions with known answers. */
final class Scorecard
{
    /** @var array<string, array{total: int, correct: int, wrong: int, review: int, unmatched: int}> */
    public array $scenarios = [];

    /** @var list<string> receipts matched to the wrong invoice */
    public array $wrong = [];

    /**
     * @param  array<string, Decision>  $decisions
     * @param  array<string, array{scenario: string, invoices: list<string>}>  $answers
     */
    public function __construct(array $decisions, array $answers)
    {
        foreach ($answers as $receipt => $answer) {
            $row = &$this->scenarios[$answer['scenario']];
            $row ??= ['total' => 0, 'correct' => 0, 'wrong' => 0, 'review' => 0, 'unmatched' => 0];
            $decision = $decisions[$receipt] ?? throw new \InvalidArgumentException("No decision for {$receipt}");
            $row['total']++;

            if ($decision->status !== Status::Matched) {
                $row[$decision->status->value]++;
            } elseif ($answer['invoices'] === [$decision->invoice]) {
                $row['correct']++;
            } else {
                $row['wrong']++;
                $this->wrong[] = $receipt;
            }
            unset($row);
        }
        ksort($this->scenarios);
    }

    public function total(string $column): int
    {
        return array_sum(array_column($this->scenarios, $column));
    }

    /** Of the automatic matches, the share that were right. Null if there were none. */
    public function precision(): ?float
    {
        $matched = $this->total('correct') + $this->total('wrong');

        return $matched === 0 ? null : $this->total('correct') / $matched;
    }

    /** Of all payments, the share matched correctly without a person. */
    public function automated(): float
    {
        return $this->total('total') === 0 ? 0.0 : $this->total('correct') / $this->total('total');
    }
}
