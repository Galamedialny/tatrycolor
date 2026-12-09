<?php
// Skopírujte ako includes/config.php a vyplňte. Na hostingu ho vytvára GitHub Action zo Secrets.
return [
    'db_dsn'  => 'mysql:host=localhost;dbname=tatrycolor;charset=utf8mb4',
    'db_user' => '',
    'db_pass' => '',
    // Zdroj importu (starý katalóg)
    'import_source' => 'https://produkty.tatrycolor.com',
];
