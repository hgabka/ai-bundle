<?php

namespace Hgabka\AiBundle\Exception;

use RuntimeException;

/**
 * There is no answer: no usable client, the service is not reachable, refused or cut off the answer.
 */
class AiException extends RuntimeException
{
}
