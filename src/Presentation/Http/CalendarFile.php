<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use SubsMan\Domain\ValueObject\Day;

/** Writes dates as an iCalendar file (RFC 5545). It contains names and dates, no amounts. */
final class CalendarFile
{
    private const array TITLES = [
        'de' => ['Zahlung' => 'Zahlung', 'Kündigungsfrist' => 'Kündigen bis', 'Verlängerung' => 'Verlängerung', 'Tarifänderung' => 'Neue Konditionen', 'Entscheidungsfrist' => 'Entscheidung bis'],
        'en' => ['Zahlung' => 'Payment', 'Kündigungsfrist' => 'Cancel by', 'Verlängerung' => 'Renewal', 'Tarifänderung' => 'New terms', 'Entscheidungsfrist' => 'Decide by'],
    ];

    /** @param list<array{name: string, kind: string, date: string, key: string}> $events */
    public static function response(array $events, Day $today, string $language): ResponseInterface
    {
        return new Response(200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="subsman.ics"',
        ], self::write($events, $today, $language));
    }

    /** @param list<array{name: string, kind: string, date: string, key: string}> $events */
    public static function write(array $events, Day $today, string $language): string
    {
        $titles = self::TITLES[$language === 'en' ? 'en' : 'de'];
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//SubsMan//SubsMan//DE', 'METHOD:PUBLISH', 'X-WR-CALNAME:SubsMan', 'REFRESH-INTERVAL;VALUE=DURATION:P1D', 'X-PUBLISHED-TTL:P1D'];
        foreach ($events as $event) {
            $day = new Day($event['date']);
            array_push($lines,
                'BEGIN:VEVENT',
                'UID:' . substr(hash('sha256', $event['key']), 0, 32) . '@subsman',
                'DTSTAMP:' . self::date($today) . 'T000000Z',
                'DTSTART;VALUE=DATE:' . self::date($day),
                'DTEND;VALUE=DATE:' . self::date($day->plusDays(1)),
                'SUMMARY:' . self::escape(($titles[$event['kind']] ?? $event['kind']) . ': ' . $event['name']),
                'TRANSP:TRANSPARENT',
                'END:VEVENT',
            );
        }
        $lines[] = 'END:VCALENDAR';
        return implode('', array_map(self::fold(...), $lines));
    }

    private static function date(Day $day): string { return str_replace('-', '', $day->value); }

    private static function escape(string $text): string
    {
        return (string)preg_replace('/\R|[\x00-\x1F\x7F]/u', ' ', addcslashes($text, '\\;,'));
    }

    /** Lines hold at most 75 bytes, continuation lines start with a space. Characters stay in one piece. */
    private static function fold(string $line): string
    {
        $folded = '';
        while (strlen($line) > 74) {
            $part = mb_strcut($line, 0, 74, 'UTF-8');
            $folded .= $part . "\r\n";
            $line = ' ' . substr($line, strlen($part));
        }
        return $folded . $line . "\r\n";
    }
}
