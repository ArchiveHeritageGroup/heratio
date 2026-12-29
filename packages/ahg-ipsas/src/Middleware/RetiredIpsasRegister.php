<?php

/**
 * RetiredIpsasRegister - the separate IPSAS asset register is retired in
 * Heratio 2.0 (heratio#1475 item 7, decided by Dr Johan Pieterse on
 * 29 December 2026). heritage_asset is the one register; IPSAS 17 and
 * IPSAS 45 are accounting standards on it.
 *
 * While ipsas_heritage_asset is empty, each IPSAS screen sends the visitor
 * to its heritage accounting counterpart. A site that holds IPSAS rows keeps
 * its screens (a shipped feature a site uses stays on) and sees a notice.
 * The ipsas_* tables are left in place.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgIpsas\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class RetiredIpsasRegister
{
    /** IPSAS route name => heritage accounting route name. */
    public const MOVED_TO = [
        'ipsas.index' => 'heritage.accounting.dashboard',
        'ipsas.assets' => 'heritage.accounting.browse',
        'ipsas.asset.create' => 'heritage.accounting.add',
        'ipsas.asset.view' => 'heritage.accounting.browse',
        'ipsas.asset.edit' => 'heritage.accounting.browse',
        'ipsas.valuations' => 'heritage.hreport.valuation',
        'ipsas.valuation.create' => 'heritage.accounting.add-valuation',
        'ipsas.impairments' => 'heritage.accounting.add-impairment',
        'ipsas.insurance' => 'heritage.accounting.browse',
        'ipsas.reports' => 'heritage.hreport.index',
        'ipsas.financialYear' => 'heritage.hreport.roll-forward',
        'ipsas.config' => 'heritage.accounting.settings',
    ];

    public function handle(Request $request, Closure $next)
    {
        $inUse = Schema::hasTable('ipsas_heritage_asset') && DB::table('ipsas_heritage_asset')->exists();
        $target = self::MOVED_TO[(string) $request->route()?->getName()] ?? null;
        if (! $inUse && $target !== null && Route::has($target)) {
            return redirect()->route($target);
        }
        if ($inUse) {
            session()->now('warning', __('The separate IPSAS asset register is retired. This site still holds IPSAS assets, so these screens stay; record new assets in Heritage accounting, where IPSAS 17 and IPSAS 45 are accounting standards.'));
        }

        return $next($request);
    }
}
