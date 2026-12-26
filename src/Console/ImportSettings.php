<?php

namespace LibrenmsSmartMap\Console;

use App\Models\Plugin;
use Illuminate\Console\Command;
use LibrenmsSmartMap\Support\MapCatalog;

/** copy maps/icons from another plugin row (e.g. an older local "NSTPLSmartMap" plugin) into SmartMap */
class ImportSettings extends Command
{
    protected $signature = 'smart-map:import-settings {from : plugin_name to copy maps from} {--force : overwrite existing SmartMap maps}';

    protected $description = 'Smart Map: copy saved maps and icons from another plugin row (for example the local NSTPLSmartMap plugin)';

    public function handle(): int
    {
        $from = Plugin::where('plugin_name', $this->argument('from'))->first();
        $to = Plugin::where('plugin_name', 'SmartMap')->first();
        if (! $from || ! is_array($from->settings) || ! $to) {
            $this->error('source plugin row or SmartMap plugin row not found (enable SmartMap first)');

            return 1;
        }
        if (! empty($to->settings['smart_maps_v1']['maps']) && ! $this->option('force')) {
            $this->error('SmartMap already has maps - use --force to overwrite');

            return 1;
        }
        $to->settings = MapCatalog::sanitize($from->settings);
        $to->save();
        $this->info(count($to->settings['smart_maps_v1']['maps'] ?? []) . ' map(s) copied');

        return 0;
    }
}
