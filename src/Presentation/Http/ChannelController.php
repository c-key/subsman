<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use SubsMan\Application\Access\AccessRejected;
use SubsMan\Application\Dto\Mail;
use SubsMan\Application\Port\{ChannelSender, PreferenceRepository};
use SubsMan\Application\Preference\{Channel, ChannelKind};
use SubsMan\Domain\Exception\InvalidValue;

/** Where the signed-in account gets its reminders. */
final readonly class ChannelController
{
    public function __construct(private PreferenceRepository $preferences, private ChannelSender $sender) {}

    /** @return array{kind: string, address: string} an empty kind stands for mails */
    public function current(): array
    {
        $channel = $this->preferences->channel();
        return ['kind' => $channel->kind->value ?? '', 'address' => $channel->address ?? ''];
    }

    /** Saves a channel only after it has accepted a test message. */
    public function change(ServerRequestInterface $request): ResponseInterface
    {
        $in = Input::from($request);
        $kind = $in->text('kind');
        $channel = $kind === '' ? null : new Channel(ChannelKind::tryFrom($kind) ?? throw new InvalidValue('kind'), $in->text('address'));
        if ($channel) {
            try { $this->sender->send($channel, Mail::channelTest()); }
            catch (\Throwable) { throw new AccessRejected('channel.failed'); }
        }
        $this->preferences->saveChannel($channel);
        return JsonResponse::ok();
    }
}
