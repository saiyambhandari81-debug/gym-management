<?php
try {
    new PDO('mysql:host=127.0.0.1;dbname=fitlife_gym;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo "DB_OK\n";
} catch (Throwable $e) {
    echo "DB_FAIL: " . $e->getMessage() . "\n";
    exit(1);
}
