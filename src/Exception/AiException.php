<?php

namespace Hgabka\AiBundle\Exception;

use RuntimeException;
use Throwable;

/**
 * There is no answer: no usable client, the service is not reachable, refused or cut off the answer.
 * The code is the HTTP status, if the service answered with an error.
 */
class AiException extends RuntimeException
{
    public function __construct(
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
        public readonly AiFailure $reason = AiFailure::BadAnswer,
        /** the own words of the service: its error message or refusal */
        public readonly ?string $detail = null,
        /** the own error code of the service, e.g. "model_not_found" */
        public readonly ?string $errorCode = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
