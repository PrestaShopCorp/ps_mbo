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

namespace PrestaShop\Module\Mbo\Tests\Traits\Hooks;

use PHPUnit\Framework\TestCase;
use PrestaShop\Module\Mbo\Traits\Hooks\UseDisplayDashboardTop;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class UseDisplayDashboardTopTest extends TestCase
{
    /**
     * @dataProvider getRouteContexts
     */
    public function testRecommendedButtonPreservesThemeSelection(array $params, bool $legacyContext, bool $expectedLegacyTheme): void
    {
        $module = $this->createModule($legacyContext, 'AdminOrders');

        $this->assertSame('module:ps_mbo/views/templates/hook/recommended-modules.tpl', $module->hookDisplayDashboardTop($params));
        $this->assertSame($expectedLegacyTheme, $module->smarty->getTemplateVars('shouldUseLegacyTheme'));
        $this->assertTrue($module->smarty->getTemplateVars('shouldAttachRecommendedModulesButton'));
        $this->assertFalse($module->smarty->getTemplateVars('shouldAttachRecommendedModulesAfterContent'));
        $this->assertSame('/recommended-modules', $module->smarty->getTemplateVars('recommendedModulesUrl'));
    }

    public function getRouteContexts(): array
    {
        return [
            'missing route, modern context' => [[], false, false],
            'null route, modern context' => [['route' => null], false, false],
            'empty route, modern context' => [['route' => ''], false, false],
            'modern route, modern context' => [['route' => 'admin_orders_index'], false, false],
            'legacy route, modern context' => [['route' => 'admin_legacy_controller_route'], false, true],
            'missing route, legacy context' => [[], true, true],
            'null route, legacy context' => [['route' => null], true, true],
            'modern route, legacy context' => [['route' => 'admin_orders_index'], true, true],
            'legacy route, legacy context' => [['route' => 'admin_legacy_controller_route'], true, true],
        ];
    }

    public function testMissingRouteDoesNotAddAfterContentRecommendations(): void
    {
        $module = $this->createModule(false, 'AdminCarriers');

        $this->assertSame('', $module->hookDisplayDashboardTop([]));
        $this->assertNull($module->smarty->getTemplateVars('shouldUseLegacyTheme'));
    }

    public function testModernAfterContentRouteKeepsModernTheme(): void
    {
        $module = $this->createModule(false, 'AdminCarriers');

        $this->assertSame('module:ps_mbo/views/templates/hook/recommended-modules.tpl', $module->hookDisplayDashboardTop(['route' => 'admin_carriers_index']));
        $this->assertFalse($module->smarty->getTemplateVars('shouldUseLegacyTheme'));
        $this->assertTrue($module->smarty->getTemplateVars('shouldAttachRecommendedModulesAfterContent'));
        $this->assertFalse($module->smarty->getTemplateVars('shouldAttachRecommendedModulesButton'));
    }

    public function testRepeatedHookCallDoesNotRenderTwice(): void
    {
        $module = $this->createModule(false, 'AdminOrders');

        $this->assertSame('module:ps_mbo/views/templates/hook/recommended-modules.tpl', $module->hookDisplayDashboardTop([]));
        $this->assertSame('', $module->hookDisplayDashboardTop([]));
    }

    private function createModule(bool $legacyContext, string $controllerName): object
    {
        $router = $this->createMock(UrlGeneratorInterface::class);
        $router->method('generate')->willReturn('/recommended-modules');

        return new class($legacyContext, $controllerName, $router) {
            use UseDisplayDashboardTop;

            public const VERSION = '5.3.4';

            public string $version = self::VERSION;

            public object $context;

            public \Smarty $smarty;

            private bool $legacyContext;

            private UrlGeneratorInterface $router;

            public function __construct(bool $legacyContext, string $controllerName, UrlGeneratorInterface $router)
            {
                $this->legacyContext = $legacyContext;
                $this->router = $router;
                $this->smarty = new \Smarty();
                $controller = new class {
                    public string $controller_name;

                    public function addJs(string $path): void
                    {
                    }

                    public function addCSS(string $path): void
                    {
                    }
                };
                $controller->controller_name = $controllerName;
                $this->context = (object) ['controller' => $controller];
            }

            public function isAdminLegacyContext(): bool
            {
                return $this->legacyContext;
            }

            public function getRequiredService(string $service): UrlGeneratorInterface
            {
                return $this->router;
            }

            public static function getCdcMediaUrl(): array
            {
                return [];
            }

            public function getPathUri(): string
            {
                return '/modules/ps_mbo/';
            }

            public function trans(string $message, array $parameters, string $domain): string
            {
                return $message;
            }

            public function fetch(string $template): string
            {
                return $template;
            }
        };
    }
}
