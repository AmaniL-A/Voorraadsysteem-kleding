<?php

require('database/config.php');

$result = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['categoryName'], $_POST['afdeling'], $_POST['letter'], $_POST['maattype'])) {
        $categoryName = $_POST['categoryName'];
        $afdeling = $_POST['afdeling'] === 'Heren' ? 'Heren' : 'Dames';
        $letter = strtoupper(substr($_POST['letter'], 0, 1));
        $maattype = in_array($_POST['maattype'], ['volw', 'kind', 'schoen', 'one']) ? $_POST['maattype'] : 'volw';

        if (!preg_match('/^[A-Z]$/', $letter)) {
            $result = "De letter moet een letter van A tot Z zijn.";
            include 'views/cat_proc_view.php';
            exit;
        }

        try {
            $query = "INSERT INTO category (categoryName, afdeling, letter, maattype) 
                    VALUES (:categoryName, :afdeling, :letter, :maattype)";
            $stmt = $conn->prepare($query);

            $stmt->execute([
                "categoryName" => $categoryName,
                "afdeling" => $afdeling,
                "letter" => $letter,
                "maattype" => $maattype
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
