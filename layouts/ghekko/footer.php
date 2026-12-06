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
 *   'media'   media folder holding css/ghekko-footer.css and images/, relative
 *             to media/ (a path such as templates/administrator/<name> works too)
 *
 * Optional: 'version' to show a fixed version instead of the installed one.
 *
 * When Joomla's update check found a newer version of 'element' (table
 * #__updates), the footer shows it with a link to System → Update, for users
 * who may use the installer; when the update needs a Download Key that is
 * missing, the link goes to the update site to enter it instead.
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

// Newer version found by Joomla's update check (System → Update). When the
// extension asks for a Download Key that is not filled in, Joomla refuses the
// update: the footer then links to the place to enter it.
$update = '';
$keySiteId = 0;

if ($element !== '' && $version !== '' && empty($displayData['version'])) {
    try {
        $db ??= Factory::getContainer()->get('DatabaseDriver');
        $query = $db->getQuery(true)
            ->select($db->quoteName(['u.version', 'u.update_site_id', 'e.element', 'e.type', 'e.client_id', 'e.folder', 'us.extra_query']))
            ->from($db->quoteName('#__updates', 'u'))
            ->join('INNER', $db->quoteName('#__extensions', 'e'), $db->quoteName('e.extension_id') . ' = ' . $db->quoteName('u.extension_id'))
            ->join('LEFT', $db->quoteName('#__update_sites', 'us'), $db->quoteName('us.update_site_id') . ' = ' . $db->quoteName('u.update_site_id'))
            ->where($db->quoteName('e.element') . ' = :updateElement')
            ->bind(':updateElement', $element, ParameterType::STRING);
        $found = null;

        foreach ($db->setQuery($query)->loadObjectList() ?: [] as $row) {
            if (version_compare((string) $row->version, $version, '>') && ($found === null || version_compare((string) $row->version, (string) $found->version, '>'))) {
                $found = $row;
            }
        }

        if ($found !== null && Factory::getApplication()->getIdentity()->authorise('core.manage', 'com_installer')) {
            $update = (string) $found->version;
            $helper = \Joomla\Component\Installer\Administrator\Helper\InstallerHelper::class;

            if (class_exists($helper)) {
                $key = $helper::getDownloadKey((object) [
                    'element' => (string) $found->element, 'type' => (string) $found->type, 'client_id' => (int) $found->client_id,
                    'folder' => (string) $found->folder, 'extra_query' => (string) $found->extra_query,
                ]);
                $keySiteId = !empty($key['supported']) && empty($key['valid']) ? (int) $found->update_site_id : 0;
            }
        }
    } catch (\Throwable $e) {
        $update = '';
        $keySiteId = 0;
    }
}

$images = Uri::root(true) . '/media/' . implode('/', array_map('rawurlencode', explode('/', $media))) . '/images/';

if ($media !== '') {
    // A media path (template) is given as a full path; a plain folder uses Joomla's media lookup.
    Factory::getApplication()->getDocument()->getWebAssetManager()
        ->registerAndUseStyle('ghekko.footer.' . $media, str_contains($media, '/')
            ? 'media/' . $media . '/css/ghekko-footer.css'
            : $media . '/ghekko-footer.css');
}

// Fixed brand texts, not language constants: identical in every extension.
$tag = Factory::getApplication()->getLanguage()->getTag();
$allLabel = str_starts_with($tag, 'nl')
    ? 'Alle Ghekko Extensions'
    : 'All Ghekko Extensions';
$updateLabel = match (true) {
    str_starts_with($tag, 'nl') => 'Versie %s is beschikbaar',
    str_starts_with($tag, 'es') => 'La versión %s está disponible',
    default => 'Version %s is available',
};
$updateButton = match (true) {
    str_starts_with($tag, 'nl') => 'Nu bijwerken',
    str_starts_with($tag, 'es') => 'Actualizar ahora',
    default => 'Update now',
};

$keyLabel = match (true) {
    str_starts_with($tag, 'nl') => 'Vul eerst je licentiesleutel in',
    str_starts_with($tag, 'es') => 'Introduce primero tu clave de licencia',
    default => 'Enter your licence key first',
};

$esc = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<footer class="ghekko-footer">
  <div class="ghekko-footer__extension">
    <span class="ghekko-footer__name"><?= $esc($name); ?></span>
    <?php if ($version !== '') : ?>
      <span class="ghekko-footer__version"><?= $esc($version); ?></span>
    <?php endif; ?>
  </div>
  <?php if ($update !== '') : ?>
    <div class="ghekko-footer__update" role="status">
      <span class="icon-refresh" aria-hidden="true"></span>
      <span><?= $esc(sprintf($updateLabel, $update)); ?></span>
      <?php if ($keySiteId > 0) : ?>
        <a class="btn btn-sm btn-primary" href="<?= $esc(Uri::base() . 'index.php?option=com_installer&task=updatesite.edit&update_site_id=' . $keySiteId); ?>"><?= $esc($keyLabel); ?></a>
      <?php else : ?>
        <a class="btn btn-sm btn-primary" href="<?= $esc(Uri::base() . 'index.php?option=com_installer&view=update'); ?>"><?= $esc($updateButton); ?></a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <a class="ghekko-footer__brand" href="https://ghekko.dev" target="_blank" rel="noopener" title="ghekko.dev">
    <img class="ghekko-footer__logo ghekko-footer__logo--light" src="<?= $esc($images . 'ghekko-logo.svg'); ?>" width="165" height="24" alt="Ghekko">
    <img class="ghekko-footer__logo ghekko-footer__logo--dark" src="<?= $esc($images . 'ghekko-logo-invert.svg'); ?>" width="165" height="24" alt="Ghekko">
  </a>
  <div class="ghekko-footer__tagline">Ghekko Development Joomla Extension</div>
  <a class="ghekko-footer__all" href="https://ghekko.dev/products/extensions" target="_blank" rel="noopener"><?= $esc($allLabel); ?></a>
  <div class="ghekko-footer__copyright">Copyright &copy; <?= date('Y'); ?> Ghekko Development - All Rights Reserved</div>
</footer>
