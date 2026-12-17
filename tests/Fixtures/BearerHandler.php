<?php

declare(strict_types=1);

namespace Paysera\BearerAuthenticationBundle\Tests\Fixtures;

use Paysera\BearerAuthenticationBundle\Entity\BearerUser;
use Paysera\BearerAuthenticationBundle\Entity\BearerUserInterface;
use Paysera\BearerAuthenticationBundle\Security\User\HandlerInterface;

class BearerHandler implements HandlerInterface
{
    public const VALID_TOKEN = 'valid-token';

    public function getByToken($param): ?BearerUserInterface
    {
        return $param === self::VALID_TOKEN ? new BearerUser('user', $param) : null;
    }
}
