<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require 'vendor/autoload.php';
include("includes/db_connect.php"); 
include("includes/header.php");
$collection = $client->innovation_portal->users;
$userId = $_SESSION['user_id'];
$documentsCollection = $client->innovation_portal->documents;
try {
    $user = $collection->findOne(['_id' => new MongoDB\BSON\ObjectId($userId)]);
} catch (Exception $e) {
    echo "Invalid user ID.";
    exit();
}

if (!$user) {
    echo "User not found.";
    exit();
}
$profileFields = ['full_name', 'phone', 'address']; 
$missingFields = [];
foreach ($profileFields as $field) {
    if (empty($user[$field]) || trim($user[$field]) === '') {
        $missingFields[] = ucfirst(str_replace('_', ' ', $field));
    }
}

$profileFields = ['full_name', 'phone', 'address', 'avatar_url'];
$filledFields = 0;

foreach ($profileFields as $field) {
    if (!empty($user[$field]) && trim($user[$field]) !== '') {
        $filledFields++;
    }
}

$totalFields = count($profileFields);
$achievementsPercent = round(($filledFields / $totalFields) * 100);
 
if (!empty($user['last_login'])) {
    $lastLogin = date('M d, Y H:i', strtotime(trim($user['last_login'])));
} else {
    $lastLogin = 'N/A';
}

$documentsSubmitted = $documentsCollection->countDocuments(['submitted_by' => $user['_id']]);


// Role badge colors
$roleColors = [
    'admin' => 'danger',
    'staff' => 'primary',
    'student' => 'success',
];
$role = strtolower($user['role'] ?? 'student');
$roleBadgeColor = $roleColors[$role] ?? 'secondary';

