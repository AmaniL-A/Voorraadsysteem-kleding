<?php
// Categorieen en items. Gebruikt door invoeren, voorraad, hertelling en classificaties.
require __DIR__ . '/start.php';
vereis_login();

uit([
    'categorieen' => rijen("SELECT categoryID AS id, LEFT(afdeling, 1) AS afdeling,
                                   categoryName AS naam, letter, maattype
                            FROM category ORDER BY afdeling, categoryName"),

    'items' => rijen("SELECT ct.clothingTypeID AS id, tc.categoryID AS categorie_id,
                             ct.typeName AS naam, ct.letter, ct.maattype
                      FROM clothingType ct
                      JOIN clothingType_category tc ON tc.clothingTypeID = ct.clothingTypeID
                      ORDER BY ct.typeName"),
]);
