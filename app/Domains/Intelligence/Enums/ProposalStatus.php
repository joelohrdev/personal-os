<?php

namespace App\Domains\Intelligence\Enums;

enum ProposalStatus: string
{
    case Pending = 'pending';
    case Executed = 'executed';
    case Rejected = 'rejected';
    case Failed = 'failed';
    case Expired = 'expired';
}
