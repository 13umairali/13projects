<?php
// Dahiinn P11.S5 ID-0036 LOCKED R1

namespace App\Console\Commands;

use App\Services\ChainHotelService;
use App\Support\Edition;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Adds the next hotel to this DahiInnChain (sub-phase 11.2), or lists the hotels of the chain. */
class DahiinnChainAddHotel extends Command
{
    protected $signature = 'Dahiinn:chain-add-hotel
        {--name= : hotel name}
        {--city= : city}
        {--address= : address}
        {--rooms=0 : number of rooms}
        {--phone= : phone (default: the first hotel phone)}
        {--list : only list the hotels of the chain}';

    protected $description = 'Dahiinn 11.2: adds a hotel to this chain (it appears as a new tab) or lists the hotels.';

    public function handle(ChainHotelService $svc): int
    {
        if (Edition::mode() !== 'chain') {
            $this->error('This command works only in a DahiInnChain copy (DAHIINN_EDITION=chain in .env).');
            return self::FAILURE;
        }
        $ctx = app(TenantContext::class);
        $account = $ctx->runUnrestricted(fn () => DB::table('hotel_accounts')->orderBy('created_at')->first());
        if (!$account) {
            $this->error('The chain is not set up yet. Run: php artisan Dahiinn:edition-setup --edition=chain');
            return self::FAILURE;
        }
        $list = function () use ($ctx, $account) {
            $rows = $ctx->runUnrestricted(fn () => DB::table('properties')->where('hotel_account_id', $account->id)->whereNull('deleted_at')->orderBy('created_at')->get(['code', 'name', 'city', 'status']));
            $this->line('Hotels of ' . $account->name . ':');
            foreach ($rows as $r) {
                $this->line('  ' . $r->code . '  ' . $r->name . ' - ' . $r->city . '  (' . $r->status . ')');
            }
        };
        if ($this->option('list')) {
            $list();
            return self::SUCCESS;
        }
        $name = trim((string) ($this->option('name') ?: $this->ask('Hotel name')));
        $city = trim((string) ($this->option('city') ?: $this->ask('City')));
        $address = trim((string) ($this->option('address') ?: $this->ask('Address')));
        if ($name === '' || $city === '' || $address === '') {
            $this->error('Name, city and address are needed.');
            return self::FAILURE;
        }
        try {
            $p = $ctx->runUnrestricted(fn () => $svc->add((string) $account->id, [
                'name' => $name, 'city' => $city, 'address' => $address,
                'rooms' => (int) $this->option('rooms'), 'phone' => (string) $this->option('phone'),
            ]));
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        $this->info('Added: ' . $p->code . '  ' . $p->name . '. It shows as a new tab at the top of every page after the next click.');
        $list();
        return self::SUCCESS;
    }
}
