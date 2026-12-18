<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller};
use App\Services\NotificationService;

final class NotificationController extends Controller
{
    public function markRead(): void
    {
        NotificationService::markAllRead((int) Auth::id());
        $this->json(['ok' => true]);
    }
}
