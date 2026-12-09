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
        // loop through categories
        forEach ($result as $row) { ?>
            <label for="<?= $row['categoryName'] ?>"><?= $row['categoryName'] ?></label>
            <input type="radio" id="<?= $row['categoryName'] ?>" name="category" value="<?= $row['categoryName'] ?>" onclick='show("<?= $row['categoryName'] ?>")'><br/>
            <!-- Loop through types -->
            <div id="<?= $row['categoryName'] ?>Options" class="types" style="display: none">
                <p>Types</p>
                <?php foreach ($typeResult as $typeResultRow) {
                    if ($row['categoryID'] == $catyResult['clothingTypeID']) {?>
                    <b><label for="<?= $typeResultRow['typeName'] ?>"><?= $typeResultRow['typeName']?></label></b>
                        <input type="radio" id="<?= $typeResultRow['typeName'] ?>" name="type" value="<?= $typeResultRow['typeName'] ?>"><br/>
                <?php
                }
                }
                ?>
                <p>---</p>
            </div>
            <?php }
        } else { ?>
        <p>Geen resultaten</p>
    <?php } ?>
    <input type="submit">
</form>
<script>
    // its supposed to show/hide types but it doesnt hide
    function show(a){
        if (document.getElementById(a).checked){
            document.getElementById(a + "Options").style.display = 'block';
        } else {
            document.getElementById(a + "Options").style.display = 'none';
        }
    }
</script>
</body>
</html>