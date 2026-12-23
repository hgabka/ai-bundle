<?php

namespace Hgabka\AiBundle\Client;

/**
 * A picture of a request: its bytes and type (jpeg, png, gif or webp).
 */
final readonly class AiImage
{
    public function __construct(public string $data, public string $mimeType)
    {
    }
}
