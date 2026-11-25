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

namespace PrestaShop\Module\Mbo\Module\SourceHandler;

use PrestaShop\Module\Mbo\Module\ModuleIdentityChecker;
use PrestaShop\Module\Mbo\Module\SourceRetriever\AddonsUrlSourceRetriever;
use PrestaShop\PrestaShop\Core\Module\SourceHandler\SourceHandlerInterface;
use PrestaShop\PrestaShop\Core\Module\SourceHandler\ZipSourceHandler;

if (!defined('_PS_VERSION_')) {
    exit;
}

class AddonsUrlSourceHandler implements SourceHandlerInterface
{
    /**
     * @var ZipSourceHandler
     */
    private $zipSourceHandler;

    /**
     * @var AddonsUrlSourceRetriever
     */
    private $addonsUrlSourceRetriever;

    /**
     * @var ModuleIdentityChecker
     */
    private $moduleIdentityChecker;

    public function __construct(
        AddonsUrlSourceRetriever $addonsUrlSourceRetriever,
        ZipSourceHandler $zipSourceHandler,
        ModuleIdentityChecker $moduleIdentityChecker,
    ) {
        $this->zipSourceHandler = $zipSourceHandler;
        $this->addonsUrlSourceRetriever = $addonsUrlSourceRetriever;
        $this->moduleIdentityChecker = $moduleIdentityChecker;
    }

    public function canHandle($source): bool
    {
        return $this->addonsUrlSourceRetriever->assertCanBeDownloaded($source);
    }

    public function getModuleName($source): ?string
    {
        return $this->addonsUrlSourceRetriever->getModuleName($source);
    }

    public function handle(string $source): void
    {
        // Do not overwrite a module on disk with another vendor's product sharing its name
        $moduleName = $this->addonsUrlSourceRetriever->getModuleName($source);
        parse_str((string) parse_url($source, PHP_URL_QUERY), $query);
        if (null !== $moduleName && !empty($query['id_module'])) {
            $this->moduleIdentityChecker->assertSameProduct($moduleName, (int) $query['id_module']);
        }

        $path = $this->addonsUrlSourceRetriever->get($source);
        $this->zipSourceHandler->handle($path);
        @unlink($path);
    }
}
