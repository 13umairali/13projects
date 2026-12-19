<?php
// Dahiinn P1.S1 ID-0047 LOCKED R1

namespace App\Http\Controllers\Platform;

use App\Models\AuditLog;
use App\Models\HotelAccount;
use App\Models\Plan;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends PlatformController
{
    public function index()
    {
        $data = $this->unrestricted(function () {
            $byStatus = HotelAccount::query()
                ->select('status', DB::raw('count(*) as n'))
                ->groupBy('status')->pluck('n', 'status')->all();

            return [
                'accountsByStatus' => $byStatus,
                'accountsTotal' => array_sum($byStatus),
                'propertiesTotal' => Property::query()->count(),
                'usersTotal' => User::query()->count(),
                'plansTotal' => Plan::query()->count(),
                'auditRows' => AuditLog::query()->count(),
                'trialsEnding' => HotelAccount::query()
                    ->where('status', 'active')
                    ->whereNotNull('trial_ends_at')
                    ->where('trial_ends_at', '>=', now())
                    ->where('trial_ends_at', '<=', now()->addDays(14))
                    ->orderBy('trial_ends_at')->limit(8)->get(['id', 'name', 'trial_ends_at']),
                'recentAccounts' => HotelAccount::query()->latest()->limit(6)->get(['id', 'name', 'status', 'account_type', 'created_at']),
                'recentActivity' => AuditLog::query()->latest('created_at')->limit(8)->get(),
            ];
        });

        return view('platform.dashboard', $data);
    }
}
