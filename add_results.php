<?php
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$message = "";

$students = mysqli_query($conn, "SELECT student_id, full_name, class FROM students ORDER BY full_name ASC");

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $student_id = (int) $_POST['student_id'];
    $subject = trim($_POST['subject']);
    $marks = $_POST['marks'];
    $term = $_POST['term'];
    $academic_year = (int) $_POST['academic_year'];

    if ($student_id <= 0 || $subject === "" || !is_numeric($marks) ||
        $marks < 0 || $marks > 100 || $academic_year < 2000 ||
        $academic_year > 2155) {

        $message = "Please enter valid student and examination details.";

    } else {

        $stmt = mysqli_prepare($conn,
            "INSERT INTO results (student_id, subject, marks, term, academic_year)
             VALUES (?, ?, ?, ?, ?)");

        mysqli_stmt_bind_param(
            $stmt,
            "isdsi",
            $student_id,
            $subject,
            $marks,
            $term,
            $academic_year
        );

        if (mysqli_stmt_execute($stmt)) {
            $message = "Student results have been successfully posted.";
        } else {
            $message = "Unable to save results. Please try again.";
        }

        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Post Examination Results</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<header>
    <div class="school-name">
        <h1>St Mary's High School</h1>
        <p>Examination Results Management</p>
    </div>
</header>

<nav>
    <a href="Admin_dashboard.php">Admin Dashboard</a>
    <a href="add_results.php">Post Results</a>
    <a href="logout.php">Logout</a>
</nav>

<div class="form-container">

    <h2>Post Student Results</h2>
    <p class="subtitle">Enter the student's examination performance below.</p>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo strpos($message, 'successfully') !== false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <label>Select Student</label>
        <select name="student_id" required>
            <option value="">Choose Student</option>

            <?php while ($student = mysqli_fetch_assoc($students)): ?>
                <option value="<?php echo $student['student_id']; ?>">
                    <?php echo htmlspecialchars($student['full_name'] . ' - ' . $student['class']); ?>
                </option>
            <?php endwhile; ?>

        </select>

        <label>Subject</label>
        <input type="text" name="subject" placeholder="Enter subject" required>

        <label>Marks Obtained</label>
        <input type="number" name="marks" min="0" max="100" step="0.01" placeholder="Enter marks out of 100" required>

        <label>Academic Term</label>
        <select name="term" required>
            <option value="">Select Term</option>
            <option value="Term 1">Term 1</option>
            <option value="Term 2">Term 2</option>
            <option value="Term 3">Term 3</option>
        </select>

        <label>Academic Year</label>
        <input type="number" name="academic_year" min="2000" max="2155" value="<?php echo date('Y'); ?>" required>

        <button type="submit" class="btn full-btn">Post Results</button>

    </form>

    <div class="form-footer">
        <a href="Admin_dashboard.php">Back to Dashboard</a>
    </div>

</div>

<footer>
    <p>&copy; <?php echo date('Y'); ?> St Mary's High School. All Rights Reserved.</p>
</footer>

</body>
</html>
