<?php

namespace Hgabka\AiBundle\Client;

use Hgabka\AiBundle\Exception\AiException;
use Hgabka\AiBundle\Exception\AiFailure;

/**
 * Claude (Anthropic Messages API). Own option: max_tokens. No sampling parameters are sent: the API of version
 * 2026-10-21 rejects them. There is no JSON switch: give a schema, or ask for it in the prompt. Files: pdf and
 * plain text.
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
        $attached = [...array_map($this->document(...), $request->files), ...$images];
        $text = '' === $request->prompt ? [] : [['type' => 'text', 'text' => $request->prompt]];
        $content = [] === $attached ? $request->prompt : [...$attached, ...$text];

        $body = [
            'model' => $request->model ?? $this->options['model'] ?? self::DEFAULT_MODEL,
            'max_tokens' => (int) ($this->options['max_tokens'] ?? 8192),
            'messages' => [['role' => 'user', 'content' => $content]],
        ];
        if ('' !== $request->system) {
            $body['system'] = $request->system;
        }
        if (null !== $request->schema) {
            $body['output_config'] = ['format' => ['type' => 'json_schema', 'schema' => $request->schema]];
        }

        $data = $this->post(
            ($this->options['base_url'] ?? 'https://api.anthropic.com') . '/v1/messages',
            ['x-api-key' => (string) $this->options['api_key'], 'anthropic-version' => self::API_VERSION],
            $body,
        );

        $stop = $data['stop_reason'] ?? null;
        if ('refusal' === $stop) {
            throw new AiException('Claude refused to answer.', reason: AiFailure::Refused);
        }
        if ('max_tokens' === $stop) {
            throw new AiException('The answer of Claude was cut off: raise "max_tokens" or send less at once.');
        }

        if ('schema_enforcement_failed' === $stop) {
            throw new AiException('The answer of Claude does not follow the schema.');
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

    /**
     * @throws AiException
     *
     * @return array<string, mixed>
     */
    private function document(AiFile $file): array
    {
        $source = match ($file->mimeType) {
            'application/pdf' => ['type' => 'base64', 'media_type' => $file->mimeType, 'data' => base64_encode($file->data)],
            'text/plain' => ['type' => 'text', 'media_type' => $file->mimeType, 'data' => $file->data],
            default => throw new AiException(sprintf('Claude takes pdf and plain text files, not "%s".', $file->filename), reason: AiFailure::Unsupported),
        };

        return ['type' => 'document', 'source' => $source, 'title' => $file->filename];
    }
}
