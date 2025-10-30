<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include("includes/db_connect.php");
include("includes/header.php");

$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"];
$role = $_SESSION["role"];

$documentsCollection = $client->innovation_portal->documents;
$announcementCollection = $client->innovation_portal->announcements;
$usersCollection = $client->innovation_portal->users;

$filter = [
    'user_id' => $user_id,
    'status' => 'Approved'   
];
$options = [
    'sort' => ['submitted_at' => -1],
    'limit' => 5,
];
$cursor = $documentsCollection->find($filter, $options);
$documents = iterator_to_array($cursor);

// Helper: Get contest winners within given date range (weekly or monthly)
function getContestWinners($collection, $startDate, $minSubmissions = 3) {
    $pipeline = [
        ['$match' => ['submitted_at' => ['$gte' => $startDate]]],
        ['$group' => [
            '_id' => '$user_id',
            'count' => ['$sum' => 1]
        ]],
        ['$match' => ['count' => ['$gte' => $minSubmissions]]],
        ['$sort' => ['count' => -1]]
    ];
    return iterator_to_array($collection->aggregate($pipeline));
}

// 2. Weekly contest winner (last 7 days)
$oneWeekAgo = new MongoDB\BSON\UTCDateTime(strtotime("-7 days") * 1000);
$weeklyWinners = getContestWinners($documentsCollection, $oneWeekAgo);

$weeklyWinnerName = null;
$weeklyWinnerCount = 0;
$isWeeklyWinner = false;

if (!empty($weeklyWinners)) {
    $winnerUserId = $weeklyWinners[0]['_id'];
    $weeklyWinnerCount = $weeklyWinners[0]['count'];

    try {
        $oid = new MongoDB\BSON\ObjectId($winnerUserId);
        $winnerUser = $usersCollection->findOne(['_id' => $oid]);
    } catch (Exception $e) {
        $winnerUser = $usersCollection->findOne(['_id' => $winnerUserId]);
    }

    if ($winnerUser) {
        $weeklyWinnerName = $winnerUser['username'];
        if ($winnerUser['_id'] == new MongoDB\BSON\ObjectId($user_id)) {
            $isWeeklyWinner = true; 
        }
    }
}

// 3. Monthly contest winner (last 30 days)
$oneMonthAgo = new MongoDB\BSON\UTCDateTime(strtotime("-30 days") * 1000);
$monthlyWinners = getContestWinners($documentsCollection, $oneMonthAgo);

$monthlyWinnerName = null;
$monthlyWinnerCount = 0;
$isMonthlyWinner = false;

if (!empty($monthlyWinners)) {
    $winnerUserId = $monthlyWinners[0]['_id'];
    $monthlyWinnerCount = $monthlyWinners[0]['count'];

    try {
        $oid = new MongoDB\BSON\ObjectId($winnerUserId);
        $winnerUser = $usersCollection->findOne(['_id' => $oid]);
    } catch (Exception $e) {
        $winnerUser = $usersCollection->findOne(['_id' => $winnerUserId]);
    }

    if ($winnerUser) {
        $monthlyWinnerName = $winnerUser['username'];
        if ($winnerUser['_id'] == new MongoDB\BSON\ObjectId($user_id)) {
            $isMonthlyWinner = true; 
        }
    }
}


