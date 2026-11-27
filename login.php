<?php
include 'db.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {

        $error = "Please enter your email and password.";

    } else {

        $sql = "SELECT user_id, username, password, role
                FROM users
                WHERE username = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            die("Database error: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {

            $role = strtolower(trim($user['role']));


            if ($role === 'admin' || $role === 'student') {

    
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $role;

                if ($role === 'admin') {
                    header("Location: Admin_dashboard.php");
                    exit();

                } elseif ($role === 'student') {
                    header("Location: student_dashboard.php");
                    exit();
                }

            } else {

                $error = "Your account role is not recognised.";

            }

        } else {

            $error = "Invalid email or password.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | St. Mary's High School</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<header>
    <div class="school-name">
        <h1>ST. MARY'S HIGH SCHOOL</h1>
        <p>Education, Discipline and Excellence</p>
    </div>
</header>

<div class="form-container">

    <h2>Login to Your Account</h2>

    <p class="subtitle">
        Access the St. Mary's High School Management System
    </p>

    <?php if (!empty($error)): ?>
        <div class="message error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php">

        <label for="email">Email Address</label>

        <input
            type="email"
            id="email"
            name="email"
            placeholder="Enter your email address"
            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
            required
        >

        <label for="password">Password</label>

        <input
            type="password"
            id="password"
            name="password"
            placeholder="Enter your password"
            required
        >

        <button type="submit" class="full-btn">
            Login
        </button>

    </form>

    <div class="form-footer">
        <p>Do not have an account?</p>
        <a href="register.php">Register as a student</a>
    </div>

    <div class="form-footer">
        <a href="index.php">Back to Home</a>
    </div>

</div>

<footer>
    <p>&copy; 2026 St. Mary's High School. All Rights Reserved.</p>
    <p>Education, Discipline and Excellence</p>
</footer>

</body>
</html>
