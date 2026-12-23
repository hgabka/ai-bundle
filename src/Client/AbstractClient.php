<?php

namespace Hgabka\AiBundle\Client;

use Hgabka\AiBundle\Exception\AiException;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Common options of the built in clients: api_key, model, base_url (also for compatible services), timeout.
 */
abstract class AbstractClient implements AiClientInterface
{
    /**
     * @param array<string, mixed> $options the configuration of the client
     */
    public function __construct(
        protected readonly HttpClientInterface $http,
        protected readonly array $options = [],
    ) {
    }

    public function isConfigured(): bool
    {
        return '' !== trim((string) ($this->options['api_key'] ?? ''));
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $body
     *
     * @throws AiException
     *
     * @return array<string, mixed>
     */
    protected function post(string $url, array $headers, array $body): array
    {
        try {
            $response = $this->http->request('POST', $url, [
                'headers' => $headers,
                'json' => $body,
                'timeout' => (float) ($this->options['timeout'] ?? 120),
            ]);
            $status = $response->getStatusCode();
            $content = $response->getContent(false);
        } catch (ExceptionInterface $e) {
            throw new AiException(sprintf('%s is not reachable: %s', $this->getLabel(), $e->getMessage()), 0, $e);
        }

        $data = json_decode($content, true);
        if ($status >= 400) {
            $message = is_array($data) ? ($data['error']['message'] ?? $data['message'] ?? null) : null;

            throw new AiException(sprintf('%s answered with %d: %s', $this->getLabel(), $status, is_string($message) ? $message : substr($content, 0, 200)));
        }
        if (!is_array($data)) {
            throw new AiException(sprintf('%s did not answer with JSON.', $this->getLabel()));
        }

        return $data;
    }
}
