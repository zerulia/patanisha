@use('App\Reconciliation\Data\Status')
@use('App\Reconciliation\Money')
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Patanisha: payment results</title>
    <style>
        body { font: 15px/1.5 system-ui, sans-serif; color: #1c2430; background: #f6f7f9; margin: 0; }
        main { max-width: 1150px; margin: 0 auto; padding: 24px 16px 48px; }
        h1 { font-size: 24px; margin: 0 0 16px; }
        nav { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
        nav a { padding: 6px 12px; border: 1px solid #c9d0da; border-radius: 6px; background: #fff; color: inherit; text-decoration: none; }
        nav a[aria-current] { background: #1c2430; color: #fff; border-color: #1c2430; }
        .scroll { overflow-x: auto; background: #fff; border: 1px solid #dde2e9; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px 12px; text-align: left; vertical-align: top; border-bottom: 1px solid #e9ecf1; }
        th { font-size: 13px; color: #55606f; }
        td.amount, th.amount { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .reason { min-width: 260px; }
        .matched { color: #17663a; } .review { color: #8a4b00; } .unmatched { color: #a12626; }
        .pages { margin-top: 16px; display: flex; gap: 16px; }
    </style>
</head>
<body>
<main>
    <h1>Payment results</h1>
    <nav aria-label="Filter by status">
        <a href="{{ route('results') }}" @if (! $status) aria-current="page" @endif>All {{ $counts->sum() }}</a>
        @foreach (Status::cases() as $s)
            <a href="{{ route('results', ['status' => $s->value]) }}" @if ($status === $s) aria-current="page" @endif>{{ ucfirst($s->value) }} {{ $counts[$s->value] ?? 0 }}</a>
        @endforeach
    </nav>
    @if ($payments->isEmpty())
        <p>No payments here. Import a statement, then run <code>php artisan patanisha:reconcile</code>.</p>
    @else
        <div class="scroll">
            <table>
                <thead><tr><th>Paid</th><th>Receipt</th><th>Payer</th><th>Reference</th><th class="amount">Amount (TSh)</th><th>Result</th><th>Invoice</th><th>Why</th></tr></thead>
                <tbody>
                @foreach ($payments as $p)
                    <tr>
                        <td>{{ $p->paid_at->format('d M Y H:i') }}</td>
                        <td>{{ $p->receipt }}</td>
                        <td>{{ $p->payer }}</td>
                        <td>{{ $p->reference ?: '–' }}</td>
                        <td class="amount">{{ Money::format($p->amount) }}</td>
                        <td class="{{ $p->status->value }}">{{ ucfirst($p->status->value) }}@unless ($p->confirmed)<br><small>SMS only, not confirmed</small>@endunless</td>
                        <td>{{ $p->invoice?->number ?? ($p->candidates ? 'Maybe '.implode(', ', $p->candidates) : '–') }}</td>
                        <td class="reason">{{ $p->reason ?? 'Not reconciled yet.' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="pages">
            @if ($payments->previousPageUrl()) <a href="{{ $payments->previousPageUrl() }}">Previous</a> @endif
            <span>Page {{ $payments->currentPage() }} of {{ $payments->lastPage() }}</span>
            @if ($payments->nextPageUrl()) <a href="{{ $payments->nextPageUrl() }}">Next</a> @endif
        </div>
    @endif
</main>
</body>
</html>
