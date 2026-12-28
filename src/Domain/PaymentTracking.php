<?php
declare(strict_types=1);
namespace SubsMan\Domain;

enum PaymentTracking: string
{
    /** The user confirms every payment. */
    case Manual = 'manual';
    /** Due payments are assumed to be paid. */
    case Auto = 'auto';
}
