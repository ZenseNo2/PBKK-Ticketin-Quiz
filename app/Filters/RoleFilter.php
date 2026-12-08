<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;

/** RBAC, contoh: role:admin,organizer */
class RoleFilter extends AuthFilter
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if ($denied = parent::before($request)) {
            return $denied;
        }
        if (! in_array(current_user()['role_name'], $arguments ?? [], true)) {
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(403)->setJSON(['message' => 'Anda tidak memiliki akses.']);
            }

            return service('response')->setStatusCode(403)->setBody(view('errors/html/forbidden'));
        }

        return null;
    }
}
