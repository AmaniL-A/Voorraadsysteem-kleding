<?php

require("database/config.php");

$query = "SELECT * FROM clothingType";
$stmt = $conn->prepare($query);
$stmt->execute();

// Puts all results in an array
$result = $stmt->fetchAll();

$rowAmount  = count($result);

include 'views/database_view.php';
