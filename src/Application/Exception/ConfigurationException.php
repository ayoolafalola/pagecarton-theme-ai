<?php

declare(strict_types=1);

namespace PageCarton\Application\Exception;

/** A server-side setting (such as an AI provider key) is missing. */
final class ConfigurationException extends \RuntimeException {}
