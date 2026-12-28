<?php
declare(strict_types=1);
namespace SubsMan\Application\Query;

use SubsMan\Application\Port\{ContractRepository, PaymentRepository};
use SubsMan\Domain\{Contract, Payment, PaymentStatus};
use SubsMan\Domain\ValueObject\Day;

/** Read side for the charts: eleven months back, the current one and eleven ahead. */
final readonly class CostViews
{
    private const int MONTHS = 11;

    public function __construct(private ContractRepository $contracts, private PaymentRepository $payments) {}

    /**
     * Recorded payments count with their amount, all others with the price of their due date.
     * @return list<array{id: string, month: string, currency: string, minor: int}>
     */
    public function payments(Day $today): array
    {
        $first = self::firstOfMonth($today);
        $from = $first->plusMonths(-self::MONTHS);
        $to = $first->plusMonths(self::MONTHS + 1)->minus(1);
        $recorded = $this->payments->all();
        $rows = [];
        foreach ($this->contracts->all() as $contract) {
            foreach (self::sums($contract, $recorded[$contract->id] ?? [], $from, $to) as $month => $sums) {
                foreach ($sums as $currency => $minor) { $rows[] = ['id' => $contract->id, 'month' => $month, 'currency' => $currency, 'minor' => $minor]; }
            }
        }
        return $rows;
    }

    /**
     * Recurring cost per year at the end of each month.
     * @return list<array{month: string, currency: string, yearlyMinor: int}>
     */
    public function trend(Day $today): array
    {
        $contracts = $this->contracts->all();
        $first = self::firstOfMonth($today);
        $rows = [];
        for ($offset = -self::MONTHS; $offset <= self::MONTHS; ++$offset) {
            $day = $first->plusMonths($offset + 1)->minus(1);
            $sums = [];
            foreach ($contracts as $contract) {
                $yearly = $contract->yearlyMinor($day);
                $currency = $contract->periodOn($day)?->terms->price->currency;
                if ($yearly !== null && $currency !== null) { $sums[$currency] = ($sums[$currency] ?? 0) + $yearly; }
            }
            foreach ($sums as $currency => $yearly) { $rows[] = ['month' => self::month($day), 'currency' => $currency, 'yearlyMinor' => $yearly]; }
        }
        return $rows;
    }

    /**
     * @param list<Payment> $recorded
     * @return array<string, array<string, int>> minor units by month and currency
     */
    private static function sums(Contract $contract, array $recorded, Day $from, Day $to): array
    {
        $amounts = [];
        foreach ($contract->payments($from, $to) as $due) { $amounts[$due->due->value] = $due->price; }
        foreach ($recorded as $payment) {
            if ($payment->due->isBefore($from) || $to->isBefore($payment->due)) { continue; }
            $amounts[$payment->due->value] = $payment->status === PaymentStatus::Paid ? $payment->amount : null;
        }
        $sums = [];
        foreach (array_filter($amounts) as $day => $price) {
            $month = substr($day, 0, 7);
            $sums[$month][$price->currency] = ($sums[$month][$price->currency] ?? 0) + $price->minor;
        }
        return $sums;
    }

    private static function firstOfMonth(Day $day): Day { return new Day(self::month($day) . '-01'); }

    private static function month(Day $day): string { return substr($day->value, 0, 7); }
}
