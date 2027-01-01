<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use SubsMan\Application\Port\TemplateRepository;
use SubsMan\Application\Template\Template;

final readonly class TemplateController
{
    public function __construct(private TemplateRepository $templates) {}

    /** Takes the same fields as a new contract, so the same checks apply. */
    public function save(ServerRequestInterface $request): ResponseInterface
    {
        $in = Input::from($request);
        $this->templates->save(Template::of(ContractInput::details($in), ContractInput::terms($in, $in->requiredDay('start'))));
        return JsonResponse::ok();
    }

    public function remove(ServerRequestInterface $request): ResponseInterface
    {
        $this->templates->remove(Input::from($request)->text('name'));
        return JsonResponse::ok();
    }

    /** @return list<array<string, mixed>> */
    public static function output(TemplateRepository $templates): array
    {
        return array_map(static fn(Template $t): array => ['name' => $t->name] + $t->fields, $templates->all());
    }
}
