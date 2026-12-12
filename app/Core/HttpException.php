<?php
declare(strict_types=1);

namespace OviLink\Core;

final class HttpException extends \RuntimeException
{
    public function __construct(public int $status, string $message = '', public array $errors = [])
    {
        parent::__construct($message ?: match ($status) {
            400 => 'Bad request',
            401 => 'Please sign in',
            403 => 'You do not have access to this',
            404 => 'Not found',
            405 => 'Method not allowed',
            419 => 'Your session expired. Please refresh and try again.',
            422 => 'Please check the highlighted fields',
            429 => 'Too many attempts. Please wait a moment and try again.',
            default => 'Something went wrong',
        });
    }
}
