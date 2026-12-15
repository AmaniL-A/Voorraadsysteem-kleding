<?php require __DIR__ . '/header.php'; ?>

<h1>Types</h1>

<form method="post" action="types.php">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <label>Naam
        <input type="text" name="naam" placeholder="Nieuw type" maxlength="100" required>
    </label>
    <fieldset>
        <legend>Categorieën</legend>
        <?php foreach ($categories as $c): ?>
            <label style="display:inline-block;margin-right:12px">
                <input type="checkbox" name="categories[]" value="<?= (int)$c['id'] ?>">
                <?= e($c['naam']) ?>
            </label>
        <?php endforeach; ?>
    </fieldset>
    <button class="pink">Toevoegen</button>
</form>

<table>
    <tr><th>Naam</th><th>Categorieën</th><th></th></tr>
    <?php foreach ($types as $t): ?>
        <tr>
            <td><?= e($t['naam']) ?></td>
            <td><?= e($t['categorien'] ?? '') ?></td>
            <td>
                <form method="post" action="types.php" class="inline"
                      onsubmit="return confirm('Type verwijderen?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                    <button class="dark">Verwijder</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<?php require __DIR__ . '/footer.php'; ?>
