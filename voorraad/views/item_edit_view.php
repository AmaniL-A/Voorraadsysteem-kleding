<?php require __DIR__ . '/header.php'; ?>

<h1>Bewerk <?= e($item['code']) ?></h1>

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

    <button class="pink">Opslaan</button>
    <a class="btn" href="items.php">Terug</a>
</form>

<h2>Voorraad per maat</h2>
<table>
    <tr><th>Maat</th><th>Aantal</th></tr>
    <?php foreach ($stock as $s): ?>
        <tr>
            <td><?= e($s['maat']) ?></td>
            <td>
                <form method="post" action="item_action.php" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="tel">
                    <input type="hidden" name="back" value="edit">
                    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                    <input type="hidden" name="maat" value="<?= e($s['maat']) ?>">
                    <input type="number" name="aantal" min="0" max="100000"
                           value="<?= (int)$s['aantal'] ?>" style="width:6em" required>
                    <button>Tel</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<h3>Nieuwe maat toevoegen</h3>
<form method="post" action="item_action.php">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="tel">
    <input type="hidden" name="back" value="edit">
    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
    <input name="maat" placeholder="Maat (bijv. XL)" maxlength="20" required>
    <input type="number" name="aantal" min="0" max="100000" value="1" style="width:6em" required>
    <button class="pink">Toevoegen</button>
</form>

<?php require __DIR__ . '/footer.php'; ?>
