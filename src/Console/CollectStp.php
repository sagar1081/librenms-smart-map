<?php

namespace LibrenmsSmartMap\Console;

use Illuminate\Console\Command;
use LibrenmsSmartMap\Support\StpState;

class CollectStp extends Command
{
    protected $signature = 'smart-map:collect-stp {--summary : only print the summary line}';

    protected $description = 'Smart Map: read STP port states (BRIDGE-MIB dot1dStpPortState, read-only SNMP) for blocked / ring-failover links';

    public function handle(): int
    {
        $t = microtime(true);
        $ports = StpState::collect($this->option('summary') ? null : fn ($s) => $this->line($s));
        StpState::save($ports);
        $b = count(array_filter($ports, fn ($v) => ! empty($v['b'])));
        $this->info(sprintf('stp cache: %d blocked, %d failover in %.1fs -> %s', $b, count($ports) - $b, microtime(true) - $t, StpState::file()));

        return 0;
    }
}
