<?php
namespace LibrenmsSmartMap\Support;

use App\Models\Device;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/*
 * V1.5.21: Huawei Eth-Trunk members for switches that do not answer IF-MIB ifStackTable
 * (many S5735/S6720/S6730 builds). LibreNMS then has no ports_stack rows, so the map cannot see a member go down.
 *  - collect(): reads HUAWEI-IF-EXT-MIB (hwTrunkIfIndex + hwTrunkMemTable index) with the device's own
 *    LibreNMS SNMP settings and writes trunk ifIndex => member ifIndex lists to a JSON cache file.
 *    Read-only on the network; nothing is written to the database. Run by "lnms smart-map:collect-trunks" (LibreNMS scheduler, every 6 h).
 *  - rows(): member rows for the page, in the same shape as the ports_stack rows, only for trunks that
 *    have no ports_stack members. Port status/speed always comes live from the ports table.
 */
class TrunkMembers
{
    public const TRUNK_IFINDEX = '.1.3.6.1.4.1.2011.5.25.41.1.3.3.1.4';   // hwTrunkIfIndex.<trunkIndex>
    public const MEMBER_ENTRY = '.1.3.6.1.4.1.2011.5.25.41.1.4.1.1.2';    // hwTrunkMemTable column, index <trunkIndex>.<memberIfIndex>

    public static function file(): string
    {
        return storage_path('app/smart-map/trunk-members.json');
    }

    /** @return array<string, array<string, int[]>> device_id => trunk ifIndex => member ifIndexes */
    public static function load(): array
    {
        $f = self::file();
        if (! is_file($f) || filesize($f) > 5_000_000) {
            return [];
        }
        $j = json_decode((string) file_get_contents($f), true);
        if (! is_array($j) || ($j['version'] ?? null) !== 1 || ! is_array($j['devices'] ?? null)) {
            return [];
        }
        $out = [];
        foreach ($j['devices'] as $dev => $trunks) {
            if (! ctype_digit((string) $dev) || ! is_array($trunks)) {
                continue;
            }
            foreach ($trunks as $tIdx => $mem) {
                if (ctype_digit((string) $tIdx) && is_array($mem)) {
                    $m = array_values(array_unique(array_filter(array_map('intval', $mem), fn ($v) => $v > 0)));
                    if ($m) {
                        $out[(string) $dev][(string) $tIdx] = array_slice($m, 0, 64);
                    }
                }
            }
        }

        return $out;
    }

    /**
     * Member rows (trunk_id, port_id, ifName, ifSpeed, ifAdminStatus, ifOperStatus) for trunks without ports_stack members.
     * @param  int[]|null  $ids  limit to these trunk port_ids (map scope), null = all
     * @param  int[]  $known  trunk port_ids that already have members
     */
    public static function rows(?array $ids, array $known): Collection
    {
        $map = self::load();
        if (! $map || ($ids !== null && ! $ids)) {
            return collect();
        }
        $known = array_flip(array_map('intval', $known));
        $trunks = DB::table('ports')->whereIn('device_id', array_map('intval', array_keys($map)))
            ->where('ifName', 'like', 'Eth-Trunk%')->where('deleted', 0)
            ->when($ids !== null, fn ($q) => $q->whereIn('port_id', $ids))
            ->get(['port_id', 'device_id', 'ifIndex']);
        $want = [];
        foreach ($trunks as $t) {
            if (isset($known[(int) $t->port_id])) {
                continue;
            }
            foreach ($map[(string) $t->device_id][(string) $t->ifIndex] ?? [] as $m) {
                $want[$t->device_id][$m][] = (int) $t->port_id;
            }
        }
        $rows = collect();
        foreach ($want as $dev => $byIdx) {
            $ports = DB::table('ports')->where('device_id', $dev)->where('deleted', 0)->whereIn('ifIndex', array_keys($byIdx))
                ->where('ifName', 'not like', 'Eth-Trunk%')
                ->get(['port_id', 'ifIndex', 'ifName', 'ifSpeed', 'ifAdminStatus', 'ifOperStatus', 'ifInErrors_rate', 'ifOutErrors_rate']);
            foreach ($ports as $p) {
                foreach ($byIdx[$p->ifIndex] ?? [] as $trunkId) {
                    $rows->push((object) ['trunk_id' => $trunkId, 'port_id' => $p->port_id, 'ifName' => $p->ifName, 'ifSpeed' => $p->ifSpeed, 'ifAdminStatus' => $p->ifAdminStatus, 'ifOperStatus' => $p->ifOperStatus, 'ifInErrors_rate' => $p->ifInErrors_rate, 'ifOutErrors_rate' => $p->ifOutErrors_rate]);
                }
            }
        }

        return $rows;
    }

    /** Walk Huawei trunk tables on every up Huawei device that has Eth-Trunk ports. Returns [map, summary lines]. */
    public static function collect(?callable $log = null): array
    {
        $log ??= fn ($s) => null;
        $devIds = DB::table('ports as p')->join('devices as d', 'd.device_id', '=', 'p.device_id')
            ->where('p.ifName', 'like', 'Eth-Trunk%')->where('p.deleted', 0)
            ->where('d.disabled', 0)->where('d.status', 1)->whereIn('d.os', ['vrp', 'yunshan'])
            ->distinct()->pluck('d.device_id')->all();
        $old = self::load();
        $out = [];
        foreach ($devIds as $id) {
            $device = Device::find($id);
            if (! $device) {
                continue;
            }
            try {
                $tIf = \SnmpQuery::device($device)->numeric()->walk(self::TRUNK_IFINDEX)->values();
                $mem = $tIf ? \SnmpQuery::device($device)->numeric()->walk(self::MEMBER_ENTRY)->values() : [];
            } catch (\Throwable $e) {
                $tIf = $mem = [];
            }
            $idx = [];
            foreach ($tIf as $oid => $v) {
                if (preg_match('/\.(\d+)$/', (string) $oid, $m) && ctype_digit(trim((string) $v))) {
                    $idx[$m[1]] = trim((string) $v);
                }
            }
            $trunks = [];
            foreach (array_keys($mem) as $oid) {
                if (preg_match('/\.(\d+)\.(\d+)$/', (string) $oid, $m) && isset($idx[$m[1]])) {
                    $trunks[$idx[$m[1]]][] = (int) $m[2];
                }
            }
            if ($trunks) {
                $out[(string) $id] = $trunks;
                $log(sprintf('%-28s %d trunks, %d members', $device->sysName ?: $device->hostname, count($trunks), array_sum(array_map('count', $trunks))));
            } elseif (isset($old[(string) $id])) {
                $out[(string) $id] = $old[(string) $id];   // keep last good data when a walk fails
                $log(sprintf('%-28s no answer - kept previous data', $device->sysName ?: $device->hostname));
            }
        }

        return $out;
    }

    public static function save(array $map): void
    {
        $f = self::file();
        if (! is_dir(dirname($f))) {
            mkdir(dirname($f), 0775, true);
        }
        $tmp = $f . '.tmp';
        file_put_contents($tmp, json_encode(['version' => 1, 'updated' => date('c'), 'devices' => $map], JSON_UNESCAPED_SLASHES));
        rename($tmp, $f);
    }
}
