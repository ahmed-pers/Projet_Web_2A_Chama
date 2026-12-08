<?php /** Liste des services (back office). */ ?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow"><?= e(t('adminnav.caption')) ?></span>
        <h1><?= e(t('services.title')) ?></h1>
        <p><?= e(t('services.sub')) ?></p>
    </div>
    <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?url=admin/services/create">
        <?= e(t('services.new')) ?>
    </a>
</div>

<?php if (empty($services)): ?>
    <div class="empty">
        <p><?= e(t('services.empty')) ?></p>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?url=admin/services/create">
            <?= e(t('services.createFirst')) ?>
        </a>
    </div>
<?php else: ?>
    <div class="panel">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th><?= e(t('label.nameShort')) ?></th>
                        <th><?= e(t('label.prefix')) ?></th>
                        <th><?= e(t('services.thAvg')) ?></th>
                        <th><?= e(t('label.waiting')) ?></th>
                        <th><?= e(t('label.tickets')) ?></th>
                        <th><?= e(t('label.status')) ?></th>
                        <th><?= e(t('label.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $service): ?>
                        <tr>
                            <td>
                                <strong><?= e($service['name']) ?></strong>
                                <?php if ($service['description']): ?>
                                    <div class="muted small"><?= e($service['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge-called"><?= e($service['prefix']) ?></span></td>
                            <td><?= (int) $service['avg_minutes'] ?> <?= e(t('home.min')) ?></td>
                            <td><?= (int) $service['waiting_count'] ?></td>
                            <td><?= (int) $service['ticket_count'] ?></td>
                            <td>
                                <?php if ((int) $service['is_active'] === 1): ?>
                                    <span class="badge badge-open"><?= e(t('services.open')) ?></span>
                                <?php else: ?>
                                    <span class="badge badge-closed"><?= e(t('services.closed')) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-outline btn-sm"
                                       href="<?= BASE_URL ?>/index.php?url=admin/services/edit/<?= (int) $service['id'] ?>">
                                        <?= e(t('services.edit')) ?>
                                    </a>
                                    <form method="post"
                                          action="<?= BASE_URL ?>/index.php?url=admin/services/delete/<?= (int) $service['id'] ?>"
                                          onsubmit="return confirm('<?= e(t('services.confirmDelete')) ?>');">
                                        <button type="submit" class="btn btn-danger btn-sm"><?= e(t('services.delete')) ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
