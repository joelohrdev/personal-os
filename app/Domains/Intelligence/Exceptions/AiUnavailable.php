<?php

namespace App\Domains\Intelligence\Exceptions;

use RuntimeException;

/**
 * The model could not be used: turned off, misconfigured, unreachable, refused, or its
 * answer did not match the expected shape. Callers show a friendly message and carry on.
 */
class AiUnavailable extends RuntimeException {}
