<?php
declare(strict_types=1);

// ---- Categorieën ----------------------------------------------------------
function category_list(PDO $pdo): array
{
    return $pdo->query('SELECT id, naam FROM category ORDER BY naam')->fetchAll();
}

function category_create(PDO $pdo, string $naam): void
{
    $pdo->prepare('INSERT INTO category (naam) VALUES (:n)')->execute([':n' => $naam]);
}

function category_delete(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare('DELETE FROM category WHERE id = :id');
    $stmt->execute([':id' => $id]);
    return $stmt->rowCount() > 0;
}

// ---- Types ----------------------------------------------------------------
function type_list_simple(PDO $pdo): array
{
    return $pdo->query('SELECT id, naam FROM clothingtype ORDER BY naam')->fetchAll();
}

function type_list(PDO $pdo): array
{
    return $pdo->query(
        "SELECT t.id, t.naam,
                GROUP_CONCAT(c.naam ORDER BY c.naam SEPARATOR ', ') AS categorien
           FROM clothingtype t
           LEFT JOIN clothingtype_category tc ON tc.clothingtype_id = t.id
           LEFT JOIN category c               ON c.id = tc.category_id
          GROUP BY t.id, t.naam
          ORDER BY t.naam"
    )->fetchAll();
}

/** @param int[] $categoryIds */
function type_create(PDO $pdo, string $naam, array $categoryIds): void
{
    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO clothingtype (naam) VALUES (:n)')->execute([':n' => $naam]);
        $typeId = (int)$pdo->lastInsertId();

        $link = $pdo->prepare(
            'INSERT IGNORE INTO clothingtype_category (clothingtype_id, category_id)
             SELECT :t, id FROM category WHERE id = :c'
        );
        foreach ($categoryIds as $cid) {
            $link->execute([':t' => $typeId, ':c' => $cid]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function type_delete(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare('DELETE FROM clothingtype WHERE id = :id');
    $stmt->execute([':id' => $id]);
    return $stmt->rowCount() > 0;
}
