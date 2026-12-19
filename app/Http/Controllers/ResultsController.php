<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Reconciliation\Data\Status;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ResultsController extends Controller
{
    public function __invoke(Request $request): View
    {
        $status = Status::tryFrom($request->string('status')->toString());

        return view('results', [
            'status' => $status,
            'counts' => Payment::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'payments' => Payment::with('invoice')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->orderByDesc('paid_at')->orderBy('receipt')
                ->paginate(50)->withQueryString(),
        ]);
    }
}
