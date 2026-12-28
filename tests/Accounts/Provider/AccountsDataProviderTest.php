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

use PHPUnit\Framework\TestCase;
use PrestaShop\Module\Mbo\Accounts\Provider\AccountsDataProvider;

class AccountsDataProviderTest extends TestCase
{
    private const MINIMUM_VERSION = '7.1.2';

    public static function setUpBeforeClass(): void
    {
        if (!class_exists(\Module::class, false)) {
            class_alias(LegacyModuleStub::class, \Module::class);
        }
    }

    protected function tearDown(): void
    {
        LegacyModuleStub::$instance = false;
    }

    public function testAccountsAreUnavailableWhenTheModuleFilesAreMissing(): void
    {
        // The module is still registered in the database, but its main file cannot be loaded
        LegacyModuleStub::$instance = false;

        $provider = new AccountsDataProvider(self::MINIMUM_VERSION);

        $this->assertNull($provider->getAccountsShopId());
        $this->assertNull($provider->getAccountsUserId());
        $this->assertNull($provider->getAccountsUserEmail());
        $this->assertSame('', $provider->getAccountsToken());
        $this->assertSame('', $provider->getAccountsShopToken());
    }

    /**
     * @dataProvider versionProvider
     */
    public function testAccountsServiceIsUsedFromTheMinimumVersion(string $version, ?string $expectedShopId): void
    {
        LegacyModuleStub::$instance = new class($version) {
            /** @var string */
            public $version;

            public function __construct(string $version)
            {
                $this->version = $version;
            }

            public function getService(string $serviceName): object
            {
                return new class {
                    public function getShopUuid(): string
                    {
                        return 'shop-uuid';
                    }
                };
            }
        };

        $provider = new AccountsDataProvider(self::MINIMUM_VERSION);

        $this->assertSame($expectedShopId, $provider->getAccountsShopId());
    }

    public function versionProvider(): iterable
    {
        yield 'older version' => ['7.1.1', null];
        yield 'minimum version' => ['7.1.2', 'shop-uuid'];
        yield 'newer version' => ['8.0.20', 'shop-uuid'];
    }
}
