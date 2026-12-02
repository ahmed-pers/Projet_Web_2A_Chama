<?php /** Liste des services (back office). */ ?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow">Back office</span>
        <h1>Services</h1>
        <p>Gérez les services disponibles dans la file d'attente.</p>
    </div>
    <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?url=admin/services/create">
        + Nouveau service
    </a>
</div>

<?php if (empty($services)): ?>
    <div class="empty">
        <p>Aucun service enregistré pour le moment.</p>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?url=admin/services/create">
            Créer le premier service
        </a>
    </div>
<?php else: ?>
    <div class="panel">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Préfixe</th>
                        <th>Durée moyenne</th>
                        <th>En attente</th>
                        <th>Tickets</th>
                        <th>Statut</th>
                        <th>Actions</th>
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
                            <td><?= (int) $service['avg_minutes'] ?> min</td>
                            <td><?= (int) $service['waiting_count'] ?></td>
                            <td><?= (int) $service['ticket_count'] ?></td>
                            <td>
                                <?php if ((int) $service['is_active'] === 1): ?>
                                    <span class="badge badge-open">Ouvert</span>
                                <?php else: ?>
                                    <span class="badge badge-closed">Fermé</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-outline btn-sm"
                                       href="<?= BASE_URL ?>/index.php?url=admin/services/edit/<?= (int) $service['id'] ?>">
                                        Modifier
                                    </a>
                                    <form method="post"
                                          action="<?= BASE_URL ?>/index.php?url=admin/services/delete/<?= (int) $service['id'] ?>"
                                          onsubmit="return confirm('Supprimer ce service ?');">
                                        <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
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
