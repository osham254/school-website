<?php
include 'db.php';

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $student_id = (int) ($_POST['student_id'] ?? 0);
    $amount_paid = (float) ($_POST['amount_paid'] ?? 0);
    $payment_date = $_POST['payment_date'] ?? '';
    $receipt_number = trim($_POST['receipt_number'] ?? '');

    if ($student_id <= 0 || $amount_paid <= 0 || empty($payment_date) || empty($receipt_number)) {

        $message = "Please fill in all payment details.";
        $message_type = "error";

    } else {

        $student_sql = "SELECT student_id, class FROM students WHERE student_id = ?";
        $student_stmt = mysqli_prepare($conn, $student_sql);
        mysqli_stmt_bind_param($student_stmt, "i", $student_id);
        mysqli_stmt_execute($student_stmt);

        $student_result = mysqli_stmt_get_result($student_stmt);
        $student = mysqli_fetch_assoc($student_result);

        mysqli_stmt_close($student_stmt);

        if (!$student) {

            $message = "Student not found.";
            $message_type = "error";

        } else {

            $year = (int) date('Y');

            $fee_sql = "SELECT total_fees FROM fee_structure
                        WHERE class_name = ? AND academic_year = ?";

            $fee_stmt = mysqli_prepare($conn, $fee_sql);
            mysqli_stmt_bind_param($fee_stmt, "si", $student['class'], $year);
            mysqli_stmt_execute($fee_stmt);

            $fee_result = mysqli_stmt_get_result($fee_stmt);
            $fee_data = mysqli_fetch_assoc($fee_result);

            mysqli_stmt_close($fee_stmt);

            if (!$fee_data) {

                $message = "No fee structure has been set for this student's class.";
                $message_type = "error";

            } else {

                $paid_sql = "SELECT COALESCE(SUM(amount_paid), 0) AS total_paid
                             FROM fee_payments
                             WHERE student_id = ?
                             AND YEAR(payment_date) = ?";

                $paid_stmt = mysqli_prepare($conn, $paid_sql);
                mysqli_stmt_bind_param($paid_stmt, "ii", $student_id, $year);
                mysqli_stmt_execute($paid_stmt);

                $paid_result = mysqli_stmt_get_result($paid_stmt);
                $paid_data = mysqli_fetch_assoc($paid_result);

                mysqli_stmt_close($paid_stmt);

                $balance = (float) $fee_data['total_fees'] - (float) $paid_data['total_paid'];

                $date_valid = DateTime::createFromFormat('Y-m-d', $payment_date);
                $date_valid = $date_valid && $date_valid->format('Y-m-d') === $payment_date;

                if (!$date_valid) {

                    $message = "Please enter a valid payment date.";
                    $message_type = "error";

                } elseif ($amount_paid > $balance) {

                    $message = "The payment is greater than the outstanding balance.";
                    $message_type = "error";

                } else {

                    $check_sql = "SELECT payment_id FROM fee_payments WHERE receipt_number = ?";
                    $check_stmt = mysqli_prepare($conn, $check_sql);
                    mysqli_stmt_bind_param($check_stmt, "s", $receipt_number);
                    mysqli_stmt_execute($check_stmt);

                    $check_result = mysqli_stmt_get_result($check_stmt);
                    $receipt_exists = mysqli_num_rows($check_result) > 0;

                    mysqli_stmt_close($check_stmt);

                    if ($receipt_exists) {

                        $message = "This receipt number has already been used.";
                        $message_type = "error";

                    } else {

                        $insert_sql = "INSERT INTO fee_payments
                                       (student_id, amount_paid, payment_date, receipt_number)
                                       VALUES (?, ?, ?, ?)";

                        $insert_stmt = mysqli_prepare($conn, $insert_sql);
                        mysqli_stmt_bind_param(
                            $insert_stmt,
                            "idss",
                            $student_id,
                            $amount_paid,
                            $payment_date,
                            $receipt_number
                        );

                        if (mysqli_stmt_execute($insert_stmt)) {
                            $message = "Student payment recorded successfully.";
                            $message_type = "success";
                        } else {
                            $message = "Unable to record payment. Please try again.";
                            $message_type = "error";
                        }

                        mysqli_stmt_close($insert_stmt);
                    }
                }
            }
        }
    }
}

