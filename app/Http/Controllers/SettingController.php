<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function general(): View
    {
        return view('settings.general');
    }

    public function integrations(): View
    {
        return view('settings.integrations');
    }

    public function sms(): View
    {
        return view('settings.sms-gateway');
    }

    public function email(): View
    {
        return view('settings.email-notifications');
    }

    public function backup(): View
    {
        return view('settings.backup-restore');
    }

    public function backupRun(): RedirectResponse
    {
        try {
            \Illuminate\Support\Facades\Artisan::call('backup:database');
            $message = \Illuminate\Support\Facades\Artisan::output();

            return back()->with('status', trim($message));
        } catch (\Throwable $e) {
            return back()->withErrors(['backup' => $e->getMessage()]);
        }
    }

    public function store(SettingRequest $request, string $group): RedirectResponse
    {
        foreach ($request->input('settings', []) as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            Setting::set($key, $value, $group);
        }

        return back()->with('status', 'Settings saved.');
    }
}
