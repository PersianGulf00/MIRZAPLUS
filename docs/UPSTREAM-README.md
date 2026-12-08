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

This source archive does not point to an upstream project's release repository. Before using the installer for remote install/update, publish this fork and set:

```bash
export MIRZA_PIUS_GITHUB_REPO="OWNER/REPOSITORY"
bash install.sh
```

Until `MIRZA_PIUS_GITHUB_REPO` is configured, remote update selection and migration are intentionally unavailable. To update, publish your own tagged releases or `main` branch in that repository. Review the installer before running it: its **Remove** option removes system services and data and is intended only for a dedicated server.

## License and notices

This edition is based on software distributed under **AGPL-3.0-or-later**. The original `LICENSE` and required upstream copyright/license notices are retained. Keep those notices with any redistribution, and publish corresponding source for network use as required by the license. The MIRZA PIUS/VPN STOR branding and official seller contact do not change the underlying license terms.
