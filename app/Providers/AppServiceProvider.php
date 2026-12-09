<?php

namespace App\Providers;

use App\Models\Appointment;
use App\Models\LeaveRequest;
use Illuminate\Support\Facades\Schema;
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
        View::composer('admin.*', function ($view): void {
            $pendingCutiCount = 0;
            $pendingPembayaranCount = 0;

            try {
                if (Schema::hasTable('leave_requests')) {
                    $pendingCutiCount = LeaveRequest::where('status', 'menunggu')->count();
                }
                if (Schema::hasTable('appointments')) {
                    if (Schema::hasColumn('appointments', 'dp_expires_at')) {
                        Appointment::expireOverduePending();
                    }
                    $pendingPembayaranCount = Appointment::where(function ($q): void {
                        $q->where('dp_status', 'pending')
                            ->orWhereNull('dp_status')
                            ->orWhere('dp_status', '');
                    })->count();
                }
            } catch (\Throwable $e) {
                $pendingCutiCount = 0;
                $pendingPembayaranCount = 0;
            }

            $view->with([
                'pendingCutiCount' => $pendingCutiCount,
                'pendingPembayaranCount' => $pendingPembayaranCount,
            ]);
        });
    }
}
