<?php
define('DB_HOST', 'sql111.infinityfree.com');
define('DB_NAME', 'if0_43629681_b2b');
define('DB_USER', 'if0_43629681');
define('DB_PASS', 'TU_PASSWORD_MYSQL');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die("Error de conexión a la base de datos. Revisa config/db.php");
}