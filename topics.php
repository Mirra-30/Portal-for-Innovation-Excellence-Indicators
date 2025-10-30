<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
include("includes/db_connect.php");
include("includes/header.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Document - Innovation Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        .card-body {
            text-align: center;
        }
        .card-title {
            font-size: 1.5rem;
            font-weight: bold;
        }
        .card-footer {
            text-align: center;
        }
        .btn-link {
            color: #007bff;
            text-decoration: none;
        }
        .btn-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <h2 class="text-center mb-4">Choose a Document Type to Submit</h2>

        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php
            $document_types = [
                "Research_Paper" => "Submit your research papers related to innovation and excellence indicators.",
                "Certificate" => "Upload certificates from conferences, workshops, and other relevant certifications.",
                
                "Project_Report" => "Upload reports for projects you have worked on or are managing.",
                "Workshop_Materials" => "Submit any materials from workshops you have conducted or participated in.",
                "Publication" => "Upload papers or articles you have published in journals or conferences.",
                "Research_Data" => "Submit data collected during your research projects or experiments."
            ];

            foreach ($document_types as $type => $description) {
                echo '
                <div class="col">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h5 class="card-title">'.str_replace("_", " ", $type).'</h5>
                            <p class="card-text">'.$description.'</p>
                            <a href="submit_indicator.php?type='.$type.'" class="btn btn-primary">Submit '.str_replace("_", " ", $type).'</a>
                        </div>
                        <div class="card-footer">
                            <small class="text-muted">Click above to upload your document.</small>
                        </div>
                    </div>
                </div>';
            }
            ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
</body>
</html>
