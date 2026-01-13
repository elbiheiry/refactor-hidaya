<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Success = 'SUCCESS';

    case Failed = 'FAILED';
}
