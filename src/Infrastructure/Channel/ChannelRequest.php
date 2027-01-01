<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Channel;

use SubsMan\Application\Dto\Mail;
use SubsMan\Application\Preference\{Channel, ChannelKind};

/** One POST request to a checked address. Connecting by name would look it up again and could then reach the internal network. */
final readonly class ChannelRequest
{
    private function __construct(public string $url, public string $host, public string $header, public string $body) {}

    /** @param list<string> $addresses all IPv4 addresses of the host */
    public static function create(Channel $channel, Mail $message, array $addresses): self
    {
        if ($addresses === [] || !array_all($addresses, self::isPublic(...))) { throw new \RuntimeException('Die Adresse ist nicht öffentlich erreichbar.'); }
        if (!preg_match('~\Ahttps://([^/?:]+)(:\d+)?(.*)\z~', $channel->address, $parts)) { throw new \LogicException('Channel prüft die Adresse.'); }
        [, $host, $port, $path] = $parts;
        [$type, $body] = $channel->kind === ChannelKind::Ntfy
            // Headers are ASCII only, ntfy decodes this form.
            ? ['text/plain; charset=utf-8' . "\r\nTitle: =?UTF-8?B?" . base64_encode($message->subject) . '?=', trim($message->body)]
            : ['application/json', json_encode(['title' => $message->subject, 'message' => trim($message->body)], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
        return new self('https://' . $addresses[0] . $port . (str_starts_with($path, '/') ? '' : '/') . $path, $host, "Host: $host$port\r\nUser-Agent: SubsMan\r\nContent-Type: $type", $body);
    }

    private static function isPublic(string $address): bool { return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) !== false; }
}
