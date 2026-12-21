<?php

namespace Kronos\Log\Writer;

use Kronos\Log\Exception\InvalidLogLevel;
use Kronos\Log\Logger;
use Override;
use Psr\Log\LogLevel;
use Sentry\ClientInterface;
use Sentry\Severity;
use Sentry\SentrySdk;
use Sentry\State\IsolationScope;
use Stringable;

class SentryWriter extends AbstractWriter
{
    public function __construct(
        private readonly ClientInterface $sentryClient
    ) {
    }

    #[Override]
    public function log(string $level, string | Stringable $message, array $context = []): void
    {
        $level = $this->getSentryLevelFromLogLevel($level);
        if ($this->hasExceptionInContext($context)) {
            $this->captureException($level, $message, $context);
        } else {
            $this->captureMessage($level, $message, $context);
        }
    }

    private function hasExceptionInContext($context): bool
    {
        return isset($context[Logger::EXCEPTION_CONTEXT]);
    }

    private function captureMessage(Severity $level, string | Stringable $message, array $context): void
    {
        $interpolatedMessage = $this->interpolate($message, $context);
        $sentryScope = $this->getSentryScope($level, $context);

        $this->sentryClient->captureMessage($interpolatedMessage, $level, $sentryScope);
    }

    private function captureException(Severity $level, string | Stringable $message, array $context): void
    {
        $exception = $context[Logger::EXCEPTION_CONTEXT];
        unset($context[Logger::EXCEPTION_CONTEXT]);

        if ($message) {
            $context['loggerMessage'] = $message;
        }

        $sentryScope = $this->getSentryScope($level, $context);
        $this->sentryClient->captureException($exception, $sentryScope);
    }

    /**
     * @psalm-suppress InternalMethod The SDK 5 upgrade guide documents the IsolationScope setters as public API
     */
    protected function getSentryScope($level, $context): IsolationScope
    {
        // A scope given to the client replaces the active isolation scope, so start from a copy of it.
        $scope = clone SentrySdk::getIsolationScope();
        $scope->setLevel($level);

        foreach ($context as $key => $value) {
            $scope->setExtra((string) $key, $value);
        }

        return $scope;
    }

    /**
     * @throws InvalidLogLevel
     */
    private function getSentryLevelFromLogLevel($level): Severity
    {
        return match ($level) {
            LogLevel::DEBUG => Severity::debug(),
            LogLevel::WARNING => Severity::warning(),
            LogLevel::ERROR => Severity::error(),
            LogLevel::CRITICAL, LogLevel::ALERT, LogLevel::EMERGENCY => Severity::fatal(),
            LogLevel::INFO, LogLevel::NOTICE => Severity::info(),
            default => throw new InvalidLogLevel($level),
        };
    }
}
