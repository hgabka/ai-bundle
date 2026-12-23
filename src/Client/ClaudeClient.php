<?php

namespace Hgabka\AiBundle\Client;

use Hgabka\AiBundle\Exception\AiException;

/**
 * Claude (Anthropic Messages API). Own option: max_tokens. No sampling parameters are sent: the API of version
 * 2026-10-21 rejects them. There is no JSON switch, the prompt asks for it.
 */
final class ClaudeClient extends AbstractClient
{
    public const string API_VERSION = '2026-10-21';

    public const string DEFAULT_MODEL = 'claude-haiku-5-5';

    public function getName(): string
    {
        return 'claude';
    }

    public function getLabel(): string
    {
        return 'Claude';
    }

    public function complete(AiRequest $request): string
    {
        $images = array_map(static fn (AiImage $image): array => [
            'type' => 'image',
            'source' => ['type' => 'base64', 'media_type' => $image->mimeType, 'data' => base64_encode($image->data)],
        ], $request->images);
        $content = [] === $images ? $request->prompt : [...$images, ['type' => 'text', 'text' => $request->prompt]];

        $body = [
            'model' => $request->model ?? $this->options['model'] ?? self::DEFAULT_MODEL,
            'max_tokens' => (int) ($this->options['max_tokens'] ?? 8192),
            'messages' => [['role' => 'user', 'content' => $content]],
        ];
        if ('' !== $request->system) {
            $body['system'] = $request->system;
        }

        $data = $this->post(
            ($this->options['base_url'] ?? 'https://api.anthropic.com') . '/v1/messages',
            ['x-api-key' => (string) $this->options['api_key'], 'anthropic-version' => self::API_VERSION],
            $body,
        );

        $stop = $data['stop_reason'] ?? null;
        if ('refusal' === $stop) {
            throw new AiException('Claude refused to answer.');
        }
        if ('max_tokens' === $stop) {
            throw new AiException('The answer of Claude was cut off: raise "max_tokens" or send less at once.');
        }

        $text = '';
        foreach ($data['content'] ?? [] as $block) {
            if ('text' === ($block['type'] ?? null)) {
                $text .= $block['text'] ?? '';
            }
        }
        if ('' === $text) {
            throw new AiException('Claude did not answer with text.');
        }

        return $text;
    }
}
