<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use League\Route\Http\Exception\{MethodNotAllowedException, NotFoundException};
use Psr\Http\Message\ResponseInterface;
use SubsMan\Application\Access\AccessRejected;
use SubsMan\Application\Exception\{AccountRejected, Conflict, LabelMissing, LabelTaken, NotFound};
use SubsMan\Domain\Exception\InvalidValue;

final class HttpError extends \RuntimeException
{
    public function __construct(public readonly int $status, public readonly string $key, public readonly ?string $field = null)
    {
        parent::__construct($key);
    }

    public static function fromException(\Throwable $cause): self
    {
        return self::rejection($cause) ?? match (true) {
            $cause instanceof self => $cause,
            $cause instanceof NotFound => new self(404, 'contract.not_found'),
            $cause instanceof NotFoundException => new self(404, 'request.route'),
            $cause instanceof MethodNotAllowedException => new self(405, 'request.method'),
            $cause instanceof Conflict => new self(409, 'contract.stale'),
            $cause instanceof \DomainException => new self(409, 'contract.terms_conflict'),
            $cause instanceof \InvalidArgumentException => new self(422, 'contract.invalid'),
            default => new self(500, 'server.failure'),
        };
    }

    /** Rejected input of accounts, entries and contracts. */
    private static function rejection(\Throwable $cause): ?self
    {
        return match (true) {
            $cause instanceof AccountRejected => new self($cause->reason === 'taken' ? 409 : 422, 'account.' . $cause->reason, $cause->field),
            $cause instanceof InvalidValue => new self(422, 'contract.invalid', $cause->field),
            $cause instanceof AccessRejected => new self(self::accessStatus($cause), $cause->reason),
            $cause instanceof LabelMissing => new self(409, 'label.missing'),
            $cause instanceof LabelTaken => new self(409, 'label.taken'),
            default => null,
        };
    }

    private static function accessStatus(AccessRejected $cause): int
    {
        return match ($cause->reason) {
            'link.invalid' => 410,
            'user.missing' => 404,
            'share.unknown' => 422,
            'user.last_admin', 'mail.unavailable' => 409,
            'mail.failed', 'channel.failed' => 502,
        };
    }

    public function response(): ResponseInterface
    {
        return JsonResponse::of(['error' => ['code' => $this->key] + ($this->field === null ? [] : ['field' => $this->field])], $this->status);
    }
}
