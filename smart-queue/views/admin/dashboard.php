<?php /** Tableau de bord du back office. */ ?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow"><?= e(t('dash.eyebrow', ['date' => date('d/m/Y')])) ?></span>
        <h1><?= e(t('dash.title')) ?></h1>
        <p><?= e(t('dash.sub', ['total' => (int) $stats['total']])) ?></p>
    </div>
    <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?url=admin/tickets"><?= e(t('dash.allTickets')) ?></a>
</div>

<div class="stat-strip">
    <div class="stat">
        <span><?= e(t('dash.waiting')) ?></span>
        <strong><?= (int) $stats['waiting'] ?></strong>
    </div>
    <div class="stat">
        <span><?= e(t('dash.called')) ?></span>
        <strong><?= (int) $stats['called'] ?></strong>
    </div>
    <div class="stat">
        <span><?= e(t('dash.served')) ?></span>
        <strong><?= (int) $stats['served'] ?></strong>
    </div>
    <div class="stat">
        <span><?= e(t('dash.absent')) ?></span>
        <strong><?= (int) $stats['absent'] ?></strong>
    </div>
    <div class="stat">
        <span><?= e(t('dash.avg')) ?></span>
        <strong class="<?= $avgTime > 0 ? '' : 'is-text' ?>">
            <?= $avgTime > 0 ? $avgTime . ' ' . e(t('home.min')) : '—' ?>
        </strong>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2><?= e(t('dash.byService')) ?></h2>
        <p><?= e(t('dash.byServiceSub')) ?></p>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(t('label.service')) ?></th>
                    <th><?= e(t('label.prefix')) ?></th>
                    <th><?= e(t('dash.waiting')) ?></th>
                    <th><?= e(t('dash.thCalled')) ?></th>
                    <th><?= e(t('label.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($services as $service): ?>
                    <tr>
                        <td><strong><?= e($service['name']) ?></strong></td>
                        <td><span class="service-prefix" style="width:36px;height:36px;font-size:.72rem;"><?= e($service['prefix']) ?></span></td>
                        <td><?= (int) $service['waiting_count'] ?></td>
                        <td>
                            <?php if (!empty($service['current'])): ?>
                                <span class="badge badge-called"><?= e($service['current']['code']) ?></span>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($service['current'])): ?>
                                <form method="post"
                                      action="<?= BASE_URL ?>/index.php?url=admin/tickets/serve/<?= (int) $service['current']['id'] ?>"
                                      onsubmit="return confirm('<?= e(t('dash.confirmServe')) ?>');">
                                    <button type="submit" class="btn btn-primary btn-sm"><?= e(t('dash.finish')) ?></button>
                                </form>
                            <?php elseif ((int) $service['waiting_count'] > 0): ?>
                                <form method="post"
                                      action="<?= BASE_URL ?>/index.php?url=admin/tickets/next/<?= (int) $service['id'] ?>">
                                    <button type="submit" class="btn btn-primary btn-sm"><?= e(t('dash.callNext')) ?></button>
                                </form>
                            <?php else: ?>
                                <span class="muted small"><?= e(t('dash.noTicket')) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
