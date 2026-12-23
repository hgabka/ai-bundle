<?php

namespace Hgabka\AiBundle\Client;

use Hgabka\AiBundle\Exception\AiException;
use Hgabka\AiBundle\Exception\AiFailure;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * The clients of the application: the configured built in ones and every service implementing the interface.
 */
final class AiClientProvider
{
    /** @var array<string, AiClientInterface> */
    private array $clients = [];

    /**
     * @param iterable<AiClientInterface> $clients
     */
    public function __construct(
        #[AutowireIterator('hgabka_ai.client')]
        iterable $clients,
        #[Autowire('%hgabka_ai.default_client%')]
        private readonly ?string $default = null,
    ) {
        foreach ($clients as $client) {
            $this->clients[$client->getName()] = $client;
        }
    }

    /**
     * @return array<string, AiClientInterface> the usable ones
     */
    public function all(): array
    {
        return array_filter($this->clients, static fn (AiClientInterface $client): bool => $client->isConfigured());
    }

    /**
     * @return array<string, AiClientInterface> the ones without a key too
     */
    public function registered(): array
    {
        return $this->clients;
    }

    public function has(string $name): bool
    {
        return isset($this->clients[$name]) && $this->clients[$name]->isConfigured();
    }

    /**
     * @throws AiException
     */
    public function get(string $name): AiClientInterface
    {
        if (!$this->has($name)) {
            throw new AiException(sprintf('The AI client "%s" is not configured. Usable: %s.', $name, implode(', ', array_keys($this->all())) ?: 'none'), reason: AiFailure::NotConfigured);
        }

        return $this->clients[$name];
    }

    /**
     * The "default_client" of the configuration, without a usable one the first usable client. Null: there is none.
     */
    public function getDefault(): ?AiClientInterface
    {
        if (null !== $this->default && $this->has($this->default)) {
            return $this->clients[$this->default];
        }

        $usable = $this->all();

        return [] === $usable ? null : reset($usable);
    }

    /**
     * The client of a task: the one chosen for it, which is never replaced by another one (the data must not go
     * anywhere else), without a choice the default.
     */
    public function forTask(?string $chosen): ?AiClientInterface
    {
        if (null === $chosen) {
            return $this->getDefault();
        }

        return $this->has($chosen) ? $this->clients[$chosen] : null;
    }
}
