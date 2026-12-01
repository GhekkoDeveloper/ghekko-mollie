<?php

/**
 * @package     Ghekko Mollie
 * @copyright   Copyright (C) 2026 Ghekko Dev
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

defined('_JEXEC') or die;

use Ghekko\Plugin\System\GhekkoMollie\Extension\GhekkoMollie;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;

return new class implements ServiceProviderInterface
{
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            static function (Container $container): PluginInterface {
                $plugin = new GhekkoMollie(
                    $container->get(DispatcherInterface::class),
                    (array) PluginHelper::getPlugin('system', 'ghekko_mollie')
                );
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            }
        );
    }
};
