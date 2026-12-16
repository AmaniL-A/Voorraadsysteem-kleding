<?php require __DIR__ . '/header.php'; ?>

<div class="page-head">
    <div>
        <p class="eyebrow">Week <?= (int)date('W') ?></p>
        <h1 class="page-title">Kleding invoeren</h1>
    </div>
</div>

<div class="panel">
    <form method="post" action="item_add.php">
        <?= csrf_field() ?>

        <label>Naam
            <input type="text" name="naam" maxlength="100" required>
        </label>

        <label>Type
            <select name="clothingtype_id" required>
                <?php foreach ($types as $t): ?>
                    <option value="<?= (int)$t['id'] ?>"><?= e($t['naam']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Maat <span class="muted">zelf typen, bijv. S, M, 42 of One size</span>
            <input type="text" name="maat" maxlength="20" required>
        </label>

        <label>Aantal
            <input type="number" name="aantal" min="0" max="100000" value="1" required>
        </label>

        <div class="form-actions">
            <button class="btn btn-pink">Toevoegen</button>
            <a class="btn" href="items.php">Annuleren</a>
        </div>
    </form>
</div>

<?php if (!$types): ?>
    <p class="muted">Er zijn nog geen types. Een admin kan die toevoegen bij "Types".</p>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>