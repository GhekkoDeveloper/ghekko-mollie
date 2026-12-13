# Ghekko Mollie changelog

## Unreleased

- De bouwinstructies verwijzen naar de nieuwe buildmap.

### Changed

- Rewritten as a pure Ghekko plugin: `plg_system_ghekko_mollie` (System
  group, namespace `Ghekko\Plugin\System\GhekkoMollie`, name "Ghekko Mollie").
  It only provides the shared Mollie connection for Ghekko extensions through
  the events `onGhekkoMollieStatus`, `onGhekkoMollieCreatePayment` and
  `onGhekkoMollieGetPayment`. The webshop checkout, its order handling,
  templates, images and settings were removed. Joomla sees this as a new
  extension; enter the API key again after installing.
- The installation file is now `plg_system_ghekko_mollie-<version>.zip`.
- New event `onGhekkoMollieRefund`: refunds (part of) a paid payment, so
  Ghekko extensions can refund from their own admin screens.

<!-- legacy-names -->

### Added

- Standard Ghekko footer at the bottom of the settings: extension name and
  installed version, the Ghekko logo (light and dark mode) linking to
  ghekko.dev, "Ghekko Development Joomla Extension", a link to all Ghekko
  extensions and a copyright line that always shows the current year.
  Its colours follow the Joomla 6 administrator theme, in light and dark mode.
- Spanish (es-ES) translation of all texts, next to English and Dutch.

## 1.0.2 - 2026-11-23

### Changed

- Rebrand van Joverla naar Ghekko: de auteursgegevens in het manifest zijn
  nu Danny van Dijk, Ghekko Dev (hello@ghekko.dev, https://ghekko.dev).
<!-- /legacy-names -->
