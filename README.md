# MIRZA PLUS / MIRZA PIUS

This repository contains the **MIRZA PLUS** project source and its installation tools. The source archive found in Google Drive was named `MIRZA-PIUS-source.zip` and identifies the edition internally as **MIRZA PIUS**; source branding, code, and license notices have therefore been retained rather than silently rewritten.

**Public project page and installation guides:** [Repository overview](https://github.com/PersianGulf00/MIRZAPLUS) · [راهنمای کامل فارسی](https://github.com/PersianGulf00/MIRZAPLUS/blob/main/README.fa.md) · [English guide](https://github.com/PersianGulf00/MIRZAPLUS/blob/main/README.en.md)

**Read the complete guides:** [فارسی — راهنمای کامل](README.fa.md) · [English — full guide](README.en.md)

## Quick overview

MIRZA PIUS is a PHP Telegram bot for VPN subscription sales and management, with a customer Mini App, web administration panel, VPN-panel integrations, payment adapters, and scheduled jobs. The current release version is tracked in the `version` file.

- **Persian:** [ویژگی‌ها، پیش‌نیازها، نصب VPS و هاست، تنظیمات، به‌روزرسانی و عیب‌یابی](README.fa.md)
- **English:** [Features, requirements, VPS and shared-host installation, configuration, updates, and troubleshooting](README.en.md)

## Installation at a glance

- **Fresh Debian/Ubuntu VPS:** no Git clone is required. Download the public `install.sh` from `main` and run it as root; it installs the server dependencies and application. Read the VPS safety notes in either guide first.
- **cPanel / DirectAdmin / Plesk:** use a hosting bundle named `mirza-pius-host-<tag>.zip` from GitHub Releases. The included GitHub Actions workflow creates that bundle when a version tag is pushed. The repository's ordinary **Code → Download ZIP** archive does not include Composer's `vendor/` dependencies.

Quick VPS bootstrap (as root; `curl` or `wget` must be available):

```bash
if command -v curl >/dev/null 2>&1; then
  curl -fsSL https://raw.githubusercontent.com/PersianGulf00/MIRZAPLUS/main/install.sh -o /tmp/mirzaplus-install.sh
elif command -v wget >/dev/null 2>&1; then
  wget -qO /tmp/mirzaplus-install.sh https://raw.githubusercontent.com/PersianGulf00/MIRZAPLUS/main/install.sh
else
  echo "Install curl or wget after any active apt job finishes."
  exit 1
fi && bash /tmp/mirzaplus-install.sh install --channel auto
```

> **Important:** the source's `remove` installer option is destructive: it can purge Apache/MySQL, delete `/var/lib/mysql`, and remove `/var/www/html`. Do not use it on a shared or multi-site server. Read the full installation guide and back up first.

## Source and license notice

The imported edition includes an AGPL-3.0-or-later `LICENSE` and upstream notices. The preserved [archive README](docs/UPSTREAM-README.md) identifies VPN STOR and `@VPNSTOREP` as the edition's distribution/license contact and says license activation is not enabled in this build. This notice is retained from the supplied source archive; review it and the included license before redistribution. Do not publish live `config.php` credentials, Telegram bot tokens, payment keys, or panel passwords.
