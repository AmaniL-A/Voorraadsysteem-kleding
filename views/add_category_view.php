<!doctype html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nieuwe categorie</title>
</head>
<body>
<h1>Nieuwe Categorie toevoegen</h1>
<form action="/add_category_process.php" method="post">
    <label for="categoryName">Naam: </label>
    <input type="text" id="categoryName" name="categoryName" required><br/>

    <label for="afdeling">Afdeling: </label>
    <select id="afdeling" name="afdeling" required>
        <option value="Dames">Dames</option>
        <option value="Heren">Heren</option>
    </select><br/>

    <!-- De letter komt in de code van elk kledingstuk, dus hij is verplicht. -->
    <label for="letter">Letter: </label>
    <input type="text" id="letter" name="letter" maxlength="1" pattern="[A-Za-z]" required><br/>

    <label for="maattype">Maten: </label>
    <select id="maattype" name="maattype" required>
        <option value="volw">Volwassen (XS t/m XXL)</option>
        <option value="kind">Kind (maat 86 t/m 176)</option>
        <option value="schoen">Schoenmaten</option>
        <option value="one">One size</option>
    </select><br/>

    <input type="submit">
</form>
</body>
</html>
