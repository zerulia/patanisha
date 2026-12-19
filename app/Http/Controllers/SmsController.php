<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Reconciliation\ReconcileStoredPayments;
use App\Reconciliation\Sms\MpesaSmsParser;
use App\Reconciliation\Sms\UnreadableSms;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SmsController extends Controller
{
    /** 201 stored, 200 already stored, 409 receipt known with another amount, 422 not accepted. */
    public function __invoke(Request $request, MpesaSmsParser $parser, ReconcileStoredPayments $reconcile): JsonResponse
    {
        $data = $request->validate([
            'sender' => ['required', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $senders = array_map('strtolower', config('patanisha.sms_senders'));
        if (! in_array(strtolower(trim($data['sender'])), $senders, true)) {
            return response()->json(['error' => 'This sender is not accepted.'], 422);
        }

        try {
            $sms = $parser->parse($data['message']);
        } catch (UnreadableSms $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        $payment = Payment::firstOrCreate(['receipt' => $sms->receipt], [
            'paid_at' => $sms->paidAt, 'amount' => $sms->amount, 'phone' => $sms->phone,
            'payer' => $sms->payer, 'reference' => $sms->reference, 'confirmed' => false,
        ]);

        if ($payment->amount !== $sms->amount) {
            return response()->json(['error' => 'This receipt is already stored with another amount.'], 409);
        }

        $created = $payment->wasRecentlyCreated;
        if ($created) {
            $reconcile();
            $payment->refresh();
        }

        return response()->json([
            'receipt' => $payment->receipt,
            'status' => $payment->status->value,
            'confirmed' => $payment->confirmed,
        ], $created ? 201 : 200);
    }
}
