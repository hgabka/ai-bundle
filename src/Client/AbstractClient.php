<?php

namespace Hgabka\AiBundle\Client;

use Hgabka\AiBundle\Exception\AiException;
use Hgabka\AiBundle\Exception\AiFailure;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Common options of the built in clients: api_key, model, base_url (also for compatible services), timeout,
 * max_duration.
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
            ] + (isset($this->options['max_duration']) ? ['max_duration' => (float) $this->options['max_duration']] : []));
            $status = $response->getStatusCode();
            $content = $response->getContent(false);
        } catch (ExceptionInterface $e) {
            throw new AiException(sprintf('%s is not reachable: %s', $this->getLabel(), $e->getMessage()), 0, $e, AiFailure::Unreachable, $e->getMessage());
        }

        $data = json_decode($content, true);
        // some errors come with a successful status, in an "error" field
        $error = is_array($data) ? ($data['error'] ?? null) : null;
        $detail = is_array($error) ? ($error['message'] ?? null) : (is_array($data) && $status >= 400 ? ($data['message'] ?? null) : null);
        if ($status >= 400 || is_string($detail)) {
            throw new AiException(sprintf('%s answered with %d: %s', $this->getLabel(), $status, is_string($detail) ? $detail : substr($content, 0, 200)), $status, null, AiFailure::Rejected, is_string($detail) ? $detail : null, is_array($error) && is_string($error['code'] ?? $error['type'] ?? null) ? ($error['code'] ?? $error['type']) : null);
        }
        if (!is_array($data)) {
            throw new AiException(sprintf('%s did not answer with JSON.', $this->getLabel()));
        }

        return $data;
    }
}
