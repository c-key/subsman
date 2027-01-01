<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use SubsMan\Application\Access\{AccessRejected, InviteCommand, Link, LinkMailer, LinkService, Role};
use SubsMan\Application\Dto\Account;
use SubsMan\Application\Port\{LinkRepository, UserRepository};
use SubsMan\Domain\Exception\InvalidValue;

/** Accounts and invitations, for admins only. */
final readonly class UserController
{
    /**
     * @param \Closure(): LinkMailer $mailer built on use, so accounts can be managed without mail settings
     * @param \Closure(string): bool $remove returns false for the last active admin
     */
    public function __construct(
        private Account $admin,
        private UserRepository $users,
        private LinkRepository $links,
        private LinkService $service,
        private \Closure $mailer,
        private \Closure $remove,
        private int $now,
    ) {}

    public function index(): ResponseInterface
    {
        $accounts = $this->users->all();
        usort($accounts, static fn(Account $a, Account $b): int => strcasecmp($a->name(), $b->name()));
        $names = array_combine(array_column($accounts, 'id'), array_map(static fn(Account $a): string => $a->name(), $accounts));
        $origins = $this->users->origins();
        return JsonResponse::of([
            'users' => array_map(static fn(Account $a): array => [
                'id' => $a->id, 'username' => $a->username ?? '', 'email' => $a->email, 'role' => $a->role->value, 'blocked' => $a->blocked,
                'invited' => isset($origins[$a->id]) ? ['by' => $origins[$a->id]->admin, 'on' => self::moment($origins[$a->id]->accepted)] : null,
            ], $accounts),
            'invitations' => array_map(static fn(Link $l): array => [
                'id' => $l->hash, 'name' => $l->name, 'role' => $l->role->value, 'share' => $l->share, 'by' => $names[$l->createdBy ?? ''] ?? '', 'expires' => self::moment($l->expires),
            ], $this->links->invitations($this->now)),
        ]);
    }

    /** @param array<string, string> $args */
    public function change(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $account = $this->account($args);
        $in = Input::from($request);
        if (!$this->users->setAccess($account->id, self::role($in), $in->flag('blocked', $account->blocked))) { throw new AccessRejected('user.last_admin'); }
        return JsonResponse::ok();
    }

    /**
     * Admins cannot remove their own account, only another admin can.
     * @param array<string, string> $args
     */
    public function remove(ServerRequestInterface $_, array $args): ResponseInterface
    {
        $id = $this->account($args)->id;
        if ($id === $this->admin->id) { throw new HttpError(403, 'access.denied'); }
        if (!($this->remove)($id)) { throw new AccessRejected('user.last_admin'); }
        return JsonResponse::ok();
    }

    /**
     * The answer does not contain the link.
     * @param array<string, string> $args
     */
    public function resetPassword(ServerRequestInterface $_, array $args): ResponseInterface
    {
        ($this->mailer)()->reset($this->account($args), $this->now);
        return JsonResponse::ok();
    }

    /** With an address the link goes there and the answer does not contain it. */
    public function invite(ServerRequestInterface $request): ResponseInterface
    {
        $in = Input::from($request);
        $command = new InviteCommand($this->admin->id, $in->text('name'), self::role($in), $in->integer('days') ?? 0, $in->flag('share', false));
        $recipient = $in->text('email', '');
        if ($recipient !== '') {
            ($this->mailer)()->invite($command, $recipient, $this->admin->name(), $this->now);
            return JsonResponse::of(['key' => null], 201);
        }
        return JsonResponse::of(['key' => $this->service->invite($command, $this->now)], 201);
    }

    /** @param array<string, string> $args */
    public function withdraw(ServerRequestInterface $_, array $args): ResponseInterface
    {
        $this->links->withdraw($args['id']);
        return JsonResponse::ok();
    }

    /** @param array<string, string> $args */
    private function account(array $args): Account { return $this->users->get($args['id']) ?? throw new AccessRejected('user.missing'); }

    private static function moment(int $time): string { return gmdate('Y-m-d\TH:i:s\Z', $time); }

    private static function role(Input $in): Role { return Role::tryFrom($in->text('role')) ?? throw new InvalidValue('role'); }
}
