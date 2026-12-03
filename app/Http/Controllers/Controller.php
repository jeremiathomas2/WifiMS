<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Resolve a safe page-size from the request so every paginated table can
     * offer the same advanced per-page controls.
     */
    protected function perPage(Request $request, int $default = 20): int
    {
        $allowed = [10, 20, 30, 50, 100];
        $perPage = (int) $request->query('per_page', $default);

        return in_array($perPage, $allowed, true) ? $perPage : $default;
    }
}
