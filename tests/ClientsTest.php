<?php

namespace Hgabka\AiBundle\Tests;

use Hgabka\AiBundle\Client\AiClientProvider;
use Hgabka\AiBundle\Client\AiImage;
use Hgabka\AiBundle\Client\AiRequest;
use Hgabka\AiBundle\Client\ClaudeClient;
use Hgabka\AiBundle\Client\OpenAiClient;
use Hgabka\AiBundle\Exception\AiException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * @coversNothing
 */
class ClientsTest extends TestCase
{
    /** @var list<array<string, mixed>> */
    private array $sent = [];

    public function testClaudeSendsThePictureBeforeThePrompt(): void
    {
        $client = new ClaudeClient($this->http(['content' => [['type' => 'thinking', 'thinking' => ''], ['type' => 'text', 'text' => 'ok']]]), ['api_key' => 'k']);

        $this->assertSame('ok', $client->complete(new AiRequest('What?', 'Be short.', [new AiImage('PIC', 'image/png')])));
        $this->assertSame('claude-haiku-5-5', $this->sent[0]['model']);
        $this->assertSame('Be short.', $this->sent[0]['system']);
        $this->assertSame(['image', 'text'], array_column($this->sent[0]['messages'][0]['content'], 'type'));
    }

    public function testOpenAiSendsPlainTextAndAsksForJson(): void
    {
        $client = new OpenAiClient($this->http(['choices' => [['message' => ['content' => '{}']]]]), ['api_key' => 'k', 'model' => 'm']);

        $this->assertSame('{}', $client->complete(new AiRequest('Hi', json: true)));
        $this->assertSame([['role' => 'user', 'content' => 'Hi']], $this->sent[0]['messages']);
        $this->assertSame(['type' => 'json_object'], $this->sent[0]['response_format']);
    }

    /**
     * @param array<string, mixed> $answer
     */
    #[DataProvider('unusableAnswers')]
    public function testAnUnusableAnswerIsAnError(array $answer, int $status, string $message): void
    {
        $client = new ClaudeClient($this->http($answer, $status), ['api_key' => 'k']);

        $this->expectException(AiException::class);
        $this->expectExceptionMessage($message);
        $client->complete(new AiRequest('Hi'));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, int, string}>
     */
    public static function unusableAnswers(): iterable
    {
        yield 'refusal' => [['stop_reason' => 'refusal', 'content' => []], 200, 'refused'];
        yield 'cut off' => [['stop_reason' => 'max_tokens', 'content' => [['type' => 'text', 'text' => 'a']]], 200, 'cut off'];
        yield 'empty' => [['content' => []], 200, 'did not answer with text'];
        yield 'error' => [['error' => ['message' => 'bad key']], 401, '401: bad key'];
    }

    public function testTheChosenClientOfATaskIsNotReplaced(): void
    {
        $http = $this->http([]);
        $claude = new ClaudeClient($http, ['api_key' => '']);
        $openai = new OpenAiClient($http, ['api_key' => 'k', 'model' => 'm']);
        $provider = new AiClientProvider([$claude, $openai], 'claude');

        $this->assertSame($openai, $provider->getDefault());
        $this->assertSame($openai, $provider->forTask(null));
        $this->assertNull($provider->forTask('claude'));
        $this->assertSame(['openai'], array_keys($provider->all()));
    }

    /**
     * @param array<string, mixed> $answer
     */
    private function http(array $answer, int $status = 200): MockHttpClient
    {
        return new MockHttpClient(function (string $method, string $url, array $options) use ($answer, $status): MockResponse {
            $this->sent[] = json_decode((string) $options['body'], true);

            return new MockResponse((string) json_encode($answer), ['http_code' => $status]);
        });
    }
}
