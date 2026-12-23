<?php

namespace Hgabka\AiBundle\Client;

/**
 * One question to a model.
 */
final readonly class AiRequest
{
    /**
     * @param string                $prompt the message of the user
     * @param string                $system what the model is and how it answers
     * @param list<AiImage>         $images the pictures the prompt is about
     * @param bool                  $json   the answer is a JSON object (the prompt must say so and describe it)
     * @param ?string               $model  another model than the configured one of the client
     * @param list<AiFile>          $files
     * @param ?array<string, mixed> $schema JSON schema of the answer (an object): the service enforces it
     */
    public function __construct(
        public string $prompt,
        public string $system = '',
        public array $images = [],
        public bool $json = false,
        public ?string $model = null,
        public array $files = [],
        public ?array $schema = null,
    ) {
    }
}
