<?php require __DIR__ . '/header.php'; ?>

<div class="page-head">
    <div>
        <p class="eyebrow">Week <?= (int)date('W') ?></p>
        <h1 class="page-title">Voorraad</h1>
    </div>
    <a class="btn-primary" href="item_add.php">
        <span class="label">Nieuw kledingstuk</span><span class="plus">+</span>
    </a>
</div>

<h2 class="section">Kleding</h2>
<table class="list">
    <tr>
        <th>Code</th><th>Naam</th><th>Type</th><th>Aantal</th><th>Status</th><th class="right">Acties</th>
    </tr>
    <?php foreach ($items as $i): ?>
        <tr>
            <td class="code"><?= e($i['code']) ?></td>
            <td><?= e($i['naam']) ?></td>
            <td><?= e($i['type']) ?></td>
            <td class="num"><?= (int)$i['aantal'] ?></td>
            <td>
                <span class="badge <?= $i['status'] === 'gereserveerd' ? 'res' : '' ?>"><?= e($i['status']) ?></span>
                <?php if ($i['reserved_name']): ?>
                    <div class="muted">door <?= e($i['reserved_name']) ?></div>
                <?php endif; ?>
            </td>
            <td>
                <div class="actions">
                    <form method="post" action="item_action.php" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="tel">
                        <input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
                        <input name="maat" placeholder="Maat" maxlength="20" size="5" required>
                        <input type="number" name="aantal" min="0" max="100000" value="0" style="width:5em" required>
                        <button class="btn">Tel</button>
                    </form>

                    <?php if ($i['status'] === 'beschikbaar'): ?>
                        <form method="post" action="item_action.php" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="reserveer">
                            <input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
                            <button class="btn btn-pink">Reserveer</button>
                        </form>
                    <?php elseif (is_admin() || (int)$i['reserved_by'] === current_user_id()): ?>
                        <form method="post" action="item_action.php" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="vrijgeven">
                            <input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
                            <button class="btn">Geef vrij</button>
                        </form>
                    <?php endif; ?>

                    <a class="btn" href="item_edit.php?id=<?= (int)$i['id'] ?>">Bewerk</a>

                    <?php if (is_admin()): ?>
                        <form method="post" action="item_action.php" class="inline"
                              onsubmit="return confirm('Weet je zeker dat je dit item wilt verwijderen?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="verwijder">
                            <input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
                            <button class="btn btn-dark">Verwijder</button>
                        </form>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?>
        <tr><td colspan="6" class="muted">Nog geen items. <a href="item_add.php">Voeg het eerste item toe.</a></td></tr>
    <?php endif; ?>
</table>

<?php require __DIR__ . '/footer.php'; ?>