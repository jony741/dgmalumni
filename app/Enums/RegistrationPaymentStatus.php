<?php

namespace App\Enums;

enum RegistrationPaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
}
