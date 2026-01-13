<?php

namespace App\Enums;

enum TransactionType: string
{
    case Subscribe = 'subscribe';

    case Cancel = 'cancel';
}
