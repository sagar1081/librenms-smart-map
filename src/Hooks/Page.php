<?php
namespace LibrenmsSmartMap\Hooks;

use App\Plugins\Hooks\PageHook;
use LibrenmsSmartMap\Support\IconLibrary;
use LibrenmsSmartMap\Support\MapCatalog;
use LibrenmsSmartMap\Support\TrunkMembers;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

/*
 * V1.5.21: Huawei Eth-Trunk members from the TrunkMembers cache for trunks without ports_stack rows.
 * V1.3: active LibreNMS alerts (alerts + alert_rules, read-only) for the fault center.
 * V1.2: the scope also covers sub-maps (status roll-up) and ?smart_rotate wallboard maps.
 * V1.1: map scope helpers moved to Support/MapCatalog (shared with the Observium adapter).
 * V1.0: the saved map catalog is structurally validated on every read (Support/MapCatalog).
 * V0.9E.5: optional map scope - only the ports linked on one map (plus their trunk members and optics):
 *    ?smart_view=live&smart_scope=<map id>   (30 s refresh in Monitor mode)
 *    full page for users without plugin.admin (they can only view the selected map)
 *  Admins always get the full inventory in the page (needed for editing and local drafts).
 * V0.9E.3: same data contract as V0.9E.2 plus
 *  - devices.os / devices.hardware / management IP (INET6_NTOA) for icon rules and device details
 *  - smartIcons: server-validated icon library (settings.smart_icons_v1)
 *  - smartView: ?smart_view=live (live data only) / ?smart_view=settings (settings only)
 *    so the 30 s refresh and the save verification no longer download the whole page and icon library.
 */
class Page extends PageHook
{
    public string $view = 'page';

    /** LAG interface names (Huawei, Cisco, H3C/HPE, Juniper, Linux) */
    public const LAG = '^(Eth-Trunk|Port-channel|Po[0-9]|Bridge-Aggregation|ae[0-9]|bond|lag|Trk)';

    public function authorize(Authenticatable $user): bool
    {
        return $user->can('global-read');
    }

