<?php
require __DIR__ . '/config.php';   // load the settings

// Options: how PDO should behave
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // stop and report if SQL fails
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // give rows as ["title" => "..."]
];

try {
    // Open ONE connection and keep it in $pdo
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log($e->getMessage());                      // save the real error privately
    exit('Something went wrong. Please try again.');  // show visitors a safe message
}