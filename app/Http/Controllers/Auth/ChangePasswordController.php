<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class ChangePasswordController extends Controller
{
    public function create(): View
    {
        return view('settings.change-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Rules\Password::min(8)],
        ]);

        $user = $request->user();
        $user->forceFill(['password' => Hash::make($request->string('password'))])->save();

        return redirect()
            ->route('settings.general')
            ->with('status', 'Password updated successfully.');
    }
}
