<?php

namespace Hgabka\AiBundle\Client;

use Hgabka\AiBundle\Exception\AiException;

/**
 * A language model. A service implementing it is offered next to the built in clients.
 */
interface AiClientInterface
{
    /** the name in the configuration */
    public function getName(): string;

    public function getLabel(): string;

    /**
     * Whether it has what it needs, e.g. its API key.
     */
    public function isConfigured(): bool;

    /**
     * @throws AiException
     *
     * @return string the text of the answer
     */
    public function complete(AiRequest $request): string;
}
