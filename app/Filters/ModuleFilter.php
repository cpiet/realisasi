<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ModuleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $requiredModules = array_map('trim', $arguments ?? []);
        if (empty($requiredModules)) {
            return;
        }

        foreach ($requiredModules as $mod) {
            if (UserModel::currentUserCan($mod)) {
                return;
            }
        }

        if ($request->isAJAX()) {
            return service('response')->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki hak akses ke modul ini.',
            ]);
        }

        return redirect()->to(base_url())->with('error', 'Anda tidak memiliki hak akses ke modul tersebut.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No response mutation required.
    }
}
