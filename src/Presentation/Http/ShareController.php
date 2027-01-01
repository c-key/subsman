<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use SubsMan\Application\Access\AccessRejected;
use SubsMan\Application\Dto\Account;
use SubsMan\Application\Port\{ShareRepository, UserRepository};

/** Only owners decide who sees their contracts, admins cannot share those of others. */
final readonly class ShareController
{
    public function __construct(private Account $account, private ShareRepository $shares, private UserRepository $users) {}

    public function index(): ResponseInterface { return JsonResponse::of(['viewers' => self::names($this->shares->viewers($this->account->id))]); }

    public function add(ServerRequestInterface $request): ResponseInterface
    {
        $viewer = $this->users->findLogin(Input::from($request)->text('login'));
        if (!$viewer || $viewer->id === $this->account->id) { throw new AccessRejected('share.unknown'); }
        $this->shares->add($this->account->id, $viewer->id);
        return JsonResponse::ok();
    }

    /** @param array<string, string> $args */
    public function remove(ServerRequestInterface $_, array $args): ResponseInterface
    {
        $this->shares->remove($this->account->id, $args['id']);
        return JsonResponse::ok();
    }

    /** The viewer decides about the reminders, not the owner. */
    public function remind(ServerRequestInterface $request): ResponseInterface
    {
        $in = Input::from($request);
        $owner = $in->text('owner');
        if (!array_any($this->shares->owners($this->account->id), static fn(Account $a): bool => $a->id === $owner)) { throw new HttpError(403, 'access.denied'); }
        $this->shares->setReminders($owner, $this->account->id, $in->flag('reminders', false));
        return JsonResponse::ok();
    }

    /**
     * @param list<Account> $owners
     * @return list<array{id: string, name: string, reminders: bool}>
     */
    public function stocks(array $owners): array
    {
        $wanted = array_column($this->shares->reminding($this->account->id), 'id');
        return array_map(static fn(array $owner): array => [...$owner, 'reminders' => in_array($owner['id'], $wanted, true)], self::names($owners));
    }

    /**
     * @param list<Account> $accounts
     * @return list<array{id: string, name: string}>
     */
    private static function names(array $accounts): array
    {
        return array_map(static fn(Account $a): array => ['id' => $a->id, 'name' => $a->name()], $accounts);
    }
}
