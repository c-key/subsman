<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Channel;

use SubsMan\Application\Dto\Mail;
use SubsMan\Application\Port\ChannelSender;
use SubsMan\Application\Preference\Channel;

final readonly class HttpChannelSender implements ChannelSender
{
    private const int TIMEOUT_SECONDS = 10;

    /** @psalm-suppress TaintedSSRF, TaintedFile The account chooses the address, ChannelRequest only lets public ones pass. */
    #[\Override]
    public function send(Channel $channel, Mail $message): void
    {
        $request = ChannelRequest::create($channel, $message, gethostbynamel((string)parse_url($channel->address, PHP_URL_HOST)) ?: []);
        $context = stream_context_create([
            'http' => ['method' => 'POST', 'header' => $request->header, 'content' => $request->body, 'timeout' => self::TIMEOUT_SECONDS, 'follow_location' => 0, 'ignore_errors' => true],
            'ssl' => ['peer_name' => $request->host],
        ]);
        $answer = @fopen($request->url, 'rb', false, $context);
        if (!$answer) { throw new \RuntimeException('Keine Verbindung.'); }
        $status = (string)(stream_get_meta_data($answer)['wrapper_data'][0] ?? '');
        fclose($answer);
        if (!self::accepted($status)) { throw new \RuntimeException('Nachricht abgelehnt.'); }
    }

    /** Redirects do not count, nobody has received the message then. */
    public static function accepted(string $status): bool { return preg_match('~\AHTTP/\S+ 2\d\d\b~', $status) === 1; }
}
