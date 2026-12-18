<?php

declare(strict_types=1);

namespace Paysera\BearerAuthenticationBundle\Tests\Fixtures;

use Paysera\BearerAuthenticationBundle\Entity\BearerUserInterface;

class UsernameUser implements BearerUserInterface
{
    public function getToken(): string
    {
        return 'token123';
    }

    public function getRoles(): array
    {
        return [];
    }

    public function getPassword(): ?string
    {
        return null;
    }

    public function getSalt(): ?string
    {
        return null;
    }

    public function getUsername(): string
    {
        return 'username-user';
    }

    public function eraseCredentials(): void
    {
    }
}
