<?php

declare(strict_types=1);

namespace Paysera\BearerAuthenticationBundle\Tests\Fixtures;

use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

class PasswordUserProvider implements UserProviderInterface
{
    public function loadUserByUsername($username): UserInterface
    {
        return $this->loadUserByIdentifier($username);
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        return new PasswordUser($identifier, 'token123');
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        return $user;
    }

    public function supportsClass($class): bool
    {
        return $class === PasswordUser::class;
    }
}
