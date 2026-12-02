<?php /** Tableau de bord du back office. */ ?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow">Aujourd'hui · <?= date('d/m/Y') ?></span>
        <h1>Tableau de bord</h1>
        <p><?= (int) $stats['total'] ?> ticket(s) aujourd'hui — vue d'ensemble de la file d'attente.</p>
    </div>
    <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?url=admin/tickets">Tous les tickets</a>
</div>

<div class="stat-strip">
    <div class="stat">
        <span>En attente</span>
        <strong><?= (int) $stats['waiting'] ?></strong>
    </div>
    <div class="stat">
        <span>Appelés</span>
        <strong><?= (int) $stats['called'] ?></strong>
    </div>
    <div class="stat">
        <span>Servis</span>
        <strong><?= (int) $stats['served'] ?></strong>
    </div>
    <div class="stat">
        <span>Absents</span>
        <strong><?= (int) $stats['absent'] ?></strong>
    </div>
    <div class="stat">
        <span>Durée moyenne</span>
        <strong class="<?= $avgTime > 0 ? '' : 'is-text' ?>">
            <?= $avgTime > 0 ? $avgTime . ' min' : '—' ?>
        </strong>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>File d'attente par service</h2>
        <p>Appelez le prochain ticket ou terminez le ticket en cours.</p>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Service</th>
                    <th>Préfixe</th>
                    <th>En attente</th>
                    <th>Ticket appelé</th>
                    <th>Action</th>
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
                                      onsubmit="return confirm('Marquer ce ticket comme servi ?');">
                                    <button type="submit" class="btn btn-primary btn-sm">Terminer</button>
                                </form>
                            <?php elseif ((int) $service['waiting_count'] > 0): ?>
                                <form method="post"
                                      action="<?= BASE_URL ?>/index.php?url=admin/tickets/next/<?= (int) $service['id'] ?>">
                                    <button type="submit" class="btn btn-primary btn-sm">Appeler le suivant</button>
                                </form>
                            <?php else: ?>
                                <span class="muted small">Aucun ticket</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
