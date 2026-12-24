# Changelog

All notable changes to this plugin will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Nothing yet

### Changed
- Nothing yet

### Deprecated
- Nothing yet

### Removed
- Nothing yet

### Fixed
- Nothing yet

### Security
- Nothing yet

## [3.0.0] - 2026-12-24

### Changed
- **BREAKING:** The plugin now requires PHP 8.2 or newer and osTicket 1.18.2 or newer (#10). osTicket itself supports PHP 8.2 to 8.4 from 1.18.2 on.

### Removed
- Version tracking without effect: the read-only "Installed Version" option and the `data-version` attribute, which always showed 1.0.0 (#7). Values stored by older versions stay in the database unused.

### Fixed
- The plugin script is no longer part of the customer's ticket page in the client portal, where it had no function (#5).
- Ticket views loaded one after another no longer leave observers and event listeners behind (#6).
- A second plugin instance can no longer be added. Before, it put the script on the page twice (#8).

## [2.0.1] - 2026-12-24

### Fixed
- The "Post Internal Note" button at the top of the ticket now opens the note form after a switch to "Post Reply". Before, the reply form stayed open and an internal note could be sent to the customer as a reply (#3).
- The highlighted tab and the visible form now always match, also after a reload with a URL hash (#3).
- A new installation now swaps the tabs right away. Before, "Enable Tab Swap" was off until it was switched on in the plugin instance (#4). Existing installations keep their setting.
- Plugin URL in `plugin.php` now points to the correct GitHub repository, so update checkers find new releases (#2). Installations of 2.0.0 or older need one manual update, because their installed copy still has the old URL.

## [2.0.0] - 2025-12-16

### Removed
- **BREAKING:** Removed .htaccess manipulation (was an anti-pattern causing webserver compatibility issues)
- **BREAKING:** Removed external `js/tab-swap.js` file (JavaScript is now inline)

### Added
- Inline JavaScript injection (no webserver configuration required)
- MutationObserver pattern for reliable DOM detection (replaces triple-init fallback)
- CSP Nonce support (future-proof for stricter osTicket CSP policies)
- Version validation against XSS attacks
- Return type declarations (PHP 7.0+ standard)
- 16 new PHP unit tests for inline script and version tracking

### Changed
- Logging now only in DEBUG mode (fixes information disclosure)
- JavaScript is now self-contained and portable
- Plugin now works on nginx/IIS/Caddy without modifications

### Security
- Fixed information disclosure via error_log in production
- Added XSS prevention for version field
- Prepared CSP Nonce support for stricter Content Security Policies

## [1.0.2] - 2025-11-08

### Changed
- added folder to .gitignore
- Remove console warning from production code
- remove debug error_log statements from production code

## [1.0.1] - 2025-11-06

### Changed
- Reset CHANGELOG after deleting v1.0.1 release
- Remove debug console logs from production code
- Add build artifacts to .gitignore

### Fixed
- Resolve tab swap not working on first page load

## [1.0.0] - 2025-11-05

### Changed
- Reset CHANGELOG for fresh 1.0.0 release
- Simplify README and add FAQ page links
- Add CI workflow with test fixes and PHP 7.4+ support
- Intital Release

### Fixed
- Remove empty Integration test suite from phpunit.xml
- Ensure composer.lock is PHP 7.4 compatible

[Unreleased]: https://github.com/markus-michalski/osticket-tab-swap/compare/v3.0.0...HEAD
[2.0.1]: https://github.com/markus-michalski/osticket-tab-swap/releases/tag/v2.0.1
[3.0.0]: https://github.com/markus-michalski/osticket-tab-swap/releases/tag/v3.0.0
