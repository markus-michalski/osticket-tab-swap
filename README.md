# Tab Swap Plugin for osTicket

[![CI](https://github.com/markus-michalski/osticket-tab-swap/actions/workflows/ci.yml/badge.svg)](https://github.com/markus-michalski/osticket-tab-swap/actions/workflows/ci.yml)

Puts the **Internal Note** tab before **Post Reply** in the ticket view of the Staff Control Panel and opens it by default, without changing core files.

**Documentation:** [English](https://faq.markus-michalski.net/en/osticket/tab-swap) | [Deutsch](https://faq.markus-michalski.net/de/osticket/tab-swap)

## Requirements

- osTicket 1.18.2–1.18.5
- PHP 8.2, 8.3 or 8.4

## Installation

1. Download the latest release ZIP from the [releases page](https://github.com/markus-michalski/osticket-tab-swap/releases)
2. Extract it into `include/plugins/` (this creates the folder `tab-swap/`)
3. In osTicket, go to **Admin Panel > Manage > Plugins** and click **Add New Plugin**
4. Select **Tab Swap**, click **Install** and enable the plugin

A new installation swaps the tabs right away. Settings and troubleshooting are described in the [documentation](https://faq.markus-michalski.net/en/osticket/tab-swap).

## Support

Please report problems in the [GitHub issues](https://github.com/markus-michalski/osticket-tab-swap/issues), and vulnerabilities as described in the [security policy](https://github.com/markus-michalski/osticket-tab-swap/security/policy).

If the plugin saves you time, you can support it with a [donation via PayPal](https://paypal.me/tondiar).

## License

Copyright (C) 2025 Markus Michalski. GPL-2.0-or-later, see [LICENSE](LICENSE) for the full text.
