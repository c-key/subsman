<?php
declare(strict_types=1);
namespace SubsMan\Application\Query;

use SubsMan\Application\Port\{ContractRepository, PaymentRepository};
use SubsMan\Domain\{Contract, Payment, PaymentStatus};
use SubsMan\Domain\ValueObject\{Day, Money};

/** Read side for the charts. Ranges consist of whole months. */
final readonly class CostViews
{
    public function __construct(private ContractRepository $contracts, private PaymentRepository $payments) {}

    /**
     * Recorded payments count with their amount, all others with the price of their due date.
     * @return list<array{id: string, day: string, currency: string, minor: int}>
     */
    public function payments(Day $from, Day $to): array
    {
        $recorded = $this->payments->all();
        $rows = [];
        foreach ($this->contracts->all() as $contract) {
            foreach (self::amounts($contract, $recorded[$contract->id] ?? [], $from, $to) as $day => $price) {
                $rows[] = ['id' => $contract->id, 'day' => $day, 'currency' => $price->currency, 'minor' => $price->minor];
            }
        }
        return $rows;
    }

    /**
     * Recurring cost per year at the end of each month. The day is the one the contracts are charged on, its rates convert the amount.
     * @return list<array{day: string, currency: string, yearlyMinor: int}>
     */
    public function trend(Day $from, Day $to): array
    {
        $contracts = $this->contracts->all();
        $rows = [];
        for ($first = $from; $first->isBefore($to); $first = $first->plusMonths(1)) {
            $day = $first->plusMonths(1)->minus(1);
            $sums = [];
            foreach ($contracts as $contract) {
                $yearly = $contract->yearlyMinor($day);
                $period = $contract->periodOn($day);
                if ($yearly === null || !$period?->billing) { continue; }
                $charged = self::sameDayOfMonth($period->billing->first, $day);
                $currency = $period->terms->price->currency;
                $sums[$charged][$currency] = ($sums[$charged][$currency] ?? 0) + $yearly;
            }
            foreach ($sums as $charged => $yearly) {
                foreach ($yearly as $currency => $minor) { $rows[] = ['day' => $charged, 'currency' => $currency, 'yearlyMinor' => $minor]; }
            }
        }
        return $rows;
    }

    /**
     * @param list<Payment> $recorded
     * @return array<string, Money> by due date
     */
    private static function amounts(Contract $contract, array $recorded, Day $from, Day $to): array
    {
        $amounts = [];
        foreach ($contract->payments($from, $to) as $due) { $amounts[$due->due->value] = $due->price; }
        foreach ($recorded as $payment) {
            if ($payment->due->isBefore($from) || $to->isBefore($payment->due)) { continue; }
            $amounts[$payment->due->value] = $payment->status === PaymentStatus::Paid ? $payment->amount : null;
        }
        return array_filter($amounts);
    }

    /** The 31st falls on the last day of shorter months. */
    private static function sameDayOfMonth(Day $day, Day $lastOfMonth): string
    {
        return substr($lastOfMonth->value, 0, 8) . min(substr($day->value, 8), substr($lastOfMonth->value, 8));
    }
}
