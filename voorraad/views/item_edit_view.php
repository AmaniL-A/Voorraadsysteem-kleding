<?php require __DIR__ . '/header.php'; ?>

<div class="page-head">
    <div>
        <p class="eyebrow">Bewerken</p>
        <h1 class="page-title"><?= e($item['code']) ?></h1>
    </div>
</div>

<div class="panel">
    <form method="post" action="item_edit.php">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">

        <label>Naam
            <input type="text" name="naam" maxlength="100" value="<?= e($item['naam']) ?>" required>
        </label>

        <label>Type
            <select name="clothingtype_id" required>
                <?php foreach ($types as $t): ?>
                    <option value="<?= (int)$t['id'] ?>"
                        <?= (int)$t['id'] === (int)$item['clothingtype_id'] ? 'selected' : '' ?>>
                        <?= e($t['naam']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <div class="form-actions">
            <button class="btn btn-pink">Opslaan</button>
            <a class="btn" href="items.php">Terug</a>
        </div>
    </form>
</div>

<h2 class="section">Voorraad per maat</h2>
<table class="list">
    <tr><th>Maat</th><th>Aantal</th></tr>
    <?php foreach ($stock as $s): ?>
        <tr>
            <td class="code"><?= e($s['maat']) ?></td>
            <td>
                <form method="post" action="item_action.php" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="tel">
                    <input type="hidden" name="back" value="edit">
                    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                    <input type="hidden" name="maat" value="<?= e($s['maat']) ?>">
                    <input type="number" name="aantal" min="0" max="100000"
                           value="<?= (int)$s['aantal'] ?>" style="width:6em" required>
                    <button class="btn">Tel</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<h2 class="section">Nieuwe maat toevoegen</h2>
<form method="post" action="item_action.php" class="inline" style="margin-top:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="tel">
    <input type="hidden" name="back" value="edit">
    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
    <input name="maat" placeholder="Maat (bijv. XL)" maxlength="20" required>
    <input type="number" name="aantal" min="0" max="100000" value="1" style="width:6em" required>
    <button class="btn btn-pink">Toevoegen</button>
</form>

<?php require __DIR__ . '/footer.php'; ?>