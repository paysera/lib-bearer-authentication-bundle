<?php

declare(strict_types=1);

namespace Paysera\BearerAuthenticationBundle\Tests\Fixtures;

use Symfony\Component\Security\Core\Exception\DisabledException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class RejectingUserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        throw new DisabledException();
    }

    public function checkPostAuth(UserInterface $user): void
    {
    }
}
