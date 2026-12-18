<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Services\NetworkTopologyService;

final class NetworkTopologyController extends Controller
{
    public function index(): void
    {
        $this->view('network/topology', [
            'title' => __('net.topology'),
            'topology' => NetworkTopologyService::build(),
        ]);
    }
}
