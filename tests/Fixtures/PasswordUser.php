<?php

declare(strict_types=1);

namespace Paysera\BearerAuthenticationBundle\Tests\Fixtures;

use Paysera\BearerAuthenticationBundle\Entity\BearerUser;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

if (Kernel::MAJOR_VERSION <= 4) {
    class_alias('Symfony\Component\Security\Core\User\UserInterface', 'Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface');
}

class PasswordUser extends BearerUser implements PasswordAuthenticatedUserInterface
{
    public const PASSWORD = 'password123';

    public function getPassword(): ?string
    {
        return self::PASSWORD;
    }
}
