# Changelog

All notable changes to this module are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [2.6.2] - 2026-10-18

### Fixed

- Help and About phrases that name a PHP class were never translated: their translation keys held doubled backslashes, the text shown in the admin has single ones.

## [2.6.1] - 2026-10-18

### Added

- An error in `var/log/smcstylus_tabmanager.log` when the attachments section cannot be rendered, or when the tab check fails and Porto's own custom tabs are shown instead; both used to happen without a trace.

## [2.6.0] - 2026-10-18

First public release, under the MIT licence. The version continues the module's private
numbering, so an installation already running it upgrades with `setup:upgrade` as usual.
