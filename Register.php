<?php
include 'db.php';

$message = "";
$message_type = "";

if (isset($_POST['register'])) {

$name = trim($_POST['student_name']);
$dob = $_POST['birth_date'];
$gender = $_POST['gender'];
$email = trim($_POST['email_address']);
$phone = trim($_POST['contact_number']);
$class = $_POST['class_name'];
$password = $_POST['password'];

if (strlen($password) < 8) {
$message = "Password must contain at least 8 characters.";
$message_type = "error";
} else {

$hashed_password = password_hash($password, PASSWORD_DEFAULT);

mysqli_begin_transaction($conn);

try {

$sql = "INSERT INTO users (username, password, role)
        VALUES (?, ?, 'student')";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ss", $email, $hashed_password);
mysqli_stmt_execute($stmt);

$user_id = mysqli_insert_id($conn);

$sql2 = "INSERT INTO students
        (user_id, full_name, dob, gender, email, phone, class, registration_date)
        VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE())";

$stmt2 = mysqli_prepare($conn, $sql2);

mysqli_stmt_bind_param(
    $stmt2,
    "issssss",
    $user_id,
    $name,
    $dob,
    $gender,
    $email,
    $phone,
    $class
);

mysqli_stmt_execute($stmt2);

mysqli_commit($conn);

$message = "Registration successful! You can now login.";
$message_type = "success";

} catch (mysqli_sql_exception $e) {

mysqli_rollback($conn);

if ($e->getCode() == 1062) {
    $message = "This email address is already registered.";
} else {
    $message = "Registration failed. Please check your details.";
}

$message_type = "error";
}
}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Registration | St. Mary's High School</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
<div class="school-name">
<h1>ST. MARY'S HIGH SCHOOL</h1>
<p>Education, Discipline and Excellence</p>
</div>
</header>

<nav>
<a href="index.php">Home</a>
<a href="login.php">Login</a>
</nav>

<main>
<div class="form-container">

<h2>Student Registration</h2>
<p class="subtitle">Fill in the details below to register</p>

<?php if ($message != ""): ?>
<p class="message <?php echo htmlspecialchars($message_type); ?>">
    <?php echo htmlspecialchars($message); ?>
</p>
<?php endif; ?>

<form method="POST" action="">

<label for="student_name">Full Name</label>
<input type="text" id="student_name" name="student_name"
        placeholder="Enter full name" required>

<label for="birth_date">Date of Birth</label>
<input type="date" id="birth_date" name="birth_date" required>

<label for="gender">Gender</label>
<select id="gender" name="gender" required>
    <option value="">Select Gender</option>
    <option value="Male">Male</option>
    <option value="Female">Female</option>
</select>

<label for="email_address">Email Address</label>
<input type="email" id="email_address" name="email_address"
        placeholder="Enter email address" required>

<label for="contact_number">Phone Number</label>
<input type="tel" id="contact_number" name="contact_number"
        placeholder="Enter phone number" required>

<label for="class_name">Class</label>
<select id="class_name" name="class_name" required>
    <option value="">Select Class</option>
    <option value="Form 1">Form 1</option>
    <option value="Form 2">Form 2</option>
    <option value="Form 3">Form 3</option>
    <option value="Form 4">Form 4</option>
</select>

<label for="password">Create Password</label>
<input type="password" id="password" name="password"
        placeholder="Create a password" required minlength="8">

<button type="submit" name="register" class="btn full-btn">
    Submit Registration
</button>

</form>

<p class="form-footer">
Already registered? <a href="login.php">Login here</a>
</p>

<p class="form-footer">
<a href="index.php" class="back-link">Back to Home</a>
</p>

</div>
</main>

<footer>
<p>&copy; 2026 St. Mary's High School. All Rights Reserved.</p>
<p>Education, Discipline and Excellence</p>
</footer>

</body>
</html>
