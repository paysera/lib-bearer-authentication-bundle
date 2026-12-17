<?php

declare(strict_types=1);

namespace Paysera\BearerAuthenticationBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\Loader;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;
use Symfony\Component\HttpKernel\Kernel;

class PayseraBearerAuthenticationExtension extends Extension
{
    /**
     * {@inheritdoc}
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $this->processConfiguration($configuration, $configs);

        $loader = new Loader\XmlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
        $loader->load('services.xml');

        if (Kernel::MAJOR_VERSION >= 6) {
            $container->removeDefinition('paysera_bearer_authentication.listener.bearer_listener');
            $container->removeDefinition('paysera_bearer_authentication.security_authentication_provider.bearer_provider');
        }
    }
}
