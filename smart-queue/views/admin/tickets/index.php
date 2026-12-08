<?php /** Liste et gestion des tickets du jour (back office). */ ?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow"><?= e(t('adminnav.caption')) ?></span>
        <h1><?= e(t('tickets.title')) ?></h1>
        <p><?= e(t('tickets.sub')) ?></p>
    </div>
    <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?url=admin/services"><?= e(t('tickets.manage')) ?></a>
</div>

<div class="panel">
    <form method="post" action="<?= BASE_URL ?>/index.php?url=admin/tickets" class="filters">
        <div class="field">
            <label for="filter-service"><?= e(t('label.service')) ?></label>
            <select id="filter-service" name="service_id">
                <option value=""><?= e(t('tickets.allServices')) ?></option>
                <?php foreach ($services as $service): ?>
                    <option value="<?= (int) $service['id'] ?>"
                        <?= (string) $selectedService === (string) $service['id'] ? 'selected' : '' ?>>
                        <?= e($service['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="filter-status"><?= e(t('label.status')) ?></label>
            <select id="filter-status" name="status">
                <option value=""><?= e(t('tickets.allStatuses')) ?></option>
                <?php foreach (['waiting', 'called', 'served', 'absent'] as $status): ?>
                    <option value="<?= e($status) ?>" <?= $selectedStatus === $status ? 'selected' : '' ?>>
                        <?= e(status_label($status)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-outline"><?= e(t('tickets.filter')) ?></button>
    </form>

    <?php if (empty($tickets)): ?>
        <div class="empty" style="border: none; border-radius: 0; margin: 0;">
            <p><?= e(t('tickets.empty')) ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th><?= e(t('tickets.thCode')) ?></th>
                        <th><?= e(t('tickets.thClient')) ?></th>
                        <th><?= e(t('label.phoneShort')) ?></th>
                        <th><?= e(t('label.service')) ?></th>
                        <th><?= e(t('tickets.thCreated')) ?></th>
                        <th><?= e(t('label.status')) ?></th>
                        <th><?= e(t('label.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tickets as $ticket): ?>
                        <tr>
                            <td><strong><?= e($ticket['code']) ?></strong></td>
                            <td><?= e($ticket['client_name']) ?></td>
                            <td><?= e($ticket['phone']) ?></td>
                            <td><?= e($ticket['service_name']) ?></td>
                            <td><?= short_time($ticket['created_at']) ?></td>
                            <td>
                                <span class="badge badge-<?= e($ticket['status']) ?>">
                                    <?= e(status_label($ticket['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <?php if ($ticket['status'] === 'waiting'): ?>
                                        <form method="post"
                                              action="<?= BASE_URL ?>/index.php?url=admin/tickets/call/<?= (int) $ticket['id'] ?>">
                                            <button type="submit" class="btn btn-primary btn-sm"><?= e(t('tickets.call')) ?></button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($ticket['status'] === 'called'): ?>
                                        <form method="post"
                                              action="<?= BASE_URL ?>/index.php?url=admin/tickets/serve/<?= (int) $ticket['id'] ?>">
                                            <button type="submit" class="btn btn-primary btn-sm"><?= e(t('tickets.served')) ?></button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (in_array($ticket['status'], ['waiting', 'called'], true)): ?>
                                        <form method="post"
                                              action="<?= BASE_URL ?>/index.php?url=admin/tickets/absent/<?= (int) $ticket['id'] ?>"
                                              onsubmit="return confirm('<?= e(t('tickets.confirmAbsent')) ?>');">
                                            <button type="submit" class="btn btn-danger btn-sm"><?= e(t('tickets.absent')) ?></button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (in_array($ticket['status'], ['served', 'absent'], true)): ?>
                                        <form method="post"
                                              action="<?= BASE_URL ?>/index.php?url=admin/tickets/delete/<?= (int) $ticket['id'] ?>"
                                              onsubmit="return confirm('<?= e(t('tickets.confirmDelete')) ?>');">
                                            <button type="submit" class="btn btn-danger btn-sm"><?= e(t('tickets.delete')) ?></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
