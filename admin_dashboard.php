<?php
session_start();
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 1 Jan 2000 00:00:00 GMT");

if (!isset($_SESSION["admin_id"]) || ($_SESSION["admin_role"] ?? '') !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

include("includes/admin_header.php");
include("includes/db_connect.php");

use MongoDB\BSON\ObjectId;

$documentsCollection = $client->innovation_portal->documents;
$allDocsCursor = $documentsCollection->find([], ['sort' => ['submitted_at' => -1]]);
$allDocs = iterator_to_array($allDocsCursor);
?>

<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary fw-bold">Admin Dashboard</h2>
        
    </div>

    <?php if (!empty($_SESSION['admin_message'])): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <?= $_SESSION['admin_message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['admin_message']); ?>
    <?php endif; ?>

    <?php if (count($allDocs) === 0): ?>
        <div class="alert alert-warning text-center py-3 fs-5">No documents found.</div>
    <?php else: ?>
        <div class="table-responsive shadow-sm rounded">
            <table class="table table-bordered align-middle table-hover mb-0">
                <thead class="table-dark text-center">
                    <tr>
                        <th>Title</th>
                        <th>User ID</th>
                        <th>Category</th>
                        <th>Submitted At</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($allDocs as $doc): 
                    $status = $doc['status'] ?? 'Pending';
                    $docIdStr = (string)$doc['_id'];
                    $fileUrl = htmlspecialchars($doc['file_path'] ?? '#');
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($doc['title'] ?? 'Untitled') ?></td>
                        <td><?= htmlspecialchars($doc['username'] ?? '') ?></td>
                        <td><?= htmlspecialchars($doc['category'] ?? '') ?></td>
                        <td>
                            <?php
                            if (isset($doc['submitted_at']) && $doc['submitted_at'] instanceof MongoDB\BSON\UTCDateTime) {
                                echo date('Y-m-d H:i:s', $doc['submitted_at']->toDateTime()->getTimestamp());
                            } else {
                                echo htmlspecialchars($doc['submitted_at'] ?? '');
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            if ($status === 'Approved') {
                                echo "<span class='badge bg-success'>Approved</span>";
                            } elseif ($status === 'Rejected') {
                                echo "<span class='badge bg-danger'>Rejected</span>";
                            } else {
                                echo "<span class='badge bg-warning text-dark'>Pending</span>";
                            }
                            ?>
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-2 flex-wrap">
                                <?php if (!empty($fileUrl) && $fileUrl !== '#'): ?>
                                    <a href="<?= $fileUrl ?>" target="_blank" class="btn btn-info btn-sm">View</a>
                                <?php else: ?>
                                    <button class="btn btn-secondary btn-sm" disabled>No file</button>
                                <?php endif; ?>

                                <?php if ($status !== 'Approved'): ?>
                                    <a href="admin_update_status.php?id=<?= $docIdStr ?>&action=approve" class="btn btn-success btn-sm">Approve</a>
                                <?php endif; ?>

                                <?php if ($status !== 'Rejected'): ?>
                                    <a href="admin_update_status.php?id=<?= $docIdStr ?>&action=reject" class="btn btn-danger btn-sm">Reject</a>
                                <?php endif; ?>

                                <a href="admin_delete_document.php?id=<?= $docIdStr ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this document?')">Delete</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include("includes/admin_footer.php"); ?>
