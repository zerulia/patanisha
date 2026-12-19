<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Reconciliation\Sms\MpesaSmsParser;
use App\Reconciliation\Sms\UnreadableSms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SmsTest extends TestCase
{
    use RefreshDatabase;

    // The wording is real. The receipt, name and phone are invented.
    private const SMS = 'ABC1D2EF34 imethibitishwa. Umepokea Tshs 23,000.00 kutoka HALOPESA : 255620000001 - ASHA MFANO tarehe 24/11/2026 saa 05:20:47.';

    private function send(string $message = self::SMS, string $sender = 'M-PESA', string $key = 'test-key')
    {
        return $this->withToken($key)->postJson('/api/sms', compact('sender', 'message'));
    }

    private function importStatement(string $amount)
    {
        $invoices = tempnam(sys_get_temp_dir(), 'inv');
        $payments = tempnam(sys_get_temp_dir(), 'pay');
        file_put_contents($invoices, "invoice,customer,phones,amount,issued_on\n");
        file_put_contents($payments, "Receipt No.,Completion Time,Transaction Status,Paid In,Other Party Info,A/C No.\n"
            ."ABC1D2EF34,24-11-2026 05:20:47,Completed,{$amount},255620000001 - ASHA MFANO,\n");
        $this->artisan('patanisha:import', compact('invoices', 'payments'))->assertSuccessful()->run();
        unlink($invoices);
        unlink($payments);
    }

    public function test_every_field_is_read(): void
    {
        $p = (new MpesaSmsParser)->parse(self::SMS);

        $this->assertSame(
            ['ABC1D2EF34', 2300000, '255620000001', 'ASHA MFANO', '2026-11-24 05:20:47'],
            [$p->receipt, $p->amount, $p->phone, $p->payer, $p->paidAt->format('Y-m-d H:i:s')],
        );
    }

    #[DataProvider('unreadable')]
    public function test_other_messages_are_refused(string $message): void
    {
        $this->expectException(UnreadableSms::class);
        (new MpesaSmsParser)->parse($message);
    }

    public static function unreadable(): array
    {
        return [
            'money sent' => [str_replace('Umepokea', 'Umetuma', self::SMS)],
            'impossible date' => [str_replace('24/11', '31/11', self::SMS)],
            'masked phone' => [str_replace('255620000001', '25562***0001', self::SMS)],
            'text before the receipt' => ['Habari '.self::SMS],
            'personal message' => ['Nimekutumia 23,000 umeipata?'],
        ];
    }

    public function test_sms_is_stored_unconfirmed_and_matched_at_once(): void
    {
        Invoice::create(['number' => 'INV1', 'customer' => 'Asha Duka', 'phones' => ['255620000001'], 'amount' => 2300000, 'issued_on' => '2026-11-20']);

        $this->send()->assertCreated()->assertJson(['status' => 'matched', 'confirmed' => false]);
        $this->send()->assertOk();

        $this->assertSame('INV1', Payment::sole()->invoice->number);
        $this->get('/')->assertSee('SMS only, not confirmed');
    }

    public function test_wrong_key_wrong_sender_and_missing_key_are_refused(): void
    {
        $this->send(key: 'wrong')->assertUnauthorized();
        $this->send(sender: '+255620000009')->assertUnprocessable();
        config(['patanisha.sms_device_key' => null]);
        $this->send(key: '')->assertUnauthorized();

        $this->assertSame(0, Payment::count());
    }

    public function test_same_receipt_with_another_amount_is_a_conflict(): void
    {
        $this->send();
        $this->send(str_replace('23,000.00', '99,000.00', self::SMS))->assertConflict();

        $this->assertSame(2300000, Payment::sole()->amount);
    }

    public function test_statement_confirms_the_sms_payment(): void
    {
        $this->send();
        $this->importStatement('23000.00');

        $this->assertTrue(Payment::sole()->confirmed);
    }

    public function test_statement_corrects_a_false_sms_amount(): void
    {
        $this->send(str_replace('23,000.00', '99,000.00', self::SMS));
        $this->importStatement('23000.00');

        $this->assertSame([2300000, true], [Payment::sole()->amount, Payment::sole()->confirmed]);
    }
}
