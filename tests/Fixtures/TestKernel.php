<?php

declare(strict_types=1);

namespace Paysera\BearerAuthenticationBundle\Tests\Fixtures;

use Paysera\BearerAuthenticationBundle\PayseraBearerAuthenticationBundle;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;

class TestKernel extends Kernel
{
    public const TOKEN_STORAGE = 'test.token_storage';

    private string $directory;
    private string $userProvider;
    private array $firewall;

    public function __construct(string $directory, string $userProvider, array $firewall)
    {
        $this->directory = $directory;
        $this->userProvider = $userProvider;
        $this->firewall = $firewall;

        parent::__construct('test_' . md5($directory), false);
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

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', [
                'secret' => 'test',
                'router' => ['resource' => __DIR__ . '/routes.php', 'type' => 'php'],
            ]);
            $container->loadFromExtension('security', $this->createSecurityConfig());

            $container->setAlias(self::TOKEN_STORAGE, 'security.token_storage')->setPublic(true);
            $container->register('logger', NullLogger::class);
            $container->register(RejectingUserChecker::class, RejectingUserChecker::class);
            $container->register(PasswordUserProvider::class, PasswordUserProvider::class);
            $container->register(ApiController::class, ApiController::class)->setPublic(true);
            $container
                ->register(BearerHandler::class, BearerHandler::class)
                ->addTag('paysera_bearer_authentication.handler')
            ;
        });
    }

    private function createSecurityConfig(): array
    {
        $config = [
            'providers' => ['user' => ['id' => $this->userProvider]],
            'firewalls' => [
                'api' => ['pattern' => '^/api', 'stateless' => true, 'provider' => 'user'] + $this->firewall,
            ],
            'access_control' => [['path' => '^/api', 'roles' => 'ROLE_API']],
        ];

        $config[Kernel::MAJOR_VERSION < 5 ? 'encoders' : 'password_hashers'] = [PasswordUser::class => 'plaintext'];
        if (Kernel::MAJOR_VERSION === 5) {
            $config['enable_authenticator_manager'] = true;
        }

        return $config;
    }
}
