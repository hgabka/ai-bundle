<?php

namespace Hgabka\AiBundle\Exception;

/**
 * Why there is no answer: the caller decides by it whether trying again makes sense.
 */
enum AiFailure
{
    /** there is no client with a key */
    case NotConfigured;
    /** the request did not get through */
    case Unreachable;
    /** the service answered with an error */
    case Rejected;
    /** the model did not want to answer */
    case Refused;
    /** the client cannot send this kind of file */
    case Unsupported;
    /** cut off, empty or unreadable answer */
    case BadAnswer;
}
