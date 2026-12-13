<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use SubsMan\Application\Exception\{Conflict, NotFound};

final class HttpError extends \RuntimeException
{
    public function __construct(public readonly int $status, public readonly string $key)
    {
        parent::__construct($key);
    }

    public static function fromException(\Throwable $cause): self
    {
        return match (true) {
            $cause instanceof self => $cause,
            $cause instanceof NotFound => new self(404, 'contract.not_found'),
            $cause instanceof Conflict => new self(409, 'contract.stale'),
            $cause instanceof \DomainException => new self(409, 'contract.terms_conflict'),
            $cause instanceof \InvalidArgumentException => new self(422, 'contract.invalid'),
            default => new self(500, 'server.failure'),
        };
    }
}
