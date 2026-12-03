<?php

require("database/config.php");

$categoryQuery = "SELECT * FROM category";

$stmt = $conn->prepare($categoryQuery);
$stmt->execute();

// Puts all results in an array
$result = $stmt->fetchAll();

$rowAmount  = count($result);

include 'views/add_newItem_view.php';
