<?php
/** Formulaire d'ajout / modification d'un service. */
$action = $isEdit
    ? BASE_URL . '/index.php?url=admin/services/update/' . (int) $service['id']
    : BASE_URL . '/index.php?url=admin/services/store';
?>
<div class="admin-page-head">
    <div>
        <a class="back-link" href="<?= BASE_URL ?>/index.php?url=admin/services">← Retour aux services</a>
        <span class="eyebrow"><?= $isEdit ? 'Modification' : 'Création' ?></span>
        <h1><?= $isEdit ? 'Modifier le service' : 'Nouveau service' ?></h1>
        <p>Renseignez les informations du service puis enregistrez.</p>
    </div>
</div>

<div class="form-wrap">
    <?php if (!empty($errors['global'])): ?>
        <div class="alert alert-error"><?= e($errors['global']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= $action ?>" class="card form" data-validate novalidate>
        <div class="field">
            <label for="name">Nom du service</label>
            <input type="text"
                   id="name"
                   name="name"
                   value="<?= e($service['name']) ?>"
                   placeholder="Ex : Service Clientèle"
                   data-rule="required|min:3|max:100">
            <small class="field-error" data-error-for="name"><?= e($errors['name'] ?? '') ?></small>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="prefix">Préfixe</label>
                <input type="text"
                       id="prefix"
                       name="prefix"
                       value="<?= e($service['prefix']) ?>"
                       placeholder="Ex : CL"
                       maxlength="4"
                       data-rule="required|prefix">
                <small class="field-error" data-error-for="prefix"><?= e($errors['prefix'] ?? '') ?></small>
            </div>

            <div class="field">
                <label for="avg_minutes">Durée moyenne (minutes)</label>
                <input type="number"
                       id="avg_minutes"
                       name="avg_minutes"
                       value="<?= e($service['avg_minutes']) ?>"
                       min="1"
                       max="120"
                       data-rule="required|int:1:120">
                <small class="field-error" data-error-for="avg_minutes"><?= e($errors['avg_minutes'] ?? '') ?></small>
            </div>
        </div>

        <div class="field">
            <label for="description">Description</label>
            <textarea id="description"
                      name="description"
                      rows="3"
                      placeholder="Courte description du service"
                      data-rule="max:255"><?= e($service['description']) ?></textarea>
            <small class="field-error" data-error-for="description"><?= e($errors['description'] ?? '') ?></small>
        </div>

        <div class="field field-check">
            <label class="check">
                <input type="checkbox" name="is_active" value="1" <?= (int) $service['is_active'] === 1 ? 'checked' : '' ?>>
                <span>Service ouvert au public</span>
            </label>
        </div>

        <button type="submit" class="btn btn-primary btn-block">
            <?= $isEdit ? 'Enregistrer les modifications' : 'Créer le service' ?>
        </button>
    </form>
</div>
