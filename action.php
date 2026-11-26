<?php
session_start();
require_once __DIR__ . '/db.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. CAST A VOTE
if ($action === 'vote') {
    $poll_id = isset($_POST['poll_id']) ? (int)$_POST['poll_id'] : 0;
    $option_id = isset($_POST['option_id']) ? (int)$_POST['option_id'] : 0;

    if ($poll_id <= 0 || $option_id <= 0) {
        header("Location: index.php?error=invalid_selection");
        exit;
    }

    // Initialize session voted log array if empty
    if (!isset($_SESSION['voted_polls'])) {
        $_SESSION['voted_polls'] = [];
    }

    // Security: Check if already voted
    if (isset($_SESSION['voted_polls'][$poll_id])) {
        header("Location: index.php?error=already_voted&poll_id=" . $poll_id);
        exit;
    }

    try {
        // Increment votes counter
        $stmt = $db->prepare("UPDATE options SET votes_count = votes_count + 1 WHERE id = ? AND poll_id = ?");
        $stmt->execute([$option_id, $poll_id]);

        // Save state to session
        $_SESSION['voted_polls'][$poll_id] = $option_id;

        header("Location: index.php?success=voted&poll_id=" . $poll_id);
        exit;
    } catch (PDOException $e) {
        die("Error writing vote: " . $e->getMessage());
    }
}

// 2. CREATE A NEW POLL
if ($action === 'create') {
    $question = isset($_POST['question']) ? trim($_POST['question']) : '';
    $raw_options = isset($_POST['options']) ? $_POST['options'] : [];

    if (empty($question)) {
        header("Location: index.php?error=empty_question");
        exit;
    }

    // Filter out blank options
    $options = [];
    foreach ($raw_options as $opt) {
        $trimmed = trim($opt);
        if ($trimmed !== '') {
            $options[] = $trimmed;
        }
    }

    if (count($options) < 2) {
        header("Location: index.php?error=insufficient_options");
        exit;
    }

    try {
        // Insert question
        $stmt = $db->prepare("INSERT INTO polls (question) VALUES (?)");
        $stmt->execute([$question]);
        $poll_id = $db->lastInsertId();

        // Insert choices
        $optStmt = $db->prepare("INSERT INTO options (poll_id, option_text, votes_count) VALUES (?, ?, 0)");
        foreach ($options as $optText) {
            $optStmt->execute([$poll_id, $optText]);
        }

        header("Location: index.php?success=created");
        exit;
    } catch (PDOException $e) {
        die("Error creating poll: " . $e->getMessage());
    }
}

// Redirect if invalid action
header("Location: index.php");
exit;
?>
