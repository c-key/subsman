<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use SubsMan\Application\Port\PreferenceRepository;
use SubsMan\Application\Preference\{AgendaLayout, Design, Layout, Sender, TotalCurrency};
use SubsMan\Domain\Exception\InvalidValue;

final readonly class PreferenceController
{
    public function __construct(private PreferenceRepository $preferences) {}

    /** One preference per request. */
    public function save(ServerRequestInterface $request): ResponseInterface
    {
        $input = Input::from($request);
        $design = $input->text('design', '');
        $agenda = $input->text('agendaLayout', '');
        if ($design !== '') { $this->preferences->saveDesign(new Design($design)); }
        elseif ($agenda !== '') { $this->preferences->saveAgendaLayout(AgendaLayout::tryFrom($agenda) ?? throw new InvalidValue('agendaLayout')); }
        // Empty is a choice as well, so the field alone decides.
        elseif ($input->has('currency')) { $this->preferences->saveCurrency(new TotalCurrency($input->text('currency'))); }
        elseif ($input->has('sender')) { $this->preferences->saveSender(new Sender($input->text('sender'))); }
        else { $this->preferences->saveLayout(Layout::tryFrom($input->text('layout')) ?? throw new InvalidValue('layout')); }
        return JsonResponse::ok();
    }
}
