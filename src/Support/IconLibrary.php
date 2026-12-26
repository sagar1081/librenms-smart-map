<?php
/*
 * Smart Map - custom icon library validation (V0.9E.3)
 *
 * Lives in Support/ on purpose: LibreNMS loads every app/Plugins/<Name>/*.php file as a hook
 * and an uncaught PluginDoesNotImplementHookException there takes the whole web UI down.
 *
 * Icons are stored in plugins.settings['smart_icons_v1'] (no schema change).
 * Only PNG is accepted at rest: the browser rasterises uploads (PNG/JPEG/WebP/SVG)
 * to PNG before saving, so no SVG markup, script or external reference is ever stored.
 * This class re-validates everything on every page render; anything that does not
 * pass is dropped from what the browser receives (the stored settings are untouched).
 */

namespace LibrenmsSmartMap\Support;

class IconLibrary
{
    public const VERSION = 1;
    public const MAX_ICONS = 60;
    public const MAX_ICON_BYTES = 49152;      // decoded PNG bytes per icon (48 KiB)
    public const MAX_TOTAL_BYTES = 614400;    // all icons together (600 KiB)
    public const MAX_DIMENSION = 256;
    public const MAX_RULES = 100;
    public const RULE_FIELDS = ['os', 'hardware', 'sysName', 'hostname', 'type'];
    public const RULE_OPS = ['contains', 'starts', 'equals'];
    public const BUILTIN = ['Switch', 'Router', 'OLT', 'Server', 'Cloud', 'Firewall', 'Core Switch', 'Distribution Switch',
        'Access Switch', 'Core Router', 'MikroTik Router', 'CDN Cache', 'Upstream ISP', 'Customer Network'];

    /**
     * @param  mixed  $raw  settings['smart_icons_v1'] as stored
     * @return array{version:int,icons:array,rules:array,rejected:int}
     */
    public static function sanitize($raw): array
    {
        $out = ['version' => self::VERSION, 'icons' => [], 'rules' => [], 'rejected' => 0];
        if (! is_array($raw)) {
            return $out;
        }
        $seen = [];
        $total = 0;
        foreach (array_slice(is_array($raw['icons'] ?? null) ? $raw['icons'] : [], 0, self::MAX_ICONS * 2) as $icon) {
            $clean = self::sanitizeIcon($icon);
            if ($clean === null || isset($seen[$clean['id']]) || count($out['icons']) >= self::MAX_ICONS
                || $total + $clean['bytes'] > self::MAX_TOTAL_BYTES) {
                $out['rejected']++;
                continue;
            }
            $seen[$clean['id']] = true;
            $total += $clean['bytes'];
            $out['icons'][] = $clean;
        }
        foreach (array_slice(is_array($raw['rules'] ?? null) ? $raw['rules'] : [], 0, self::MAX_RULES) as $rule) {
            $clean = self::sanitizeRule($rule, $seen);
            if ($clean === null) {
                $out['rejected']++;
                continue;
            }
            $out['rules'][] = $clean;
        }

        return $out;
    }

    public static function sanitizeIcon($icon): ?array
    {
        if (! is_array($icon)) {
            return null;
        }
        $id = $icon['id'] ?? null;
        $data = $icon['data'] ?? null;
        if (! is_string($id) || ! preg_match('/^[a-z0-9-]{8,64}$/', $id) || ! is_string($data)
            || strlen($data) > (int) ceil(self::MAX_ICON_BYTES / 3) * 4 + 4 || ! preg_match('/^[A-Za-z0-9+\/]+={0,2}$/', $data)) {
            return null;
        }
        $bin = base64_decode($data, true);
        if ($bin === false || strlen($bin) < 67 || strlen($bin) > self::MAX_ICON_BYTES
            || strncmp($bin, "\x89PNG\r\n\x1a\n", 8) !== 0) {
            return null;
        }
        $info = @getimagesizefromstring($bin);
        if (! is_array($info) || ($info[2] ?? null) !== IMAGETYPE_PNG
            || $info[0] < 1 || $info[1] < 1 || $info[0] > self::MAX_DIMENSION || $info[1] > self::MAX_DIMENSION) {
            return null;
        }

        return [
            'id' => $id,
            'name' => self::text($icon['name'] ?? '', 60) ?: 'Icon',
            'category' => self::text($icon['category'] ?? '', 40) ?: 'General',
            'data' => $data,
            'w' => (int) $info[0],
            'h' => (int) $info[1],
            'bytes' => strlen($bin),
        ];
    }

    public static function sanitizeRule($rule, array $iconIds): ?array
    {
        if (! is_array($rule)) {
            return null;
        }
        $field = $rule['field'] ?? null;
        $op = $rule['op'] ?? null;
        $value = self::text($rule['value'] ?? '', 80);
        $target = $rule['icon'] ?? null;
        $id = $rule['id'] ?? null;
        if (! is_string($id) || ! preg_match('/^[a-z0-9-]{8,64}$/', $id) || ! in_array($field, self::RULE_FIELDS, true)
            || ! in_array($op, self::RULE_OPS, true) || $value === '' || ! is_string($target)) {
            return null;
        }
        $isLib = strncmp($target, 'lib:', 4) === 0 && isset($iconIds[substr($target, 4)]);
        if (! $isLib && ! in_array($target, self::BUILTIN, true)) {
            return null;
        }

        return ['id' => $id, 'field' => $field, 'op' => $op, 'value' => $value, 'icon' => $target,
            'enabled' => ($rule['enabled'] ?? false) === true];
    }

    private static function text($v, int $max): string
    {
        if (! is_string($v)) {
            return '';
        }
        $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v) ?? '';

        return trim(mb_substr($v, 0, $max));
    }
}
