<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CaptivePortalController extends Controller
{
    public function login(Request $request): Response
    {
        $portal = route('portal.index');

        if ($request->getQueryString() !== null) {
            $portal .= '?'.$request->getQueryString();
        }

        return response()
            ->view('captive.login', [
                'portal' => $portal,
                'company' => Setting::get('company.name', 'OnLink Net'),
            ])
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }

    public function disabled(): Response
    {
        return response()
            ->view('captive.disabled', [
                'company' => Setting::get('company.name', 'OnLink Net'),
            ])
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }
}