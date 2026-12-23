<?php

namespace Hgabka\AiBundle\Client;

use Hgabka\AiBundle\Exception\AiException;
use Hgabka\AiBundle\Exception\AiFailure;

/**
 * OpenAI: Chat Completions (which compatible services know too), and the Responses API for requests with files
 * (pdf, Word, PowerPoint, ...). The model is required.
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
        if ([] !== $request->files) {
            return $this->respond($request);
        }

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
        if (null !== $request->schema) {
            $body['response_format'] = ['type' => 'json_schema', 'json_schema' => ['name' => 'response_schema', 'strict' => true, 'schema' => $request->schema]];
        } elseif ($request->json) {
            $body['response_format'] = ['type' => 'json_object'];
        }

        $data = $this->send('/v1/chat/completions', $body);

        $choice = $data['choices'][0] ?? [];
        $refusal = $choice['message']['refusal'] ?? null;
        if (is_string($refusal) && '' !== $refusal) {
            throw new AiException('OpenAI refused to answer: ' . $refusal, reason: AiFailure::Refused, detail: $refusal);
        }
        if ('length' === ($choice['finish_reason'] ?? null)) {
            throw new AiException('The answer of OpenAI was cut off: send less at once.');
        }
        $text = $choice['message']['content'] ?? null;
        if (!is_string($text) || '' === $text) {
            throw new AiException('OpenAI did not answer with text.');
        }

        return $text;
    }

    /**
     * @throws AiException
     */
    private function respond(AiRequest $request): string
    {
        $content = '' === $request->prompt ? [] : [['type' => 'input_text', 'text' => $request->prompt]];
        foreach ($request->images as $image) {
            $content[] = ['type' => 'input_image', 'image_url' => sprintf('data:%s;base64,%s', $image->mimeType, base64_encode($image->data))];
        }
        foreach ($request->files as $file) {
            $content[] = ['type' => 'input_file', 'filename' => $file->filename, 'file_data' => sprintf('data:%s;base64,%s', $file->mimeType, base64_encode($file->data))];
        }

        $input = '' === $request->system ? [] : [['role' => 'system', 'content' => $request->system]];
        $input[] = ['role' => 'user', 'content' => $content];
        $body = ['model' => $request->model ?? $this->options['model'] ?? '', 'input' => $input];
        if (null !== $request->schema) {
            $body['text'] = ['format' => ['type' => 'json_schema', 'name' => 'response_schema', 'strict' => true, 'schema' => $request->schema]];
        } elseif ($request->json) {
            $body['text'] = ['format' => ['type' => 'json_object']];
        }

        $data = $this->send('/v1/responses', $body);

        if ('incomplete' === ($data['status'] ?? null)) {
            throw new AiException('The answer of OpenAI was cut off: send less at once.');
        }
        foreach ($data['output'] ?? [] as $item) {
            if ('message' !== ($item['type'] ?? null)) {
                continue;
            }
            foreach ($item['content'] ?? [] as $part) {
                if ('refusal' === ($part['type'] ?? null)) {
                    $refusal = (string) ($part['refusal'] ?? '');

                    throw new AiException('OpenAI refused to answer: ' . $refusal, reason: AiFailure::Refused, detail: $refusal);
                }
                if ('output_text' === ($part['type'] ?? null) && '' !== (string) ($part['text'] ?? '')) {
                    return (string) $part['text'];
                }
            }
        }

        throw new AiException('OpenAI did not answer with text.');
    }

    /**
     * @param array<string, mixed> $body
     *
     * @throws AiException
     *
     * @return array<string, mixed>
     */
    private function send(string $path, array $body): array
    {
        // the address of one of the endpoints is accepted as base_url too
        $base = preg_replace('#(/v1(/(responses|chat/completions))?)?/*$#', '', (string) ($this->options['base_url'] ?? 'https://api.openai.com'));

        return $this->post(
            $base . $path,
            ['Authorization' => 'Bearer ' . $this->options['api_key']],
            $body,
        );
    }
}
