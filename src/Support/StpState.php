<?php

namespace LibrenmsSmartMap\Support;

use App\Models\Device;
use Illuminate\Support\Facades\DB;

/**
 * STP port state cache (read-only SNMP, no database writes).
 * "lnms smart-map:collect-stp" (LibreNMS scheduler, every 5 min) walks BRIDGE-MIB dot1dStpPortState (CIST) +
 * dot1dBasePortIfIndex (HUAWEI-L2IF-MIB hwL2IfPortIfIndex as a fallback) and writes
 * storage/app/smart-map/stp-state.json: {version:1, updated, ports: {port_id: {b:1} | {u: ts}}}
 *   b = port is up and STP-blocking (backup path of a ring)
 *   u = port was blocking and is forwarding since ts = ring failover (backup path in use)
 */
class StpState
{
    public const STATE = '.1.3.6.1.2.1.17.2.15.1.3';
    public const BASE_IFINDEX = '.1.3.6.1.2.1.17.1.4.1.2';
    public const HW_L2IF_IFINDEX = '.1.3.6.1.4.1.2011.5.25.42.1.1.1.3.1.2';
    public const FAILOVER_KEEP = 7 * 86400;

    public static function file(): string
    {
        return storage_path('app/smart-map/stp-state.json');
    }

    public static function load(): array
    {
        $f = self::file();
        if (! is_file($f) || filesize($f) > 5000000) {
            return [];
        }
        $j = json_decode((string) file_get_contents($f), true);
        if (! is_array($j) || ($j['version'] ?? null) !== 1 || ! is_array($j['ports'] ?? null)) {
            return [];
        }
        $out = [];
        foreach ($j['ports'] as $id => $v) {
            if (! ctype_digit((string) $id) || ! is_array($v)) {
                continue;
            }
            if (! empty($v['b'])) {
                $out[(string) $id] = ['b' => 1];
            } elseif (isset($v['u']) && is_int($v['u'])) {
                $out[(string) $id] = ['u' => $v['u']];
            }
        }

        return $out;
    }

    public static function forPorts(?array $ids): array
    {
        $all = self::load();

        return $ids === null ? $all : array_intersect_key($all, array_flip(array_map('strval', $ids)));
    }

    private static function walk(Device $device, string $oid): array
    {
        $o = [];
        foreach (\SnmpQuery::device($device)->numeric()->walk($oid)->values() as $k => $v) {
            if (preg_match('/\.(\d+)$/', (string) $k, $m) && preg_match('/(\d+)/', (string) $v, $n)) {
                $o[(int) $m[1]] = (int) $n[1];
            }
        }

        return $o;
    }

    public static function collect(?callable $log = null): array
    {
        $log ??= fn ($s) => null;
        $prev = self::load();
        $now = time();
        $out = [];
        $ids = DB::table('devices as d')->where('d.disabled', 0)->where('d.ignore', 0)->where('d.status', 1)
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('ports as p')->whereColumn('p.device_id', 'd.device_id')->where('p.deleted', 0))
            ->orderBy('d.device_id')->pluck('d.device_id');
        foreach ($ids as $id) {
            $device = Device::find($id);
            if (! $device) {
                continue;
            }
            try {
                $state = self::walk($device, self::STATE);
                if (! $state) {
                    continue;
                }
                $base = self::walk($device, self::BASE_IFINDEX);
                if (count($base) < count($state)) {   // Huawei: some base ports (Eth-Trunks) only in HUAWEI-L2IF-MIB
                    $base += self::walk($device, self::HW_L2IF_IFINDEX);
                }
                $ports = DB::table('ports')->where('device_id', $id)->where('deleted', 0)->get(['port_id', 'ifIndex', 'ifOperStatus'])->keyBy('ifIndex');
                $blocked = 0;
                foreach ($state as $bp => $s) {
                    $p = $ports->get($base[$bp] ?? -1);
                    if (! $p) {
                        continue;
                    }
                    $pid = (string) $p->port_id;
                    $up = $p->ifOperStatus === 'up';
                    if ($up && in_array($s, [2, 3, 4], true)) {
                        $out[$pid] = ['b' => 1];
                        $blocked++;
                        continue;
                    }
                    $was = $prev[$pid] ?? null;
                    if ($up && $s === 5 && $was) {
                        $since = ! empty($was['b']) ? $now : ($was['u'] ?? $now);
                        if ($now - $since < self::FAILOVER_KEEP) {
                            $out[$pid] = ['u' => $since];
                        }
                    }
                }
                $log(sprintf('%-28s stp ports %3d, blocked %d', $device->sysName ?: $device->hostname, count($state), $blocked));
            } catch (\Throwable $e) {
                $log(($device->sysName ?: $device->hostname) . ' STP walk failed: ' . $e->getMessage());
            }
        }

        return $out;
    }

    public static function save(array $ports): void
    {
        $f = self::file();
        if (! is_dir(dirname($f))) {
            mkdir(dirname($f), 0775, true);
        }
        $tmp = $f . '.tmp';
        file_put_contents($tmp, json_encode(['version' => 1, 'updated' => date('c'), 'ports' => (object) $ports], JSON_UNESCAPED_SLASHES), LOCK_EX);
        rename($tmp, $f);
    }
}
