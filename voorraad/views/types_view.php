<?php require __DIR__ . '/header.php'; ?>

<div class="page-head">
    <div>
        <p class="eyebrow">Beheer</p>
        <h1 class="page-title">Types</h1>
    </div>
</div>

<div class="panel">
    <form method="post" action="types.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">

        <label>Naam
            <input type="text" name="naam" placeholder="Nieuw type" maxlength="100" required>
        </label>

        <fieldset>
            <legend>Categorieën</legend>
            <?php foreach ($categories as $c): ?>
                <label>
                    <input type="checkbox" name="categories[]" value="<?= (int)$c['id'] ?>">
                    <?= e($c['naam']) ?>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <div class="form-actions">
            <button class="btn btn-pink">Toevoegen</button>
        </div>
    </form>
</div>

<h2 class="section">Alle types</h2>
<table class="list">
    <tr><th>Naam</th><th>Categorieën</th><th class="right">Acties</th></tr>
    <?php foreach ($types as $t): ?>
        <tr>
            <td class="code"><?= e($t['naam']) ?></td>
            <td><?= e($t['categorien'] ?? '') ?></td>
            <td>
                <div class="actions">
                    <form method="post" action="types.php" class="inline"
                          onsubmit="return confirm('Type verwijderen?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                        <button class="btn btn-dark">Verwijder</button>
                    </form>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<?php require __DIR__ . '/footer.php'; ?>