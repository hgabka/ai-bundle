<?php

use Hgabka\AiBundle\Integration\Media\AiAltTextGenerator;
use Hgabka\MediaBundle\AltText\AltTextGeneratorInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

// imported only when a media-bundle with alternative texts is installed
return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->set(AiAltTextGenerator::class)->autowire();
    $services->alias(AltTextGeneratorInterface::class, AiAltTextGenerator::class);
};
