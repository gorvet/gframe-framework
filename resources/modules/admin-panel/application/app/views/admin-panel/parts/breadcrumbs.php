<?php
/** @var array<int, array{label: string, url?: string, icon?: string}> $breadcrumbs */
(static function (array $items): void {
    $items = array_values(array_filter($items, static fn($item): bool => is_array($item) && trim((string)($item['label'] ?? '')) !== ''));
    if ($items === []) {
        return;
    }
    $escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    ?>
    <nav class="admin-breadcrumbs" aria-label="Migas de pan">
        <ol class="breadcrumb">
            <?php foreach ($items as $index => $item):
                $current = $index === count($items) - 1;
                $url = trim((string)($item['url'] ?? ''));
                $scheme = parse_url($url, PHP_URL_SCHEME);
                if ($scheme === false || ($scheme !== null && !in_array(strtolower($scheme), ['http', 'https'], true)) || preg_match('/[\x00-\x20\\\\]/', $url)) {
                    $url = '';
                }
                $icon = trim((string)($item['icon'] ?? ''));
                $label = $escape($item['label']);
                if ($icon !== '') {
                    $label = '<i class="' . $escape($icon) . '" aria-hidden="true"></i><span class="visually-hidden">' . $label . '</span>';
                }
                ?>
                <li class="breadcrumb-item<?= $current ? ' active' : '' ?>"<?= $current ? ' aria-current="page"' : '' ?>>
                    <?php if (!$current && $url !== ''): ?>
                        <a href="<?= $escape($url) ?>"><?= $label ?></a>
                    <?php else: ?>
                        <?= $label ?>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </nav>
    <?php
})($breadcrumbs ?? []);
