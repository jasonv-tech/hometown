<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Support\Typed;
use Exception;
use Illuminate\Http\JsonResponse;

/**
 * ApplicationException is the base exception for all application-level errors.
 * Provides JSON responses and error tracking.
 */
abstract class ApplicationException extends Exception
{
    public function __construct(
        string $message = '',
        public readonly string $errorCode = 'APPLICATION_ERROR',
        int $code = 500,
    ) {
        parent::__construct($message, $code);
    }

    /**
     * Render the exception as a JSON response.
     */
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->message,
            'error' => $this->errorCode,
        ], Typed::int($this->code));
    }

    /**
     * Log the exception.
     */
    public function report(): void
    {
        if (config('app.debug')) {
            logger()->error($this->message, [
                'exception' => static::class,
                'code' => $this->errorCode,
            ]);
        }
    }
}
