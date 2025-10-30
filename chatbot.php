<?php
header('Content-Type: application/json');
$data = json_decode(file_get_contents('php://input'), true);
$userMessage = strtolower($data['message']);

if (strpos($userMessage, 'hello') !== false) {
    $response = 'Hi! Welcome to the Innovation & Excellence Indicators Portal. How can I assist you today?';
} elseif (strpos($userMessage, 'help') !== false) {
    $response = 'I can guide you on how to use this portal effectively. Feel free to ask about uploading documents, giving feedback, viewing your achievements, or anything else related to the portal.';
} elseif (strpos($userMessage, 'portal') !== false || strpos($userMessage, 'how') !== false || strpos($userMessage, 'work') !== false || strpos($userMessage, 'explain') !== false) {
    $response = "This portal is designed to help students and staff document and showcase their innovations and achievements in a systematic way. Here's how it works:
1. **User Registration & Login**: You register either as a student or staff member, then log in to access your personalized dashboard.
2. **Document Submission**: You can upload project documents, research papers, or achievement reports by filling out details like title, description, and category. Supported file types include PDF and Word.
3. **AI-Powered Categorization**: Once you submit a document, an AI module automatically predicts its category to organize your achievements effectively.
4. **Feedback & Likes**: Other users can view your documents, give constructive feedback, and like your submissions, helping you receive valuable community input.
5. **Achievements Dashboard**: Your dashboard displays your submitted achievements, feedback received, likes count, and progress indicators to track your innovation journey.
6. **Profile Management**: You can update your personal details, upload an avatar, and see badges or leaderboards based on your contributions.
7. **Admin Controls**: Admins can manage users, review submissions, send announcements, and monitor overall portal activity to ensure quality and engagement.

If you want detailed help on any specific feature like document upload, feedback process, or profile setup, just ask!";
} elseif (strpos($userMessage, 'submit') !== false || strpos($userMessage, 'upload') !== false) {
    $response = "To upload a document, navigate to the 'Upload Document' page after logging in. Fill in the title, description, and select the relevant category or let AI suggest one for you. Attach your document in PDF or Word format and submit. Your document will then be visible to other users for feedback and likes.";
} elseif (strpos($userMessage, 'feedback') !== false) {
    $response = "You can give feedback on documents submitted by others. Browse the document listings, open a document, and add your comments or suggestions. Feedback helps improve the quality of innovations and promotes collaboration.";
} elseif (strpos($userMessage, 'profile') !== false || strpos($userMessage, 'dashboard') !== false) {
    $response = "Your profile and dashboard show your personal details, uploaded documents, feedback received, likes count, and achievement badges. You can edit your information and track your progress over time here.";
} elseif (strpos($userMessage, 'admin') !== false) {
    $response = "Admins have access to a special control panel where they can manage users, moderate document submissions, send announcements, and view portal analytics to maintain a smooth and engaging environment.";
} else {
    $response = 'Sorry, I did not understand that. Could you please clarify or ask about a specific feature of the portal?';
}

echo json_encode(['reply' => $response]);
?>
