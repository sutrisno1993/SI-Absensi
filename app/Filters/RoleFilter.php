<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (! $session->get('logged_in')) {
            return redirect()->to('/auth/login');
        }

        $userRole = (string)$session->get('role');
        $isWalas  = (bool)$session->get('is_walas');
        $isPiket  = (bool)$session->get('is_piket');

        if (! empty($arguments)) {
            $allowedRoles = [];
            foreach ($arguments as $arg) {
                $allowedRoles = array_merge($allowedRoles, array_map('trim', explode(',', $arg)));
            }

            $isAllowed = in_array($userRole, $allowedRoles, true);

            // Dual-support 3 role utama + sistem penyematan jabatan (Walas & Guru Piket)
            if (! $isAllowed) {
                // Guru yang disematkan sebagai Wali Kelas berhak akses route 'walas'
                if (in_array('walas', $allowedRoles, true) && in_array($userRole, ['guru', 'guru_piket'], true) && $isWalas) {
                    $isAllowed = true;
                }
                // Guru yang disematkan sebagai Piket berhak akses route 'guru_piket'
                if (in_array('guru_piket', $allowedRoles, true) && in_array($userRole, ['guru', 'walas'], true) && $isPiket) {
                    $isAllowed = true;
                }
                // Role lama walas/guru_piket otomatis diizinkan di route 'guru'
                if (in_array('guru', $allowedRoles, true) && in_array($userRole, ['walas', 'guru_piket'], true)) {
                    $isAllowed = true;
                }
                // Role murid diizinkan di route 'pj_kelas' (dan sebaliknya)
                if (in_array('pj_kelas', $allowedRoles, true) && $userRole === 'murid') {
                    $isAllowed = true;
                }
                if (in_array('murid', $allowedRoles, true) && $userRole === 'pj_kelas') {
                    $isAllowed = true;
                }
            }

            if (! $isAllowed) {
                switch ($userRole) {
                    case 'admin':
                        return redirect()->to('/admin')->with('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
                    case 'guru':
                        if ($isWalas) {
                            return redirect()->to('/walas')->with('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
                        }
                        return redirect()->to('/lms')->with('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
                    case 'walas':
                        return redirect()->to('/walas')->with('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
                    case 'guru_piket':
                        return redirect()->to('/piket')->with('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
                    case 'murid':
                    case 'pj_kelas':
                        return redirect()->to('/pj')->with('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
                    default:
                        return redirect()->to('/auth/login');
                }
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing
    }
}
