# Changelog

## 1.0.7 - 2026-12-31

- STP on map links: an STP-blocked port (backup path of a ring) draws its link dashed light-blue with an `STP: ... blocking` line in the hover card. A port that was blocking and is now forwarding marks the link Warning ("ring failover - backup path in use") in the hover card and faults panel. New collector `lnms smart-map:collect-stp` (BRIDGE-MIB dot1dStpPortState, read-only SNMP) runs from the LibreNMS scheduler every 5 minutes.
- Interface error thresholds raised: Warning from 1 error/s, Critical from 100 errors/s (was any error / 10 per s).

## 1.0.6 - 2026-12-30

- Wallboard alarm: a link or device that newly goes Down or Critical shows a red banner (click to zoom to it) and beeps every 8 s until Acknowledge. Sound on/off button next to Edit mode.
- Down since / flaps: from the LibreNMS event log (port ifOperStatus changes, last 30 days). The hover card shows "Down since 14:32 (25 min)" and "Flapped 6x in 24 h"; the faults panel shows the same.

## 1.0.5 - 2026-12-29

- Link hover card always explains a Critical / Warning / Degraded link: optical level outside the SFP limits (with a hint: too strong = attenuator / shorter-reach SFP, too weak = check fiber), interface errors, utilization, or LAG members down.

## 1.0.4 - 2026-12-29

- Open map pages (NOC wallboards) reload themselves within about 30 seconds when the plugin is updated or a map is saved - no manual hard refresh needed. Pages in edit mode or with unsaved changes are never reloaded.

## 1.0.3 - 2026-12-29

- Tag published by mistake without changes (same code as 1.0.2).

## 1.0.2 - 2026-12-28

- Link hover card now says why a link is Warning/Critical when interface errors are the cause (for example `Critical due to interface errors: switch-a XGigabitEthernet0/0/1 in 1321/s`) and shows the errors per port.

## 1.0.1 - 2026-12-27

- Optical tab: a link port that is not a LAG now shows its own RX/TX optical levels (previously only LAG member ports were listed).
- Interface errors on the map: a link port (or LAG member) with input/output errors turns the link Warning (any errors) or Critical (10/s or more), shows an `ERR n/s` badge at that port end, a Faults panel entry and errors per port in the link Overview tab. Uses `ifInErrors_rate` / `ifOutErrors_rate` from the ports table.

## 1.0.0 - 2026-12-26

First public release as a LibreNMS composer plugin (`lnms plugin:add sagar1081/librenms-smart-map`).

- Plugin name `SmartMap`, menu entry under Plugins.
- Hand-drawn topology maps with several saved maps, a default map, per-user map scope and a NOC wallboard.
- Live link status, Rx/Tx, utilisation, optical levels and faults panel.
- LAG members for Port-channel, ae, bond, Bridge-Aggregation, Eth-Trunk, Trk and `ieee8023adLag` interfaces.
- Huawei Eth-Trunk member collector (`lnms smart-map:collect-trunks`), run by the LibreNMS scheduler every 6 hours.
- `lnms smart-map:import-settings` to copy maps from an older local plugin copy.

Built from the internal plugin version 1.5.21, which was used in production on an ISP network.
