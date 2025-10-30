<?php
session_start();
if (!isset($_SESSION['admin_id']) || ($_SESSION['admin_role'] ?? '') !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

include("includes/db_connect.php");
include("includes/header.php");

// Handle Approve/Reject actions
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['indicator_id']) && isset($_POST['action'])) {
    $indicator_id = intval($_POST['indicator_id']);
    $action = ($_POST['action'] === 'approve') ? 'Approved' : 'Rejected';

    $stmt = $conn->prepare("UPDATE indicators SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $action, $indicator_id);
    $stmt->execute();
}

// Fetch all indicators
$query = "
    SELECT indicators.id, users.username, title, description, category, submission_date, status
    FROM indicators
    JOIN users ON indicators.user_id = users.id
    ORDER BY submission_date DESC
";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Admin - Manage Indicators</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .card { border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .status-approved { color: green; font-weight: bold; }
        .status-rejected { color: red; font-weight: bold; }
        .status-pending { color: orange; font-weight: bold; }
    </style>
</head>
<body>
<div class="container mt-4">
    <div class="card p-4">
        <h3 class="mb-4">Admin Panel: Review Submitted Indicators</h3>

        <?php if ($result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Faculty</th>
                            <th>Title</th>
                            <th>Description</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['username']); ?></td>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
                                <td><?php echo nl2br(htmlspecialchars($row['description'])); ?></td>
                                <td><?php echo htmlspecialchars($row['category']); ?></td>
                                <td><?php echo $row['submission_date']; ?></td>
                                <td>
                                    <?php
                                    $status = $row['status'];
                                    if ($status == 'Approved') {
                                        echo "<span class='status-approved'>Approved</span>";
                                    } elseif ($status == 'Rejected') {
                                        echo "<span class='status-rejected'>Rejected</span>";
                                    } else {
                                        echo "<span class='status-pending'>Pending</span>";
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php if ($status == 'Pending'): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="indicator_id" value="<?php echo $row['id']; ?>">
                                            <button type="submit" name="action" value="approve" class="btn btn-success btn-sm">Approve</button>
                                            <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm">Reject</button>
                                        </form>
                                    <?php else: ?>
                                        <em>No action needed</em>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">No indicators have been submitted yet.</div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
