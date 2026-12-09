<?php

require("database/config.php");

$categoryQuery = "SELECT * FROM category";
$typeQuery = "SELECT * FROM clothingType";
$catyQuery = "SELECT * FROM clothingType_category";

$stmt = $conn->prepare($categoryQuery);
$typeStmt = $conn->prepare($typeQuery);
$catyStmt = $conn->prepare($catyQuery);
$stmt->execute();
$typeStmt->execute();
$catyStmt->execute();

// Puts all results in an array
$result = $stmt->fetchAll();
$typeResult = $typeStmt->fetchAll();
$catyResult = $catyStmt->fetchAll();

$rowAmount  = count($result);

// query

//SELECT *
//FROM clothingType
//WHERE clothingTypeID IN (
//    SELECT clothingTypeID
//    FROM clothingType_category
//    WHERE categoryID IN (
//    SELECT categoryID
//        FROM category
//        WHERE categoryID = 1
//        )
//    )

include 'views/add_newItem_view.php';
