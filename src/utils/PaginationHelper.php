<?php

/**
 * Helper estatico para render de paginacion HTML.
 */
final class PaginationHelper
{
    private function __construct()
    {
    }

    /**
     * Construye una lista compacta de paginas con separadores.
     *
     * @param int $totalPages
     * @param int $currentPage
     * @param int $visibleCount
     * @return array<int|string>
     */
    private static function buildPageItems(int $totalPages, int $currentPage, int $visibleCount = 5): array
    {
        if ($totalPages <= 0) {
            return [];
        }

        $visibleCount = max(1, $visibleCount);
        $currentPage = max(1, min($currentPage, $totalPages));

        if ($totalPages <= $visibleCount) {
            return range(1, $totalPages);
        }

        $half = (int) floor($visibleCount / 2);
        $start = $currentPage - $half;
        $end = $currentPage + $half;

        if ($start < 1) {
            $end += (1 - $start);
            $start = 1;
        }

        if ($end > $totalPages) {
            $start -= ($end - $totalPages);
            $end = $totalPages;
        }

        if ($start < 1) {
            $start = 1;
        }

        while (($end - $start + 1) < $visibleCount && $end < $totalPages) {
            $end++;
        }

        while (($end - $start + 1) < $visibleCount && $start > 1) {
            $start--;
        }

        $items = [];

        if ($start > 1) {
            $items[] = 1;
            if ($start > 2) {
                $items[] = '...';
            }
        }

        for ($i = $start; $i <= $end; $i++) {
            $items[] = $i;
        }

        if ($end < $totalPages) {
            if ($end < ($totalPages - 1)) {
                $items[] = '...';
            }
            $items[] = $totalPages;
        }

        return $items;
    }

    /**
     * Renderiza el bloque de paginacion del admin.
     *
     * @param int $totalPages Total de paginas.
     * @param int $page Pagina actual.
     * @param array{id?: string, label?: string, align?: 'start'|'center'|'end', url?: callable(int): string, data?: array<string, string|null>} $options
     * @return void
     */
    public static function render(int $totalPages, int $page, array $options = []): void
    {
        if ($totalPages < 1) {
            return;
        }

        $page = max(1, min($page, $totalPages));
        $pages = self::buildPageItems($totalPages, $page, 5);
        $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $id = trim($options['id'] ?? '');
        $alignments = ['start' => 'justify-content-start', 'center' => 'justify-content-center', 'end' => 'justify-content-end'];
        $alignment = $alignments[$options['align'] ?? 'end'] ?? $alignments['end'];
        $label = $options['label'] ?? ($id === '' ? 'all_items_pagination' : 'Paginación');
        $url = $options['url'] ?? null;
        $data = $options['data'] ?? [];
        $link = static function (int $target, string $class, string $text) use ($escape, $url, $id, $data): string {
            $href = $url === null ? '#' : $url($target);
            $scheme = parse_url($href, PHP_URL_SCHEME);
            if ($scheme === false || ($scheme !== null && !in_array(strtolower($scheme), ['http', 'https'], true)) || preg_match('/[\x00-\x20\\\\]/', $href)) {
                $href = '#';
            }
            $attributes = $id === '' ? '' : ' data-page="' . $target . '"';
            foreach ($data as $name => $value) {
                if ($name !== 'page' && preg_match('/^[a-z][a-z0-9-]*$/D', (string)$name) === 1) {
                    $attributes .= ' data-' . $name . '="' . $escape($value ?? (string)$target) . '"';
                }
            }
            return '<a class="page-link ' . $class . '" href="' . $escape($href) . '"' . $attributes . '>' . $text . '</a>';
        };

        echo '<div class="row mt-5" id="' . ($id === '' ? 'pagination' : $escape($id)) . '">
            <nav aria-label="' . $escape($label) . '">
                <ul id="' . ($id === '' ? 'all_items_pagination' : $escape($id . '-pages')) . '" class="pagination ' . $alignment . ' pagination">';

        echo '<li class="page-item ' . ($page === 1 ? 'disabled' : '') . '">';
        echo $page === 1 ? '<span class="page-link">Anterior</span>' : $link($page - 1, 'prev', 'Anterior');
        echo '</li>';

        foreach ($pages as $entry) {
            if ($entry === '...') {
                echo '<li class="page-item disabled" aria-disabled="true"><span class="page-link">...</span></li>';
                continue;
            }

            $i = (int) $entry;
            echo $page === $i ? '<li class="page-item active" aria-current="page">' : '<li class="page-item ">';
            echo $page === $i ? '<span class="page-link">' . $i . '</span>' : $link($i, 'linkeable', (string)$i);
            echo '</li>';
        }

        echo '<li class="page-item ' . ($page === $totalPages ? 'disabled' : '') . '">';
        echo $page === $totalPages ? '<span class="page-link">Siguiente</span>' : $link($page + 1, 'next', 'Siguiente');
        echo '</li>';

        echo '</ul>
            </nav>
        </div>';
    }
}