$announcementsCursor = $announcementCollection->find([], [
    'sort' => ['date' => -1],
    'limit' => 5
]);
$announcements = iterator_to_array($announcementsCursor);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Dashboard - Innovation Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        .card { border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .badge-star {
            color: gold;
            font-size: 24px;
            margin-left: 8px;
            vertical-align: middle;
        }
        
        .chatbox {
            position: fixed;
            bottom: 80px; 
            right: 20px;
            width: 320px;
            max-height: 450px;
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            padding: 15px;
            display: none; 
            flex-direction: column;
            z-index: 1050;
        }
        .chatbox-header {
            font-size: 20px;
            font-weight: 600;
            color: #0d6efd;
        }
        .chatbox-messages {
            flex-grow: 1;
            overflow-y: auto;
            max-height: 300px;
            padding-right: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #f8f9fa;
        }
        .chatbox-input {
            margin-top: 12px;
            display: flex;
        }
        .chatbox-input input {
            flex-grow: 1;
            padding: 10px 12px;
            border: 1px solid #ced4da;
            border-radius: 8px;
            font-size: 15px;
        }
        .chatbox-input button {
            padding: 10px 16px;
            background-color: #0d6efd;
            color: white;
            border: none;
            border-radius: 8px;
            margin-left: 8px;
            cursor: pointer;
            transition: background-color 0.2s ease-in-out;
        }
        .chatbox-input button:hover {
            background-color: #0b5ed7;
        }
        .user-message {
            text-align: right;
            background-color: #0d6efd;
            color: white;
            border-radius: 12px 12px 0 12px;
            padding: 8px 15px;
            display: inline-block;
            margin: 6px 0;
            max-width: 80%;
            word-wrap: break-word;
            font-size: 14px;
        }
        .chatbot-message {
            text-align: left;
            background-color: #e9ecef;
            color: #212529;
            border-radius: 12px 12px 12px 0;
            padding: 8px 15px;
            display: inline-block;
            margin: 6px 0;
            max-width: 80%;
            word-wrap: break-word;
            font-size: 14px;
        }
    </style>
</head>
<body class="bg-light">

<div class="container mt-5 mb-5">
    <h2 class="text-center mb-4">Welcome, <?php echo htmlspecialchars($username); ?>!
        <?php if ($isWeeklyWinner): ?>
            <span class="badge-star" title="Weekly Contest Winner!">⭐</span>
        <?php endif; ?>
        <?php if ($isMonthlyWinner): ?>
            <span class="badge-star" title="Monthly Contest Winner!">🌟</span>
        <?php endif; ?>
    </h2>

    <div class="row justify-content-center mb-4">
        <div class="col-md-8 card p-4 bg-white text-center">
            <h4>🏆 Weekly Contest Winner</h4>
            <?php if ($weeklyWinnerName): ?>
                <p class="fs-5 mb-0">
                    <strong><?php echo htmlspecialchars($weeklyWinnerName); ?></strong> with <strong><?php echo $weeklyWinnerCount; ?></strong> submissions this week!
                </p>
            <?php else: ?>
                <p class="text-muted mb-0">No winner this week (no user submitted 3 or more documents).</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="row justify-content-center mb-4">
        <div class="col-md-8 card p-4 bg-white text-center">
            <h4>🏅 Monthly Contest Winner</h4>
            <?php if ($monthlyWinnerName): ?>
                <p class="fs-5 mb-0">
                    <strong><?php echo htmlspecialchars($monthlyWinnerName); ?></strong> with <strong><?php echo $monthlyWinnerCount; ?></strong> submissions this month!
                </p>
            <?php else: ?>
                <p class="text-muted mb-0">No winner this month (no user submitted 3 or more documents).</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="row justify-content-center mb-4">
        <div class="col-md-8 card p-4 bg-white">
            <h4 class="mb-3">📢 Announcements</h4>
            <?php if (count($announcements) > 0): ?>
                <ul class="list-group">
                    <?php foreach ($announcements as $announcement): ?>
                        <li class="list-group-item">
                            <strong><?php echo htmlspecialchars($announcement['title']); ?></strong><br>
                            <small class="text-muted">
                                <?php
                                if (isset($announcement['created_at']) && $announcement['created_at'] instanceof MongoDB\BSON\UTCDateTime) {
                                    echo date('M d, Y', $announcement['created_at']->toDateTime()->getTimestamp());
                                } else if (isset($announcement['date']) && $announcement['date'] instanceof MongoDB\BSON\UTCDateTime) {
                                    echo date('M d, Y', $announcement['date']->toDateTime()->getTimestamp());
                                } else {
                                    echo "";
                                }
                                ?>
                            </small>
                            <p><?php echo nl2br(htmlspecialchars($announcement['content'] ?? '')); ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="text-muted">No announcements yet.</p>
            <?php endif; ?>
        </div>
    </div>
    <div class="row justify-content-center mb-4">
    <div class="col-md-8 card p-4 bg-white text-center">
        <h4>📅 Login Calendar - <?php echo date('F Y'); ?></h4>
        <?php
        $month = date('m');
        $year = date('Y');
        $firstDayOfMonth = strtotime("$year-$month-01");
        $daysInMonth = date('t', $firstDayOfMonth);
        $startDayOfWeek = date('w', $firstDayOfMonth); 
        $weekDays = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];

        echo '<table class="table table-bordered" style="table-layout: fixed;">';
        echo '<thead><tr>';
        foreach ($weekDays as $dayName) {
            echo "<th class='text-center'>$dayName</th>";
        }
        echo '</tr></thead><tbody><tr>';
        for ($i=0; $i < $startDayOfWeek; $i++) {
            echo '<td></td>';
        }
        for ($day=1; $day <= $daysInMonth; $day++) {
            $currentDate = "$year-$month-".str_pad($day,2,'0',STR_PAD_LEFT);
            $isToday = ($currentDate == date('Y-m-d')) ? true : false;

            $style = $isToday ? 'background-color: #0d6efd; color: white; font-weight: bold;' : '';
            echo "<td class='text-center align-middle' style='$style'>$day</td>";

            if (($day + $startDayOfWeek) % 7 == 0 && $day != $daysInMonth) {
                echo '</tr><tr>';
            }
        }
        $remainingCells = (7 - (($daysInMonth + $startDayOfWeek) % 7)) % 7;
        for ($i=0; $i < $remainingCells; $i++) {
            echo '<td></td>';
        }
        echo '</tr></tbody></table>';
        ?>
    </div>
