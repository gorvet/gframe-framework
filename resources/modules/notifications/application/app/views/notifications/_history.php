<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 class="card-title">Historial de notificaciones</h2>
        <button class="btn btn-outline-secondary btn-sm" type="button" data-notifications-mark-all>Marcar todas como leídas</button>
    </div>
    <div class="card-body">
    <?php include \GFrame\Modules\ModuleRuntime::file('views', 'notifications/_inbox.php', 'notifications'); ?>
</div></div>
<?php $page = max(1, (int)($meta['page'] ?? 1)); $pages = max(1, (int)($meta['total_pages'] ?? 1)); ?>
<?php if ($pages > 1) PaginationHelper::render($pages, $page, ['id' => 'notifications-pagination', 'label' => 'Páginas del historial de notificaciones']); ?>
