<?php

require("database/config.php");

$typeQuery = "SELECT * FROM clothingType";
$clothingQuery = "SELECT * FROM clothing";
$categoryQuery = "SELECT * FROM category";

$stmt = $conn->prepare($typeQuery);
$stmt->execute();

// Puts all results in an array
$result = $stmt->fetchAll();

$rowAmount  = count($result);

include 'views/database_view.php';
