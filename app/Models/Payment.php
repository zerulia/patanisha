<?php

namespace App\Models;

use App\Reconciliation\Data\Payment as PaymentData;
use App\Reconciliation\Data\Status;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = ['receipt', 'paid_at', 'amount', 'phone', 'payer', 'reference', 'status', 'rule', 'reason', 'candidates', 'invoice_id', 'confirmed'];

    protected $casts = ['paid_at' => 'immutable_datetime', 'amount' => 'integer', 'status' => Status::class, 'candidates' => 'array', 'confirmed' => 'boolean'];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function toData(): PaymentData
    {
        return new PaymentData($this->receipt, $this->paid_at, $this->amount, $this->phone, $this->payer, $this->reference);
    }
}
