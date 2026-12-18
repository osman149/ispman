<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

/** Queues customer notifications from templates. Delivery is handled by IntegrationService/process queue. */
final class SmsQueue
{
    public static function queue(int $customerId, string $template, array $vars): void
    {
        try {
            IntegrationService::queueEvent($customerId, $template, $vars);
        } catch (\Throwable $e) {
            Logger::warning('Notification queue failed: ' . $e->getMessage(), ['customer_id' => $customerId, 'template' => $template]);
        }
    }
}
