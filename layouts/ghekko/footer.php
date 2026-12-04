<?php
/**
 * Ghekko footer: the standard footer of every Ghekko Joomla extension.
 *
 * Shared file, maintained in tools-for-agents/shared/footer/ of the
 * ghekko-joomla-extensions project and copied into each extension by
 * tools-for-agents/footer.py. Do not edit the copy inside an extension.
 *
 * Usage, from a template of the extension (see tools-for-agents/footer.py):
 *   echo LayoutHelper::render('ghekko.footer', $data, <component>/layouts);
 * with $data:
 *   'name'    shown extension name (translated)
 *   'element' extension whose installed version is shown, e.g. the package
 *   'media'   media folder holding css/ghekko-footer.css and images/
 *
 * Optional: 'version' to show a fixed version instead of the installed one.
 *
 * @copyright  Copyright (C) 2026 Ghekko Dev
 * @license    GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\ParameterType;

// Not in popups (modal views opened with tmpl=component).
if (Factory::getApplication()->getInput()->getCmd('tmpl') === 'component') {
    return;
}

$name = (string) ($displayData['name'] ?? '');
$element = (string) ($displayData['element'] ?? '');
$media = (string) ($displayData['media'] ?? '');
$version = (string) ($displayData['version'] ?? '');

if ($version === '' && $element !== '') {
    try {
        $db = Factory::getContainer()->get('DatabaseDriver');
        $query = $db->getQuery(true)
            ->select($db->quoteName('manifest_cache'))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('element') . ' = :element')
            ->bind(':element', $element, ParameterType::STRING);
        $cache = json_decode((string) $db->setQuery($query, 0, 1)->loadResult(), true);
        $version = is_array($cache) ? (string) ($cache['version'] ?? '') : '';
    } catch (\Throwable $e) {
        $version = '';
    }
}

$images = Uri::root(true) . '/media/' . rawurlencode($media) . '/images/';

if ($media !== '') {
    Factory::getApplication()->getDocument()->getWebAssetManager()
        ->registerAndUseStyle('ghekko.footer.' . $media, $media . '/ghekko-footer.css');
}

// Fixed brand texts, not language constants: identical in every extension.
$allLabel = str_starts_with(Factory::getApplication()->getLanguage()->getTag(), 'nl')
    ? 'Alle Ghekko Extensions'
    : 'All Ghekko Extensions';

$esc = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<footer class="ghekko-footer">
  <div class="ghekko-footer__extension">
    <span class="ghekko-footer__name"><?= $esc($name); ?></span>
    <?php if ($version !== '') : ?>
      <span class="ghekko-footer__version"><?= $esc($version); ?></span>
    <?php endif; ?>
  </div>
  <a class="ghekko-footer__brand" href="https://ghekko.dev" target="_blank" rel="noopener" title="ghekko.dev">
    <img class="ghekko-footer__logo ghekko-footer__logo--light" src="<?= $esc($images . 'ghekko-logo.svg'); ?>" width="165" height="24" alt="Ghekko">
    <img class="ghekko-footer__logo ghekko-footer__logo--dark" src="<?= $esc($images . 'ghekko-logo-invert.svg'); ?>" width="165" height="24" alt="Ghekko">
  </a>
  <div class="ghekko-footer__tagline">Ghekko Development Joomla Extension</div>
  <a class="ghekko-footer__all" href="https://ghekko.dev/products/extensions" target="_blank" rel="noopener"><?= $esc($allLabel); ?></a>
  <div class="ghekko-footer__copyright">Copyright &copy; <?= date('Y'); ?> Ghekko Development - All Rights Reserved</div>
</footer>
