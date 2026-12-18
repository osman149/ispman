<?php
declare(strict_types=1);
namespace App\Support;

use App\Core\{Config, Database};

final class Paginator
{
    /** @return array{rows:array,total:int,page:int,pages:int,per_page:int} */
    public static function run(string $select, string $from, array $params, string $orderBy, int $page, ?int $perPage = null): array
    {
        $perPage ??= (int) Config::get('per_page', 20);
        $total = (int) Database::value("SELECT COUNT(*) FROM $from", $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $rows = Database::all("SELECT $select FROM $from ORDER BY $orderBy LIMIT $perPage OFFSET " . (($page - 1) * $perPage), $params);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
    }
}
