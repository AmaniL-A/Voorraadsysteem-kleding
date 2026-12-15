<?php require __DIR__ . '/header.php'; ?>

<h1>Kleding</h1>

<table>
    <tr>
        <th>Code</th><th>Naam</th><th>Type</th><th>Aantal</th><th>Status</th><th>Acties</th>
    </tr>
    <?php foreach ($items as $i): ?>
        <tr>
            <td><code><?= e($i['code']) ?></code></td>
            <td><?= e($i['naam']) ?></td>
            <td><?= e($i['type']) ?></td>
            <td><strong><?= (int)$i['aantal'] ?></strong></td>
            <td>
                <span class="badge <?= $i['status'] === 'gereserveerd' ? 'res' : '' ?>">
                    <?= e($i['status']) ?>
                </span>
                <?php if ($i['reserved_name']): ?>
                    <div class="muted">door <?= e($i['reserved_name']) ?></div>
                <?php endif; ?>
            </td>
            <td>
                <!-- Tel: aantal voor een maat instellen -->
                <form method="post" action="item_action.php" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="tel">
                    <input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
                    <input name="maat" placeholder="Maat" maxlength="20" size="5" required>
                    <input type="number" name="aantal" min="0" max="100000" value="0" style="width:5em" required>
                    <button>Tel</button>
                </form>

                <!-- Reserveer / geef vrij -->
                <form method="post" action="item_action.php" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action"
                           value="<?= $i['status'] === 'beschikbaar' ? 'reserveer' : 'vrijgeven' ?>">
                    <input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
                    <?php if ($i['status'] === 'beschikbaar'): ?>
                        <button class="pink">Reserveer</button>
                    <?php elseif (is_admin() || (int)$i['reserved_by'] === current_user_id()): ?>
                        <button>Geef vrij</button>
                    <?php endif; ?>
                </form>

                <a class="btn" href="item_edit.php?id=<?= (int)$i['id'] ?>">Bewerk</a>

                <?php if (is_admin()): ?>
                    <form method="post" action="item_action.php" class="inline"
                          onsubmit="return confirm('Weet je zeker dat je dit item wilt verwijderen?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="verwijder">
                        <input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
                        <button class="dark">Verwijder</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?>
        <tr><td colspan="6" class="muted">Nog geen items. <a href="item_add.php">Voeg het eerste item toe.</a></td></tr>
    <?php endif; ?>
</table>

<?php require __DIR__ . '/footer.php'; ?>
