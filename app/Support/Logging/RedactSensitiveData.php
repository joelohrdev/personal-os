<?php

namespace App\Support\Logging;

use Illuminate\Log\Logger;
use Monolog\Logger as Monolog;
use Monolog\LogRecord;

/**
 * Log channel tap that masks values stored under sensitive context keys.
 * It cannot detect secrets written into the message text itself.
 */
class RedactSensitiveData
{
    private const SENSITIVE_KEY = '/password|secret|token|recovery_?codes?|authorization|cookie|api_?key|credential/i';

    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();

        if ($monolog instanceof Monolog) {
            $monolog->pushProcessor(fn (LogRecord $record): LogRecord => $record->with(
                context: $this->redact($record->context),
                extra: $this->redact($record->extra),
            ));
        }
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE_KEY, $key) === 1) {
                $data[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $data[$key] = $this->redact($value);
            }
        }

        return $data;
    }
}
