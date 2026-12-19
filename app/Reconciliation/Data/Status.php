<?php

namespace App\Reconciliation\Data;

enum Status: string
{
    case Matched = 'matched';
    case Review = 'review';
    case Unmatched = 'unmatched';
}
