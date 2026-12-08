<?php

namespace App\Controllers;

class ProfileController extends BaseController
{
    public function index(): string
    {
        return view('profile/index', [
            'title' => 'Profil',
            'user'  => $this->user(),
            'logs'  => model('ActivityLogModel')->where('user_id', $this->user()['id'])->orderBy('id', 'DESC')->findAll(8),
        ]);
    }

    public function update()
    {
        $id = $this->user()['id'];
        if (! $this->validate([
            'name'  => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[120]'],
            'email' => ['label' => 'Email', 'rules' => "required|valid_email|max_length[190]|is_unique[users.email,id,{$id}]", 'errors' => ['is_unique' => 'Email sudah dipakai akun lain.']],
            'phone' => ['label' => 'Nomor HP', 'rules' => 'permit_empty|regex_match[/^[0-9+\- ]{8,20}$/]', 'errors' => ['regex_match' => 'Nomor HP tidak valid.']],
        ])) {
            return $this->backWithErrors();
        }
        $d          = $this->request->getPost(['name', 'email', 'phone']);
        $d['email'] = strtolower(trim($d['email']));
        model('UserModel')->update($id, $d);
        $this->audit('profile.update', 'Data akun diperbarui');

        return redirect()->to('profile')->with('success', 'Profil disimpan.');
    }

    public function password()
    {
        if (! $this->validate(['current' => ['label' => 'Kata sandi lama', 'rules' => 'required']] + AuthController::PASSWORD_RULES)) {
            return $this->backWithErrors();
        }
        if (! password_verify($this->request->getPost('current'), $this->user()['password'])) {
            return redirect()->back()->with('errors', ['current' => 'Kata sandi lama salah.']);
        }
        model('UserModel')->update($this->user()['id'], ['password' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT)]);
        session()->regenerate(true);
        $this->audit('profile.password', 'Kata sandi diubah');

        return redirect()->to('profile')->with('success', 'Kata sandi diubah.');
    }
}
