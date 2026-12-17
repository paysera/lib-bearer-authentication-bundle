<?php

declare(strict_types=1);

namespace Paysera\BearerAuthenticationBundle\Tests\Fixtures;

use Paysera\BearerAuthenticationBundle\PayseraBearerAuthenticationBundle;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

class TestKernel extends Kernel
{
    use MicroKernelTrait;

    private string $directory;
    private array $firewall;

    public function __construct(string $directory, array $firewall)
    {
        $this->directory = $directory;
        $this->firewall = $firewall;

        parent::__construct('test', false);
    }

    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
            new SecurityBundle(),
            new PayseraBearerAuthenticationBundle(),
        ];
    }

    public function getProjectDir(): string
    {
        return $this->directory;
    }

    public function getCacheDir(): string
    {
        return $this->directory . '/cache';
    }

    public function getLogDir(): string
    {
        return $this->directory . '/log';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['secret' => 'test', 'test' => true]);

        $security = [
            'providers' => [
                'bearer_user' => ['id' => 'paysera_bearer_authentication.security_user.bearer_user_provider'],
            ],
            'firewalls' => [
                'api' => ['pattern' => '^/api', 'stateless' => true, 'provider' => 'bearer_user'] + $this->firewall,
            ],
            'access_control' => [
                ['path' => '^/api', 'roles' => 'ROLE_API'],
            ],
        ];
        if (Kernel::MAJOR_VERSION < 6) {
            $security['enable_authenticator_manager'] = true;
        }
        $container->extension('security', $security);

        $container->services()->set('logger', NullLogger::class);
        $container->services()->set(ApiController::class)->public()->tag('controller.service_arguments');
        $container->services()->set(BearerHandler::class)->tag('paysera_bearer_authentication.handler');
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('api', '/api')->controller(ApiController::class);
    }
}
