<?php

namespace Hgabka\AiBundle\Tests;

use Hgabka\AiBundle\Client\AiClientProvider;
use Hgabka\AiBundle\HgabkaAiBundle;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\Kernel;

#[CoversNothing]
class KernelTest extends TestCase
{
    public function testOnlyTheConfiguredClientsExist(): void
    {
        $kernel = new class('test', false) extends Kernel {
            use MicroKernelTrait;

            public function registerBundles(): iterable
            {
                return [new FrameworkBundle(), new HgabkaAiBundle()];
            }

            public function getProjectDir(): string
            {
                return sys_get_temp_dir() . '/hg_ai_' . getmypid();
            }

            protected function configureContainer(ContainerConfigurator $container): void
            {
                $container->extension('framework', ['test' => true, 'http_client' => true]);
                $container->extension('hgabka_ai', ['clients' => ['claude' => ['api_key' => 'k']]]);
                // nothing uses it here, it would be removed from the container
                $container->services()->alias('ai_clients', AiClientProvider::class)->public();
            }
        };
        $kernel->boot();

        try {
            $provider = $kernel->getContainer()->get('ai_clients');
            $this->assertInstanceOf(AiClientProvider::class, $provider);
            $this->assertSame(['claude'], array_keys($provider->all()));
            $this->assertSame('claude', $provider->getDefault()?->getName());
        } finally {
            $kernel->shutdown();
            restore_exception_handler();
            new Filesystem()->remove($kernel->getProjectDir());
        }
    }
}
