<?php
(static function (): void {
    $path = \GFrame\Modules\ModuleRuntime::file('views', 'admin-panel/parts/quick-links.php', 'admin-panel');
    if ($path === null) {
        return;
    }

    $links = require $path;
    if (!is_array($links)) {
        return;
    }
    $links = array_filter($links, static function ($link): bool {
        if (!is_array($link) || !is_string($link['label'] ?? null) || trim($link['label']) === '' || !is_string($link['url'] ?? null)) {
            return false;
        }
        $url = $link['url'];
        $scheme = parse_url($url, PHP_URL_SCHEME);
        return $url !== '' && !str_starts_with($url, '//') && !preg_match('/[\x00-\x20\\\\]/', $url)
            && ($scheme === null || in_array(strtolower((string)$scheme), ['http', 'https'], true));
    });
    if ($links === []) {
        return;
    }

    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    ?>
    <li class="nav-item dropdown">
        <button class="nav-link btn" id="admin-quick-actions-toggle" type="button" data-bs-toggle="dropdown" aria-controls="admin-quick-actions" aria-expanded="false" aria-label="Accesos rápidos">
            <i class="gicon-star" aria-hidden="true"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end" id="admin-quick-actions" aria-labelledby="admin-quick-actions-toggle">
            <?php foreach ($links as $link): ?>
                <li>
                    <a class="dropdown-item" href="<?= $escape($link['url']) ?>">
                        <?php if (is_string($link['icon'] ?? null) && $link['icon'] !== ''): ?><i class="<?= $escape($link['icon']) ?>" aria-hidden="true"></i><?php endif; ?>
                        <?= $escape($link['label']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </li>
    <?php
})();
