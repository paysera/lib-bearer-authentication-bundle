<?php

declare(strict_types=1);

namespace Paysera\BearerAuthenticationBundle\Tests\DependencyInjection;

use Paysera\BearerAuthenticationBundle\DependencyInjection\PayseraBearerAuthenticationExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;

class PayseraBearerAuthenticationExtensionTest extends TestCase
{
    /**
     * @dataProvider dataLegacyServices
     */
    public function testLegacyServicesAreRegisteredBelowSymfony6(string $serviceId): void
    {
        $container = new ContainerBuilder();

        (new PayseraBearerAuthenticationExtension())->load([], $container);

        $this->assertSame(Kernel::MAJOR_VERSION < 6, $container->hasDefinition($serviceId));
    }

    public static function dataLegacyServices(): iterable
    {
        yield ['paysera_bearer_authentication.listener.bearer_listener'];
        yield ['paysera_bearer_authentication.security_authentication_provider.bearer_provider'];
    }
}
