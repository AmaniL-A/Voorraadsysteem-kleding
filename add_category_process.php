<?php

require('database/config.php');

$result = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['categoryName'])) {
        $categoryName = $_POST['categoryName'];

        try {
            $query = "INSERT INTO category (categoryName) 
                    VALUES (:categoryName)";
            $stmt = $conn->prepare($query);

            $stmt->execute([
                "categoryName" => $categoryName
            ]);

            if ($stmt->rowCount()) {
                $result = "Added!";
            } else {
                $result = "Error!";
            }
        } catch (PDOException $e) {
            $result = "Error: " . $e->getMessage();
        }
    } else {
        $result = "Error with form.";
    }
}
include 'views/cat_proc_view.php';