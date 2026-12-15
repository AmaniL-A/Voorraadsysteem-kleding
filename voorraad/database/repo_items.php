<?php
declare(strict_types=1);

/** Zoekt een maat op of maakt hem aan (gebruikers typen zelf: S, M, 42, ...). */
function getOrCreateMaat(PDO $pdo, string $naam): int
{
    $naam = mb_strtoupper(trim($naam));
    if ($naam === '' || mb_strlen($naam) > 20) {
        throw new InvalidArgumentException('Ongeldige maat (1-20 tekens).');
    }
    $pdo->prepare('INSERT IGNORE INTO maten (naam) VALUES (:n)')->execute([':n' => $naam]);

    $stmt = $pdo->prepare('SELECT id FROM maten WHERE naam = :n');
    $stmt->execute([':n' => $naam]);
    return (int)$stmt->fetchColumn();
}

function item_list(PDO $pdo): array
{
    return $pdo->query(
        'SELECT c.id, c.code, c.naam, c.status, c.reserved_by,
                t.naam AS type, u.username AS reserved_name,
                COALESCE(SUM(s.aantal), 0) AS aantal
           FROM clothing c
           JOIN clothingtype t        ON t.id = c.clothingtype_id
           LEFT JOIN login u          ON u.id = c.reserved_by
           LEFT JOIN clothing_stock s ON s.clothing_id = c.id
          GROUP BY c.id, c.code, c.naam, c.status, c.reserved_by, t.naam, u.username
          ORDER BY c.code'
    )->fetchAll();
}

function item_get(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, code, naam, clothingtype_id, status FROM clothing WHERE id = :id');
    $stmt->execute([':id' => $id]);
    return $stmt->fetch() ?: null;
}

function item_stock(PDO $pdo, int $id): array
{
    $stmt = $pdo->prepare(
        'SELECT m.naam AS maat, s.aantal
           FROM clothing_stock s JOIN maten m ON m.id = s.maat_id
          WHERE s.clothing_id = :id ORDER BY m.naam'
    );
    $stmt->execute([':id' => $id]);
    return $stmt->fetchAll();
}

/** CREATE */
function item_create(PDO $pdo, string $naam, int $typeId, string $maat, int $aantal): int
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO clothing (naam, clothingtype_id) VALUES (:n, :t)');
        $stmt->execute([':n' => $naam, ':t' => $typeId]);
        $id = (int)$pdo->lastInsertId();

        $pdo->prepare('UPDATE clothing SET code = :c WHERE id = :id')
            ->execute([':c' => 'KL-' . (1000 + $id), ':id' => $id]);

        $pdo->prepare('INSERT INTO clothing_stock (clothing_id, maat_id, aantal) VALUES (:c, :m, :a)')
            ->execute([':c' => $id, ':m' => getOrCreateMaat($pdo, $maat), ':a' => $aantal]);

        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** UPDATE (naam en type) */
function item_update(PDO $pdo, int $id, string $naam, int $typeId): void
{
    $pdo->prepare('UPDATE clothing SET naam = :n, clothingtype_id = :t WHERE id = :id')
        ->execute([':n' => $naam, ':t' => $typeId, ':id' => $id]);
}

/** TEL: zet het aantal voor een maat (nieuwe stand, geen optelling). */
function item_set_count(PDO $pdo, int $id, string $maat, int $aantal): void
{
    $pdo->prepare(
        'INSERT INTO clothing_stock (clothing_id, maat_id, aantal) VALUES (:c, :m, :a)
         ON DUPLICATE KEY UPDATE aantal = VALUES(aantal)'
    )->execute([':c' => $id, ':m' => getOrCreateMaat($pdo, $maat), ':a' => $aantal]);
}

/** RESERVEER: lukt alleen als het item nog beschikbaar is (atomair). */
function item_reserve(PDO $pdo, int $id, int $userId): bool
{
    $stmt = $pdo->prepare(
        "UPDATE clothing SET status = 'gereserveerd', reserved_by = :u
          WHERE id = :id AND status = 'beschikbaar'"
    );
    $stmt->execute([':u' => $userId, ':id' => $id]);
    return $stmt->rowCount() > 0;
}

/** Reservering opheffen: alleen de reserveerder zelf of een admin. */
function item_release(PDO $pdo, int $id, int $userId, bool $isAdmin): bool
{
    $stmt = $pdo->prepare(
        "UPDATE clothing SET status = 'beschikbaar', reserved_by = NULL
          WHERE id = :id AND status = 'gereserveerd'
            AND (reserved_by = :u OR :adm = 1)"
    );
    $stmt->execute([':id' => $id, ':u' => $userId, ':adm' => $isAdmin ? 1 : 0]);
    return $stmt->rowCount() > 0;
}

/** DELETE (voorraadrijen verdwijnen mee via ON DELETE CASCADE) */
function item_delete(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare('DELETE FROM clothing WHERE id = :id');
    $stmt->execute([':id' => $id]);
    return $stmt->rowCount() > 0;
}
