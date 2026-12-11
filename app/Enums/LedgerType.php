<?php

namespace App\Enums;

/**
 * Every change to a student's balance is one ledger row. Amounts are signed
 * whole Guyana dollars: credits are positive, debits negative.
 */
enum LedgerType: string
{
    case TopUp = 'top_up';
    case Sale = 'sale';
    case Void = 'void';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';
    case Adjustment = 'adjustment';
}
