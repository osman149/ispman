<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Session, Request};
use App\Support\Paginator;

final class InventoryController extends Controller
{
    public function index(): void
    {
        $q      = trim((string) ($this->request->query('q') ?? ''));
        $category = $this->request->query('category', '');
        $page   = $this->page();

        $where = []; $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(i.sku LIKE ? OR i.name LIKE ?)';
            $params = array_merge($params, [$like, $like]);
        }
        if ($category !== '') { $where[] = 'i.category = ?'; $params[] = $category; }

        $select = 'i.*, 
            (SELECT COALESCE(SUM(CASE WHEN sm.movement_type = "purchase" THEN sm.quantity ELSE -sm.quantity END), 0)
             FROM stock_movements sm WHERE sm.item_id = i.id) AS calculated_qty';
        $from = 'inventory_items i';
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $result = Paginator::run($select, $from . ' ' . $whereSql, $params, 'i.name ASC', $page, 25);

        $categories = ['router' => 'Router', 'onu' => 'ONU/ONT', 'cable' => 'Cable', 'connector' => 'Connector', 'switch' => 'Switch', 'tool' => 'Tool', 'other' => 'Other'];

        $this->view('inventory/index', [
            'title'     => __('nav.inventory'),
            'items'     => $result['rows'],
            'total'     => $result['total'],
            'page'      => $result['page'],
            'pages'     => $result['pages'],
            'q'         => $q,
            'category'  => $category,
            'categories' => $categories,
        ], 'layouts/main');
    }

    public function create(): void
    {
        $this->view('inventory/create', [
            'title' => __('inventory.add_item'),
        ], 'layouts/main');
    }

    public function store(): void
    {
        if (!\App\Core\Csrf::verify($this->request)) {
            $this->json(['ok' => false, 'error' => __('errors.csrf')], 419);
        }

        $sku      = trim((string) ($this->request->post('sku', '')));
        $name     = trim((string) ($this->request->post('name', '')));
        $category = (string) ($this->request->post('category', 'other'));
        $unit     = trim((string) ($this->request->post('unit', 'pcs')));
        $cost     = trim((string) ($this->request->post('unit_cost', '0')));
        $reorder  = trim((string) ($this->request->post('reorder_level', '0')));

        $errors = [];
        if ($sku === '') { $errors['sku'] = __('validation.required'); }
        if ($name === '') { $errors['name'] = __('validation.required'); }
        if (!is_numeric($cost) || (float) $cost < 0) { $errors['unit_cost'] = __('validation.money'); }
        if (!is_numeric($reorder) || (float) $reorder < 0) { $errors['reorder_level'] = __('validation.money'); }

        if (Database::value('SELECT COUNT(*) FROM inventory_items WHERE sku = ?', [$sku]) > 0) {
            $errors['sku'] = __('inventory.sku_exists');
        }

        if ($errors) { $this->json(['ok' => false, 'errors' => $errors], 422); }

        try {
            $id = Database::insert('inventory_items', [
                'sku'             => $sku,
                'name'            => $name,
                'category'        => $category,
                'unit'            => $unit,
                'quantity_on_hand'=> 0.00,
                'reorder_level'   => (float) $reorder,
                'unit_cost'       => (float) $cost,
                'is_active'       => 1,
            ]);

            if ((float) $cost > 0 && Database::value('SELECT COUNT(*) FROM inventory_items WHERE id = ? AND quantity_on_hand > 0', [$id]) === 0) {
                // Initial stock entry if quantity provided
                $initialQty = (float) ($this->request->post('initial_qty', 0));
                if ($initialQty > 0) {
                    Database::insert('stock_movements', [
                        'item_id'       => $id,
                        'movement_type' => 'purchase',
                        'quantity'      => $initialQty,
                        'unit_cost'     => (float) $cost,
                        'created_by'    => Auth::id(),
                    ]);
                    Database::update('inventory_items', ['quantity_on_hand' => $initialQty], 'id = ?', [$id]);
                }
            }

            $this->json(['ok' => true, 'redirect' => url('/inventory')]);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()]);
        }
    }

    public function edit(int $id): void
    {
        $item = Database::one('SELECT * FROM inventory_items WHERE id = ?', [$id]);
        if (!$item) {
            $this->redirect('/inventory');
        }
        $this->view('inventory/edit', [
            'title' => __('inventory.edit_item'),
            'item'  => $item,
        ], 'layouts/main');
    }

    public function update(int $id): void
    {
        if (!\App\Core\Csrf::verify($this->request)) {
            $this->json(['ok' => false, 'error' => __('errors.csrf')], 419);
        }

        $item = Database::one('SELECT * FROM inventory_items WHERE id = ?', [$id]);
        if (!$item) {
            $this->json(['ok' => false, 'error' => __('errors.not_found')]);
        }

        $name     = trim((string) ($this->request->post('name', '')));
        $category = (string) ($this->request->post('category', 'other'));
        $unit     = trim((string) ($this->request->post('unit', 'pcs')));
        $cost     = trim((string) ($this->request->post('unit_cost', '0')));
        $reorder  = trim((string) ($this->request->post('reorder_level', '0')));
        $isActive = !empty($this->request->post('is_active')) ? 1 : 0;

        $errors = [];
        if ($name === '') { $errors['name'] = __('validation.required'); }

        if ($errors) { $this->json(['ok' => false, 'errors' => $errors], 422); }

        try {
            Database::update('inventory_items', [
                'name'          => $name,
                'category'      => $category,
                'unit'          => $unit,
                'unit_cost'     => (float) $cost,
                'reorder_level' => (float) $reorder,
                'is_active'     => $isActive,
            ], 'id = ?', [$id]);

            $this->json(['ok' => true, 'redirect' => url('/inventory')]);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()]);
        }
    }

    public function stock(int $id): void
    {
        $item = Database::one('SELECT * FROM inventory_items WHERE id = ?', [$id]);
        if (!$item) {
            $this->redirect('/inventory');
        }

        $movements = Database::all(
            'SELECT sm.*, c.full_name AS customer_name, s.name AS supplier_name, u.name AS user_name
             FROM stock_movements sm
             LEFT JOIN customers c ON c.id = sm.customer_id
             LEFT JOIN suppliers s ON s.id = sm.supplier_id
             LEFT JOIN users u ON u.id = sm.created_by
             WHERE sm.item_id = ?
             ORDER BY sm.created_at DESC LIMIT 50',
            [$id]
        );

        $suppliers = Database::all('SELECT * FROM suppliers ORDER BY name');
        $customers = Database::all('SELECT id, customer_code, full_name FROM customers WHERE deleted_at IS NULL ORDER BY full_name LIMIT 100');

        $categories = ['router' => 'Router', 'onu' => 'ONU/ONT', 'cable' => 'Cable', 'connector' => 'Connector', 'switch' => 'Switch', 'tool' => 'Tool', 'other' => 'Other'];

        $this->view('inventory/stock', [
            'title'       => __('inventory.stock_movements', ['name' => $item['name']]),
            'item'        => $item,
            'movements'   => $movements,
            'suppliers'   => $suppliers,
            'customers'   => $customers,
            'categories'  => $categories,
        ], 'layouts/main');
    }

    public function stockStore(int $id): void
    {
        if (!\App\Core\Csrf::verify($this->request)) {
            $this->json(['ok' => false, 'error' => __('errors.csrf')], 419);
        }

        $item = Database::one('SELECT * FROM inventory_items WHERE id = ?', [$id]);
        if (!$item) {
            $this->json(['ok' => false, 'error' => __('errors.not_found')]);
        }

        $type        = (string) ($this->request->post('movement_type', 'purchase'));
        $quantity    = trim((string) ($this->request->post('quantity', '')));
        $unitCost    = trim((string) ($this->request->post('unit_cost', '0')));
        $customerId  = (int) ($this->request->post('customer_id', 0));
        $supplierId  = (int) ($this->request->post('supplier_id', 0));
        $serialNo    = trim((string) ($this->request->post('serial_no', '')));
        $note        = trim((string) ($this->request->post('note', '')));

        $errors = [];
        if (!in_array($type, ['purchase', 'issue_to_customer', 'issue_to_technician', 'return', 'adjustment'], true)) {
            $errors['movement_type'] = __('validation.invalid');
        }
        if (!is_numeric($quantity) || (float) $quantity <= 0) {
            $errors['quantity'] = __('validation.required');
        }

        if ($errors) { $this->json(['ok' => false, 'errors' => $errors], 422); }

        $qty = (float) $quantity;
        $newQty = (float) $item['quantity_on_hand'];

        if ($type === 'purchase' || $type === 'return' || $type === 'adjustment') {
            $newQty += $qty;
        } else {
            $newQty -= $qty;
            if ($newQty < 0) {
                $this->json(['ok' => false, 'error' => __('inventory.insufficient_stock')]);
            }
        }

        try {
            Database::transaction(function () use ($id, $type, $qty, $unitCost, $customerId, $supplierId, $serialNo, $note, $newQty) {
                Database::insert('stock_movements', [
                    'item_id'       => $id,
                    'movement_type' => $type,
                    'quantity'      => $qty,
                    'unit_cost'     => (float) $unitCost,
                    'customer_id'   => $customerId ?: null,
                    'supplier_id'   => $supplierId ?: null,
                    'serial_no'     => $serialNo ?: null,
                    'note'          => $note,
                    'created_by'    => Auth::id(),
                ]);
                Database::update('inventory_items', ['quantity_on_hand' => $newQty], 'id = ?', [$id]);
            });

            $this->json(['ok' => true, 'redirect' => url('/inventory/stock/' . $id)]);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()]);
        }
    }

    public function lowStock(): void
    {
        $categories = ['router' => 'Router', 'onu' => 'ONU/ONT', 'cable' => 'Cable', 'connector' => 'Connector', 'switch' => 'Switch', 'tool' => 'Tool', 'other' => 'Other'];

        $items = Database::all(
            "SELECT * FROM inventory_items 
             WHERE is_active = 1 
               AND quantity_on_hand <= reorder_level 
               AND reorder_level > 0
             ORDER BY name ASC"
        );

        $this->view('inventory/low_stock', [
            'title'     => __('inventory.low_stock'),
            'items'     => $items,
            'categories' => $categories,
        ], 'layouts/main');
    }
}
