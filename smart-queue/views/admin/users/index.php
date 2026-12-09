<?php /** Liste des comptes utilisateurs (back office). */ ?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow"><?= e(t('adminnav.caption')) ?></span>
        <h1><?= e(t('users.title')) ?></h1>
        <p><?= e(t('users.sub')) ?></p>
    </div>
    <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?url=admin/dashboard"><?= e(t('users.dashboard')) ?></a>
</div>

<div class="panel">
    <?php if (empty($users)): ?>
        <div class="empty" style="border: none; border-radius: 0; margin: 0;">
            <p><?= e(t('users.empty')) ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th><?= e(t('label.nameShort')) ?></th>
                        <th><?= e(t('label.email')) ?></th>
                        <th><?= e(t('label.phoneShort')) ?></th>
                        <th><?= e(t('label.role')) ?></th>
                        <th><?= e(t('label.tickets')) ?></th>
                        <th><?= e(t('users.thJoined')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><strong><?= e($user['name']) ?></strong></td>
                            <td><?= e($user['email']) ?></td>
                            <td><?= e($user['phone'] ?: '—') ?></td>
                            <td>
                                <?php if ($user['role'] === 'admin'): ?>
                                    <span class="badge badge-called"><?= e(t('users.admin')) ?></span>
                                <?php else: ?>
                                    <span class="badge badge-open"><?= e(t('users.client')) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= (int) $user['ticket_count'] ?></td>
                            <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
