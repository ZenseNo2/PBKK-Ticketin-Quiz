<?php

namespace App\Controllers;

use App\Services\DomainException;
use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

abstract class BaseController extends Controller
{
    protected function user(): array
    {
        return current_user() ?? throw new \LogicException('Aksi ini butuh login.');
    }

    protected function notFound(string $msg = 'Data tidak ditemukan.'): never
    {
        throw PageNotFoundException::forPageNotFound($msg);
    }

    protected function backWithErrors(): RedirectResponse
    {
        return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
    }

    /** Jalankan aksi bisnis; pesan DomainException ditampilkan ke pengguna. */
    protected function attempt(callable $fn): RedirectResponse
    {
        try {
            return $fn();
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    protected function audit(string $activity, string $description = ''): void
    {
        service('activity')->log($activity, $description);
    }

    protected function file(string $bytes, string $name, string $mime = 'application/pdf')
    {
        return $this->response->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"')
            ->setBody($bytes);
    }
}
