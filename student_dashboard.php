
<?php
include 'db.php';

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'student'
) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

$sql = "SELECT * FROM students WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$student) {
    die("Student record not found. Please contact the school administrator.");
}

$student_id = (int) $student['student_id'];

$total_fees = 0;
$amount_paid = 0;
$balance = 0;

$payments = [];
$results = [];

$fee_sql = "SELECT total_fees FROM fee_structure
            WHERE class_name = ? 
            AND academic_year = YEAR(CURDATE())";

$fee_stmt = mysqli_prepare($conn, $fee_sql);
mysqli_stmt_bind_param($fee_stmt, "s", $student['class']);
mysqli_stmt_execute($fee_stmt);

$fee_result = mysqli_stmt_get_result($fee_stmt);
$fee_data = mysqli_fetch_assoc($fee_result);

if ($fee_data) {
    $total_fees = (float) $fee_data['total_fees'];
}

mysqli_stmt_close($fee_stmt);

$payment_sql = "SELECT COALESCE(SUM(amount_paid), 0) AS amount_paid
                FROM fee_payments
                WHERE student_id = ?";

$payment_stmt = mysqli_prepare($conn, $payment_sql);
mysqli_stmt_bind_param($payment_stmt, "i", $student_id);
mysqli_stmt_execute($payment_stmt);

$payment_result = mysqli_stmt_get_result($payment_stmt);
$payment_data = mysqli_fetch_assoc($payment_result);

$amount_paid = (float) $payment_data['amount_paid'];
$balance = max(0, $total_fees - $amount_paid);

mysqli_stmt_close($payment_stmt);

$payments_sql = "SELECT * FROM fee_payments
                 WHERE student_id = ?
                 ORDER BY payment_date DESC
                 LIMIT 5";

$payments_stmt = mysqli_prepare($conn, $payments_sql);
mysqli_stmt_bind_param($payments_stmt, "i", $student_id);
mysqli_stmt_execute($payments_stmt);

$payments_result = mysqli_stmt_get_result($payments_stmt);

while ($payment = mysqli_fetch_assoc($payments_result)) {
    $payments[] = $payment;
}

mysqli_stmt_close($payments_stmt);

$results_sql = "SELECT * FROM results
                WHERE student_id = ?
                ORDER BY academic_year DESC, term DESC";

$results_stmt = mysqli_prepare($conn, $results_sql);
mysqli_stmt_bind_param($results_stmt, "i", $student_id);
mysqli_stmt_execute($results_stmt);

$results_result = mysqli_stmt_get_result($results_stmt);

while ($row = mysqli_fetch_assoc($results_result)) {
    $results[] = $row;
}

mysqli_stmt_close($results_stmt);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Portal | St. Mary's High School</title>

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
    <a href="student_dashboard.php">Dashboard</a>
    <a href="#profile">My Profile</a>
    <a href="#fees">Fee Statement</a>
    <a href="#results">Results</a>
    <a href="logout.php">Logout</a>
</nav>

<main class="dashboard-container">

    <section class="welcome-section">

        <h2>
            Welcome,
            <?php echo htmlspecialchars($student['full_name']); ?>
        </h2>

        <p>Welcome to your student and parent portal.</p>

        <span class="student-badge">Student Portal</span>

    </section>

    <section class="dashboard-cards">

        <div class="dashboard-card">
            <h3>Current Class</h3>
            <p>
                <?php echo htmlspecialchars($student['class']); ?>
            </p>
        </div>

        <div class="dashboard-card">
            <h3>Total Fees</h3>
            <p>KSh <?php echo number_format($total_fees, 2); ?></p>
        </div>

        <div class="dashboard-card">
            <h3>Amount Paid</h3>
            <p>KSh <?php echo number_format($amount_paid, 2); ?></p>
        </div>

        <div class="dashboard-card balance-card">
            <h3>Fee Balance</h3>
            <p>KSh <?php echo number_format($balance, 2); ?></p>
        </div>

    </section>

    <section class="dashboard-section" id="profile">

        <h2>My Student Information</h2>

        <div class="student-details">

            <div>
                <span>Student ID</span>
                <strong><?php echo htmlspecialchars($student['student_id']); ?></strong>
            </div>

            <div>
                <span>Full Name</span>
                <strong><?php echo htmlspecialchars($student['full_name']); ?></strong>
            </div>

            <div>
                <span>Date of Birth</span>
                <strong><?php echo htmlspecialchars($student['dob']); ?></strong>
            </div>

            <div>
                <span>Gender</span>
                <strong><?php echo htmlspecialchars($student['gender']); ?></strong>
            </div>

            <div>
                <span>Email Address</span>
                <strong><?php echo htmlspecialchars($student['email'] ?? 'N/A'); ?></strong>
            </div>

            <div>
                <span>Phone Number</span>
                <strong><?php echo htmlspecialchars($student['phone'] ?? 'N/A'); ?></strong>
            </div>

            <div>
                <span>Current Class</span>
                <strong><?php echo htmlspecialchars($student['class'] ?? 'N/A'); ?></strong>
            </div>

            <div>
                <span>Registration Date</span>
                <strong><?php echo htmlspecialchars($student['registration_date'] ?? 'N/A'); ?></strong>
            </div>

        </div>

    </section>

    <section class="dashboard-section" id="fees">

        <h2>Fee Statement</h2>

        <div class="table-container">

            <table>

                <tr>
                    <th>Description</th>
                    <th>Amount</th>
                </tr>

                <tr>
                    <td>Total School Fees</td>
                    <td>KSh <?php echo number_format($total_fees, 2); ?></td>
                </tr>

                <tr>
                    <td>Total Amount Paid</td>
                    <td>KSh <?php echo number_format($amount_paid, 2); ?></td>
                </tr>

                <tr>
                    <th>Outstanding Balance</th>
                    <th>KSh <?php echo number_format($balance, 2); ?></th>
                </tr>

            </table>

        </div>

        <h3>Recent Payments</h3>

        <div class="table-container">

            <table>

                <tr>
                    <th>Payment Date</th>
                    <th>Amount Paid</th>
                    <th>Receipt Number</th>
                </tr>

                <?php if (count($payments) > 0): ?>

                    <?php foreach ($payments as $payment): ?>

                        <tr>
                            <td><?php echo htmlspecialchars($payment['payment_date']); ?></td>

                            <td>
                                KSh <?php echo number_format((float)$payment['amount_paid'], 2); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($payment['receipt_number'] ?? 'N/A'); ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="3">
                            Fee payment records will be available here once posted by the school administration.
                        </td>
                    </tr>

                <?php endif; ?>

            </table>

        </div>

    </section>

    <section class="dashboard-section" id="results">

        <h2>Examination Results</h2>

        <div class="table-container">

            <table>

                <tr>
                    <th>Subject</th>
                    <th>Marks</th>
                    <th>Term</th>
                    <th>Academic Year</th>
                </tr>

                <?php if (count($results) > 0): ?>

                    <?php foreach ($results as $row): ?>

                        <tr>
                            <td><?php echo htmlspecialchars($row['subject']); ?></td>

                            <td><?php echo htmlspecialchars($row['marks']); ?></td>

                            <td><?php echo htmlspecialchars($row['term']); ?></td>

                            <td><?php echo htmlspecialchars($row['academic_year']); ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4">
                            Examination results will be available here once they have been posted by the school administration.
                        </td>
                    </tr>

                <?php endif; ?>

            </table>

        </div>

    </section>

</main>

<footer>
    <p>&copy; 2026 St. Mary's High School. All Rights Reserved.</p>
    <p>Education, Discipline and Excellence</p>
</footer>

</body>
</html>
