<?php

namespace App\Controllers;

use App\Models\AccessLogModel;
use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        if (session()->get('is_logged_in')) {
            return redirect()->to(base_url());
        }

        return view('auth/login');
    }

    public function process()
    {
        $throttler = service('throttler');
        $throttleKey = 'login-' . sha1((string)$this->request->getIPAddress());
        if (!$throttler->check($throttleKey, 10, MINUTE)) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan login. Silakan tunggu satu menit.');
        }

        $loginType = trim((string)$this->request->getPost('login_type'));
        $pinInput = trim((string)($this->request->getPost('pin') ?? $this->request->getPost('token') ?? ''));

        $userModel = new UserModel();

        // 1. Login menggunakan PIN 6 Digit (atau Token)
        if ($loginType === 'pin' || $loginType === 'token' || ($pinInput !== '' && $loginType !== 'password')) {
            if ($pinInput === '') {
                return redirect()->back()->withInput()->with('error', 'PIN login 6 digit wajib dimasukkan.');
            }

            $user = $userModel->where('login_token', $pinInput)->first();

            if (!$user) {
                AccessLogModel::record([
                    'username'    => 'pin-invalid',
                    'name'        => 'Percobaan PIN Gagal',
                    'role'        => 'guest',
                    'event_type'  => 'login_failed',
                    'method'      => 'POST',
                    'uri'         => 'auth/process',
                    'ip_address'  => AccessLogModel::resolveClientIp($this->request),
                    'user_agent'  => (string)$this->request->getUserAgent(),
                    'status_code' => 401,
                    'description' => 'Percobaan login dengan PIN tidak valid',
                ]);
                return redirect()->back()->withInput()->with('error', 'PIN login salah atau belum terdaftar.');
            }

            if ((int)$user['is_active'] !== 1) {
                AccessLogModel::record([
                    'user_id'     => $user['id'],
                    'username'    => $user['username'],
                    'name'        => $user['name'],
                    'role'        => $user['role'],
                    'event_type'  => 'login_failed',
                    'method'      => 'POST',
                    'uri'         => 'auth/process',
                    'ip_address'  => AccessLogModel::resolveClientIp($this->request),
                    'user_agent'  => (string)$this->request->getUserAgent(),
                    'status_code' => 403,
                    'description' => 'Percobaan login PIN pada akun nonaktif',
                ]);
                return redirect()->back()->with('error', 'Akun pengguna dinonaktifkan.');
            }

            session()->regenerate();

            session()->set([
                'user_id'       => $user['id'],
                'username'      => $user['username'],
                'name'          => $user['name'],
                'role'          => $user['role'],
                'is_logged_in'  => true,
                'last_activity' => time(),
            ]);

            $userModel->update($user['id'], [
                'last_login_at' => date('Y-m-d H:i:s'),
            ]);

            AccessLogModel::record([
                'user_id'     => $user['id'],
                'username'    => $user['username'],
                'name'        => $user['name'],
                'role'        => $user['role'],
                'event_type'  => 'login_pin',
                'method'      => 'POST',
                'uri'         => 'auth/process',
                'ip_address'  => AccessLogModel::resolveClientIp($this->request),
                'user_agent'  => (string)$this->request->getUserAgent(),
                'status_code' => 200,
                'description' => 'Login berhasil menggunakan PIN 6-Digit',
            ]);

            return redirect()->to(base_url())->with('success', 'Login berhasil via PIN! Selamat datang, ' . $user['name']);
        }

        // 2. Login menggunakan Username & Password
        $username = trim((string)$this->request->getPost('username'));
        $password = (string)$this->request->getPost('password');

        if ($username === '' || $password === '') {
            return redirect()->back()->withInput()->with('error', 'Username dan password wajib diisi.');
        }

        $user = $userModel->where('username', $username)->first();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            AccessLogModel::record([
                'user_id'     => $user['id'] ?? null,
                'username'    => $username,
                'name'        => $user['name'] ?? $username,
                'role'        => $user['role'] ?? 'guest',
                'event_type'  => 'login_failed',
                'method'      => 'POST',
                'uri'         => 'auth/process',
                'ip_address'  => AccessLogModel::resolveClientIp($this->request),
                'user_agent'  => (string)$this->request->getUserAgent(),
                'status_code' => 401,
                'description' => 'Percobaan login password gagal untuk @' . $username,
            ]);
            return redirect()->back()->withInput()->with('error', 'Username atau password salah.');
        }

        if ((int)$user['is_active'] !== 1) {
            AccessLogModel::record([
                'user_id'     => $user['id'],
                'username'    => $user['username'],
                'name'        => $user['name'],
                'role'        => $user['role'],
                'event_type'  => 'login_failed',
                'method'      => 'POST',
                'uri'         => 'auth/process',
                'ip_address'  => AccessLogModel::resolveClientIp($this->request),
                'user_agent'  => (string)$this->request->getUserAgent(),
                'status_code' => 403,
                'description' => 'Percobaan login pada akun nonaktif',
            ]);
            return redirect()->back()->with('error', 'Akun Anda dinonaktifkan.');
        }

        // Regenerate session id to prevent fixation
        session()->regenerate();

        session()->set([
            'user_id'       => $user['id'],
            'username'      => $user['username'],
            'name'          => $user['name'],
            'role'          => $user['role'],
            'is_logged_in'  => true,
            'last_activity' => time(),
        ]);

        $userModel->update($user['id'], [
            'last_login_at' => date('Y-m-d H:i:s'),
        ]);

        AccessLogModel::record([
            'user_id'     => $user['id'],
            'username'    => $user['username'],
            'name'        => $user['name'],
            'role'        => $user['role'],
            'event_type'  => 'login_password',
            'method'      => 'POST',
            'uri'         => 'auth/process',
            'ip_address'  => AccessLogModel::resolveClientIp($this->request),
            'user_agent'  => (string)$this->request->getUserAgent(),
            'status_code' => 200,
            'description' => 'Login berhasil menggunakan Username & Password',
        ]);

        return redirect()->to(base_url())->with('success', 'Selamat datang kembali, ' . $user['name']);
    }

    public function logout()
    {
        if (session()->get('is_logged_in')) {
            AccessLogModel::record([
                'user_id'     => (int)session()->get('user_id'),
                'username'    => (string)session()->get('username'),
                'name'        => (string)session()->get('name'),
                'role'        => (string)session()->get('role'),
                'event_type'  => 'logout',
                'method'      => 'GET',
                'uri'         => 'logout',
                'ip_address'  => AccessLogModel::resolveClientIp($this->request),
                'user_agent'  => (string)$this->request->getUserAgent(),
                'status_code' => 200,
                'description' => 'Logout dari sistem',
            ]);
        }
        session()->destroy();
        return redirect()->to(base_url())->with('success', 'Anda telah berhasil logout.');
    }
}
