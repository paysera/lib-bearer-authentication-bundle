<?php

declare(strict_types=1);

use Paysera\BearerAuthenticationBundle\Tests\Fixtures\ApiController;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

$routes = new RouteCollection();
$routes->add('api', new Route('/api', ['_controller' => ApiController::class . '::__invoke']));

return $routes;
