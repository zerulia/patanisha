# Patanisha

*Patanisha* is Swahili for "reconcile". It matches incoming mobile money payments to unpaid invoices, explains every decision, and asks a person when it is not sure.

## The problem

A supplier who sells on credit may receive dozens of mobile money payments a day. Payers leave out the invoice number, mistype it, pay part of the amount, or pay from someone else's phone. An accountant then matches payments by hand.

Two ideas guide the design:

- **A wrong match is worse than no match.** Conflicting evidence goes to review.
- **Accuracy is measured, not claimed.** Every rule is tested against generated payments with known answers.

## Status

Early and under active development. Not ready for real accounts.

**Works now**

- Imports an invoice CSV and an M-Pesa style statement CSV
- Matches by invoice number, or by payer phone and exact amount
- Applies part payments and tracks the remaining balance
- Sorts each payment into matched, review or unmatched, with a reason
- Generates repeatable synthetic data and reports accuracy per scenario
- Shows results in a filterable page
- Accepts forwarded M-Pesa SMS at `POST /api/sms` as unconfirmed payments, which a later statement confirms or corrects

**Known limitations**

- The statement columns and date format are assumed and have **not** been checked against a real M-Pesa export. They are constants in `MpesaCsvImporter`.
- The phone and amount rule can pick the wrong invoice when a payment happens to equal another open invoice of the same customer.
- A payment covering several invoices always goes to review.
- A deducted fee looks like a part payment, so a small balance stays open.
- Reversals are not handled.
- Review is read-only: decisions cannot be confirmed or corrected yet.
- The SMS parser knows one message format: Swahili, from another network. It assumes the time in the SMS is 24-hour.
- The SMS contains no invoice number, so these payments match by phone and amount only.
- An unconfirmed SMS payment uses up an invoice balance until a statement arrives. A fake SMS can therefore push a real payment to review.
- There is no login on the results page. Run it locally only.

## How it works

```mermaid
flowchart LR
    I[Invoice CSV] --> L[Ledger of open balances]
    S[Statement CSV] --> R1[Reference rule]
    L --> R1
    R1 -->|no invoice number| R2[Payer and amount rule]
    L --> R2
    R1 --> D[Decision and reason]
    R2 --> D
    D --> M[Matched]
    D --> V[Review]
    D --> U[Unmatched]
```

Each rule runs over all payments before the next one starts. A payment that names its invoice therefore wins over one that was only inferred. The matching code in `app/Reconciliation` does not use the database. Money is stored as whole cents.

## Accuracy

500 synthetic payments per seed:

| Seed | Precision of automatic matches | Matched correctly without a person |
|---|---|---|
| 1 | 100.0% | 76.6% |
| 2 | 100.0% | 77.2% |
| 3 | 100.0% | 76.0% |

These numbers describe the generated data only. The mix of scenarios is a guess, so real results will differ. Some other seeds still produce wrong matches: 5 in 5,000 payments across seeds 1 to 10.

```bash
php artisan patanisha:generate --seed=3
php artisan patanisha:evaluate
```

## Setup

Requires PHP 8.3+ with the SQLite extension, and Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
php -r "touch('database/database.sqlite');"
php artisan migrate
```

Try it with synthetic data:

```bash
php artisan patanisha:generate
php artisan patanisha:import storage/app/synthetic/invoices.csv storage/app/synthetic/payments.csv
php artisan patanisha:reconcile
php artisan serve
```

Open http://localhost:8000.

Invoice CSV columns: `invoice,customer,phones,amount,issued_on`. Separate several phones with `;` and write dates as `2026-01-31`.

## Receiving SMS

Set a secret in `.env`:

```bash
php -r "echo bin2hex(random_bytes(32));"
```

Paste the result after `SMS_DEVICE_KEY=`. A phone app then sends each M-Pesa SMS like this:

```bash
curl -X POST http://localhost:8000/api/sms \
  -H "Authorization: Bearer YOUR_KEY" \
  -H "Accept: application/json" \
  -d "sender=M-PESA" \
  --data-urlencode "message=ABC1D2EF34 imethibitishwa. Umepokea Tshs 23,000.00 kutoka HALOPESA : 255620000001 - ASHA MFANO tarehe 24/11/2026 saa 05:20:47."
```

Sending the same message again is safe. Never release goods on an unconfirmed payment.

## Tests

```bash
php artisan test
```

## Roadmap

1. Reduce wrong matches from the phone and amount rule
2. Match one payment to several invoices
3. Recognise deducted fees
4. Handle reversals
5. Review screen with confirm, correct and an audit trail
6. Confidence scores calibrated against measured accuracy
7. More providers and banks, with a configurable column mapping
8. Learn payer aliases from corrections
9. Android app that forwards M-Pesa SMS and retries when offline
