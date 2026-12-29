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
    public function __construct(private Account $owner, private ShareRepository $shares, private UserRepository $users) {}

    public function index(): ResponseInterface { return JsonResponse::of(['viewers' => self::names($this->shares->viewers($this->owner->id))]); }

    public function add(ServerRequestInterface $request): ResponseInterface
    {
        $viewer = $this->users->findLogin(Input::from($request)->text('login'));
        if (!$viewer || $viewer->id === $this->owner->id) { throw new AccessRejected('share.unknown'); }
        $this->shares->add($this->owner->id, $viewer->id);
        return JsonResponse::ok();
    }

    /** @param array<string, string> $args */
    public function remove(ServerRequestInterface $_, array $args): ResponseInterface
    {
        $this->shares->remove($this->owner->id, $args['id']);
        return JsonResponse::ok();
    }

    /**
     * @param list<Account> $accounts
     * @return list<array{id: string, name: string}>
     */
    public static function names(array $accounts): array
    {
        return array_map(static fn(Account $a): array => ['id' => $a->id, 'name' => $a->name()], $accounts);
    }
}
