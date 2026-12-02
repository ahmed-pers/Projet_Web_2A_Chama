<?php /** Liste et gestion des tickets du jour (back office). */ ?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow">Back office</span>
        <h1>Tickets du jour</h1>
        <p>Appelez, terminez ou marquez les tickets comme absents.</p>
    </div>
    <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?url=admin/services">Gérer les services</a>
</div>

<div class="panel">
    <form method="post" action="<?= BASE_URL ?>/index.php?url=admin/tickets" class="filters">
        <div class="field">
            <label for="filter-service">Service</label>
            <select id="filter-service" name="service_id">
                <option value="">Tous les services</option>
                <?php foreach ($services as $service): ?>
                    <option value="<?= (int) $service['id'] ?>"
                        <?= (string) $selectedService === (string) $service['id'] ? 'selected' : '' ?>>
                        <?= e($service['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="filter-status">Statut</label>
            <select id="filter-status" name="status">
                <option value="">Tous les statuts</option>
                <?php foreach (['waiting', 'called', 'served', 'absent'] as $status): ?>
                    <option value="<?= e($status) ?>" <?= $selectedStatus === $status ? 'selected' : '' ?>>
                        <?= status_label($status) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-outline">Filtrer</button>
    </form>

    <?php if (empty($tickets)): ?>
        <div class="empty" style="border: none; border-radius: 0; margin: 0;">
            <p>Aucun ticket ne correspond aux filtres.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Client</th>
                        <th>Téléphone</th>
                        <th>Service</th>
                        <th>Créé à</th>
                        <th>Statut</th>
                        <th>Actions</th>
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
                                    <?= status_label($ticket['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <?php if ($ticket['status'] === 'waiting'): ?>
                                        <form method="post"
                                              action="<?= BASE_URL ?>/index.php?url=admin/tickets/call/<?= (int) $ticket['id'] ?>">
                                            <button type="submit" class="btn btn-primary btn-sm">Appeler</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($ticket['status'] === 'called'): ?>
                                        <form method="post"
                                              action="<?= BASE_URL ?>/index.php?url=admin/tickets/serve/<?= (int) $ticket['id'] ?>">
                                            <button type="submit" class="btn btn-primary btn-sm">Servi</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (in_array($ticket['status'], ['waiting', 'called'], true)): ?>
                                        <form method="post"
                                              action="<?= BASE_URL ?>/index.php?url=admin/tickets/absent/<?= (int) $ticket['id'] ?>"
                                              onsubmit="return confirm('Marquer ce ticket comme absent ?');">
                                            <button type="submit" class="btn btn-danger btn-sm">Absent</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (in_array($ticket['status'], ['served', 'absent'], true)): ?>
                                        <form method="post"
                                              action="<?= BASE_URL ?>/index.php?url=admin/tickets/delete/<?= (int) $ticket['id'] ?>"
                                              onsubmit="return confirm('Supprimer définitivement ce ticket terminé ?');">
                                            <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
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
