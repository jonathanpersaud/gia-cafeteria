<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case PosCard = 'pos_card';
    case Mmg = 'mmg';
    case BankTransfer = 'bank_transfer';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::PosCard => 'POS card',
            self::Mmg => 'MMG',
            self::BankTransfer => 'Bank transfer',
        };
    }
}
