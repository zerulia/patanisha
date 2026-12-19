<?php

namespace App\Models;

use App\Reconciliation\Data\Invoice as InvoiceData;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = ['number', 'customer', 'phones', 'amount', 'issued_on'];

    protected $casts = ['phones' => 'array', 'amount' => 'integer', 'issued_on' => 'immutable_date'];

    public function toData(): InvoiceData
    {
        return new InvoiceData($this->number, $this->customer, $this->phones, $this->amount, $this->issued_on);
    }
}
