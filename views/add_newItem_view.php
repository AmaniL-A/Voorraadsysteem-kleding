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
<h1>Nieuwe Item toevoegen</h1>
<form action="/add_newItem_process.php" method="post">
    <p>Geslacht:</p>
    <label for="dames">Dames</label>
    <input type="radio" id="dames" name="gender" value="Dames"><br/>
    <label for="heren">Heren</label>
    <input type="radio" id="heren" name="gender" value="Heren"><br/>
    <p>Categorieeën</p>
    <?php
    if ($rowAmount > 0) {
        forEach ($result as $row) { ?>
            <label for="<?= $row['categoryName'] ?>"><?= $row['categoryName'] ?></label>
            <input type="radio" id="<?= $row['categoryName'] ?>" name="category" value="<?= $row['categoryName'] ?>"><br/>
            <?php }
        } else { ?>
        <p>Geen resultaten</p>
    <?php } ?>
    <input type="submit">
</form>
<script>
    function show(){
    <?php forEach ($result as $row) { ?>
    if (document.getElementById("<?= $row['categoryName'] ?>").checked){
        document.getElementById("<?= $row['categoryName'] ?>").style.display = visible;
    }
        <?php } ?>
    }
</script>
</body>
</html>