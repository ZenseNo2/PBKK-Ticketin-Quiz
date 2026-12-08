<?php

namespace App\Controllers;

class AuthController extends BaseController
{
    public const PASSWORD_RULES = [
        'password'         => ['label' => 'Kata sandi', 'rules' => 'required|min_length[8]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]', 'errors' => ['regex_match' => 'Kata sandi harus memuat huruf dan angka.']],
        'password_confirm' => ['label' => 'Konfirmasi', 'rules' => 'matches[password]', 'errors' => ['matches' => 'Konfirmasi kata sandi tidak sama.']],
    ];

    public function login(): string
    {
        return view('auth/login', ['title' => 'Masuk']);
    }

    public function register(): string
    {
        return view('auth/register', ['title' => 'Daftar']);
    }

    public function processLogin()
    {
        if (! $this->validate(['email' => 'required|valid_email', 'password' => ['label' => 'Kata sandi', 'rules' => 'required']])) {
            return $this->backWithErrors();
        }
        $email = strtolower(trim($this->request->getPost('email')));
        // Batasi percobaan per akun + IP untuk menahan brute force.
        if (service('throttler')->check('login-' . md5($email . $this->request->getIPAddress()), 8, MINUTE) === false) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan. Coba lagi dalam satu menit.');
        }

        $user = model('UserModel')->withRole()->where('email', $email)->first();
        if (! $user || ! password_verify($this->request->getPost('password'), $user['password'])) {
            $this->audit('auth.failed', 'Login gagal: ' . $email);

            return redirect()->back()->withInput()->with('error', 'Email atau kata sandi salah.');
        }
        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Akun Anda dinonaktifkan. Hubungi admin.');
        }

        $this->startSession((int) $user['id']);
        service('activity')->log('auth.login', 'Masuk ke aplikasi', (int) $user['id']);

        return redirect()->to($this->intended($user['role_name']));
    }

    public function processRegister()
    {
        $rules = [
            'name'  => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[120]'],
            'email' => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[190]|is_unique[users.email]', 'errors' => ['is_unique' => 'Email ini sudah terdaftar.']],
            'phone' => ['label' => 'Nomor HP', 'rules' => 'required|regex_match[/^[0-9+\- ]{8,20}$/]', 'errors' => ['regex_match' => 'Nomor HP tidak valid.']],
        ] + self::PASSWORD_RULES;
        if (! $this->validate($rules)) {
            return $this->backWithErrors();
        }
        $role = model('RoleModel')->where('role_name', 'customer')->first();
        $id   = model('UserModel')->insert([
            'role_id'  => $role['id'],
            'name'     => trim($this->request->getPost('name')),
            'email'    => strtolower(trim($this->request->getPost('email'))),
            'phone'    => $this->request->getPost('phone'),
            'password' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'   => 'active',
        ]);
        $this->startSession((int) $id);
        service('activity')->log('auth.register', 'Registrasi akun baru', (int) $id);

        return redirect()->to($this->intended('customer'))->with('success', 'Akun berhasil dibuat. Selamat datang!');
    }

    public function logout()
    {
        $this->audit('auth.logout', 'Keluar dari aplikasi');
        session()->destroy();

        return redirect()->to('login');
    }

    public function forgot(): string
    {
        return view('auth/forgot', ['title' => 'Lupa Kata Sandi']);
    }

    public function processForgot()
    {
        if (! $this->validate(['email' => 'required|valid_email'])) {
            return $this->backWithErrors();
        }
        if (service('throttler')->check('forgot-' . md5($this->request->getIPAddress()), 5, MINUTE) === false) {
            return redirect()->back()->with('error', 'Terlalu banyak permintaan. Coba lagi sebentar.');
        }
        $user = model('UserModel')->where('email', strtolower(trim($this->request->getPost('email'))))->where('status', 'active')->first();
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $db    = db_connect();
            $db->table('password_resets')->where('user_id', $user['id'])->delete();
            $db->table('password_resets')->insert([
                'user_id' => $user['id'], 'token_hash' => hash('sha256', $token), // hanya hash yang disimpan
                'expires_at' => date('Y-m-d H:i:s', time() + 3600), 'created_at' => date('Y-m-d H:i:s'),
            ]);
            service('mailer')->sendReset($user, site_url('reset-password/' . $token));
            service('activity')->log('auth.forgot', 'Permintaan reset kata sandi', (int) $user['id']);
        }

        // Pesan sama untuk email terdaftar maupun tidak.
        return redirect()->to('forgot-password')->with('sent', true);
    }

    public function reset(string $token)
    {
        if (! $this->findReset($token)) {
            return redirect()->to('forgot-password')->with('error', 'Tautan tidak valid atau sudah kedaluwarsa.');
        }

        return view('auth/reset', ['title' => 'Kata Sandi Baru', 'token' => $token]);
    }

    public function processReset()
    {
        $reset = $this->findReset((string) $this->request->getPost('token'));
        if (! $reset) {
            return redirect()->to('forgot-password')->with('error', 'Tautan tidak valid atau sudah kedaluwarsa.');
        }
        if (! $this->validate(self::PASSWORD_RULES)) {
            return $this->backWithErrors();
        }
        model('UserModel')->update($reset['user_id'], ['password' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT)]);
        db_connect()->table('password_resets')->where('user_id', $reset['user_id'])->delete();
        service('activity')->log('auth.reset', 'Kata sandi diatur ulang', (int) $reset['user_id']);

        return redirect()->to('login')->with('success', 'Kata sandi diperbarui. Silakan masuk.');
    }

    private function findReset(string $token): ?array
    {
        return db_connect()->table('password_resets')->where('token_hash', hash('sha256', $token))
            ->where('expires_at >', date('Y-m-d H:i:s'))->get()->getRowArray();
    }

    private function startSession(int $userId): void
    {
        session()->regenerate(true); // cegah session fixation
        session()->set('user_id', $userId);
    }

    /** Kembali ke halaman yang tadi diminta (hanya URL internal sesuai role). */
    private function intended(string $role): string
    {
        $url = session('intended');
        session()->remove('intended');
        $area = ['customer' => 'customer', 'officer' => 'officer', 'organizer' => 'admin', 'admin' => 'admin'][$role];

        return $url && str_starts_with($url, site_url($area . '/')) ? $url : site_url($area . '/dashboard');
    }
}
