<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
require 'vendor/autoload.php';
$client = new MongoDB\Client("mongodb://localhost:27017");
$db = $client->innovation_portal;

$type = isset($_GET['type']) ? htmlspecialchars($_GET['type']) : "Document";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submit <?= htmlspecialchars($type) ?> - Innovation Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f4f6f9;
        }
        .form-section {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .chat-float {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #0d6efd;
            color: white;
            border-radius: 50%;
            width: 56px;
            height: 56px;
            font-size: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 1050;
        }
        .offcanvas-header .btn-close {
            margin: 0;
        }
    </style>
</head>
<body>

 <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #212529;" mb-4>

    <div class="container">
        <a class="navbar-brand" href="#">Innovation Portal</a>
        <span class="badge bg-light text-dark ms-auto"><?= $_SESSION['username'] ?></span>
    </div>
</nav>
<div class="container">
    <div class="form-section">
    <a href="topics.php" class="btn btn-secondary mb-3">
        <i class="bi bi-arrow-left"></i> Go Back
    </a>
        <h3 class="mb-4"><i class="bi bi-upload"></i> Submit: <span class="text-primary"><?= htmlspecialchars($type) ?></span></h3>

        <form action="handle_upload.php" method="POST" enctype="multipart/form-data" onsubmit="return fillCategory()">
            <input type="hidden" name="document_type" value="<?= htmlspecialchars($type) ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="title" class="form-label">Document Title</label>
                    <input type="text" class="form-control" name="title" id="title" placeholder="e.g., AI-powered Innovation" required>
                </div>
                <div class="col-md-6">
                    <label for="file" class="form-label">Upload File <span class="badge bg-info">PDF/DOC</span></label>
                    <input type="file" class="form-control" name="file" id="file" accept=".pdf,.doc,.docx" required>
                </div>
                
                <div class="col-12">
                    <label for="description" class="form-label">Short Description</label>
                    <textarea class="form-control" name="description" id="description" rows="3" placeholder="Brief description about the document..." required></textarea>
                </div>
                <div class="col-md-12">
    <label for="video" class="form-label">Optional Video Upload <span class="badge bg-warning text-dark">MP4</span></label>
    <input type="file" class="form-control" name="video" id="video" accept="video/mp4">
    <small class="text-muted">You can upload a short demo or explanation video.</small>
</div>

                <div class="col-md-8">
    <label for="category" class="form-label">Predicted / Manual Category</label>
    <input type="text" class="form-control" name="predicted_category" id="category"
           placeholder="Let AI predict or enter manually">
    <small class="form-text text-muted">AI will suggest a category, but you can change it manually.</small>
</div>

                <div class="col-md-4 d-flex align-items-end">
                    <button type="button" class="btn btn-outline-secondary w-100" onclick="predictCategory()">
                        <i class="bi bi-stars"></i> Predict Category
                    </button>
                </div>
            </div>

            <div class="text-end mt-4">
                <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-send-check"></i> Submit Document</button>
            </div>
        </form>
    </div>

    <div class="accordion mt-4" id="helpAccordion">
        <div class="accordion-item">
            <h2 class="accordion-header" id="helpHeading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#helpCollapse">
                    Need Help?
                </button>
            </h2>
            <div id="helpCollapse" class="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                <div class="accordion-body">
                    - Use proper file names.<br>
                    - Description should be concise and relevant.<br>
                    - Let the AI suggest the category based on your input!
                </div>
            </div>
        </div>
    </div>
</div>

<div class="chat-float" data-bs-toggle="offcanvas" data-bs-target="#aiAssistant" title="Ask AI">
    <i class="bi bi-chat-dots-fill"></i>
</div>
<div class="offcanvas offcanvas-end" tabindex="-1" id="aiAssistant">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title"><i class="bi bi-robot"></i> AI Assistant</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
        <div class="flex-grow-1 border rounded p-3 mb-3 bg-light" id="chatBox" style="overflow-y:auto; height: 300px;">
            <div class="text-muted small">👋 Hi! Ask for title suggestions, summaries or categories.</div>
        </div>
        <div class="input-group">
            <input type="text" id="userInput" class="form-control" placeholder="e.g., Suggest a title...">
            <button class="btn btn-primary" onclick="askAI()"><i class="bi bi-send"></i></button>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function predictCategory() {
        const title = document.getElementById('title').value.trim();
        const desc = document.getElementById('description').value.trim();
        const categoryInput = document.getElementById('category');

        if (!title || !desc) {
            alert("Please enter both title and description.");
            return;
        }

        fetch(`predict_category.php?title=${encodeURIComponent(title)}&description=${encodeURIComponent(desc)}`)
            .then(response => response.text())
            .then(data => {
                categoryInput.value = data;
            })
            .catch(error => {
                categoryInput.value = "Prediction failed";
                console.error(error);
            });
    }

    function fillCategory() {
        const category = document.getElementById('category').value.trim();
        if (!category) {
            predictCategory();
            alert("Predicting category... please submit again.");
            return false;
        }
        return true;
    }

    function askAI() {
        const input = document.getElementById('userInput');
        const chatBox = document.getElementById('chatBox');
        const userMsg = input.value.trim();
        if (!userMsg) return;

        chatBox.innerHTML += `<div class='text-end text-primary fw-bold mb-2'>${userMsg}</div>`;
        input.value = '';

        setTimeout(() => {
            let response = "I'm thinking...";
            const msg = userMsg.toLowerCase();

            if (msg.includes('title')) {
                response = "💡 Suggested Title: 'Leveraging AI to Foster Innovation in Higher Education'.";
            } else if (msg.includes('summary')) {
                response = "📝 Summary: This document outlines the role of AI in driving academic and industrial innovation.";
            } else if (msg.includes('category')) {
                response = "📂 Suggested Category: Research Paper or Innovation Proposal.";
            } else {
                response = "🤖 I can help with titles, summaries, or category suggestions!";
            }

            chatBox.innerHTML += `<div class='text-start text-success mb-2'>${response}</div>`;
            chatBox.scrollTop = chatBox.scrollHeight;
        }, 800);
    }
</script>

</body>
</html>
