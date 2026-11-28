<?php

namespace App\Providers;

use App\Listeners\MergeGuestOrdersOnRegister;
use App\Models\Jadwal;
use App\Models\Reschedule;
use Carbon\Carbon;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (
            config('app.env') === 'production'
            || config('app.env') === 'staging'
            || str_starts_with((string) config('app.url'), 'https://')
        ) {
            URL::forceScheme('https');
        }

        Event::listen(
            Registered::class,
            MergeGuestOrdersOnRegister::class,
        );

        // Kustomisasi Tampilan Email Reset Password Resmi LapangIn
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $nama = $notifiable->nama ?? $notifiable->name ?? 'Pelanggan';

            return (new MailMessage)
                ->subject('[LapangIn] Atur Ulang Kata Sandi Akun Anda')
                ->view('emails.password-reset', [
                    'url' => $url,
                    'nama' => $nama,
                ])
                ->text('emails.password-reset-text', [
                    'url' => $url,
                    'nama' => $nama,
                ]);
        });
        // View Composer ber-cache (30 detik) untuk notifikasi header panel Admin
        View::composer('layouts.admin', function (\Illuminate\View\View $view) {
            $payload = Cache::remember('admin_layout_notifications_v1', now()->addSeconds(30), function () {
                try {
                    $todayWibStr = Carbon::now('Asia/Jakarta')->toDateString();
                    $pendingReschedule = Reschedule::where('status', 'pending')->count();
                    $todayCount = Jadwal::whereDate('created_at', $todayWibStr)->count();
                    $recentBookings = Jadwal::query()
                        ->select([
                            'id',
                            'lapangan_id',
                            'pelanggan_id',
                            'nama_tamu',
                            'tanggal',
                            'jam_mulai',
                            'jam_selesai',
                            'status',
                            'status_pembayaran',
                            'created_at',
                        ])
                        ->with([
                            'lapangan:id,nama',
                            'pelanggan:id,nama',
                        ])
                        ->orderByDesc('created_at')
                        ->limit(5)
                        ->get();

                    return [
                        'adminNotifPendingReschedule' => $pendingReschedule,
                        'adminNotifTodayCount' => $todayCount,
                        'adminNotifRecentBookings' => $recentBookings,
                        'adminNotifTotalBadge' => $pendingReschedule + $todayCount,
                    ];
                } catch (\Throwable $e) {
                    return [
                        'adminNotifPendingReschedule' => 0,
                        'adminNotifTodayCount' => 0,
                        'adminNotifRecentBookings' => collect(),
                        'adminNotifTotalBadge' => 0,
                    ];
                }
            });

            $view->with($payload);
        });
    }
}
