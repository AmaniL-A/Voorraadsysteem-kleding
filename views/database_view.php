<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Document</title>
</head>
<body>
<h1>View</h1>
<?php
    if ($rowAmount > 0) {
?> <ul>
    <?php forEach ($result as $row) { ?>
        <li>Name: <?= $row["typeName"]?><br/></li>
    <?php } ?>
</ul>
<?php } else { ?>
<p>Geen resultaten</p>
<?php } ?>
<button><a href="../add_category.php">Voeg een categorie toe!</a></button>
<button><a href="../add_newItem.php">Voeg toe!</a></button>
</body>
</html>