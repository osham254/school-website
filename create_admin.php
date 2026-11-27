<?php
include 'db.php';

$username = "admin@stmarys.com";
$password = password_hash("Admin@12345", PASSWORD_DEFAULT);

try {
    $check = mysqli_prepare($conn, "SELECT username FROM users WHERE username = ?");
    mysqli_stmt_bind_param($check, "s", $username);
    mysqli_stmt_execute($check);
    mysqli_stmt_store_result($check);

    if (mysqli_stmt_num_rows($check) > 0) {
        echo "Administrator account already exists.";
    } else {
        $sql = "INSERT INTO users (username, password, role)
                VALUES (?, ?, 'admin')";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $username, $password);
        mysqli_stmt_execute($stmt);

        echo "Administrator account created successfully.";
    }
} catch (mysqli_sql_exception $e) {
    echo "Error: " . htmlspecialchars($e->getMessage());
}
?>
