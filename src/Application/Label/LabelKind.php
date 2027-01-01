<?php
declare(strict_types=1);
namespace SubsMan\Application\Label;

enum LabelKind: string
{
    case Provider = 'provider';
    case PaymentMethod = 'paymentMethod';
    case Category = 'category';
    case Profile = 'profile';
    case Tag = 'tag';
}
