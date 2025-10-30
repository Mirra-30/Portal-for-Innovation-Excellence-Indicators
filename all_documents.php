<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include("includes/db_connect.php");  
include("includes/header.php");

$user_id = $_SESSION["user_id"];
$user_role = $_SESSION["role"] ?? 'user';

$documentsCollection = $client->innovation_portal->documents;
$usersCollection = $client->innovation_portal->users;

$filter = ($user_role === 'admin') ? [] : ['status' => 'Approved'];

$allDocsCursor = $documentsCollection->find($filter, ['sort' => ['submitted_at' => -1]]);
$allDocs = iterator_to_array($allDocsCursor);

$documentTypes = ["Research Paper", "Certificate", "Project Report", "Workshop Material", "Publications", "Research Data"];
$docsByType = [];

foreach ($allDocs as $doc) {
    $typeRaw = $doc['type'] ?? 'Others';
    $type = str_replace('_', ' ', $typeRaw);

    if (!in_array($type, $documentTypes)) {
        $documentTypes[] = $type;
    }

    if (!isset($docsByType[$type])) {
        $docsByType[$type] = [];
    }

    if (count($docsByType[$type]) < 3) {
        $uploaderName = "Unknown User";

        if (!empty($doc['user_id'])) {
            $userDoc = $usersCollection->findOne(['_id' => $doc['user_id']]);
            if ($userDoc && isset($userDoc['full_name'])) {
                $uploaderName = $userDoc['full_name'];
            }
        }
        
        $doc['uploader_name'] = $uploaderName;
        $docsByType[$type][] = $doc;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>All Documents - Innovation Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background: #F9FAFB;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #374151;
        }

        .doc-type-card {
            margin-bottom: 1.8rem;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.06);
            padding: 25px;
            background: #fff;
            transition: box-shadow 0.3s ease;
        }
        .doc-type-card:hover {
            box-shadow: 0 6px 20px rgba(0,0,0,0.12);
        }

        .list-group-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            border-radius: 10px;
            padding: 15px 20px;
            transition: background-color 0.25s ease;
            background-color: #F1F5F9;
        }
        .list-group-item:hover {
            background-color: #EEF2FF;
        }

        .doc-info {
            max-width: 60%;
            overflow-wrap: break-word;
        }

        #searchInput {
            max-width: 400px;
            margin: 0 auto 2rem auto;
            box-shadow: 0 2px 10px rgba(99, 102, 241, 0.15);
            border-radius: 30px;
            border: 1.5px solid #6366F1;
        }
        video {
    max-width: 100%;
    height: auto;
    margin-bottom: 10px;
}

 
        .like-btn {
            font-weight: 600;
            color: #4F46E5;
            border: 1.8px solid #4F46E5;
            background-color: transparent;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            user-select: none;
            padding: 0.25rem 0.6rem;
            border-radius: 0.375rem;
            font-size: 0.9rem;
        }

        .like-btn:hover {
            background-color: #4F46E5;
            color: white;
        }

        .like-btn.liked {
            background-color: #4F46E5;
            color: white;
            animation: thumb-pop 0.4s forwards;
        }

        @keyframes thumb-pop {
            0% { transform: scale(1); }
            50% { transform: scale(1.5) rotate(10deg); }
            100% { transform: scale(1) rotate(0deg); }
        }

        .like-btn .bi-hand-thumbs-up {
            font-size: 1.2rem;
        }

        /* Feedback input and button */
        .feedback-input {
            max-width: 230px;
            border-radius: 30px;
            border: 1.5px solid #CBD5E1;
            padding-left: 15px;
            height: 36px;
            transition: border-color 0.3s ease;
        }
        .feedback-input:focus {
            border-color: #4F46E5;
            box-shadow: 0 0 5px #4F46E5;
            outline: none;
        }

        .feedback-submit-btn {
            border-radius: 30px;
            height: 36px;
            font-size: 0.85rem;
            background-color: #6366F1;
            color: white;
            border: none;
            transition: background-color 0.3s ease;
        }
        .feedback-submit-btn:hover {
            background-color: #4F46E5;
        }

        /* Feedback list styling */
        .feedback-list {
            width: 100%;
            margin-top: 0.5rem;
            font-size: 0.85rem;
            color: #475569;
            max-height: 100px;
            overflow-y: auto;
            padding-left: 15px;
            border-left: 3px solid #4F46E5;
        }
        .feedback-list div {
            margin-bottom: 6px;
        }
        @media (max-width: 576px) {
            .doc-info {
                max-width: 100%;
            }
            .list-group-item {
                flex-direction: column;
                align-items: flex-start;
            }
        }

    </style>
</head>
<body>

<div class="container mt-5 mb-5">
    <h2 class="mb-4 text-center fw-bold text-success">All Documents</h2>

    <input type="text" id="searchInput" class="form-control shadow-sm" placeholder="Search documents by title or uploader...">

    <?php foreach ($documentTypes as $type): ?>
        <div class="doc-type-card" data-type="<?php echo htmlspecialchars(strtolower($type)); ?>">
            <h4 class="text-success fw-semibold mb-3"><?php echo htmlspecialchars($type); ?></h4>

            <?php if (!empty($docsByType[$type])): ?>
                <div class="list-group">
                    <?php foreach ($docsByType[$type] as $doc): 
                        $docDate = isset($doc['submitted_at']) && $doc['submitted_at'] instanceof MongoDB\BSON\UTCDateTime
                            ? date('M d, Y', $doc['submitted_at']->toDateTime()->getTimestamp())
                            : 'Unknown date';
                        $docIdStr = (string)$doc['_id'];
                    ?>
                        <div class="list-group-item">
                            <div class="doc-info">
                                <strong class="fs-5"><?php echo htmlspecialchars($doc['title'] ?? $doc['filename'] ?? 'Untitled'); ?></strong><br>
                                <small class="text-muted">Submitted on <?php echo $docDate; ?> by <?php echo htmlspecialchars($doc['username']); ?></small>
                            </div>

                            <div class="d-flex align-items-center gap-2 flex-wrap">
                            <?php
