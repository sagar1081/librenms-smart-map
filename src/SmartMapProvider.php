<?php

namespace LibrenmsSmartMap;

use App\Plugins\Hooks\MenuEntryHook;
use App\Plugins\Hooks\PageHook;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use LibreNMS\Interfaces\Plugins\Hooks\MenuEntryHook as MenuEntryHookInterface;
use LibreNMS\Interfaces\Plugins\Hooks\SinglePageHook;
use LibreNMS\Interfaces\Plugins\PluginManagerInterface;

/**
 * Smart Map for LibreNMS - network topology map with live link status, traffic, capacity and faults.
 * Plugin name in LibreNMS: SmartMap (Overview > Plugins > Smart Map; settings: Plugins admin page).
 */
class SmartMapProvider extends ServiceProvider
{
    public const NAME = 'SmartMap';
    public const VERSION = '1.0.7';

    public function boot(PluginManagerInterface $pluginManager): void
    {
        $pluginManager->publishHook(self::NAME, SinglePageHook::class, Hooks\Page::class);
        $pluginManager->publishHook(self::NAME, MenuEntryHookInterface::class, Hooks\Menu::class);
        $this->loadViewsFrom(__DIR__ . '/../resources/views', self::NAME);

        if ($this->app->runningInConsole()) {
            $this->commands([Console\CollectTrunkMembers::class, Console\CollectStp::class, Console\ImportSettings::class]);
        }
        if (! $pluginManager->pluginEnabled(self::NAME)) {
            return;
        }
        // Huawei Eth-Trunk member cache (read-only SNMP) - runs from the LibreNMS scheduler (lnms schedule:run)
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('smart-map:collect-trunks')->cron('17 */6 * * *')->withoutOverlapping()->runInBackground();
            // STP port states (blocked links / ring failover) - read-only SNMP, every 5 minutes
            $schedule->command('smart-map:collect-stp --summary')->everyFiveMinutes()->withoutOverlapping()->runInBackground();
        });
    }
}
