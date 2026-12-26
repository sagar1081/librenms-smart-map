<?php

namespace LibrenmsSmartMap\Console;

use Illuminate\Console\Command;
use LibrenmsSmartMap\Support\TrunkMembers;

class CollectTrunkMembers extends Command
{
    protected $signature = 'smart-map:collect-trunks';

    protected $description = 'Smart Map: read Huawei Eth-Trunk members (HUAWEI-IF-EXT-MIB, read-only SNMP) for switches without ifStackTable';

    public function handle(): int
    {
        $t = microtime(true);
        $map = TrunkMembers::collect(fn ($s) => $this->line($s));
        TrunkMembers::save($map);
        $this->info(sprintf('saved %d devices in %.1fs -> %s', count($map), microtime(true) - $t, TrunkMembers::file()));

        return 0;
    }
}
