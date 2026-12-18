<?php
declare(strict_types=1);
namespace App\Controllers\Portal;

use App\Core\{Controller, Auth as CoreAuth, Database, Session, Csrf, Request};
use App\Support\Phone;

final class AuthController extends Controller
{
    public function login(): void
    {
        if (Session::get('portal_customer')) {
            $this->redirect('/portal/dashboard');
        }
        $this->view('portal/auth/login', [], 'layouts/portal');
    }

    public function authenticate(): void
    {
        if (!Csrf::verify(new Request())) {
            $this->portalJson(['ok' => false, 'error' => __('errors.csrf')], 419);
        }

        $identifier = trim((string) ($this->request->post('identifier', '')));
        $password   = (string) ($this->request->post('password', ''));

        if ($identifier === '' || $password === '') {
            $this->portalJson(['ok' => false, 'error' => __('portal.fill_fields')]);
        }

        $customer = Database::one(
            "SELECT * FROM customers WHERE deleted_at IS NULL AND (phone = ? OR email = ?) LIMIT 1",
            [$identifier, $identifier]
        );

        if (!$customer || !($customer['portal_password_hash'] ?? null) || !password_verify($password, $customer['portal_password_hash'])) {
            password_verify($password, '$2y$10$DLDyE2bZ5SG/CAd9zAKIMO89s5s7Edvvf.tJrIcHxEIhUbKpZHZp2');
            $this->portalJson(['ok' => false, 'error' => __('portal.invalid_credentials')]);
        }

        if ((int) $customer['is_active'] === 0 || (string) $customer['status'] === 'disconnected') {
            $this->portalJson(['ok' => false, 'error' => __('portal.account_disabled')]);
        }

        // Quota-exceeded / suspended customers go to the captive portal (walled garden).
        $redirect = url('/portal/dashboard');
        if ((string) $customer['status'] === 'suspended') {
            $redirect = url('/portal/captive');
        }

        Session::set('portal_customer', [
            'id'          => (int) $customer['id'],
            'customer_code' => $customer['customer_code'],
            'full_name'   => $customer['full_name'],
            'phone'       => $customer['phone'],
            'email'       => $customer['email'],
            'status'      => $customer['status'],
            'area_id'     => $customer['area_id'] ?? null,
        ]);
        Session::set('portal_loaded', time());

        $this->portalJson(['ok' => true, 'redirect' => $redirect]);
    }

    public function logout(): void
    {
        Session::forget('portal_customer');
        Session::forget('portal_loaded');
        setcookie('bol_portal_remember', '', time() - 3600, '/');
        $this->redirect('/portal/login');
    }

    public function register(): void
    {
        $this->view('portal/auth/register', [
            'areas' => Database::all('SELECT * FROM areas WHERE is_active = 1 ORDER BY name'),
            'pkgs'  => Database::all("SELECT * FROM packages WHERE is_active = 1 ORDER BY price"),
        ], 'layouts/portal');
    }

    public function storeRegister(): void
    {
        if (!Csrf::verify(new Request())) {
            $this->portalJson(['ok' => false, 'error' => __('errors.csrf')], 419);
        }

        $data = [
            'full_name'      => trim((string) ($this->request->post('full_name', ''))),
            'phone'          => Phone::normalize((string) ($this->request->post('phone', ''))),
            'alt_phone'      => Phone::normalize((string) ($this->request->post('alt_phone', ''))),
            'email'          => trim((string) ($this->request->post('email', ''))),
            'address'        => trim((string) ($this->request->post('address', ''))),
            'area_id'        => (int) ($this->request->post('area_id', 0)),
            'package_id'     => (int) ($this->request->post('package_id', 0)),
            'password'       => (string) ($this->request->post('password', '')),
            'password_confirm' => (string) ($this->request->post('password_confirm', '')),
        ];

        $errors = [];
        if ($data['full_name'] === '') { $errors['full_name'] = __('validation.required'); }
        if (!Phone::isValidBd($data['phone'])) { $errors['phone'] = __('validation.phone_bd'); }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) { $errors['email'] = __('validation.email'); }
        if ($data['address'] === '') { $errors['address'] = __('validation.required'); }
        if ($data['area_id'] <= 0) { $errors['area_id'] = __('validation.required'); }
        if ($data['package_id'] <= 0) { $errors['package_id'] = __('validation.required'); }
        if (strlen($data['password']) < 8) { $errors['password'] = __('validation.password_policy'); }
        if ($data['password'] !== $data['password_confirm']) { $errors['password_confirm'] = __('validation.confirmed'); }

        if ($data['phone'] !== '' && Database::value('SELECT COUNT(*) FROM customers WHERE phone = ? AND deleted_at IS NULL', [$data['phone']]) > 0) {
            $errors['phone'] = __('portal.phone_exists');
        }
        if ($data['email'] !== '' && Database::value('SELECT COUNT(*) FROM customers WHERE email = ? AND deleted_at IS NULL', [$data['email']]) > 0) {
            $errors['email'] = __('portal.email_exists');
        }

        if ($errors) {
            $this->portalJson(['ok' => false, 'errors' => $errors]);
        }

        try {
            $id = (int) Database::transaction(function () use ($data) {
                $custId = Database::insert('customers', [
                    'customer_code'      => \App\Services\NumberSequence::next('customer'),
                    'full_name'          => $data['full_name'],
                    'phone'              => $data['phone'],
                    'alt_phone'          => $data['alt_phone'],
                    'email'              => $data['email'] ?: null,
                    'address'            => $data['address'],
                    'area_id'            => $data['area_id'],
                    'status'             => 'pending_install',
                    'billing_mode'       => 'calendar',
                    'portal_password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                    'registered_at'      => date('Y-m-d'),
                    'created_by'         => null,
                ]);

                $pkg = Database::one('SELECT * FROM packages WHERE id = ?', [$data['package_id']]);
                if ($pkg) {
                    Database::insert('connections', [
                        'customer_id'     => $custId,
                        'package_id'      => (int) $pkg['id'],
                        'router_id'       => 0,
                        'auth_type'       => $pkg['auth_type'],
                        'username'        => 'bol' . $custId,
                        'password_enc'    => \App\Core\Crypto::encrypt(bin2hex(random_bytes(8))),
                        'status'          => 'pending',
                        'provision_state' => 'not_required',
                    ]);
                    Database::insert('customer_wallets', ['customer_id' => $custId]);
                }

                return $custId;
            });

            $this->portalJson(['ok' => true, 'message' => __('portal.registration_success'), 'redirect' => url('/portal/login')]);
        } catch (\Throwable $e) {
            $this->portalJson(['ok' => false, 'error' => $e->getMessage()]);
        }
    }

    private function portalJson(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
