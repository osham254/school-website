<?php
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$sql = "SELECT * FROM students ORDER BY student_id DESC";
$result = mysqli_query($conn, $sql);

$count_sql = "SELECT COUNT(*) AS total FROM students";
$count_result = mysqli_query($conn, $count_sql);
$count_data = mysqli_fetch_assoc($count_result);
$total_students = $count_data['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | St. Mary's High School</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <div class="school-name">
        <h1>ST. MARY'S HIGH SCHOOL</h1>
        <p>School Administration Portal</p>
    </div>
</header>

<nav>
    <a href="manage_fees.php">Manage Student Fees</a>
    <a href="add_results.php">Post Examination Results</a>
    <a href="Admin_dashboard.php">Dashboard</a>
    <a href="register.php">Register Student</a>
    <a href="logout.php">Logout</a>
</nav>

<main>
    <div class="form-container">
        <h2>Administrator Dashboard</h2>
        <p class="subtitle">Manage school student records</p>

        <div class="card">
            <h3>Total Registered Students</h3>
            <h2><?php echo $total_students; ?></h2>
        </div>

        <h3>Registered Students</h3>

        <div style="overflow-x:auto;">
            <table>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Class</th>
                    <th>Registration Date</th>
                </tr>

                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while ($student = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                            <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                            <td><?php echo htmlspecialchars($student['phone']); ?></td>
                            <td><?php echo htmlspecialchars($student['class']); ?></td>
                            <td><?php echo htmlspecialchars($student['registration_date']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">No students have registered yet.</td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>

        <p>
            <a href="register.php" class="btn">Register New Student</a>
        </p>
    </div>
</main>

<footer>
    <p>&copy; 2026 St. Mary's High School. All Rights Reserved.</p>
</footer>

</body>
</html>
