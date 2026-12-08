# MIRZA PIUS

A VPN-subscription Telegram bot, Mini App, and administration panel, distributed in this edition by **VPN STOR**.

**Official license contact:** [@VPNSTOREP](https://t.me/VPNSTOREP). The project currently only displays this seller notice; license activation/validation is not enabled in this build. No other person or channel is represented here as an official license seller.

## Features

- Telegram bot for VPN subscription sales, renewals, trials, and service management
- Mini App for customers and web-based administration panel
- Integrations with supported VPN panels and multiple payment gateways
- Wallet, manual payment review, promotions, referrals, and reseller tools
- Scheduled reminders, reports, and backup utilities

Refer to the source tree and installation checks for the supported integrations and requirements. PHP dependencies are installed through Composer during server setup; `vendor/` is intentionally not included in the source archive.

## Installation and updates

This distribution defaults to the official `PersianGulf00/MIRZAPLUS` repository, so the interactive install and Update menu work without a repository environment variable. If you publish a fork, set its repository before installing or updating so the script does not use the official source:

```bash
export MIRZA_PIUS_GITHUB_REPO="OWNER/REPOSITORY"
bash install.sh
```

Publish tagged releases (or a `main` branch for beta updates) in that fork. The database migration command remains intentionally gated behind an explicitly configured `MIRZA_PIUS_GITHUB_REPO`. Review the installer before running it: its **Remove** option removes system services and data and is intended only for a dedicated server.

## License and notices

This edition is based on software distributed under **AGPL-3.0-or-later**. The original `LICENSE` and required upstream copyright/license notices are retained. Keep those notices with any redistribution, and publish corresponding source for network use as required by the license. The MIRZA PIUS/VPN STOR branding and official seller contact do not change the underlying license terms.
