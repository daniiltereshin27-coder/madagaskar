<?php
declare(strict_types=1);

namespace App\Core;

/** Прерывает обработку и отдаёт страницу ошибки с нужным кодом (404, 410, 403…). */
final class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message ?: (string) $status, $status);
    }
}
