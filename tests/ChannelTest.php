<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\{DataProvider, Group, TestWith};
use PHPUnit\Framework\TestCase;
use SubsMan\Application\Dto\Mail;
use SubsMan\Application\Exception\AccountRejected;
use SubsMan\Application\Preference\{Channel, ChannelKind};
use SubsMan\Infrastructure\Channel\{ChannelRequest, HttpChannelSender};

#[Group('classic')]
final class ChannelTest extends TestCase
{
    private const string PUBLIC = '93.184.216.34';

    #[TestWith([ChannelKind::Ntfy, 'https://ntfy.sh/my_topic-1'])]
    #[TestWith([ChannelKind::Ntfy, 'https://example.org:8443/ntfy/topic'])]
    #[TestWith([ChannelKind::Webhook, 'https://example.org'])]
    #[TestWith([ChannelKind::Webhook, 'https://example.org/hook?key=a%20b&x=1'])]
    public function testAddressesAreAccepted(ChannelKind $kind, string $address): void
    {
        self::assertSame($address, new Channel($kind, $address)->address);
    }

    /** @return iterable<array{ChannelKind, string}> */
    public static function badAddresses(): iterable
    {
        foreach (['', 'http://example.org/a', 'ftp://example.org/a', 'https:///a', 'https://user:pass@example.org/a', 'https://[::1]/a', "https://example.org/a\r\nX: 1", "https://example.org/a\n", 'https://example.org/a#b', 'https://example.org/a b', ' https://example.org/a'] as $address) {
            foreach (ChannelKind::cases() as $kind) { yield [$kind, $address]; }
        }
        yield [ChannelKind::Webhook, 'https://example.org/' . str_repeat('a', 981)];
        foreach (['https://ntfy.sh', 'https://ntfy.sh/', 'https://ntfy.sh/a?b=c', 'https://ntfy.sh/ä', 'https://ntfy.sh/' . str_repeat('a', 65)] as $address) { yield [ChannelKind::Ntfy, $address]; }
    }

    #[DataProvider('badAddresses')]
    public function testOtherAddressesAreRejected(ChannelKind $kind, string $address): void
    {
        try { new Channel($kind, $address); self::fail('Adresse angenommen.'); }
        catch (AccountRejected $e) { self::assertSame(['invalid', 'channel'], [$e->reason, $e->field]); }
    }

    public function testLongestAddressesAreAccepted(): void
    {
        $this->expectNotToPerformAssertions();
        new Channel(ChannelKind::Webhook, 'https://example.org/' . str_repeat('a', 980));
        new Channel(ChannelKind::Ntfy, 'https://ntfy.sh/' . str_repeat('a', 64));
    }

    public function testNtfyGetsTitleAndText(): void
    {
        $request = ChannelRequest::create(new Channel(ChannelKind::Ntfy, 'https://ntfy.example.org:8443/topic'), new Mail('Kündigungsfrist', "Müsli-Abo\n"), [self::PUBLIC]);
        self::assertSame(['https://' . self::PUBLIC . ':8443/topic', 'ntfy.example.org', 'Müsli-Abo'], [$request->url, $request->host, $request->body]);
        self::assertSame("Host: ntfy.example.org:8443\r\nUser-Agent: SubsMan\r\nContent-Type: text/plain; charset=utf-8\r\nTitle: =?UTF-8?B?S8O8bmRpZ3VuZ3NmcmlzdA==?=", $request->header);
    }

    public function testWebhookGetsJson(): void
    {
        $mail = new Mail('Kündigungsfrist', "Müsli/Abo\nam 1.\n");
        $request = ChannelRequest::create(new Channel(ChannelKind::Webhook, 'https://example.org?key=1'), $mail, [self::PUBLIC]);
        self::assertSame('https://' . self::PUBLIC . '/?key=1', $request->url);
        self::assertSame("Host: example.org\r\nUser-Agent: SubsMan\r\nContent-Type: application/json", $request->header);
        self::assertSame('{"title":"Kündigungsfrist","message":"Müsli/Abo\nam 1."}', $request->body);
        self::assertSame('https://' . self::PUBLIC . '/', ChannelRequest::create(new Channel(ChannelKind::Webhook, 'https://example.org'), $mail, [self::PUBLIC])->url);
    }

    /** @param list<string> $addresses */
    #[TestWith([[]])]
    #[TestWith([['127.0.0.1']])]
    #[TestWith([['10.0.0.1']])]
    #[TestWith([['172.16.0.1']])]
    #[TestWith([['192.168.1.1']])]
    #[TestWith([['169.254.169.254']])]
    #[TestWith([['100.64.0.1']])]
    #[TestWith([['0.0.0.0']])]
    #[TestWith([['::1']])]
    #[TestWith([[self::PUBLIC, '127.0.0.1']])]
    public function testInternalAddressesAreNeverContacted(array $addresses): void
    {
        $this->expectExceptionObject(new RuntimeException('Die Adresse ist nicht öffentlich erreichbar.'));
        ChannelRequest::create(new Channel(ChannelKind::Webhook, 'https://example.org'), Mail::channelTest(), $addresses);
    }

    #[TestWith(['https://localhost/hook'])]
    #[TestWith(['https://127.0.0.1/hook'])]
    #[TestWith(['https://2130706433/hook'])]
    public function testSenderLooksTheNameUpFirst(string $address): void
    {
        $this->expectExceptionObject(new RuntimeException('Die Adresse ist nicht öffentlich erreichbar.'));
        new HttpChannelSender()->send(new Channel(ChannelKind::Webhook, $address), Mail::channelTest());
    }

    public function testOnlySuccessCountsAsAccepted(): void
    {
        $status = ['HTTP/1.1 200 OK', 'HTTP/1.1 204 No Content', 'HTTP/2 202', 'HTTP/1.1 302 Found', 'HTTP/1.1 404 Not Found', 'HTTP/1.1 500 200', ''];
        self::assertSame([true, true, true, false, false, false, false], array_map(HttpChannelSender::accepted(...), $status));
    }
}
