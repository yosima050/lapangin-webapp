<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            // Send the password reset link using the configured Pelanggan broker
            $status = Password::broker('Pelanggan')->sendResetLink(
                $request->only('email')
            );
        } catch (\Throwable $e) {
            Log::error('Password reset email failed: ' . $e->getMessage(), [
                'email' => $request->input('email'),
                'exception' => $e,
            ]);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Gagal mengirim email pemulihan kata sandi saat ini. Silakan coba beberapa saat lagi.']);
        }

        if (in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER], true)) {
            return back()->with('status', 'Jika alamat email terdaftar di sistem kami, tautan atur ulang kata sandi telah dikirimkan.');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }
}
