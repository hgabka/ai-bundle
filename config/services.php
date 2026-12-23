<?php

use Hgabka\AiBundle\Client\AiClientProvider;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->services()
        ->defaults()->autowire()->autoconfigure()
        ->set(AiClientProvider::class)
    ;
};
