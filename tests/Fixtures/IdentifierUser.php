<?php

declare(strict_types=1);

namespace Paysera\BearerAuthenticationBundle\Tests\Fixtures;

use Paysera\BearerAuthenticationBundle\Entity\BearerUserInterface;

class IdentifierUser implements BearerUserInterface
{
    public function getToken(): string
    {
        return 'token123';
    }

    public function getRoles(): array
    {
        return [];
    }

    public function eraseCredentials(): void
    {
    }

    public function getUserIdentifier(): string
    {
        return 'identifier-user';
    }
}
