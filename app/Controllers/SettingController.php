<?php

namespace App\Controllers;

class SettingController extends BaseController
{
    public function index(): string
    {
        return view('admin/settings', ['title' => 'Pengaturan', 'cfg' => service('settings')->all()]);
    }

    public function update()
    {
        if (! $this->validate([
            'app_name'               => ['label' => 'Nama aplikasi', 'rules' => 'required|max_length[40]'],
            'support_email'          => ['label' => 'Email bantuan', 'rules' => 'required|valid_email'],
            'booking_expiry_minutes' => ['label' => 'Batas pembayaran', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[1440]'],
            'admin_fee'              => ['label' => 'Biaya admin', 'rules' => 'required|is_natural|less_than_equal_to[1000000]'],
        ])) {
            return $this->backWithErrors();
        }

        foreach (['app_name', 'support_email', 'booking_expiry_minutes', 'admin_fee'] as $k) {
            service('settings')->set($k, trim($this->request->getPost($k)));
        }
        foreach (['require_approval', 'send_email'] as $k) {
            service('settings')->set($k, $this->request->getPost($k) ? '1' : '0');
        }
        $this->audit('settings.update', 'Konfigurasi aplikasi diperbarui');

        return redirect()->to('admin/settings')->with('success', 'Pengaturan disimpan.');
    }

    public function activity(): string
    {
        return view('admin/activity', [
            'title' => 'Log Aktivitas',
            'logs'  => db_connect()->table('activity_logs a')->select('a.*, u.name')->join('users u', 'u.id = a.user_id', 'left')->orderBy('a.id', 'DESC')->limit(500)->get()->getResultArray(),
        ]);
    }
}
