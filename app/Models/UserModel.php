<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table          = 'users';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $allowedFields  = ['role_id', 'name', 'email', 'password', 'phone', 'status'];
    protected $useTimestamps  = true;
    protected $useSoftDeletes = true;

    /** Pengguna lengkap dengan nama role. */
    public function withRole(): self
    {
        $this->select('users.*, roles.role_name')->join('roles', 'roles.id = users.role_id');

        return $this;
    }
}
