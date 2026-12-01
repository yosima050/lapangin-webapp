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
        // View Composer ber-cache (30 detik) untuk notifikasi header panel Admin (pure array agar aman di Laravel 13 cache)
        View::composer('layouts.admin', function (\Illuminate\View\View $view) {
            $payload = Cache::remember('admin_layout_notifications_v2', now()->addSeconds(30), function () {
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
                        ->get()
                        ->map(function (Jadwal $nb): array {
                            $nbStatus = $nb->status_pembayaran ?? $nb->status;
                            if ($nb->status === 'dibatalkan') {
                                $statusType = 'cancelled';
                            } elseif (in_array($nbStatus, ['lunas_online', 'lunas_kasir', 'lunas'], true)) {
                                $statusType = 'paid';
                            } elseif (in_array($nbStatus, ['dp_terverifikasi', 'dp_lunas'], true)) {
                                $statusType = 'dp';
                            } else {
                                $statusType = 'pending';
                            }

                            return [
                                'id' => (string) $nb->id,
                                'customer' => (string) ($nb->pelanggan?->nama ?? $nb->nama_tamu ?? 'Pelanggan'),
                                'court' => (string) ($nb->lapangan?->nama ?? 'Lapangan'),
                                'tanggal_label' => Carbon::parse($nb->tanggal)->locale('id')->translatedFormat('d M Y'),
                                'jam_label' => substr((string) $nb->jam_mulai, 0, 5) . '–' . substr((string) $nb->jam_selesai, 0, 5) . ' WIB',
                                'status_type' => $statusType,
                                'time_ago' => (string) ($nb->created_at?->locale('id')->diffForHumans() ?? ''),
                            ];
                        })
                        ->values()
                        ->all();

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
                        'adminNotifRecentBookings' => [],
                        'adminNotifTotalBadge' => 0,
                    ];
                }
            });

            $view->with($payload);
        });

        // View Composer ber-cache (30 detik) untuk badge pending reschedule di panel Kasir
        View::composer('layouts.kasir', function (\Illuminate\View\View $view) {
            $pendingCount = (int) Cache::remember('kasir_layout_pending_reschedule_v1', now()->addSeconds(30), function () {
                try {
                    return Reschedule::where('status', 'pending')->count();
                } catch (\Throwable $e) {
                    return 0;
                }
            });

            $view->with('kasirPendingRescheduleCount', $pendingCount);
        });
    }
}
