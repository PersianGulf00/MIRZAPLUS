# MIRZA PLUS / MIRZA PIUS

This repository contains the **MIRZA PLUS** project source and its installation tools. The source archive found in Google Drive was named `MIRZA-PIUS-source.zip` and identifies the edition internally as **MIRZA PIUS**; source branding, code, and license notices have therefore been retained rather than silently rewritten.

**Read the complete guides:** [فارسی — راهنمای کامل](README.fa.md) · [English — full guide](README.en.md)

## Quick overview

MIRZA PIUS is a PHP Telegram bot for VPN subscription sales and management, with a customer Mini App, web administration panel, VPN-panel integrations, payment adapters, and scheduled jobs. The imported source reports version `0.9.4` in `version`.

- **Persian:** [ویژگی‌ها، پیش‌نیازها، نصب VPS و هاست، تنظیمات، به‌روزرسانی و عیب‌یابی](README.fa.md)
- **English:** [Features, requirements, VPS and shared-host installation, configuration, updates, and troubleshooting](README.en.md)

## Installation at a glance

- **Fresh Debian/Ubuntu VPS:** after this branch has been merged into the public `main` branch, clone the repository and run the included root-level `install.sh`. See the VPS safety notes in either guide first.
- **cPanel / DirectAdmin / Plesk:** use a hosting bundle named `mirza-pius-host-<tag>.zip` from GitHub Releases. The included GitHub Actions workflow creates that bundle when a version tag is pushed. The repository's ordinary **Code → Download ZIP** archive does not include Composer's `vendor/` dependencies.

> **Important:** the source's `remove` installer option is destructive: it can purge Apache/MySQL, delete `/var/lib/mysql`, and remove `/var/www/html`. Do not use it on a shared or multi-site server. Read the full installation guide and back up first.

## Source and license notice

The imported edition includes an AGPL-3.0-or-later `LICENSE` and upstream notices. The preserved [archive README](docs/UPSTREAM-README.md) identifies VPN STOR and `@VPNSTOREP` as the edition's distribution/license contact and says license activation is not enabled in this build. This notice is retained from the supplied source archive; review it and the included license before redistribution. Do not publish live `config.php` credentials, Telegram bot tokens, payment keys, or panel passwords.
