<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include("includes/db_connect.php");
include("includes/header.php");

$user_id = $_SESSION["user_id"];
$documentsCollection = $client->innovation_portal->documents;
$filter = ['user_id' => $user_id];
$options = ['sort' => ['submitted_at' => -1]];
$cursor = $documentsCollection->find($filter, $options);
$documents = iterator_to_array($cursor);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>My Documents</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f1f4f9; }
        .card { border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        .badge-status { font-size: 0.9rem; }
    </style>
</head>
<body>
<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold">📄 My Submitted Documents</h3>
        <a href="topics.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Submit New</a>
    </div>

    <div class="card p-4">
        <?php if (count($documents) > 0): ?>
        <div class="mb-3">
            <input type="text" id="searchInput" onkeyup="filterTable()" class="form-control" placeholder="🔍 Search by Title or Category...">
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle" id="docsTable">
                <thead class="table-primary">
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Date Submitted</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($documents as $doc): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($doc['title'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($doc['category'] ?? ''); ?></td>
                        <td>
                            <?php
                            if (isset($doc['submitted_at']) && $doc['submitted_at'] instanceof MongoDB\BSON\UTCDateTime) {
                                echo date('d M Y, H:i', $doc['submitted_at']->toDateTime()->getTimestamp());
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            $status = $doc['status'] ?? 'Pending';
                            $badgeClass = 'warning';
                            $icon = 'clock';
                            if ($status === 'Approved') {
                                $badgeClass = 'success';
                                $icon = 'check-circle';
                            } elseif ($status === 'Rejected') {
                                $badgeClass = 'danger';
                                $icon = 'x-circle';
                            }
                            echo "<span class='badge bg-$badgeClass badge-status'><i class='bi bi-$icon'></i> $status</span>";
                            ?>
                        </td>
                        <td>
                            <a href="view_document.php?id=<?php echo $doc['_id']; ?>" class="btn btn-outline-info btn-sm">
                                <i class="bi bi-eye"></i> View
                            </a>
                            <a href="edit_document.php?id=<?php echo $doc['_id']; ?>" class="btn btn-warning btn-sm">
                                <i class="bi bi-pencil-square"></i> Edit
                            </a>
                            <a href="delete_document.php?id=<?php echo $doc['_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this document?')">
                                <i class="bi bi-trash"></i> Delete
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <div class="alert alert-info text-center">
                <i class="bi bi-info-circle"></i> No documents submitted yet.
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function filterTable() {
    const input = document.getElementById("searchInput").value.toLowerCase();
    const rows = document.querySelectorAll("#docsTable tbody tr");
    rows.forEach(row => {
        const title = row.cells[0].textContent.toLowerCase();
        const category = row.cells[1].textContent.toLowerCase();
        row.style.display = (title.includes(input) || category.includes(input)) ? "" : "none";
    });
}
</script>

</body>
</html>
