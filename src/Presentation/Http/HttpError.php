<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use League\Route\Http\Exception\{MethodNotAllowedException, NotFoundException};
use Psr\Http\Message\ResponseInterface;
use SubsMan\Application\Exception\{Conflict, NotFound};
use SubsMan\Domain\Exception\InvalidValue;

final class HttpError extends \RuntimeException
{
    public function __construct(public readonly int $status, public readonly string $key, public readonly ?string $field = null)
    {
        parent::__construct($key);
    }

    public static function fromException(\Throwable $cause): self
    {
        return match (true) {
            $cause instanceof self => $cause,
            $cause instanceof NotFound => new self(404, 'contract.not_found'),
            $cause instanceof NotFoundException => new self(404, 'request.route'),
            $cause instanceof MethodNotAllowedException => new self(405, 'request.method'),
            $cause instanceof Conflict => new self(409, 'contract.stale'),
            $cause instanceof \DomainException => new self(409, 'contract.terms_conflict'),
            $cause instanceof InvalidValue => new self(422, 'contract.invalid', $cause->field),
            $cause instanceof \InvalidArgumentException => new self(422, 'contract.invalid'),
            default => new self(500, 'server.failure'),
        };
    }

    public function response(): ResponseInterface
    {
        return JsonResponse::of(['error' => ['code' => $this->key] + ($this->field === null ? [] : ['field' => $this->field])], $this->status);
    }
}
