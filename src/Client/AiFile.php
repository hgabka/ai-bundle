<?php

namespace Hgabka\AiBundle\Client;

/**
 * A document of a request: its bytes, type and name. OpenAI takes pdf, Word, PowerPoint and more, Claude pdf and
 * plain text.
 */
final readonly class AiFile
{
    public function __construct(public string $data, public string $mimeType, public string $filename)
    {
    }
}
