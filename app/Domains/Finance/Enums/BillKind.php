<?php

namespace App\Domains\Finance\Enums;

enum BillKind: string
{
    case Bill = 'bill';
    case Subscription = 'subscription';
    case Renewal = 'renewal';
}
