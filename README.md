# Ghekko Mollie

Shared Mollie connection for Ghekko extensions, such as Ghekko Package
Manager. You enter the Mollie API key once in this plugin; every Ghekko
extension creates and verifies its payments through it and never sees the key.

Plugin element: `plg_system_ghekko_mollie` (System plugin).

Author: Danny van Dijk, Ghekko Dev — <https://ghekko.dev> — hello@ghekko.dev

## Requirements

- Joomla 5 or 6
- PHP 8.1 or newer
- A public HTTPS site for live payments (Mollie webhooks)

## Installation

1. Install `plg_system_ghekko_mollie-<version>.zip` through
   **System → Install → Extensions**.
2. Open **System → Plugins**, search for "Ghekko Mollie" and open it.
3. Keep **Test mode** on and enter a `test_...` API key from your Mollie
   dashboard. Switch to a `live_...` key when everything works.
4. Enable the plugin.

No Mollie API key is included in this package. Do not add keys to source files.

## Developer API

All Mollie traffic goes through `Ghekko\Plugin\System\GhekkoMollie\Api\MollieClient`.
Other extensions use it through events, so they never see the API key:

```php
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Event\Event;

PluginHelper::importPlugin('system', 'ghekko_mollie');
$event = new Event('onGhekkoMollieCreatePayment', [
    'amount' => 24.20, 'currency' => 'EUR', 'description' => 'Order GPM-1001',
    'redirectUrl' => $returnUrl, 'webhookUrl' => $webhookUrl,
    'metadata' => ['source' => 'com_example', 'orderId' => 1001],
]);
$app->getDispatcher()->dispatch($event->getName(), $event);
$payment = $event->getArgument('result');   // id, status, checkoutUrl, mode, amount, currency
$error   = $event->getArgument('error');    // set on failure
```

| Event | Arguments | Result |
|---|---|---|
| `onGhekkoMollieStatus` | none | `available`, `configured`, `mode`, `version` |
| `onGhekkoMollieCreatePayment` | `amount`, `currency`, `description`, `redirectUrl`, `webhookUrl`, `metadata`, optional `locale`, `method` | `id`, `status`, `checkoutUrl`, `mode`, `amount`, `currency` |
| `onGhekkoMollieGetPayment` | `id` | `id`, `status`, `amount`, `currency`, `amountRefunded`, `amountChargedBack`, `method`, `paidAt`, `metadata`, `mode` |
| `onGhekkoMollieRefund` | `id`, `amount`, `currency`, optional `description` | `id`, `status`, `amount`, `currency` |

The calling extension handles its own webhook URL and must verify the payment
(fetch it with `onGhekkoMollieGetPayment`, then check amount, currency and
metadata) before acting on it. If the plugin is disabled the events have no
listener and `result` stays empty.

## Building

From the project root:

```bash
python3 tools-for-agents/build.py joomla-plugins/ghekko-mollie
```

The zip is written to `dist/plg_system_ghekko_mollie-<version>.zip` and copied
to the project's `_plg_builds/` folder. The build refuses to run when a file
(other than this README) looks like a real Mollie API key.

## Upgrading from the previous Mollie plugin

The previous version was a webshop payment-method plugin with the element
`payment_mollie`. Joomla treats `plg_system_ghekko_mollie` as a new extension,
so settings are not carried over: install this plugin, enter the API key
again, then uninstall the old "Mollie" plugin. The webshop checkout
integration is no longer part of this plugin.

<!-- legacy-names -->
## Upgraden van Joverla

Deze plugin had geen Joverla-namen; alleen de auteursgegevens zijn bij de
overstap naar Ghekko Dev gewijzigd. Zie hierboven voor de overstap van de
vorige Mollie-plugin.
<!-- /legacy-names -->
