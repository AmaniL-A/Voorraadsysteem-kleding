<?php

require("database/config.php");

// All categories
$stmt = $conn->prepare("SELECT * FROM category");
$stmt->execute();
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);
$rowAmount = count($result);

// All types, together with the category they belong to
$typeStmt = $conn->prepare("
    SELECT ctc.categoryID, t.clothingTypeID, t.typeName, t.gender
    FROM clothingType_category ctc
    JOIN clothingType t ON t.clothingTypeID = ctc.clothingTypeID
    ORDER BY t.typeName
");
$typeStmt->execute();

// Group the types by categoryID: $typesByCategory[categoryID] = [type, type, ...]
$typesByCategory = [];
foreach ($typeStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $typesByCategory[$row['categoryID']][] = $row;
}

include ("test_view.php");
