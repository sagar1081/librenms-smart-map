# Smart Map for LibreNMS

Smart Map is a LibreNMS plugin that draws your network as a live topology map. You place the devices and draw the links yourself. Smart Map then colours each link from the data LibreNMS already polls: port status, traffic, LAG members and optical levels.

It reads only from the LibreNMS database. It adds no tables and no migrations, and it never changes LibreNMS core files.

![Smart Map](docs/screenshot-map.png)

## Features

- **Hand-drawn maps.** Add devices, then add links port to port (Device A → port, Device B → port, capacity). Devices can be dragged freely, and Undo/Redo, a grid, multi-select, text, shapes and POP boxes are available.
- **Several saved maps** per LibreNMS install: create, rename, copy, delete and set a default. Maps are stored in the plugin's own settings row.
- **Live link state:** Normal, Degraded, Down, Critical or Stale. Each link shows its Rx/Tx rate and utilisation against the capacity you set.
- **LAG awareness.** The map shows how many members are up and the capacity they leave (for example "60G / UP 50G"), and a failed member shows up as a fault. Members come from `ports_stack` for Port-channel, ae, bond, Bridge-Aggregation, Eth-Trunk, Trk and any `ieee8023adLag` interface. Some Huawei VRP switches do not answer IF-MIB ifStackTable, so for those Smart Map reads HUAWEI-IF-EXT-MIB itself (read-only SNMP, see below).
- **Optical levels.** DOM Rx/Tx power from LibreNMS sensors appears on the link card.
- **Interface errors.** Input/output errors of 1/s or more on a link port or LAG member turn the link yellow (100/s or more: red), with an `ERR n/s` badge at that port end and an entry in the faults panel.
- **STP / rings.** STP-blocked links (backup path of a ring) are drawn dashed light-blue; when a blocked port starts forwarding the link turns Warning with "ring failover" so you see a ring running on one path. Collected every 5 minutes with read-only SNMP (BRIDGE-MIB).
- **Faults panel.** Down links, degraded LAGs, down devices and LibreNMS alerts on mapped devices or ports.
- **NOC wallboard.** Fullscreen or kiosk mode, rotation through several maps, and light or dark theme.
- **Device card.** Click a device to open its LibreNMS device page.
- **Custom icon library.** Upload your own device icons (PNG, JPEG, WebP or SVG) and assign them by os, hardware, sysName, hostname or type. The browser converts each upload to PNG, so no SVG markup is ever stored, and the server checks size and dimensions again.
- **Export and import** of maps as JSON.
- Works on mobile and tablets (view mode).

## Requirements

- LibreNMS with the v2 plugin system (`lnms plugin:add`). It was developed and tested on LibreNMS 26.11.
- PHP 8.2 or later.

## Install

```bash
cd /opt/librenms
sudo -u librenms ./lnms plugin:add sagar1081/librenms-smart-map
```

Then open **Overview → Plugins → Smart Map**. On a fresh install the plugin is enabled automatically. If it is not, enable it under **Overview → Plugins → Plugin Admin** or with `lnms plugin:enable SmartMap`.

To update:

```bash
sudo -u librenms ./lnms plugin:add sagar1081/librenms-smart-map
```

To remove:

```bash
sudo -u librenms ./lnms plugin:remove sagar1081/librenms-smart-map
```

Removing the package leaves the saved maps in the `plugins` table, so a reinstall brings them back.

## Permissions

| Who | Can do |
|---|---|
| Plugin admins (`plugin.admin`) | Edit and save maps, manage icons, set the default map |
| Other users with global read | View maps, the faults panel and the wallboard (read-only). The server sends them only the devices and ports drawn on the map they open. |
| Users without global read | No access |
 SNMP communities, API tokens and database credentials are never sent to the browser.

## Huawei Eth-Trunk member collector

Many Huawei S5735, S6720 and S6730 switches do not return IF-MIB ifStackTable, so LibreNMS cannot tell which ports belong to an Eth-Trunk. For those switches Smart Map reads `hwTrunkIfIndex` and `hwTrunkMemTable` (HUAWEI-IF-EXT-MIB), using read-only SNMP walks and only on up devices with `os` = vrp or yunshan that have Eth-Trunk ports.

- The LibreNMS scheduler runs it every 6 hours (`lnms schedule:run`, which LibreNMS installs by default).
- Run it by hand: `sudo -u librenms ./lnms smart-map:collect-trunks`
- The cache is written to `storage/app/smart-map/trunk-members.json`. If a walk fails, the previous data for that device is kept.

Trunks that already have `ports_stack` members are left alone.

## Moving maps from an older local copy

If you used an earlier local `app/Plugins/<Name>` copy of this map, copy its saved maps and icons with:

```bash
sudo -u librenms ./lnms smart-map:import-settings <OldPluginName>
```

Add `--force` to overwrite maps already saved in SmartMap.

## Troubleshooting

- **Links show grey (Stale).** The device has not been polled recently, or the port has no traffic rate yet. Wait for the next poll.
- **A LAG shows no members.** Check `ports_stack` for the device. On Huawei switches, run `lnms smart-map:collect-trunks` and then reload the map.
- **The menu entry is missing.** The plugin is disabled, or your user lacks global read.

## License

GPL-3.0-or-later, the same licence as LibreNMS. See [LICENSE](LICENSE).
