<?php

namespace Tests\Unit;

use App\Reconciliation\Data\Decision;
use App\Reconciliation\Data\Invoice;
use App\Reconciliation\Data\Payment;
use App\Reconciliation\Data\Status;
use App\Reconciliation\Ledger;
use App\Reconciliation\Money;
use App\Reconciliation\Reconciler;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class ReconcilerTest extends TestCase
{
    private const ASHA = '255600000001';

    private const STRANGER = '255600000099';

    private function invoice(string $number, string $amount, string $phone = self::ASHA, string $date = '2026-01-01'): Invoice
    {
        return new Invoice($number, 'Asha Duka', [$phone], Money::parse($amount), new DateTimeImmutable($date));
    }

    private function payment(string $amount, string $reference = '', ?string $phone = self::ASHA, string $receipt = 'R1', string $at = '2026-01-05 10:00'): Payment
    {
        return new Payment($receipt, new DateTimeImmutable($at), Money::parse($amount), $phone, 'PAYER', $reference);
    }

    private function decide(Payment $payment, Invoice ...$invoices): Decision
    {
        return (new Reconciler)->run([$payment], new Ledger($invoices))[$payment->receipt];
    }

    public function test_messy_reference_with_exact_amount_matches_from_any_phone(): void
    {
        $d = $this->decide($this->payment('450000', 'malipo inv-01043 asante', self::STRANGER), $this->invoice('INV1043', '450000'));

        $this->assertSame([Status::Matched, 'INV1043'], [$d->status, $d->invoice]);
    }

    public function test_part_payment_needs_the_customers_phone(): void
    {
        $invoice = $this->invoice('INV1', '450000');

        $this->assertSame(Status::Matched, $this->decide($this->payment('300000', 'INV1'), $invoice)->status);
        $this->assertSame(Status::Review, $this->decide($this->payment('300000', 'INV1', self::STRANGER), $invoice)->status);
    }

    public function test_second_part_payment_is_checked_against_the_remaining_balance(): void
    {
        $decisions = (new Reconciler)->run([
            $this->payment('300000', 'INV1', receipt: 'A', at: '2026-01-05 10:00'),
            $this->payment('150000', 'INV1', receipt: 'B', at: '2026-01-06 10:00'),
            $this->payment('1000', 'INV1', receipt: 'C', at: '2026-01-07 10:00'),
        ], new Ledger([$this->invoice('INV1', '450000')]));

        $this->assertSame(Status::Matched, $decisions['B']->status);
        $this->assertSame(Status::Review, $decisions['C']->status);
    }

    public function test_invoice_of_another_known_customer_goes_to_review(): void
    {
        $asha = $this->invoice('INV1', '450000');
        $juma = new Invoice('INV2', 'Juma Store', [self::STRANGER], Money::parse('450000'), new DateTimeImmutable('2026-01-01'));

        $decision = $this->decide($this->payment('450000', 'INV1', self::STRANGER), $asha, $juma);

        $this->assertSame([Status::Review, ['INV1']], [$decision->status, $decision->candidates]);
    }

    public function test_overpayment_goes_to_review(): void
    {
        $this->assertSame(Status::Review, $this->decide($this->payment('500000', 'INV1'), $this->invoice('INV1', '450000'))->status);
    }

    public function test_phone_and_amount_match_only_when_one_invoice_fits(): void
    {
        $one = $this->decide($this->payment('450000'), $this->invoice('INV1', '450000'), $this->invoice('INV2', '200000'));
        $two = $this->decide($this->payment('450000'), $this->invoice('INV1', '450000'), $this->invoice('INV2', '450000'));

        $this->assertSame('INV1', $one->invoice);
        $this->assertSame([Status::Review, ['INV1', 'INV2']], [$two->status, $two->candidates]);
    }

    public function test_invoice_issued_after_the_payment_is_not_inferred(): void
    {
        $this->assertSame(Status::Unmatched, $this->decide($this->payment('450000'), $this->invoice('INV1', '450000', date: '2026-01-06'))->status);
    }

    public function test_named_invoice_wins_over_an_earlier_inferred_payment(): void
    {
        $decisions = (new Reconciler)->run([
            $this->payment('450000', receipt: 'EARLY', at: '2026-01-02 10:00'),
            $this->payment('450000', 'INV1', receipt: 'NAMED', at: '2026-01-03 10:00'),
        ], new Ledger([$this->invoice('INV1', '450000')]));

        $this->assertSame('INV1', $decisions['NAMED']->invoice);
        $this->assertSame(Status::Unmatched, $decisions['EARLY']->status);
    }

    public function test_unknown_phone_without_reference_is_unmatched(): void
    {
        $this->assertSame(Status::Unmatched, $this->decide($this->payment('450000', '', null), $this->invoice('INV1', '450000'))->status);
    }
}