</div>

    <div class="row justify-content-center mb-4">
        <div class="col-md-8 card p-4 bg-white">
            <h4>📂 Your Recent Approved Documents</h4>
            <?php if (count($documents) > 0): ?>
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Submitted At</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documents as $doc): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($doc['title']); ?></td>
                                <td><?php echo htmlspecialchars($doc['category'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php 
                                    if (isset($doc['submitted_at']) && $doc['submitted_at'] instanceof MongoDB\BSON\UTCDateTime) {
                                        echo date('M d, Y', $doc['submitted_at']->toDateTime()->getTimestamp());
                                    } else {
                                        echo '';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <span class="badge bg-success"><?php echo htmlspecialchars(ucfirst($doc['status'])); ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="text-muted">No approved documents found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<button id="toggleChatBtn" 
    style="position: fixed; bottom: 20px; right: 20px; background-color:#0d6efd; border:none; color:white; border-radius: 50%; width: 60px; height: 60px; font-size: 30px; cursor:pointer; z-index: 1100;"
    title="Open Chatbot">💬</button>


<div class="chatbox" id="chatbox">
    <div class="chatbox-header">Innovation Portal Chatbot</div>
    <div class="chatbox-messages" id="chatboxMessages"></div>
    <div class="chatbox-input">
        <input type="text" id="chatInput" placeholder="Type your message...">
        <button id="sendChatBtn">Send</button>
    </div>
</div>

<script>
    const toggleBtn = document.getElementById('toggleChatBtn');
    const chatbox = document.getElementById('chatbox');
    const messages = document.getElementById('chatboxMessages');
    const input = document.getElementById('chatInput');
    const sendBtn = document.getElementById('sendChatBtn');

    toggleBtn.addEventListener('click', () => {
        if (chatbox.style.display === 'flex') {
            chatbox.style.display = 'none';
        } else {
            chatbox.style.display = 'flex';
            input.focus();
        }
    });

    sendBtn.addEventListener('click', sendMessage);
    input.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            sendMessage();
        }
    });

    function appendMessage(text, sender='bot') {
        const msgDiv = document.createElement('div');
        msgDiv.className = sender === 'user' ? 'user-message' : 'chatbot-message';
        msgDiv.textContent = text;
        messages.appendChild(msgDiv);
        messages.scrollTop = messages.scrollHeight;
    }

    function sendMessage() {
        const text = input.value.trim();
        if (!text) return;
        appendMessage(text, 'user');
        input.value = '';

        fetch('chatbot.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({message: text})
        })
        .then(res => res.json())
        .then(data => {
            appendMessage(data.reply || "Sorry, I didn't understand that.");
        })
        .catch(() => {
            appendMessage("Error: Unable to get response.");
        });
    }
</script>

</body>
</html>