$students_sql = "SELECT student_id, full_name, class FROM students ORDER BY full_name";
$students_result = mysqli_query($conn, $students_sql);

$year = (int) date('Y');

$records_sql = "SELECT
                    s.student_id,
                    s.full_name,
                    s.class,
                    COALESCE(f.total_fees, 0) AS total_fees,
                    COALESCE(SUM(p.amount_paid), 0) AS amount_paid
                FROM students s
                LEFT JOIN fee_structure f
                    ON s.class = f.class_name
                    AND f.academic_year = $year
                LEFT JOIN fee_payments p
                    ON s.student_id = p.student_id
                    AND YEAR(p.payment_date) = $year
                GROUP BY s.student_id, s.full_name, s.class, f.total_fees
                ORDER BY s.full_name";

$records_result = mysqli_query($conn, $records_sql);

if (!$records_result) {
    die("Unable to load fee records: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Student Fees | St. Mary's High School</title>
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
    <a href="Admin_dashboard.php">Dashboard</a>
    <a href="manage_fees.php">Manage Fees</a>
    <a href="add_results.php">Post Results</a>
    <a href="logout.php">Logout</a>
</nav>

<main class="dashboard-container">

    <section class="dashboard-section">

        <h2>Record Student Payment</h2>
        <p>Enter the payment details below.</p>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo htmlspecialchars($message_type); ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="manage_fees.php" class="form-container">

            <label for="student_id">Select Student</label>

            <select name="student_id" id="student_id" required>
                <option value="">Choose a student</option>

                <?php while ($student = mysqli_fetch_assoc($students_result)): ?>
                    <option value="<?php echo $student['student_id']; ?>"
                        <?php echo (($_POST['student_id'] ?? '') == $student['student_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($student['full_name']); ?>
                        - <?php echo htmlspecialchars($student['class']); ?>
                    </option>
                <?php endwhile; ?>

            </select>

            <label for="amount_paid">Amount Paid (KSh)</label>
            <input
                type="number"
                name="amount_paid"
                id="amount_paid"
                min="0.01"
                step="0.01"
                value="<?php echo htmlspecialchars($_POST['amount_paid'] ?? ''); ?>"
                required
            >

            <label for="payment_date">Payment Date</label>
            <input
                type="date"
                name="payment_date"
                id="payment_date"
                value="<?php echo htmlspecialchars($_POST['payment_date'] ?? date('Y-m-d')); ?>"
                required
            >

            <label for="receipt_number">Receipt Number</label>
            <input
                type="text"
                name="receipt_number"
                id="receipt_number"
                placeholder="Enter receipt number"
                value="<?php echo htmlspecialchars($_POST['receipt_number'] ?? ''); ?>"
                required
            >

            <button type="submit" class="full-btn">Record Payment</button>

        </form>

    </section>

    <section class="dashboard-section">

        <h2>Student Fee Records (<?php echo $year; ?>)</h2>

        <div class="table-container">

            <table>
                <tr>
                    <th>Student ID</th>
                    <th>Student Name</th>
                    <th>Class</th>
                    <th>Total Fees</th>
                    <th>Amount Paid</th>
                    <th>Balance</th>
                </tr>

                <?php if (mysqli_num_rows($records_result) > 0): ?>

                    <?php while ($record = mysqli_fetch_assoc($records_result)): ?>

                        <?php
                        $balance = (float) $record['total_fees'] - (float) $record['amount_paid'];
                        ?>

                        <tr>
                            <td><?php echo htmlspecialchars($record['student_id']); ?></td>
                            <td><?php echo htmlspecialchars($record['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($record['class']); ?></td>
                            <td>KSh <?php echo number_format($record['total_fees'], 2); ?></td>
                            <td>KSh <?php echo number_format($record['amount_paid'], 2); ?></td>
                            <td>KSh <?php echo number_format(max(0, $balance), 2); ?></td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6">No student records found.</td>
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
