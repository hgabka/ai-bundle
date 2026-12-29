<?php

namespace Hgabka\AiBundle\Tests;

use Hgabka\AiBundle\Client\AiFile;
use Hgabka\AiBundle\Client\AiRequest;
use Hgabka\AiBundle\Client\ClaudeClient;
use Hgabka\AiBundle\Client\OpenAiClient;
use Hgabka\AiBundle\Exception\AiException;
use Hgabka\AiBundle\Exception\AiFailure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use const JSON_THROW_ON_ERROR;

/**
 * @coversNothing
 */
class FilesTest extends TestCase
{
    private const array SCHEMA = ['type' => 'object', 'properties' => ['a' => ['type' => 'string']], 'required' => ['a'], 'additionalProperties' => false];

    /** @var array<string, mixed> */
    private array $body = [];

    private string $url = '';

    public function testOpenAiSendsFilesAndTheSchemaToTheResponsesApi(): void
    {
        $answer = ['error' => null, 'output' => [['type' => 'reasoning'], ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"a":"b"}']]]]];
        $client = new OpenAiClient($this->http($answer), ['api_key' => 'k', 'model' => 'm']);

        self::assertSame('{"a":"b"}', $client->complete(new AiRequest('ad', 'sys', files: [new AiFile('DATA', 'application/msword', 'cv.doc')], schema: self::SCHEMA)));
        self::assertSame('https://api.openai.com/v1/responses', $this->url);
        self::assertSame(['role' => 'system', 'content' => 'sys'], $this->body['input'][0]);
        self::assertSame(['input_text', 'input_file'], array_column($this->body['input'][1]['content'], 'type'));
        self::assertSame('data:application/msword;base64,' . base64_encode('DATA'), $this->body['input'][1]['content'][1]['file_data']);
        self::assertSame(self::SCHEMA, $this->body['text']['format']['schema']);
    }

    public function testClaudeSendsPdfAsADocumentBeforeTheTextWithTheSchema(): void
    {
        $client = new ClaudeClient($this->http(['content' => [['type' => 'text', 'text' => '{}']]]), ['api_key' => 'k']);
        $client->complete(new AiRequest('ad', files: [new AiFile('DATA', 'application/pdf', 'cv.pdf')], schema: self::SCHEMA));

        self::assertSame(['document', 'text'], array_column($this->body['messages'][0]['content'], 'type'));
        self::assertSame('json_schema', $this->body['output_config']['format']['type']);
    }

    public function testClaudeDoesNotTakeAWordFile(): void
    {
        try {
            new ClaudeClient($this->http([]), ['api_key' => 'k'])->complete(new AiRequest('', files: [new AiFile('D', 'application/msword', 'cv.doc')]));
            self::fail('no exception');
        } catch (AiException $e) {
            self::assertSame(AiFailure::Unsupported, $e->reason);
            self::assertSame('', $this->url, 'nothing is sent');
        }
    }

    public function testTheAddressOfAnEndpointWorksAsBaseUrl(): void
    {
        foreach (['https://x.test', 'https://x.test/', 'https://x.test/v1', 'https://x.test/v1/responses', 'https://x.test/v1/chat/completions'] as $base) {
            new OpenAiClient($this->http(['choices' => [['message' => ['content' => 'ok']]]]), ['api_key' => 'k', 'model' => 'm', 'base_url' => $base])->complete(new AiRequest('p'));
            self::assertSame('https://x.test/v1/chat/completions', $this->url, $base);
        }
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('failures')]
    public function testTheReasonOfAFailure(array $body, int $status, AiFailure $reason, ?string $detail, ?string $code): void
    {
        try {
            new OpenAiClient($this->http($body, $status), ['api_key' => 'k', 'model' => 'm'])->complete(new AiRequest('p', files: [new AiFile('D', 'application/pdf', 'a.pdf')]));
            self::fail('no exception');
        } catch (AiException $e) {
            self::assertSame([$reason, $detail, $code], [$e->reason, $e->detail, $e->errorCode]);
        }
    }

    /**
     * @return iterable<string, array{array<string, mixed>, int, AiFailure, ?string, ?string}>
     */
    public static function failures(): iterable
    {
        yield 'error status' => [['error' => ['message' => 'no', 'code' => 'model_not_found']], 404, AiFailure::Rejected, 'no', 'model_not_found'];
        yield 'error in a successful answer' => [['error' => ['message' => 'no']], 200, AiFailure::Rejected, 'no', null];
        yield 'refusal' => [['output' => [['type' => 'message', 'content' => [['type' => 'refusal', 'refusal' => 'never']]]]], 200, AiFailure::Refused, 'never', null];
        yield 'empty' => [['output' => []], 200, AiFailure::BadAnswer, null, null];
    }

    /**
     * @param array<string, mixed> $answer
     */
    private function http(array $answer, int $status = 200): MockHttpClient
    {
        return new MockHttpClient(function (string $method, string $url, array $options) use ($answer, $status): MockResponse {
            $this->url = $url;
            $this->body = json_decode($options['body'], true);

            return new MockResponse(json_encode($answer, JSON_THROW_ON_ERROR), ['http_code' => $status]);
        });
    }
}
