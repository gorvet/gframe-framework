<?php

namespace GFrame\Tests;

use PaginationHelper;
use PHPUnit\Framework\TestCase;

final class PaginationHelperTest extends TestCase
{
    public function testIndependentInstancesUseScopedLinksAndKeepLegacySelectors(): void
    {
        ob_start();
        PaginationHelper::render(3, 2, [
            'id' => 'active-pagination',
            'label' => 'Páginas de clientes activos',
            'align' => 'center',
            'url' => static fn(int $page): string => '?filter=active&page=' . $page,
            'data' => ['active-page' => null],
        ]);
        PaginationHelper::render(2, 1, ['id' => 'archived-pagination', 'label' => 'Páginas del archivo']);
        PaginationHelper::render(3, 2);
        $html = (string)ob_get_clean();

        self::assertSame(1, substr_count($html, 'id="all_items_pagination"'));
        self::assertStringContainsString('id="active-pagination-pages" class="pagination justify-content-center', $html);
        self::assertStringContainsString('aria-label="Páginas de clientes activos"', $html);
        self::assertStringContainsString('class="page-link prev" href="?filter=active&amp;page=1" data-page="1" data-active-page="1"', $html);
        self::assertStringContainsString('class="page-link next" href="?filter=active&amp;page=3" data-page="3" data-active-page="3"', $html);
        self::assertStringContainsString('id="archived-pagination-pages"', $html);
        self::assertStringContainsString('class="page-link next" href="#" data-page="2"', $html);
        self::assertStringContainsString('class="page-link next" href="#">', $html);
        self::assertSame(3, substr_count($html, 'aria-current="page"'));
    }
}
