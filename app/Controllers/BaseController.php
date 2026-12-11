<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;

abstract class BaseController
{
    protected function auth(): void { Auth::requireLogin(); }
    protected function requireStaff(): void
    {
        Auth::requireLogin();
        if (in_array(Auth::role(), ['employee', 'client'], true)) {
            http_response_code(403);
            view('errors/403', ['title' => 'Access Denied']);
            exit;
        }
    }
    protected function admin(): void { Auth::requireRoles(['super-administrator','administrator','developer']); }
    protected function superAdmin(): void { Auth::requireRoles(['super-administrator','developer']); }
    protected function csrf(): void { Csrf::enforce(); }
    protected function can(string $capability): void
    {
        $this->auth();
        if (!Auth::can($capability)) {
            http_response_code(403);
            view('errors/403', ['title' => 'Access Denied']);
            exit;
        }
    }
    protected function requireCapability(string $capability): void
    {
        $this->auth();
        if (!Auth::can($capability)) {
            http_response_code(403);
            view('errors/403', ['title' => 'Access Denied']);
            exit;
        }
    }
    protected function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
