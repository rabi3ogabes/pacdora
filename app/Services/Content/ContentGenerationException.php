<?php

namespace App\Services\Content;

use RuntimeException;

/** A failure whose message is safe to show to an editor. */
class ContentGenerationException extends RuntimeException {}
