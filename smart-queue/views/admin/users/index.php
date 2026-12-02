<?php /** Liste des comptes utilisateurs (back office). */ ?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow">Back office</span>
        <h1>Utilisateurs</h1>
        <p>Comptes créés sur le site client (les mots de passe ne sont jamais affichés).</p>
    </div>
    <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?url=admin/dashboard">Tableau de bord</a>
</div>

<div class="panel">
    <?php if (empty($users)): ?>
        <div class="empty" style="border: none; border-radius: 0; margin: 0;">
            <p>Aucun compte enregistré pour le moment.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Rôle</th>
                        <th>Tickets</th>
                        <th>Inscrit le</th>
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
                                    <span class="badge badge-called">Admin</span>
                                <?php else: ?>
                                    <span class="badge badge-open">Client</span>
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
