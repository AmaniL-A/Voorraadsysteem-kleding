<?php require __DIR__ . '/header.php'; ?>

<div class="page-head">
    <div>
        <p class="eyebrow">Beheer</p>
        <h1 class="page-title">Categorieën</h1>
    </div>
</div>

<form method="post" action="categories.php" class="inline">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <input type="text" name="naam" placeholder="Nieuwe categorie" maxlength="100" required>
    <button class="btn btn-pink">Toevoegen</button>
</form>

<h2 class="section">Alle categorieën</h2>
<table class="list">
    <tr><th>Naam</th><th class="right">Acties</th></tr>
    <?php foreach ($categories as $c): ?>
        <tr>
            <td class="code"><?= e($c['naam']) ?></td>
            <td>
                <div class="actions">
                    <form method="post" action="categories.php" class="inline"
                          onsubmit="return confirm('Categorie verwijderen?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <button class="btn btn-dark">Verwijder</button>
                    </form>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<?php require __DIR__ . '/footer.php'; ?>