<?php
declare(strict_types=1);
namespace App\Services;

/** Error that maps to an HTTP status in the agent API. */
final class ApiException extends \RuntimeException
{
    public function __construct(string $message, public readonly int $status = 400) { parent::__construct($message); }
}
