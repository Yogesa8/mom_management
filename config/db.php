<?php

// $host = "localhost";
// $username = "u160810462_root";
// $password = "Ankit@92555";
// $database = "u160810462_opiniontix";
// $port = 3306;

// try {
//     $conn = new mysqli(
//         $host,
//         $username,
//         $password,
//         $database,
//         $port
//     );

//     $conn->set_charset("utf8mb4");
// } catch (mysqli_sql_exception $e) {
//     error_log("Database connection error: " . $e->getMessage());
//     http_response_code(500);
//     exit("Database connection failed.");
// }

try {
    $conn = new mysqli(
        "127.0.0.1",
        "root",
        "Yogesh@123",
        "momo_manage",
        3306
    );
    // All dates are saved and read in India time on every server (Hostinger MySQL runs in UTC)
    $conn->query("SET time_zone = '+05:30'");
} catch (mysqli_sql_exception $e) {
    // Real error goes to the server error log only, never to the browser
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}
