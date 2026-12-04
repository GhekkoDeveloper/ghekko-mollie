<?php
/**
 * Ghekko footer as a form field, for modules and plugins (their settings form
 * is their only administrator screen).
 *
 * Shared file, maintained in tools-for-agents/shared/footer/ of the
 * ghekko-joomla-extensions project and copied into each extension by
 * tools-for-agents/footer.py, which fills in the namespace. Do not edit the
 * copy inside an extension.
 *
 * <field name="ghekko_footer" type="GhekkoFooter" label="<NAME CONSTANT>"
 *        extension="<element>" media="<media folder>" layouts="<path from site root>"
 *        addfieldprefix="<namespace>"/>
 *
 * @copyright  Copyright (C) 2026 Ghekko Dev
 * @license    GNU General Public License version 2 or later
 */

namespace Ghekko\Plugin\System\GhekkoMollie\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;

class GhekkoFooterField extends FormField
{
    protected $type = 'GhekkoFooter';

    /** The footer replaces the whole control group: no label, no input. */
    public function renderField($options = [])
    {
        return $this->getInput();
    }

    protected function getLabel()
    {
        return '';
    }

    protected function getInput()
    {
        return LayoutHelper::render('ghekko.footer', [
            'name' => Text::_((string) $this->element['label']),
            'element' => (string) $this->element['extension'],
            'media' => (string) $this->element['media'],
        ], JPATH_ROOT . '/' . trim((string) $this->element['layouts'], '/'));
    }
}
