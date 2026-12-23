<?php

namespace Hgabka\AiBundle;

use Hgabka\AiBundle\Client\AiClientInterface;
use Hgabka\AiBundle\Client\ClaudeClient;
use Hgabka\AiBundle\Client\OpenAiClient;
use Hgabka\MediaBundle\AltText\AltTextGeneratorInterface;
use InvalidArgumentException;
use Symfony\Component\Config\Definition\Builder\NodeBuilder;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

class HgabkaAiBundle extends AbstractBundle
{
    /** the built in clients: the name in the configuration => the class */
    private const array CLIENTS = [
        'claude' => ClaudeClient::class,
        'openai' => OpenAiClient::class,
    ];

    protected string $extensionAlias = 'hgabka_ai';

    /**
     * @throws InvalidArgumentException
     */
    public function configure(DefinitionConfigurator $definition): void
    {
        $root = $definition->rootNode()->children();

        $root->scalarNode('default_client')
            ->info('The client used when a task has no own one (empty: the first configured one)')
            ->defaultNull()
        ;

        $clients = $root->arrayNode('clients')->addDefaultsIfNotSet()->children();

        $claude = $clients->arrayNode('claude')->children();
        $claude->scalarNode('api_key')->isRequired()->cannotBeEmpty();
        $claude->scalarNode('model')->defaultValue(ClaudeClient::DEFAULT_MODEL)->cannotBeEmpty();
        $claude->integerNode('max_tokens')->min(256)->defaultValue(8192);
        $this->addCommon($claude);

        $openai = $clients->arrayNode('openai')->children();
        $openai->scalarNode('api_key')->isRequired()->cannotBeEmpty();
        $openai->scalarNode('model')->isRequired()->cannotBeEmpty();
        $this->addCommon($openai);

        $tasks = $root->arrayNode('tasks')->addDefaultsIfNotSet()->children();
        $altText = $tasks->arrayNode('alt_text')
            ->info('The suggestion of the alternative texts in the media library (hgabka/media-bundle)')
            ->addDefaultsIfNotSet()
            ->children()
        ;
        $altText->scalarNode('client')->info('Empty: the default client. A chosen one which is not usable is not replaced.')->defaultNull();
        $altText->scalarNode('instructions')->info('Extra rules: tone, names of products, ...')->defaultNull();
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()
            ->set('hgabka_ai.default_client', $config['default_client'])
            ->set('hgabka_ai.alt_text.client', $config['tasks']['alt_text']['client'])
            ->set('hgabka_ai.alt_text.instructions', $config['tasks']['alt_text']['instructions'])
        ;

        $container->import('../config/services.php');
        $builder->registerForAutoconfiguration(AiClientInterface::class)->addTag('hgabka_ai.client');

        // only the configured clients exist
        $services = $container->services();
        foreach (self::CLIENTS as $name => $class) {
            if (isset($config['clients'][$name])) {
                $services->set('hgabka_ai.client.' . $name, $class)
                    ->args([service('http_client'), $config['clients'][$name]])
                    ->tag('hgabka_ai.client')
                ;
            }
        }

        $registered = $builder->hasParameter('kernel.bundles') ? $builder->getParameter('kernel.bundles') : [];
        if (is_array($registered) && isset($registered['HgabkaMediaBundle']) && interface_exists(AltTextGeneratorInterface::class)) {
            $container->import('../config/media.php');
        }
    }

    private function addCommon(NodeBuilder $client): void
    {
        $client->scalarNode('base_url')->info('Another address of the service (a proxy, a compatible service)');
        $client->floatNode('timeout')->min(1)->info('Seconds without data before giving up');
        $client->floatNode('max_duration')->min(1)->info('Seconds the whole request may take');
    }
}
