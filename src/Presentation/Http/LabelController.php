<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use SubsMan\Application\Label\{Label, LabelIcon, LabelKind, Logo, RenameLabelCommand, RenameLabelHandler};
use SubsMan\Application\Exception\{LabelMissing, LabelTaken};
use SubsMan\Application\Port\LabelRepository;
use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\Profile;

final readonly class LabelController
{
    public function __construct(private LabelRepository $labels) {}

    public function add(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->labels->add(self::label($request))) { throw new LabelTaken('Eintrag schon vorhanden.'); }
        return JsonResponse::ok();
    }

    public function remove(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->labels->remove(self::label($request))) { throw new LabelMissing('Eintrag nicht mehr vorhanden.'); }
        return JsonResponse::ok();
    }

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

    public function saveLogo(ServerRequestInterface $request): ResponseInterface
    {
        $in = Input::from($request);
        $this->labels->saveLogo(new Logo($in->text('name'), $in->text('image', '')));
        return JsonResponse::ok();
    }

    private static function label(ServerRequestInterface $request): Label
    {
        $in = Input::from($request);
        return new Label(self::kind($in), $in->text('name'));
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
