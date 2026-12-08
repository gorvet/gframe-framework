<?php

namespace GFrame\Tests;

use PHPUnit\Framework\TestCase;

final class AdminBreadcrumbsTest extends TestCase
{
    private function render(array $breadcrumbs): string
    {
        ob_start();
        include dirname(__DIR__) . '/resources/modules/admin-panel/application/app/views/admin-panel/parts/breadcrumbs.php';
        return (string)ob_get_clean();
    }

    public function testEmptyHierarchyDoesNotRenderNavigation(): void
    {
        self::assertSame('', trim($this->render([])));
        self::assertSame('', trim($this->render([['label' => ''], null])));
    }

    public function testAncestorsAreLinkedAndCurrentPageIsEscapedWithoutLink(): void
    {
        $html = $this->render([
            ['label' => 'Escritorio', 'url' => 'https://example.test/sub/admin'],
            ['label' => 'Reservas & pagos', 'url' => '/sub/admin/reservas?q=1&estado=2'],
            ['label' => '<script>Detalle</script>', 'url' => '/must-not-be-linked'],
        ]);
        self::assertStringContainsString('aria-label="Migas de pan"', $html);
        self::assertStringContainsString('href="https://example.test/sub/admin"', $html);
        self::assertStringContainsString('href="/sub/admin/reservas?q=1&amp;estado=2"', $html);
        self::assertStringContainsString('Reservas &amp; pagos', $html);
        self::assertStringContainsString('aria-current="page"', $html);
        self::assertStringContainsString('&lt;script&gt;Detalle&lt;/script&gt;', $html);
        self::assertStringNotContainsString('/must-not-be-linked', $html);
    }

    public function testUnsafeSchemesCannotBecomeLinks(): void
    {
        foreach (['javascript:alert(1)', 'data:text/html,test', "java\nscript:alert(1)", '\\evil.test'] as $url) {
            $html = $this->render([['label' => 'Ancestor', 'url' => $url], ['label' => 'Actual']]);
            self::assertStringNotContainsString('href=', $html);
        }
    }

    public function testIconKeepsTheAccessibleLabel(): void
    {
        $html = $this->render([
            ['label' => 'Inicio & panel', 'url' => '/admin', 'icon' => 'gicon-house'],
            ['label' => 'Actual'],
        ]);
        self::assertStringContainsString('<a href="/admin"><i class="gicon-house" aria-hidden="true"></i><span class="visually-hidden">Inicio &amp; panel</span></a>', $html);
    }
}
