<?php
namespace LibrenmsSmartMap\Support;

/**
 * Smart Map - structural validation of the saved map catalog (V1.0) and map-scope helpers (V1.1; sub-maps and wallboard rotation V1.2).
 * Pure PHP (no Laravel): also used by the Observium adapter.
 * plugins.settings is saved by the LibreNMS core endpoint, which only checks that it is an array,
 * so every read is normalised here before it reaches the browser:
 *  - smart_maps_v1.maps: list of arrays with a safe string id (unique), a string name (<=100 chars) and array data
 *  - at most 200 maps; defaultId must name an existing map
 * Map contents (nodes/links/groups) are validated again in the browser when a map is opened.
 */
class MapCatalog
{
    public const MAX_MAPS = 200;

    public static function sanitize(array $settings): array
    {
        if (! array_key_exists('smart_maps_v1', $settings)) {
            return $settings;
        }
        $raw = is_array($settings['smart_maps_v1']) ? $settings['smart_maps_v1'] : [];
        $maps = [];
        $seen = [];
        foreach (is_array($raw['maps'] ?? null) ? array_values($raw['maps']) : [] as $m) {
            if (count($maps) >= self::MAX_MAPS) {
                break;
            }
            if (! is_array($m) || ! is_string($m['id'] ?? null) || ! preg_match('/^[A-Za-z0-9._-]{1,64}$/', $m['id'])
                || isset($seen[$m['id']]) || ! is_string($m['name'] ?? null) || ! is_array($m['data'] ?? null)) {
                continue;
            }
            $seen[$m['id']] = true;
            $m['name'] = mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $m['name']) ?? '', 0, 100);
            $maps[] = $m;
        }
        $default = $raw['defaultId'] ?? null;
        $settings['smart_maps_v1'] = ['maps' => $maps, 'defaultId' => is_string($default) && isset($seen[$default]) ? $default : null];

        return $settings;
    }

    /** id of a saved map: the requested one, else (when $fallback) the default or first map; null if none */
    public static function mapId(array $settings, $requested, bool $fallback): ?string
    {
        $maps = $settings['smart_maps_v1']['maps'] ?? [];
        if (! is_array($maps)) {
            return null;
        }
        $ids = array_values(array_filter(array_map(fn ($m) => is_array($m) && is_string($m['id'] ?? null) ? $m['id'] : null, $maps)));
        if (is_string($requested) && in_array($requested, $ids, true)) {
            return $requested;
        }
        if (! $fallback || ! $ids) {
            return null;
        }
        $default = $settings['smart_maps_v1']['defaultId'] ?? null;

        return in_array($default, $ids, true) ? $default : $ids[0];
    }

    /** saved map ids from a comma separated list (e.g. ?smart_rotate=a,b,c), unknown ids dropped, at most 20 */
    public static function mapList(array $settings, $csv): array
    {
        if (! is_string($csv) || $csv === '') {
            return [];
        }
        $out = [];
        foreach (explode(',', $csv) as $id) {
            $id = self::mapId($settings, trim($id), false);
            if ($id !== null && ! in_array($id, $out, true)) {
                $out[] = $id;
            }
        }

        return array_slice($out, 0, 20);
    }

    /**
     * port ids used by the links of the given saved map(s) and, for the status roll-up, of the sub-maps their
     * canvas objects link to (up to 3 levels). Positive integers only, at most 20000.
     */
    public static function linkedPorts(array $settings, $mapIds, int $depth = 3): array
    {
        $byId = [];
        foreach ($settings['smart_maps_v1']['maps'] ?? [] as $m) {
            if (is_array($m) && is_string($m['id'] ?? null)) {
                $byId[$m['id']] ??= $m;
            }
        }
        $ids = [];
        $seen = [];
        $queue = array_map(fn ($id) => [$id, 0], array_values(array_filter((array) $mapIds, 'is_string')));
        while ($queue) {
            [$id, $level] = array_shift($queue);
            if (isset($seen[$id]) || ! isset($byId[$id])) {
                continue;
            }
            $seen[$id] = true;
            $data = is_array($byId[$id]['data'] ?? null) ? $byId[$id]['data'] : [];
            foreach (is_array($data['links'] ?? null) ? $data['links'] : [] as $l) {
                foreach (['a', 'b'] as $k) {
                    $v = is_array($l) ? ($l[$k] ?? null) : null;
                    if ((is_int($v) || (is_string($v) && ctype_digit($v))) && (int) $v > 0) {
                        $ids[(int) $v] = true;
                    }
                }
            }
            if ($level < $depth) {
                foreach (is_array($data['groups'] ?? null) ? $data['groups'] : [] as $g) {
                    if (is_array($g) && is_string($g['link'] ?? null)) {
                        $queue[] = [$g['link'], $level + 1];
                    }
                }
            }
        }

        return array_slice(array_keys($ids), 0, 20000);
    }
}