$videoExtensions = ['mp4', 'webm', 'ogg'];

$filePath = $doc['file_path'] ?? '';
$videoPath = $doc['video_path'] ?? '';  

$fileExt = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$videoExt = strtolower(pathinfo($videoPath, PATHINFO_EXTENSION));

$isVideo = in_array($videoExt, $videoExtensions);
$isPDF = $fileExt === 'pdf';

$isCertificate = false;
if (isset($doc['type']) && strtolower($doc['type']) === 'certificate') {
    $isCertificate = true;
} elseif (isset($doc['category']) && strtolower($doc['category']) === 'certificate') {
    $isCertificate = true;
}
?>

<a href="<?php echo htmlspecialchars($filePath); ?>" target="_blank" class="btn btn-sm btn-success mb-2">View Document</a>

<?php if ($isVideo && !empty($videoPath)): ?>
    <video width="320" height="240" controls class="rounded shadow-sm mb-2 d-block">
        <source src="<?php echo htmlspecialchars($videoPath); ?>" type="video/<?php echo $videoExt; ?>">
        Your browser does not support the video tag.
    </video>
<?php endif; ?>

<?php if ($isPDF && $isCertificate): ?>
    <iframe src="<?php echo htmlspecialchars($filePath); ?>" width="320" height="240" class="border rounded shadow-sm mb-2"></iframe>
<?php endif; ?>
<a href="<?php echo htmlspecialchars($doc['file_path']); ?>" download class="btn btn-sm btn-outline-primary">
    <i class="bi bi-download"></i> Download
</a>

                                <button class="btn like-btn" data-docid="<?php echo $docIdStr; ?>" aria-label="Like">
                                    <i class="bi bi-hand-thumbs-up"></i> Like (<span id="like-count-<?php echo $docIdStr; ?>">0</span>)
                                </button>

                                <input type="text" class="form-control form-control-sm feedback-input" placeholder="Your feedback" data-docid="<?php echo $docIdStr; ?>">
                                <button class="btn btn-sm btn-outline-success feedback-submit-btn" data-docid="<?php echo $docIdStr; ?>">Send</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-3 text-end">
                    <a href="documents_list.php?type=<?php echo urlencode($type); ?>" class="btn btn-sm btn-link text-success">More Details</a>
                </div>
            <?php else: ?>
                <p class="text-muted">No approved documents submitted for this type.</p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
   
    document.querySelectorAll('.like-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const docId = btn.getAttribute('data-docid');
            fetch('ajax_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: 'like',
                    document_id: docId
                })
            }).then(res => res.json()).then(data => {
                if (data.status === 'success') {
                    document.getElementById('like-count-' + docId).textContent = data.like_count;

                    // Animate the button
                    btn.classList.add('liked');
                    setTimeout(() => btn.classList.remove('liked'), 400);
                } else {
                    alert('Failed to like the document. Please try again.');
                }
            });
        });
    });

    document.querySelectorAll('.feedback-submit-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const docId = btn.getAttribute('data-docid');
            const input = document.querySelector(`.feedback-input[data-docid="${docId}"]`);
            const feedback = input.value.trim();
            if (!feedback) {
                alert('Please enter feedback before sending.');
                return;
            }

            fetch('ajax_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: 'feedback',
                    document_id: docId,
                    feedback: feedback
                })
            }).then(res => res.json()).then(data => {
                if (data.status === 'success') {
                    input.value = '';
                    loadFeedback(docId);
                } else {
                    alert('Failed to send feedback. Please try again.');
                }
            });
        });
    });

    document.querySelectorAll('.like-btn').forEach(btn => {
        const docId = btn.getAttribute('data-docid');
        loadFeedback(docId);
    });

    document.getElementById('searchInput').addEventListener('input', e => {
        const query = e.target.value.toLowerCase();
        document.querySelectorAll('.doc-type-card').forEach(card => {
            let hasMatch = false;
            card.querySelectorAll('.list-group-item').forEach(item => {
                const title = item.querySelector('.doc-info strong').textContent.toLowerCase();
                const uploader = item.querySelector('.doc-info small').textContent.toLowerCase();
                if (title.includes(query) || uploader.includes(query)) {
                    item.style.display = '';
                    hasMatch = true;
                } else {
                    item.style.display = 'none';
                }
            });
            card.style.display = hasMatch ? '' : 'none';
        });
    });
});

function loadFeedback(docId) {
    fetch('ajax_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            action: 'get_likes_feedback',
            document_id: docId
        })
    }).then(res => res.json()).then(data => {
        if (data.status === 'success') {
            document.getElementById('like-count-' + docId).textContent = data.likes;

            const parent = document.querySelector(`.feedback-input[data-docid="${docId}"]`).closest('.list-group-item');
            let feedbackList = parent.querySelector('.feedback-list');

            if (!feedbackList) {
                feedbackList = document.createElement('div');
                feedbackList.className = 'feedback-list mt-2';
                parent.appendChild(feedbackList);
            }

            if (data.feedback && data.feedback.length > 0) {
                feedbackList.innerHTML = '<strong class="d-block mb-1">Feedback:</strong>' +
                    data.feedback.map(fb => `<div><em>${escapeHtml(fb.user)}:</em> ${escapeHtml(fb.text)}</div>`).join('');
            } else {
                feedbackList.innerHTML = '<strong class="d-block mb-1">Feedback:</strong><div><em>No feedback yet.</em></div>';
            }
        }
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

</body>
</html>
