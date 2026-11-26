<?php
// Define database file path inside the project directory
$db_file = __DIR__ . '/database.db';
$db_created = !file_exists($db_file);

try {
    // Connect to SQLite Database (will create the file if it does not exist)
    $db = new PDO("sqlite:" . $db_file);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Initialize Schema if newly created
    if ($db_created || filesize($db_file) === 0) {
        // Create Polls Table
        $db->exec("CREATE TABLE IF NOT EXISTS polls (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            question TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        // Create Options Table
        $db->exec("CREATE TABLE IF NOT EXISTS options (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            poll_id INTEGER NOT NULL,
            option_text TEXT NOT NULL,
            votes_count INTEGER DEFAULT 0,
            FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE
        )");

        // Insert some beautiful default pre-populated polls
        $polls = [
            [
                "question" => "What is your absolute favorite programming language?",
                "options" => ["JavaScript / TypeScript", "PHP (Modern 8.x)", "Python", "Go / Rust"]
            ],
            [
                "question" => "Which modern UI/UX design trend do you prefer?",
                "options" => ["Glassmorphism (Frosted, glow accents)", "Neo-brutalism (High contrast, thick borders)", "Minimalist Flat Design", "Dark Mode with Neon Highlights"]
            ]
        ];

        foreach ($polls as $p) {
            $stmt = $db->prepare("INSERT INTO polls (question) VALUES (?)");
            $stmt->execute([$p['question']]);
            $poll_id = $db->lastInsertId();

            $optStmt = $db->prepare("INSERT INTO options (poll_id, option_text, votes_count) VALUES (?, ?, ?)");
            foreach ($p['options'] as $opt) {
                // Seed some initial random votes to make results instantly beautiful
                $optStmt->execute([$poll_id, $opt, rand(5, 30)]);
            }
        }
    }
} catch (PDOException $e) {
    die("SQLite Connection failed: " . $e->getMessage());
}
?>
