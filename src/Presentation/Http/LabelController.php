<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use SubsMan\Application\Label\{LabelIcon, LabelKind, RenameLabelCommand, RenameLabelHandler};
use SubsMan\Application\Port\LabelRepository;
use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\Profile;

final readonly class LabelController
{
    public function __construct(private LabelRepository $labels) {}

    public function rename(ServerRequestInterface $request): ResponseInterface
    {
        $in = Input::from($request);
        (new RenameLabelHandler($this->labels))->handle(new RenameLabelCommand(self::kind($in), $in->text('from'), $in->text('to')));
        return JsonResponse::ok();
    }

    public function saveIcon(ServerRequestInterface $request): ResponseInterface
    {
        $in = Input::from($request);
        $this->labels->saveIcon(new LabelIcon(self::kind($in), $in->text('name'), $in->text('icon', '')));
        return JsonResponse::ok();
    }

    private static function kind(Input $in): LabelKind
    {
        return LabelKind::tryFrom($in->text('kind')) ?? throw new InvalidValue('kind');
    }

    public function saveProfile(ServerRequestInterface $request): ResponseInterface
    {
        $in = Input::from($request);
        $this->labels->saveProfile(new Profile($in->text('name'), strtolower($in->text('color')), $in->text('image', '')));
        return JsonResponse::ok();
    }
}