// Show flash message from session
function showAlert($type, $msg) {
    return "<div class='alert alert-$type alert-dismissible fade show' role='alert'>
        $msg
        <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
    </div>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Profile</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
    body {
        background-color: var(--bs-body-bg, #f4f6f9);
        transition: background-color 0.3s ease;
    }
    .profile-card {
        background: var(--bs-white, #fff);
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 0 12px rgba(0,0,0,0.1);
        transition: box-shadow 0.3s ease;
    }
    .profile-card:hover {
        box-shadow: 0 0 20px rgba(0,0,0,0.15);
    }
    .avatar {
        width: 140px;
        height: 140px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #dee2e6;
        transition: border-color 0.3s ease;
    }
    .avatar:hover {
        border-color: #0d6efd;
    }
    .form-label {
        font-weight: 600;
    }
    .nav-tabs .nav-link {
        font-weight: 600;
        transition: background-color 0.3s ease;
    }
    .nav-tabs .nav-link:hover {
        background-color: #e9ecef;
        border-radius: 0.375rem;
    }
    /* Dark mode */
    body.dark-mode {
        --bs-body-bg: #121212;
        background-color: #121212 !important;
        color: #e0e0e0 !important;
    }
    body.dark-mode .profile-card {
        background: #1e1e1e;
        box-shadow: 0 0 20px rgba(255,255,255,0.1);
    }
    body.dark-mode .form-control, body.dark-mode textarea {
        background-color: #2c2c2c;
        color: #e0e0e0;
        border-color: #444;
    }
    body.dark-mode .form-control:focus, body.dark-mode textarea:focus {
        background-color: #3a3a3a;
        border-color: #0d6efd;
        color: #fff;
    }
    body.dark-mode .nav-tabs .nav-link.active {
        background-color: #0d6efd;
        color: #fff;
    }
    body.dark-mode .nav-tabs .nav-link:hover {
        background-color: #0b5ed7;
        color: #fff;
    }
    .badge-role {
        font-size: 0.9rem;
        padding: 0.4em 0.75em;
        border-radius: 15px;
    }
    .btn-icon {
        display: inline-flex;
        align-items: center;
        gap: 0.4em;
    }
</style>
</head>
<body>

<div class="container py-5">
    <?php if (!empty($missingFields)) : ?>
    <div class="alert alert-info mt-3">
        <strong>Tip:</strong> Complete your profile by adding: <?php echo implode(', ', $missingFields); ?>.
    </div>
<?php endif; ?>

    <?php
    if (isset($_SESSION['message'])) {
        echo showAlert('success', $_SESSION['message']);
        unset($_SESSION['message']);
    }
    if (isset($_SESSION['error'])) {
        echo showAlert('danger', $_SESSION['error']);
        unset($_SESSION['error']);
    }
    ?>

    

    <div class="profile-card">
        <div class="row g-4">
            <div class="col-md-4 text-center">
                <img src="<?php echo htmlspecialchars($user['avatar_url'] ?? 'https://via.placeholder.com/140'); ?>" 
                    id="avatarPreview" 
                    class="avatar mb-3" alt="Avatar">

                <h5>
                    <?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?>
                    <span class="badge badge-role bg-<?php echo $roleBadgeColor; ?> text-white ms-2 text-capitalize">
                        <?php echo htmlspecialchars($user['role'] ?? 'student'); ?>
                    </span>
                </h5>
                <p class="text-muted"><?php echo htmlspecialchars($user['email'] ?? ''); ?></p>

                <div class="mt-4">
                    <h6>Profile Completion</h6>
                    <div class="progress" style="height: 20px;">
                        <div class="progress-bar bg-success progress-bar-striped progress-bar-animated" 
                            role="progressbar" style="width: <?php echo $achievementsPercent; ?>%;" 
                            aria-valuenow="<?php echo $achievementsPercent; ?>" aria-valuemin="0" aria-valuemax="100">
                            <?php echo $achievementsPercent; ?>%
                        </div>
                    </div>
                    <small class="text-muted">Progress towards excellence</small>
                </div>
            </div>

            <div class="col-md-8">
                <!-- Tabs -->
                <ul class="nav nav-tabs mb-4" id="profileTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab" aria-controls="info" aria-selected="true">
                            <i class="fa-solid fa-user"></i> Profile Info
                        </button>
                    </li>
                   
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button" role="tab" aria-controls="security" aria-selected="false">
                            <i class="fa-solid fa-lock"></i> Security
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="profileTabsContent">
                    <!-- Profile Info Tab -->
                    <div class="tab-pane fade show active" id="info" role="tabpanel" aria-labelledby="info-tab">
                        <form id="profileForm" method="POST" action="update_profile.php" enctype="multipart/form-data" novalidate>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="full_name" class="form-label">Full Name</label>
                                    <input type="text" id="full_name" name="full_name" class="form-control" 
                                        value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                                    <div class="invalid-feedback">Please enter your full name.</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" id="username" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" id="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">Phone</label>
                                    <input type="text" id="phone" name="phone" class="form-control" 
                                        value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                </div>
                                <div class="col-12">
                                    <label for="address" class="form-label">Address</label>
                                    <textarea id="address" name="address" class="form-control" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-12">
                                    <label for="avatar" class="form-label">Upload Image</label>
                                    <input type="file" id="avatar" name="avatar" accept="image/*" class="form-control">
                                    <small class="text-muted">Leave blank to keep current image.</small>
                                </div>
                            </div>

                            <div class="mt-4 d-flex justify-content-center gap-3">
                                <button type="button" class="btn btn-success btn-icon" data-bs-toggle="modal" data-bs-target="#confirmUpdateModal">
                                    <i class="fa-solid fa-check"></i> Update Profile
                                </button>
                                
                            </div>

                            <!-- Confirm Update Modal -->
                            <div class="modal fade" id="confirmUpdateModal" tabindex="-1" aria-labelledby="confirmUpdateModalLabel" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="confirmUpdateModalLabel">Confirm Update</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            Are you sure you want to update your profile details?
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-success">Yes, Update</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Security Tab -->
                    <div class="tab-pane fade" id="security" role="tabpanel" aria-labelledby="security-tab">
                        <form action="change_password.php" method="POST" id="changePasswordForm" novalidate>
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" name="current_password" id="current_password" class="form-control" required>
                                <div class="invalid-feedback">Please enter your current password.</div>
                            </div>
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" name="new_password" id="new_password" class="form-control" required minlength="6">
                                <div class="invalid-feedback">New password must be at least 6 characters.</div>
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                                <div class="invalid-feedback" id="confirmPasswordFeedback">Passwords must match.</div>
                            </div>
                            <div class="d-flex justify-content-center">
                                <button type="submit" class="btn btn-primary btn-icon"><i class="fa-solid fa-lock"></i> Update Password</button>
                            </div>
                        </form>
                    </div>
                </div> 
            </div> 
        </div> 
    </div> 
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    
    const avatarInput = document.getElementById('avatar');
    const avatarPreview = document.getElementById('avatarPreview');

    avatarInput.addEventListener('change', () => {
        const file = avatarInput.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = e => avatarPreview.src = e.target.result;
            reader.readAsDataURL(file);
        }
    });
    (function () {
        'use strict';
        const form = document.getElementById('profileForm');
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    })();
    (function () {
        const form = document.getElementById('changePasswordForm');
        form.addEventListener('submit', function(event) {
            const newPassword = document.getElementById('new_password');
            const confirmPassword = document.getElementById('confirm_password');
            let valid = true;

            if (newPassword.value.length < 6) {
                newPassword.classList.add('is-invalid');
                valid = false;
            } else {
                newPassword.classList.remove('is-invalid');
            }

            if (confirmPassword.value !== newPassword.value || confirmPassword.value === '') {
                confirmPassword.classList.add('is-invalid');
                valid = false;
            } else {
                confirmPassword.classList.remove('is-invalid');
            }

            if (!valid) {
                event.preventDefault();
                event.stopPropagation();
            }
        });
    })();
</script>

</body>
</html>
