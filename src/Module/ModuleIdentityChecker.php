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

namespace PrestaShop\Module\Mbo\Module;

use Doctrine\Common\Cache\CacheProvider;
use PrestaShop\Module\Mbo\Addons\ApiClient;
use PrestaShop\PrestaShop\Core\Module\Exception\ModuleErrorException;
use Psr\Log\LoggerInterface;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Tells whether a module on disk is a given Addons product, using its module_key.
 * The technical name is not unique across vendors, the module_key is.
 */
class ModuleIdentityChecker
{
    // A module_key never moves to another product
    private const CACHE_TTL = 60 * 60 * 24 * 7;

    // Addons "check" answers HTTP 200 with this error code when the key is unknown
    private const UNKNOWN_KEY_ERROR_CODE = '0016';

    public function __construct(
        private readonly ApiClient $apiClient,
        private readonly CacheProvider $cacheProvider,
        private readonly LoggerInterface $logger,
        private readonly string $moduleDirectory,
    ) {
    }

    /**
     * Fail-open, for read paths: null when the module has no key or Addons cannot be checked.
     */
    public function isSameProduct(string $moduleName, int $idProduct): ?bool
    {
        try {
            return $this->compare($moduleName, $idProduct);
        } catch (\Throwable $e) {
            $this->logger->warning(sprintf('Unable to check the Addons product of module %s: %s', $moduleName, $e->getMessage()));

            return null;
        }
    }

    /**
     * Fail-closed, for write paths: only a module without key is let through unchecked.
     *
     * @throws ModuleErrorException
     */
    public function assertSameProduct(string $moduleName, int $idProduct): void
    {
        try {
            $isSameProduct = $this->compare($moduleName, $idProduct);
        } catch (\Throwable $e) {
            throw new ModuleErrorException(sprintf('Unable to check that module %s is the Addons product %d, operation aborted.', $moduleName, $idProduct), 0, $e);
        }

        if (false === $isSameProduct) {
            throw new ModuleErrorException(sprintf('Module %s on this shop is not the Addons product %d, operation aborted.', $moduleName, $idProduct));
        }
    }

    private function compare(string $moduleName, int $idProduct): ?bool
    {
        $moduleKey = $this->getModuleKey($moduleName);
        if (null === $moduleKey) {
            return null;
        }

        return $this->getProductId($moduleName, $moduleKey) === $idProduct;
    }

    /**
     * Reads the key from the main class source: loading the class could fatal on a broken module.
     */
    private function getModuleKey(string $moduleName): ?string
    {
        if (1 !== preg_match('/^[a-zA-Z0-9_-]+$/', $moduleName)) {
            return null;
        }

        $mainClassFile = $this->moduleDirectory . $moduleName . '/' . $moduleName . '.php';
        $source = is_file($mainClassFile) ? file_get_contents($mainClassFile) : false;

        // ponytail: matches the standard `$this->module_key = '...'`, any other form keeps the name-only behaviour
        if (false === $source || 1 !== preg_match('/\$this->module_key\s*=\s*[\'"]([^\'"]+)[\'"]/', $source, $matches)) {
            return null;
        }

        return $matches[1];
    }

    /**
     * @return int the Addons product id, 0 when Addons does not know the key
     *
     * @throws \Throwable when Addons cannot be checked
     */
    private function getProductId(string $moduleName, string $moduleKey): int
    {
        $cacheKey = 'mbo_addons_product_id_' . hash('sha256', $moduleKey);
        if ($this->cacheProvider->contains($cacheKey)) {
            return (int) $this->cacheProvider->fetch($cacheKey);
        }

        $this->apiClient->reset();
        $response = $this->apiClient->getCheckModule([
            'module_name' => $moduleName,
            'module_key' => $moduleKey,
        ]);

        if (isset($response->id)) {
            $productId = (int) $response->id;
        } elseif (self::UNKNOWN_KEY_ERROR_CODE === ($response->errors->code ?? null)) {
            $productId = 0;
        } else {
            throw new \UnexpectedValueException('Unexpected response from the Addons check API');
        }

        $this->cacheProvider->save($cacheKey, $productId, self::CACHE_TTL);

        return $productId;
    }
}
