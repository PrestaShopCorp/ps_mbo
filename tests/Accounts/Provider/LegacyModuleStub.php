<?php
/**
 * Copyright since 2007 PrestaShop SA and Contributors
 * PrestaShop is an International Registered Trademark & Property of PrestaShop SA
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License version 3.0
 * that is bundled with this package in the file LICENSE.md.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * @author    PrestaShop SA and Contributors <contact@prestashop.com>
 * @copyright Since 2007 PrestaShop SA and Contributors
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */
declare(strict_types=1);

namespace PrestaShop\Module\Mbo\Tests\Accounts\Provider;

/**
 * Minimal stand-in for the legacy \Module class, which the unit tests do not load
 */
class LegacyModuleStub
{
    /** @var object|false */
    public static $instance = false;

    public static function isInstalled(string $moduleName): bool
    {
        return true;
    }

    /**
     * @return object|false
     */
    public static function getInstanceByName(string $moduleName)
    {
        return self::$instance;
    }
}
