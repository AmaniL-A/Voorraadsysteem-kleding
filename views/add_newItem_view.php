<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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

    <p>Categorieën</p>
    <?php if ($rowAmount > 0) { ?>
        <?php foreach ($result as $row) {
            $catID = (int)$row['categoryID'];
            $catName = htmlspecialchars($row['categoryName']);
            ?>
            <label for="cat<?= $catID ?>"><?= $catName ?></label>
            <input type="radio" id="cat<?= $catID ?>" name="category"
                   value="<?= $catName ?>" onclick="show(<?= $catID ?>)"><br/>

            <div id="types<?= $catID ?>" class="types" style="display: none">
                <p>Types</p>
                <?php if (!empty($typesByCategory[$catID])) {
                    foreach ($typesByCategory[$catID] as $type) {
                        $typeName = htmlspecialchars($type['typeName']);
                        ?>
                        <label for="type<?= $catID ?>_<?= (int)$type['clothingTypeID'] ?>"><b><?= $typeName ?></b></label>
                        <input type="radio"
                               id="type<?= $catID ?>_<?= (int)$type['clothingTypeID'] ?>"
                               name="type" value="<?= $typeName ?>"><br/>
                    <?php }
                } else { ?>
                    <p>Geen types voor deze categorie</p>
                <?php } ?>
                <p>---</p>
            </div>
        <?php } ?>
    <?php } else { ?>
        <p>Geen resultaten</p>
    <?php } ?>

    <input type="submit">
</form>

<script>
    function show(categoryID) {
        // Hide all type lists and uncheck any type chosen in a previous category
        document.querySelectorAll('.types').forEach(function (div) {
            div.style.display = 'none';
            div.querySelectorAll('input[type=radio]').forEach(function (r) { r.checked = false; });
        });
        // Show the one that belongs to the clicked category
        document.getElementById('types' + categoryID).style.display = 'block';
    }
</script>
</body>
</html>