    public function data(): array
    {
        $view = request()->query('smart_view');
        $view = in_array($view, ['live', 'settings'], true) ? $view : 'full';
        $settings = \App\Models\Plugin::where('plugin_name', 'SmartMap')->firstOrFail()->settings ?? [];
        $settings = MapCatalog::sanitize(is_array($settings) ? $settings : []);

        if ($view === 'settings') {
            return ['smartView' => $view, 'smartSettings' => $settings];
        }

        $isAdmin = auth()->user()->can('plugin.admin');
        $scope = null;
        $rotate = MapCatalog::mapList($settings, request()->query('smart_rotate'));   // wallboard maps
        if ($view === 'live') {
            $scope = MapCatalog::mapId($settings, request()->query('smart_scope'), false);
            $rotate = $scope === null ? [] : $rotate;
        } elseif (! $isAdmin) {
            $scope = MapCatalog::mapId($settings, request()->query('smart_map'), true);
        } else {
            $rotate = [];
        }
        $ids = $scope === null ? null : MapCatalog::linkedPorts($settings, array_merge([$scope], $rotate));

        $devices = DB::table('devices')
            ->select('device_id', 'hostname', 'sysName', 'status', 'status_reason', 'last_polled', 'type', 'os', 'hardware', DB::raw('INET6_NTOA(ip) AS ip'))
            ->orderBy('hostname')->get();
        $portQuery = DB::table('ports')->select('device_id', 'port_id', 'ifName', 'ifAlias', 'ifType', 'ifSpeed', 'ifAdminStatus', 'ifOperStatus', 'ifInOctets_rate', 'ifOutOctets_rate', 'ifInErrors_rate', 'ifOutErrors_rate');
        $ports = $ids === null ? $portQuery->get() : ($ids ? $portQuery->whereIn('port_id', $ids)->get() : collect());
        // Accept either stack orientation; deduplicate member IDs per trunk. (unchanged since V0.8C)
        $members = collect();
        foreach ([['low_port_id', 'high_port_id'], ['high_port_id', 'low_port_id']] as [$trunkSide, $memberSide]) {
            if ($ids !== null && ! $ids) {
                break;
            }
            $rows = DB::table('ports_stack as s')
                ->join('ports as t', function ($j) use ($trunkSide) {
                    $j->on('t.port_id', '=', 's.' . $trunkSide)->on('t.device_id', '=', 's.device_id');
                })
                ->join('ports as p', function ($j) use ($memberSide) {
                    $j->on('p.port_id', '=', 's.' . $memberSide)->on('p.device_id', '=', 's.device_id');
                })
                ->where(fn ($q) => $q->where('t.ifType', 'ieee8023adLag')->orWhere('t.ifName', 'REGEXP', self::LAG))->whereRaw("COALESCE(p.ifType, '') <> 'ieee8023adLag'")->whereRaw("COALESCE(p.ifName, '') NOT REGEXP ?", [self::LAG])
                ->when($ids !== null, fn ($q) => $q->whereIn('t.port_id', $ids))
                ->select('t.port_id as trunk_id', 'p.port_id', 'p.ifName', 'p.ifSpeed', 'p.ifAdminStatus', 'p.ifOperStatus', 'p.ifInErrors_rate', 'p.ifOutErrors_rate')
                ->distinct()->get();
            $members = $members->concat($rows);
        }
        $members = $members->unique(fn ($p) => $p->trunk_id . ':' . $p->port_id)->values()->groupBy('trunk_id');
        try {   // switches without ifStackTable: Huawei trunk member cache (lnms smart-map:collect-trunks)
            $extra = TrunkMembers::rows($ids, $members->keys()->map(fn ($k) => (int) $k)->all());
            if ($extra->isNotEmpty()) {
                $members = $members->union($extra->groupBy('trunk_id'));
            }
        } catch (\Throwable $e) {
            // cache missing or unreadable: map still works with ports_stack members only
        }
        $optics = DB::table('sensors')->where('sensor_class', 'dbm')->where('sensor_deleted', 0)
            ->when($ids !== null, fn ($q) => $q->whereIn('device_id', $ports->pluck('device_id')->unique()->values()->all() ?: [0]))
            ->select('device_id', 'sensor_descr', 'sensor_current', 'sensor_limit', 'sensor_limit_low', 'sensor_limit_warn', 'sensor_limit_low_warn')->get();

        // active LibreNMS alerts (read-only) for the fault list and the device badges
        $alerts = DB::table('alerts as a')->join('alert_rules as r', 'r.id', '=', 'a.rule_id')
            ->whereIn('a.state', [1, 2, 3, 4, 5])->where('r.disabled', 0)
            ->orderByDesc('a.timestamp')->limit(1000)
            ->get(['a.id', 'a.device_id', 'a.state', 'a.timestamp', 'r.name', 'r.severity']);
        // revision of plugin code + saved maps: open pages reload themselves when it changes
        $rev = substr(sha1(\LibrenmsSmartMap\SmartMapProvider::VERSION . '|' . json_encode($settings)), 0, 16);
        // port up/down history from the event log (last 30 days) for "down since" and flap counts on map links
        $evIds = $ids ?? MapCatalog::linkedPorts($settings, array_column($settings['smart_maps_v1']['maps'] ?? [], 'id'));
        $events = [];
        if ($evIds) {
            $day = time() - 86400;
            foreach (array_chunk(array_values(array_unique(array_map('intval', $evIds))), 1000) as $chunk) {
                $rows = DB::table('eventlog')->where('type', 'interface')->whereIn('reference', array_map('strval', $chunk))
                    ->where('datetime', '>=', now()->subDays(30))->where('message', 'like', 'ifOperStatus%')
                    ->orderBy('event_id')->get(['reference', 'datetime', 'message']);
                foreach ($rows as $r) {
                    $id = (int) $r->reference; $ts = strtotime((string) $r->datetime);
                    if (! $ts) { continue; }
                    if (preg_match("/->\\s*'?(down|lowerLayerDown)/i", $r->message)) {
                        $events[$id]['d'] = $ts;
                        if ($ts >= $day) { $events[$id]['f'] = ($events[$id]['f'] ?? 0) + 1; }
                    } elseif (preg_match("/->\\s*'?up/i", $r->message)) {
                        $events[$id]['u'] = $ts;
                    }
                }
            }
        }
        $stp = \LibrenmsSmartMap\Support\StpState::forPorts($evIds ?: []);
        $data = ['smartStp' => $stp, 'smartEvents' => $events, 'smartRev' => $rev, 'smartView' => $view, 'smartScope' => $scope, 'smartAlerts' => $alerts, 'optics' => $optics, 'devices' => $devices, 'ports' => $ports, 'members' => $members];
        if ($view === 'live') {
            return $data;
        }

        return $data + [
            'smartSettings' => $settings,
            'smartAdmin' => $isAdmin,
            'smartIcons' => IconLibrary::sanitize($settings['smart_icons_v1'] ?? null),
        ];
    }
}
