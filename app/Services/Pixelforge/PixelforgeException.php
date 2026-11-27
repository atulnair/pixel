<?php

namespace App\Services\Pixelforge;

use Exception;
use Illuminate\Http\Client\Response;
use Throwable;

class PixelforgeException extends Exception
{
    public function __construct(
        public readonly string $code,
        string $message,
        public readonly int $status = 0,
        public readonly ?string $type = null,
        public readonly mixed $param = null,
        public readonly mixed $errors = null,
        public readonly ?Response $response = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }

    public function isContentPolicy(): bool
    {
        return $this->code === 'content_policy_violation';
    }

    public function isRateLimited(): bool
    {
        return in_array($this->code, [
            'rate_limit_exceeded',
            'concurrency_limit_exceeded',
            'daily_limit_exceeded',
        ], true);
    }

    public function userMessage(): string
    {
        return match ($this->code) {
            'content_policy_violation' => 'Your prompt was rejected by Pixelforge’s content policy. Nothing was charged.',
            'rate_limit_exceeded' => 'Too many requests right now. Please wait a moment and try again.',
            'concurrency_limit_exceeded' => 'Too many generations in progress. Wait for one to finish, then retry.',
            'daily_limit_exceeded' => 'Daily generation quota is used up. Try again tomorrow (UTC).',
            'overloaded' => 'Pixelforge is temporarily overloaded. Please try again.',
            'validation_failed' => $this->getMessage(),
            default => $this->getMessage() ?: 'Something went wrong talking to Pixelforge.',
        };
    }
}
