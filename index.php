<?php
session_start();
require_once __DIR__ . '/db.php';

// Fetch all polls
try {
    $pollsStmt = $db->query("SELECT * FROM polls ORDER BY id DESC");
    $polls = $pollsStmt->fetchAll();
} catch (PDOException $e) {
    die("Database query error: " . $e->getMessage());
}

$voted_polls = isset($_SESSION['voted_polls']) ? $_SESSION['voted_polls'] : [];
$active_view_poll = isset($_GET['view']) ? (int)$_GET['view'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuickPoll - Real-Time Dynamic Survey System</title>
    <!-- Google Fonts: Inter & Outfit -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="quick-poll-theme">

    <!-- Navbar Sticky -->
    <nav class="navbar navbar-dark pt-3 pb-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <span class="logo-accent-poll"><i class="fa-solid fa-square-poll-vertical me-2"></i>QUICK</span><span class="logo-light-poll">POLL</span>
            </a>
            <div class="d-flex align-items-center gap-2">
                <span class="badge status-badge-poll"><i class="fa-solid fa-database text-indigo-poll me-1"></i> SQLite Database</span>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container my-5">
        
        <!-- Header -->
        <div class="row mb-5">
            <div class="col-md-12">
                <h1 class="welcome-text-poll">Dynamic Community Voice</h1>
                <p class="subtitle-text-poll">Create custom topics, query public opinions, and monitor live, mathematically precise statistical graphs instantly.</p>
            </div>
        </div>

        <!-- Success/Error Banners -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert success-banner-poll p-3 mb-4 d-flex align-items-center" role="alert">
                <i class="fa-solid fa-circle-check fs-5 me-3"></i>
                <div>
                    <?php 
                        if($_GET['success'] === 'voted') echo "Your vote has been cast successfully! Live feedback compiled.";
                        elseif($_GET['success'] === 'created') echo "Your new poll has been successfully populated to the server board!";
                    ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger bg-danger bg-opacity-10 border-danger border-opacity-20 text-danger p-3 mb-4 d-flex align-items-center" role="alert">
                <i class="fa-solid fa-circle-exclamation fs-5 me-3"></i>
                <div>
                    <?php 
                        if($_GET['error'] === 'already_voted') echo "Security Alert: You have already cast a vote for this question.";
                        elseif($_GET['error'] === 'empty_question') echo "Validation Error: The survey topic question cannot be empty.";
                        elseif($_GET['error'] === 'insufficient_options') echo "Validation Error: You must supply at least 2 non-blank options.";
                    ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            
            <!-- LEFT PANEL: Dynamic Active Surveys Board -->
            <div class="col-lg-7">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="font-outfit fw-bold text-white mb-0"><i class="fa-solid fa-fire text-indigo-poll me-2"></i>Active Board Topics</h3>
                    <span class="badge bg-secondary-fit text-white px-3"><?php echo count($polls); ?> Topics Available</span>
                </div>

                <?php if (empty($polls)): ?>
                    <div class="glass-card-poll text-center py-5">
                        <i class="fa-solid fa-square-poll-vertical fs-1 text-muted-poll mb-3"></i>
                        <h4 class="text-white">Active Board is Empty</h4>
                        <p class="text-muted-poll small">Be the first to create a survey topic using the creator panel on the right.</p>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-4">
                        <?php foreach ($polls as $poll): 
                            // Fetch options for this poll
                            $optQuery = $db->prepare("SELECT * FROM options WHERE poll_id = ?");
                            $optQuery->execute([$poll['id']]);
                            $options = $optQuery->fetchAll();

                            // Calculate total votes
                            $totalVotes = 0;
                            foreach ($options as $opt) {
                                $totalVotes += $opt['votes_count'];
                            }

                            // Check if voted or forced view
                            $hasVoted = isset($voted_polls[$poll['id']]);
                            $forceView = ($active_view_poll === $poll['id']);
                            $showResults = $hasVoted || $forceView;
                        ?>
                            <div class="glass-card-poll">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h4 class="card-title-poll text-white w-75"><?php echo htmlspecialchars($poll['question']); ?></h4>
                                    <span class="badge-total-votes"><i class="fa-solid fa-check-to-slot me-1 text-indigo-poll"></i> <?php echo $totalVotes; ?> Votes</span>
                                </div>

                                <hr class="card-divider-fit mb-4" style="border-color: rgba(255,255,255,0.06);">

                                <?php if ($showResults): ?>
                                    <!-- DISPLAY STATS GRAPH -->
                                    <div class="poll-results-dashboard">
                                        <?php foreach ($options as $opt): 
                                            $pct = $totalVotes > 0 ? Math_Pct($opt['votes_count'], $totalVotes) : 0;
                                            $isUserChoice = (isset($voted_polls[$poll['id']]) && $voted_polls[$poll['id']] == $opt['id']);
                                        ?>
                                            <div class="poll-result-bar-wrapper">
                                                <div class="poll-result-meta">
                                                    <span class="fw-semibold <?php echo $isUserChoice ? 'text-success-poll' : 'text-white'; ?>">
                                                        <?php echo htmlspecialchars($opt['option_text']); ?>
                                                        <?php if ($isUserChoice): ?>
                                                            <span class="badge-voted ms-2"><i class="fa-solid fa-check"></i> Voted Choice</span>
                                                        <?php endif; ?>
                                                    </span>
                                                    <span class="fw-bold <?php echo $isUserChoice ? 'text-success-poll' : 'text-indigo-poll'; ?>"><?php echo $pct; ?>% (<?php echo $opt['votes_count']; ?>)</span>
                                                </div>
                                                <div class="progress-poll">
                                                    <div class="progress-bar-poll <?php echo $isUserChoice ? 'voted' : ''; ?>" role="progressbar" style="width: <?php echo $pct; ?>%"></div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        
                                        <?php if ($forceView && !$hasVoted): ?>
                                            <div class="d-flex justify-content-between align-items-center mt-4">
                                                <span class="text-warning tiny"><i class="fa-solid fa-triangle-exclamation me-1"></i> Preview mode (no vote cast)</span>
                                                <a href="index.php" class="btn btn-outline-poll btn-sm">Return to Ballot</a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <!-- DISPLAY VOTE FORM -->
                                    <form action="action.php?action=vote" method="POST">
                                        <input type="hidden" name="poll_id" value="<?php echo $poll['id']; ?>">
                                        <div class="mb-4">
                                            <?php foreach ($options as $opt): ?>
                                                <label class="poll-choice-item w-100">
                                                    <input type="radio" name="option_id" value="<?php echo $opt['id']; ?>" class="poll-radio-input" required>
                                                    <span class="poll-choice-text"><?php echo htmlspecialchars($opt['option_text']); ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <button type="submit" class="btn btn-primary-poll w-100"><i class="fa-solid fa-check-to-slot me-2"></i>Submit Vote</button>
                                            <a href="index.php?view=<?php echo $poll['id']; ?>" class="btn btn-outline-poll d-flex align-items-center"><i class="fa-solid fa-chart-simple"></i></a>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- RIGHT PANEL: Poll Creator Form -->
            <div class="col-lg-5">
                <div class="glass-card-poll position-sticky" style="top: 30px;">
                    <h3 class="card-title-poll"><i class="fa-solid fa-circle-plus text-indigo-poll me-2"></i>Create Custom Topic</h3>
                    <p class="card-desc-poll">Add a topic question, append choices dynamically, and invite inputs.</p>

                    <form action="action.php?action=create" method="POST" id="createPollForm">
                        <div class="mb-3">
                            <label class="form-label-poll d-block mb-2" for="pollQuestionInput">Survey Question</label>
                            <input type="text" id="pollQuestionInput" name="question" class="form-control-poll w-100" placeholder="e.g. What is your preferred coffee roast?" required>
                        </div>
                        
                        <div class="mb-4">
                            <div class="form-label-poll d-flex justify-content-between align-items-center mb-2">
                                <span>Choices / Options</span>
                                <button type="button" class="btn-outline-poll" id="btnAddOption" onclick="addOptionInput()"><i class="fa-solid fa-plus me-1"></i> Add option</button>
                            </div>
                            <div class="d-flex flex-column gap-2" id="optionsInputsBlock">
                                <input type="text" name="options[]" class="form-control-poll w-100" placeholder="Option 1" required>
                                <input type="text" name="options[]" class="form-control-poll w-100" placeholder="Option 2" required>
                            </div>
                            <div id="optionLimitMsg" class="small text-warning mt-2 d-none">Maximum of 6 options per poll reached.</div>
                        </div>

                        <button type="submit" class="btn btn-primary-poll w-100 py-3"><i class="fa-solid fa-paper-plane me-2"></i>Publish Survey Topic</button>
                    </form>
                </div>
            </div>

        </div>
    </div>

    <!-- Footer -->
    <footer class="text-center py-4 text-muted-poll border-top-poll">
        <p class="mb-0 small">QuickPoll • Responsive Database-Driven survey portal</p>
    </footer>

    <!-- Bootstrap & Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function addOptionInput() {
            const block = document.getElementById('optionsInputsBlock');
            const msg = document.getElementById('optionLimitMsg');
            const count = block.children.length + 1;
            
            if (count > 6) {
                if (msg) msg.classList.remove('d-none');
                return;
            }
            if (msg) msg.classList.add('d-none');

            const input = document.createElement('input');
            input.type = 'text';
            input.name = 'options[]';
            input.className = 'form-control-poll w-100';
            input.placeholder = `Option ${count}`;
            block.appendChild(input);
        }
    </script>
</body>
</html>
<?php
// Quick helper to calculate integer percentage
function Math_Pct($val, $tot) {
    if ($tot <= 0) return 0;
    return (int)round(($val / $tot) * 100);
}
?>
