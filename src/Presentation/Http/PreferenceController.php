<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use SubsMan\Application\Port\PreferenceRepository;
use SubsMan\Application\Preference\Layout;
use SubsMan\Domain\Exception\InvalidValue;

final readonly class PreferenceController
{
    public function __construct(private PreferenceRepository $preferences) {}

    public function save(ServerRequestInterface $request): ResponseInterface
    {
        $this->preferences->saveLayout(Layout::tryFrom(Input::from($request)->text('layout')) ?? throw new InvalidValue('layout'));
        return JsonResponse::ok();
    }
}
