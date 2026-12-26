# Security

Please report security problems privately through GitHub Security Advisories ("Report a vulnerability") rather than in a public issue.

How Smart Map handles data:

- It reads the LibreNMS database (devices, ports, ports_stack, sensors, alerts). Its only writes are to its own `plugins.settings` row and to `storage/app/smart-map/`.
- Saving maps uses the LibreNMS plugin settings route, with Laravel CSRF protection and the `plugin.admin` permission.
- Saved maps are validated on every read (ID format, name length, at most 200 maps). Icons are stored as PNG only and checked for size and dimensions; anything that fails is not sent to the browser.
- The browser never receives SNMP credentials, API tokens or database credentials.
- The Huawei collector runs only read-only SNMP walks, using the credentials LibreNMS already holds.
