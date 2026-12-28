<?php
declare(strict_types=1);
namespace SubsMan\Domain;

enum PaymentStatus: string
{
    case Paid = 'paid';
    case Skipped = 'skipped';
}
