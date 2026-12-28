<?php
$mappedStadiums = array_values(array_filter(
    $stadiums,
    static fn(array $st): bool => $st['latitude'] !== null && $st['longitude'] !== null
));
?>
<div class="sc-page-head">
    <div>
        <h1>Smart Stadium Locator &mdash; Tunisie</h1>
        <p class="sc-muted">Explorez les stades réellement enregistrés dans la base Smart City à travers tous les gouvernorats de Tunisie.</p>
    </div>
</div>

<section class="sc-card">
    <form method="get" action="index.php" class="sc-filter-grid" id="stadiumFilterForm">
        <input type="hidden" name="r" value="front/stades">
        <div class="sc-field">
            <label for="st_q">Recherche</label>
            <input type="text" id="st_q" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Nom du stade, ville, adresse...">
        </div>
        <div class="sc-field">
            <label for="st_gouvernorat">Gouvernorat / Région</label>
            <select id="st_gouvernorat" name="gouvernorat">
                <option value="">Toute la Tunisie (24 gouvernorats + Zarzis)</option>
                <?php foreach ($gouvernorats as $govName => $coords): ?>
                    <option value="<?= e($govName) ?>" <?= ($filters['gouvernorat'] ?? '') === $govName ? 'selected' : '' ?>>
                        <?= e($govName) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sc-field">
            <label for="st_ville">Ville</label>
            <select id="st_ville" name="ville">
                <option value="">Toutes les villes</option>
                <?php foreach ($villes as $vName): ?>
                    <option value="<?= e($vName) ?>" <?= ($filters['ville'] ?? '') === $vName ? 'selected' : '' ?>>
                        <?= e($vName) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sc-filter-actions">
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a href="index.php?r=front/stades" class="btn btn-secondary">Réinitialiser</a>
        </div>
    </form>
</section>

<section class="sc-card">
    <div class="sc-card-header">
        <div>
            <h2>Carte interactive de la Tunisie</h2>
            <p class="sc-muted">
                <?= count($mappedStadiums) ?> stade(s) géolocalisé(s) sur <?= count($stadiums) ?> stade(s) affiché(s).
                Sélectionnez un gouvernorat ou cliquez sur un stade pour zoomer.
            </p>
        </div>
        <button type="button" class="btn btn-outline btn-sm" id="resetTunisiaZoom">Vue générale Tunisie</button>
    </div>

    <div
        id="tunisiaStadiumMap"
        class="sc-map-container"
        data-stadiums="<?= e(json_encode($stadiums, JSON_UNESCAPED_UNICODE)) ?>"
        data-gouvernorats="<?= e(json_encode($gouvernorats, JSON_UNESCAPED_UNICODE)) ?>"
        data-villes-map="<?= e(json_encode($villesMap, JSON_UNESCAPED_UNICODE)) ?>"
        data-selected-gov="<?= e($filters['gouvernorat'] ?? '') ?>"
    ></div>

    <?php if (count($stadiums) > 0 && count($mappedStadiums) === 0): ?>
        <div class="sc-info-banner">
            Aucun des stades affichés n'a encore de coordonnées GPS enregistrées dans la base de données. L'administrateur peut les renseigner dans le Back Office.
        </div>
    <?php endif; ?>
</section>

<div class="sc-match-grid">
    <?php if (empty($stadiums)): ?>
        <section class="sc-card sc-empty">
            <p>Aucun stade enregistré dans la base de données pour ces critères.</p>
        </section>
    <?php else: ?>
        <?php foreach ($stadiums as $st): ?>
            <?php $hasGps = $st['latitude'] !== null && $st['longitude'] !== null; ?>
            <article class="sc-match-card">
                <div class="sc-match-card-top">
                    <span class="sc-sport-tag">
                        <?= e($st['gouvernorat'] ?? 'Tunisie') ?><?= !empty($st['ville']) ? ' &bull; ' . e($st['ville']) : '' ?>
                    </span>
                    <span class="badge badge-info">Capacité : <?= (int)$st['capacite'] ?> places</span>
                </div>
                <h3><?= e($st['nom_stadium']) ?></h3>
                <ul class="sc-match-meta">
                    <li><strong>Adresse :</strong> <?= e($st['adresse']) ?></li>
                    <li>
                        <strong>Coordonnées GPS :</strong>
                        <?php if ($hasGps): ?>
                            <?= e((string)$st['latitude']) ?>, <?= e((string)$st['longitude']) ?>
                        <?php else: ?>
                            <span class="sc-muted">Non renseignées</span>
                        <?php endif; ?>
                    </li>
                    <li><strong>Matchs associés :</strong> <?= (int)$st['total_matchs'] ?></li>
                </ul>
                <div class="sc-match-card-actions">
                    <a href="index.php?r=front/matchs&id_stadium=<?= (int)$st['id_stadium'] ?>" class="btn btn-outline btn-sm">Voir les matchs</a>
                    <?php if ($hasGps): ?>
                        <button
                            type="button"
                            class="btn btn-primary btn-sm js-zoom-stadium"
                            data-id="<?= (int)$st['id_stadium'] ?>"
                            data-lat="<?= e((string)$st['latitude']) ?>"
                            data-lng="<?= e((string)$st['longitude']) ?>"
                        >
                            Zoomer sur la carte
                        </button>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
