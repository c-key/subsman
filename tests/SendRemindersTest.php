<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use SubsMan\Application\Dto\{Mail, Reminder};
use SubsMan\Application\Port\{MailSender, ReminderSchedule};
use SubsMan\Application\UseCase\SendReminders;
use SubsMan\Domain\ValueObject\Day;

#[Group('london')]
final class SendRemindersTest extends TestCase
{
    private const EMAIL = 'test@example.org';

    public function testFailedDeliveryIsNeverMarkedAndErrorReachesCaller(): void
    {
        $today = new Day('2026-12-14');
        $due = new Reminder('due', 'Mobil', 'Zahlung', new Day('2026-12-15'), 1);
        $schedule = $this->createMock(ReminderSchedule::class);
        $schedule->method('reminders')->willReturn([$due]);
        $schedule->method('wasSent')->willReturn(false);
        $schedule->expects(self::never())->method('markSent');
        $sender = $this->createMock(MailSender::class);
        $sender->expects(self::once())->method('send')->with(self::EMAIL, Mail::reminder($due))
            ->willThrowException(new RuntimeException('Versand fehlgeschlagen'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Versand fehlgeschlagen');
        (new SendReminders($schedule, $sender))->run(self::EMAIL, $today);
    }

    public function testOnlyDueUnsentReminderIsDeliveredAndMarked(): void
    {
        $today = new Day('2026-12-14');
        $date = new Day('2026-12-20');
        $due = new Reminder('due', 'Mobil', 'Zahlung', $date, 7);
        $schedule = $this->createMock(ReminderSchedule::class);
        $schedule->method('reminders')->willReturn([
            new Reminder('sent', 'Internet', 'Zahlung', $date, 7),
            $due,
        ]);
        $schedule->method('wasSent')->willReturnCallback(static fn(Reminder $reminder): bool => $reminder->key === 'sent');
        $schedule->expects(self::once())->method('markSent')->with($due);
        $sender = $this->createMock(MailSender::class);
        $sender->expects(self::once())->method('send')->with(self::EMAIL, Mail::reminder($due));

        self::assertSame(1, (new SendReminders($schedule, $sender))->run(self::EMAIL, $today));
    }
}
