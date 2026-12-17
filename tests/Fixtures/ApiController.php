<?php

declare(strict_types=1);

namespace Paysera\BearerAuthenticationBundle\Tests\Fixtures;

use Symfony\Component\HttpFoundation\Response;

class ApiController
{
    public int $calls = 0;

    public function __invoke(): Response
    {
        $this->calls++;

        return new Response('ok');
    }
}
