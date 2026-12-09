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

namespace PrestaShop\Module\Mbo\Tests\Module\SourceHandler;

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use PrestaShop\Module\Mbo\Module\ModuleIdentityChecker;
use PrestaShop\Module\Mbo\Module\SourceHandler\AddonsUrlSourceHandler;
use PrestaShop\Module\Mbo\Module\SourceRetriever\AddonsUrlSourceRetriever;
use PrestaShop\PrestaShop\Core\Module\Exception\ModuleErrorException;
use PrestaShop\PrestaShop\Core\Module\SourceHandler\ZipSourceHandler;

class AddonsUrlSourceHandlerTest extends TestCase
{
    private const SOURCE = 'https://api-addons.prestashop.com?method=module&format=json&id_module=1752';

    /** @var AddonsUrlSourceRetriever&MockObject */
    private $retriever;

    /** @var ZipSourceHandler&MockObject */
    private $zipSourceHandler;

    /** @var ModuleIdentityChecker&MockObject */
    private $checker;

    private AddonsUrlSourceHandler $handler;

    protected function setUp(): void
    {
        $this->retriever = $this->createMock(AddonsUrlSourceRetriever::class);
        $this->retriever->method('getModuleName')->willReturn('mondialrelay');
        $this->zipSourceHandler = $this->createMock(ZipSourceHandler::class);
        $this->checker = $this->createMock(ModuleIdentityChecker::class);

        $this->handler = new AddonsUrlSourceHandler($this->retriever, $this->zipSourceHandler, $this->checker);
    }

    public function testDownloadsWhenSameProduct(): void
    {
        $this->checker->expects($this->once())->method('assertSameProduct')->with('mondialrelay', 1752);
        $this->retriever->expects($this->once())->method('get')->with(self::SOURCE)->willReturn('/tmp/mondialrelay.zip');
        $this->zipSourceHandler->expects($this->once())->method('handle')->with('/tmp/mondialrelay.zip');

        $this->handler->handle(self::SOURCE);
    }

    public function testDoesNotDownloadAnotherProduct(): void
    {
        $this->checker->method('assertSameProduct')->willThrowException(new ModuleErrorException('mismatch'));
        $this->retriever->expects($this->never())->method('get');
        $this->zipSourceHandler->expects($this->never())->method('handle');

        $this->expectException(ModuleErrorException::class);

        $this->handler->handle(self::SOURCE);
    }

    public function testSkipsCheckWithoutModuleIdInSource(): void
    {
        $source = 'https://api-addons.prestashop.com?method=module&format=json';
        $this->checker->expects($this->never())->method('assertSameProduct');
        $this->retriever->expects($this->once())->method('get')->with($source)->willReturn('/tmp/mondialrelay.zip');

        $this->handler->handle($source);
    }
}
