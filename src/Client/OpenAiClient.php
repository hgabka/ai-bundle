<?php

namespace Hgabka\AiBundle\Client;

use Hgabka\AiBundle\Exception\AiException;

/**
 * OpenAI (Chat Completions). The model is required.
 */
final class OpenAiClient extends AbstractClient
{
    public function getName(): string
    {
        return 'openai';
    }

    public function getLabel(): string
    {
        return 'OpenAI';
    }

    public function complete(AiRequest $request): string
    {
        $content = $request->prompt;
        if ([] !== $request->images) {
            $content = [['type' => 'text', 'text' => $request->prompt]];
            foreach ($request->images as $image) {
                $content[] = ['type' => 'image_url', 'image_url' => ['url' => sprintf('data:%s;base64,%s', $image->mimeType, base64_encode($image->data))]];
            }
        }

        $messages = '' === $request->system ? [] : [['role' => 'system', 'content' => $request->system]];
        $messages[] = ['role' => 'user', 'content' => $content];
        $body = ['model' => $request->model ?? $this->options['model'] ?? '', 'messages' => $messages];
        if ($request->json) {
            $body['response_format'] = ['type' => 'json_object'];
        }

        $data = $this->post(
            ($this->options['base_url'] ?? 'https://api.openai.com') . '/v1/chat/completions',
            ['Authorization' => 'Bearer ' . $this->options['api_key']],
            $body,
        );

        $choice = $data['choices'][0] ?? [];
        if ('length' === ($choice['finish_reason'] ?? null)) {
            throw new AiException('The answer of OpenAI was cut off: send less at once.');
        }
        $text = $choice['message']['content'] ?? null;
        if (!is_string($text) || '' === $text) {
            throw new AiException('OpenAI did not answer with text.');
        }

        return $text;
    }
}
