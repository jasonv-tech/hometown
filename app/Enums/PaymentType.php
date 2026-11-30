<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentType: string
{
    case Deposit = 'deposit';
    case Final = 'final';
    case DepositToFinal = 'deposit_to_final';
    case Refund = 'refund';
    // What a billing customer of the Estimate API pays: credit packs, and the plan or the Records add-on.
    case CreditTopup = 'credit_topup';
    case ApiSubscription = 'api_subscription';

}
