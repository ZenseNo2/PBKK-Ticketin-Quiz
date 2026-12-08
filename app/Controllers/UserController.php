<?php

namespace App\Controllers;

class UserController extends BaseController
{
    public function index(): string
    {
        $role = (string) $this->request->getGet('role');
        $m    = model('UserModel')->withRole();
        if ($role !== '') {
            $m->where('roles.role_name', $role);
        }

        return view('admin/users/index', ['title' => 'Pengguna', 'users' => $m->orderBy('users.id')->findAll(), 'role' => $role]);
    }

    public function new(): string
    {
        return view('admin/users/form', ['title' => 'Pengguna Baru', 'account' => null, 'roles' => model('RoleModel')->findAll()]);
    }

    public function edit(int $id): string
    {
        return view('admin/users/form', ['title' => 'Ubah Pengguna', 'account' => model('UserModel')->find($id) ?? $this->notFound(), 'roles' => model('RoleModel')->findAll()]);
    }

    public function create()
    {
        return $this->save(null);
    }

    public function update(int $id)
    {
        return $this->save(model('UserModel')->find($id) ?? $this->notFound());
    }

    public function toggle(int $id)
    {
        $u = model('UserModel')->find($id) ?? $this->notFound();
        if ((int) $u['id'] === (int) $this->user()['id']) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }
        $to = $u['status'] === 'active' ? 'inactive' : 'active';
        model('UserModel')->update($id, ['status' => $to]);
        $this->audit('user.' . $to, $u['email']);

        return redirect()->back()->with('success', $u['name'] . ': ' . status_label($to)[0] . '.');
    }

    public function delete(int $id)
    {
        $u = model('UserModel')->find($id) ?? $this->notFound();
        if ((int) $u['id'] === (int) $this->user()['id']) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }
        model('UserModel')->delete($id); // soft delete: histori transaksi tetap utuh
        $this->audit('user.delete', $u['email']);

        return redirect()->to('admin/users')->with('success', 'Pengguna dihapus.');
    }

    private function save(?array $account)
    {
        $id    = $account['id'] ?? 0;
        $rules = [
            'name'    => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[120]'],
            'email'   => ['label' => 'Email', 'rules' => "required|valid_email|max_length[190]|is_unique[users.email,id,{$id}]", 'errors' => ['is_unique' => 'Email sudah terdaftar.']],
            'phone'   => ['label' => 'Nomor HP', 'rules' => 'permit_empty|regex_match[/^[0-9+\- ]{8,20}$/]', 'errors' => ['regex_match' => 'Nomor HP tidak valid.']],
            'role_id' => ['label' => 'Peran', 'rules' => 'required|is_not_unique[roles.id]'],
        ];
        $pass = (string) $this->request->getPost('password');
        if (! $account || $pass !== '') {
            $rules['password'] = AuthController::PASSWORD_RULES['password'];
        }
        if (! $this->validate($rules)) {
            return $this->backWithErrors();
        }
        $d           = $this->request->getPost(['name', 'email', 'phone', 'role_id']);
        $d['email']  = strtolower(trim($d['email']));
        $d['status'] = $this->request->getPost('status') ? 'active' : 'inactive';
        if ($pass !== '') {
            $d['password'] = password_hash($pass, PASSWORD_DEFAULT);
        }
        if ($account && (int) $id === (int) $this->user()['id']) {
            unset($d['role_id'], $d['status']); // admin tidak bisa mengunci dirinya sendiri
        }
        $account ? model('UserModel')->update($id, $d) : model('UserModel')->insert($d);
        $this->audit($account ? 'user.update' : 'user.create', $d['email']);

        return redirect()->to('admin/users')->with('success', 'Pengguna disimpan.');
    }
}
