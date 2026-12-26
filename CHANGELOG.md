# Changelog

## 1.0.0 - 2026-12-26

First public release as a LibreNMS composer plugin (`lnms plugin:add sagar1081/librenms-smart-map`).

- Plugin name `SmartMap`, menu entry under Plugins.
- Hand-drawn topology maps with several saved maps, a default map, per-user map scope and a NOC wallboard.
- Live link status, Rx/Tx, utilisation, optical levels and faults panel.
- LAG members for Port-channel, ae, bond, Bridge-Aggregation, Eth-Trunk, Trk and `ieee8023adLag` interfaces.
- Huawei Eth-Trunk member collector (`lnms smart-map:collect-trunks`), run by the LibreNMS scheduler every 6 hours.
- `lnms smart-map:import-settings` to copy maps from an older local plugin copy.

Built from the internal plugin version 1.5.21, which was used in production on an ISP network.
