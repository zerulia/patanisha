<?php

namespace App\Reconciliation\Sms;

use App\Reconciliation\Data\Payment;
use App\Reconciliation\Money;
use App\Reconciliation\Phone;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Reads the Swahili "money received" SMS from M-Pesa Tanzania.
 *
 * Only wording seen in a real message is accepted, so far payments from another
 * network. Anything else is refused rather than guessed at.
 */
final class MpesaSmsParser
{
    private const RECEIVED = '/^(?<receipt>[A-Z0-9]{10}) imethibitishwa\. ?'
        .'Umepokea Tshs? ?(?<amount>[\d,]+(?:\.\d{2})?) '
        .'kutoka (?<network>[A-Z][A-Z \-]*?) ?: ?(?<phone>\+?\d{9,12}) ?- ?(?<payer>.+?) '
        .'tarehe (?<date>\d{1,2}\/\d{1,2}\/\d{4}) saa (?<time>\d{1,2}:\d{2}:\d{2})(?:\.(?: |$)|$)/iu';

    public function parse(string $message): Payment
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $message));

        if (! preg_match(self::RECEIVED, $text, $m)) {
            throw new UnreadableSms('This is not a known "money received" message.');
        }

        $phone = Phone::normalise($m['phone']);
        if ($phone === null) {
            throw new UnreadableSms('The phone number is not valid.');
        }

        $paidAt = DateTimeImmutable::createFromFormat('!j/n/Y G:i:s', "{$m['date']} {$m['time']}");
        $errors = DateTimeImmutable::getLastErrors();
        if ($paidAt === false || ($errors !== false && $errors['warning_count'] > 0)) {
            throw new UnreadableSms('The date or time is not valid.');
        }

        try {
            $amount = Money::parse($m['amount']);
        } catch (InvalidArgumentException) {
            throw new UnreadableSms('The amount is not valid.');
        }
        if ($amount === 0) {
            throw new UnreadableSms('The amount is zero.');
        }

        return new Payment(strtoupper($m['receipt']), $paidAt, $amount, $phone, $m['payer'], '');
    }
}
