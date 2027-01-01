<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use SubsMan\Domain\{ContractDetails, PaymentTracking};
use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\{Day, Labels, LeadDays, Money, Renewal, Terms};

/** Maps API fields to domain values. */
final class ContractInput
{
    public static function details(Input $in): ContractDetails
    {
        return new ContractDetails(
            $in->text('name'),
            $in->billing('payment', 'paymentEvery'),
            new Renewal($in->day('renewal'), $in->cycle('renewalEvery'), $in->cycle('notice'), $in->day('cancelBy')),
            $in->day('ends'),
            new LeadDays(...$in->integers('leadDays') ?? [14]),
            $in->flag('reminders', true),
            PaymentTracking::tryFrom($in->text('tracking', 'manual')) ?? throw new InvalidValue('tracking'),
            new Labels(
                $in->text('category', ''), $in->text('profile', ''), $in->text('paymentMethod', ''),
                strtolower($in->text('color', Labels::DEFAULT_COLOR)), $in->text('notes', ''), $in->text('link', ''), $in->texts('tags'),
            ),
        );
    }

    public static function terms(Input $in, Day $from): Terms
    {
        $price = self::money($in, 'EUR') ?? throw new InvalidValue('minor');
        return new Terms($from, $price, $in->text('tier', ''), $in->text('description', ''),
            $in->day('decision'), $in->billing('billingFrom', 'billingEvery'), $in->text('provider', ''));
    }

    public static function money(Input $in, string $defaultCurrency): ?Money
    {
        $minor = $in->integer('minor');
        return $minor === null ? null : new Money($minor, $in->text('currency', $defaultCurrency));
    }
}
