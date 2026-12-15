<?php require __DIR__ . '/header.php'; ?>

<h1>Categorieën</h1>

<form method="post" action="categories.php">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <input type="text" name="naam" placeholder="Nieuwe categorie" maxlength="100" required>
    <button class="pink">Toevoegen</button>
</form>

<table>
    <tr><th>Naam</th><th></th></tr>
    <?php foreach ($categories as $c): ?>
        <tr>
            <td><?= e($c['naam']) ?></td>
            <td>
                <form method="post" action="categories.php" class="inline"
                      onsubmit="return confirm('Categorie verwijderen?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button class="dark">Verwijder</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<?php require __DIR__ . '/footer.php'; ?>
