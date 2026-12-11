<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;
use InvalidArgumentException;

final class MemberService
{
    public function __construct(private UserRepository $users, private AuthService $auth)
    {
    }

    public function list(): array
    {
        return $this->users->allMembers();
    }

    public function listWithStatus(): array
    {
        return $this->users->allMembersWithStatus();
    }

    public function page(int $page): array
    {
        $perPage = 25;
        $total = $this->users->countMembersWithStatus();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        return ['members' => $this->users->pageMembersWithStatus($perPage, ($page - 1) * $perPage), 'page' => $page, 'pages' => $pages, 'total' => $total];
    }

    public function suspend(string $id): void
    {
        $memberId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($memberId === false || !$this->users->setMemberStatus($memberId, 'suspended')) {
            throw new InvalidArgumentException('The selected member could not be suspended.');
        }
    }

    public function reactivate(string $id): void
    {
        $memberId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($memberId === false || !$this->users->setMemberStatus($memberId, 'active')) {
            throw new InvalidArgumentException('The selected member could not be reactivated.');
        }
    }

    public function create(string $name, string $email, string $password): void
    {
        $this->auth->register($name, $email, $password);
    }
}
