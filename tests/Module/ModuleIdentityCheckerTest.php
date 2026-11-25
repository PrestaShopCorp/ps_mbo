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

namespace PrestaShop\Module\Mbo\Tests\Module;

use Doctrine\Common\Cache\CacheProvider;
use Doctrine\Common\Cache\Psr6\DoctrineProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use PrestaShop\Module\Mbo\Addons\ApiClient;
use PrestaShop\Module\Mbo\Addons\Exception\ClientRequestException;
use PrestaShop\Module\Mbo\Module\ModuleIdentityChecker;
use PrestaShop\PrestaShop\Core\Module\Exception\ModuleErrorException;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

class ModuleIdentityCheckerTest extends TestCase
{
    private string $moduleDirectory;

    /** @var ApiClient&MockObject */
    private $apiClient;

    private ModuleIdentityChecker $checker;

    protected function setUp(): void
    {
        $this->moduleDirectory = sys_get_temp_dir() . '/mbo_identity_' . uniqid() . '/';
        $this->writeModule('giftcard', "\$this->module_key = 'timactive_key';");
        $this->writeModule('nokey', "\$this->author = 'PrestaShop';");

        /** @var CacheProvider $cacheProvider DoctrineProvider extends CacheProvider */
        $cacheProvider = DoctrineProvider::wrap(new ArrayAdapter());

        $this->apiClient = $this->createMock(ApiClient::class);
        $this->checker = new ModuleIdentityChecker(
            $this->apiClient,
            $cacheProvider,
            new NullLogger(),
            $this->moduleDirectory
        );
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->moduleDirectory . '*/*.php'));
        array_map('rmdir', glob($this->moduleDirectory . '*'));
        rmdir($this->moduleDirectory);
    }

    public function testMatchIsCached(): void
    {
        $this->apiClient->expects($this->once())
            ->method('getCheckModule')
            ->with(['module_name' => 'giftcard', 'module_key' => 'timactive_key'])
            ->willReturn((object) ['success' => 'ok', 'id' => 1001]);

        $this->assertTrue($this->checker->isSameProduct('giftcard', 1001));
        $this->assertTrue($this->checker->isSameProduct('giftcard', 1001));
        $this->checker->assertSameProduct('giftcard', 1001);
    }

    public function testMismatch(): void
    {
        $this->apiClient->method('getCheckModule')->willReturn((object) ['success' => 'ok', 'id' => 1001]);

        $this->assertFalse($this->checker->isSameProduct('giftcard', 2002));

        $this->expectException(ModuleErrorException::class);
        $this->checker->assertSameProduct('giftcard', 2002);
    }

    public function testKeyUnknownToAddonsIsAMismatch(): void
    {
        $this->apiClient->method('getCheckModule')->willReturn((object) ['errors' => (object) ['code' => '0016', 'label' => 'ko']]);

        $this->assertFalse($this->checker->isSameProduct('giftcard', 2002));
    }

    public function testNoKeyIsUnknownAndNotChecked(): void
    {
        $this->apiClient->expects($this->never())->method('getCheckModule');

        $this->assertNull($this->checker->isSameProduct('nokey', 2002));
        $this->assertNull($this->checker->isSameProduct('not_on_disk', 2002));
        $this->checker->assertSameProduct('nokey', 2002);
        $this->checker->assertSameProduct('not_on_disk', 2002);
    }

    /**
     * @dataProvider apiErrorProvider
     */
    public function testApiErrorFailsOpenOnReadAndClosedOnWrite(callable $configureApi): void
    {
        $configureApi($this->apiClient);

        $this->assertNull($this->checker->isSameProduct('giftcard', 1001));

        $this->expectException(ModuleErrorException::class);
        $this->checker->assertSameProduct('giftcard', 1001);
    }

    public function apiErrorProvider(): iterable
    {
        yield 'http error' => [static function (MockObject $api): void {
            $api->method('getCheckModule')->willThrowException(new ClientRequestException('Service Unavailable', 503));
        }];
        yield 'unexpected payload' => [static function (MockObject $api): void {
            $api->method('getCheckModule')->willReturn((object) ['errors' => (object) ['code' => '0001']]);
        }];
    }

    private function writeModule(string $name, string $constructorBody): void
    {
        mkdir($this->moduleDirectory . $name, 0777, true);
        file_put_contents(
            $this->moduleDirectory . $name . '/' . $name . '.php',
            "<?php\nclass {$name} extends Module\n{\n    public function __construct()\n    {\n        {$constructorBody}\n    }\n}\n"
        );
    }
}
