<?php
// test_results.php - Display test results to student
require_once 'config.php';
requireRole('student');

$conn = getConnection();

// Check if test results exist
$testResults = null;
$detailedResults = [];

try {
    // Check if test is completed
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM test_results WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result['count'] == 0) {
        header('Location: student_dashboard.php');
        exit();
    }
    
    // Get test results from session (if just submitted) or calculate from database
    if (isset($_SESSION['test_results'])) {
        $testResults = $_SESSION['test_results'];
        unset($_SESSION['test_results']); // Remove from session after use
    } else {
        // Calculate results from database
        $stmt = $conn->prepare("
            SELECT subject, clo, question_id, selected_answer, is_correct, submitted_at,
                   q.question, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_answer
            FROM test_results tr 
            JOIN questions q ON tr.question_id = q.id 
            WHERE tr.user_id = ? 
            ORDER BY subject, clo, question_id
        ");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $detailedResults = [];
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $detailedResults[] = $row;
        }
        
        if (empty($detailedResults)) {
            header('Location: student_dashboard.php');
            exit();
        }
        
        // Calculate summary
        $totalQuestions = count($detailedResults);
        $correctAnswers = array_sum(array_column($detailedResults, 'is_correct'));
        $subjectScores = ['Math' => ['correct' => 0, 'total' => 0], 'English' => ['correct' => 0, 'total' => 0]];
        $cloScores = [];
        
        foreach ($detailedResults as $result) {
            $subject = $result['subject'];
            $clo = $result['clo'];
            
            if (!isset($cloScores[$subject])) {
                $cloScores[$subject] = [];
            }
            if (!isset($cloScores[$subject][$clo])) {
                $cloScores[$subject][$clo] = ['correct' => 0, 'total' => 0];
            }
            
            $subjectScores[$subject]['total']++;
            $cloScores[$subject][$clo]['total']++;
            
            if ($result['is_correct']) {
                $subjectScores[$subject]['correct']++;
                $cloScores[$subject][$clo]['correct']++;
            }
        }
        
        $testResults = [
            'total_questions' => $totalQuestions,
            'correct_answers' => $correctAnswers,
            'overall_percentage' => round(($correctAnswers / $totalQuestions) * 100, 2),
            'subject_scores' => $subjectScores,
            'clo_scores' => $cloScores,
            'submitted_at' => $detailedResults[0]['submitted_at']
        ];
    }
    
    // Get detailed results if not already loaded
    if (empty($detailedResults)) {
        $stmt = $conn->prepare("
            SELECT subject, clo, question_id, selected_answer, is_correct, submitted_at,
                   q.question, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_answer
            FROM test_results tr 
            JOIN questions q ON tr.question_id = q.id 
            WHERE tr.user_id = ? 
            ORDER BY subject, clo, question_id
        ");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $detailedResults = [];
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $detailedResults[] = $row;
        }
    }
    
} catch (Exception $e) {
    die('Database error: ' . $e->getMessage());
}

// Function to get grade based on percentage
function getGrade($percentage) {
    if ($percentage >= 85) return ['grade' => 'A', 'class' => 'success'];
    if ($percentage >= 70) return ['grade' => 'B', 'class' => 'success'];
    if ($percentage >= 60) return ['grade' => 'C', 'class' => 'warning'];
    if ($percentage >= 50) return ['grade' => 'D', 'class' => 'warning'];
    return ['grade' => 'F', 'class' => 'error'];
}

$overallGrade = getGrade($testResults['overall_percentage']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Entry Test Results">
    <title>Test Results - Entry Test System</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <h1>Test Results</h1>
        </header>
        
        <nav class="nav">
            <ul>
                <li><a href="#overall">Overall Score</a></li>
                <li><a href="#breakdown">Subject Breakdown</a></li>
                <li><a href="#detailed">Detailed Results</a></li>
                <li><a href="student_dashboard.php">Dashboard</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        
        <main>
            <!-- Overall Score -->
            <div class="card" id="overall">
                <div class="alert alert-<?= $overallGrade['class'] ?>" role="alert">
                    <h2 style="margin-bottom: 1rem;">Congratulations! Test Completed</h2>
                    <div class="grid grid-3">
                        <div style="text-align: center;">
                            <h3 style="font-size: 2.5rem; margin-bottom: 0.5rem;"><?= $testResults['overall_percentage'] ?>%</h3>
                            <p><strong>Overall Score</strong></p>
                        </div>
                        <div style="text-align: center;">
                            <h3 style="font-size: 2.5rem; margin-bottom: 0.5rem;"><?= $overallGrade['grade'] ?></h3>
                            <p><strong>Grade</strong></p>
                        </div>
                        <div style="text-align: center;">
                            <h3 style="font-size: 2.5rem; margin-bottom: 0.5rem;"><?= $testResults['correct_answers'] ?>/<?= $testResults['total_questions'] ?></h3>
                            <p><strong>Correct Answers</strong></p>
                        </div>
                    </div>
                </div>
                
                <div style="margin-top: 2rem;">
                    <h3>Test Information</h3>
                    <div class="grid grid-2">
                        <div>
                            <p><strong>Student:</strong> <?= htmlspecialchars($_SESSION['user_email']) ?></p>
                            <p><strong>Submission Date:</strong> <?= date('F j, Y \a\t g:i A', strtotime($testResults['submitted_at'])) ?></p>
                        </div>
                        <div>
                            <p><strong>Total Questions:</strong> <?= $testResults['total_questions'] ?></p>
                            <?php if (isset($testResults['time_taken'])): ?>
                                <p><strong>Time Taken:</strong> <?= gmdate('i:s', $testResults['time_taken'] / 1000) ?> minutes</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Subject Breakdown -->
            <div class="card" id="breakdown">
                <h2>Subject Performance</h2>
                
                <div class="grid grid-2">
                    <?php foreach ($testResults['subject_scores'] as $subject => $scores): ?>
                        <?php 
                        $subjectPercentage = $scores['total'] > 0 ? round(($scores['correct'] / $scores['total']) * 100, 2) : 0;
                        $subjectGrade = getGrade($subjectPercentage);
                        ?>
                        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px;">
                            <h3 style="color: var(--primary-color); margin-bottom: 1rem;"><?= $subject ?></h3>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                                <span style="font-size: 1.5rem; font-weight: bold;"><?= $subjectPercentage ?>%</span>
                                <span class="btn btn-<?= $subjectGrade['class'] ?>" style="padding: 0.25rem 0.75rem;"><?= $subjectGrade['grade'] ?></span>
                            </div>
                            <div class="progress" style="margin-bottom: 1rem;">
                                <div class="progress-bar" style="width: <?= $subjectPercentage ?>%; background: var(--<?= $subjectGrade['class'] ?>-color);"></div>
                            </div>
                            <p><strong><?= $scores['correct'] ?></strong> out of <strong><?= $scores['total'] ?></strong> questions correct</p>
                            
                            <!-- CLO Breakdown -->
                            <h4 style="margin-top: 1.5rem; margin-bottom: 0.75rem;">CLO Performance:</h4>
                            <?php if (isset($testResults['clo_scores'][$subject])): ?>
                                <?php foreach ($testResults['clo_scores'][$subject] as $clo => $cloScore): ?>
                                    <?php $cloPercentage = $cloScore['total'] > 0 ? round(($cloScore['correct'] / $cloScore['total']) * 100, 2) : 0; ?>
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin: 0.5rem 0; padding: 0.5rem; background: white; border-radius: 4px;">
                                        <span><strong><?= $clo ?>:</strong></span>
                                        <span><?= $cloScore['correct'] ?>/<?= $cloScore['total'] ?> (<?= $cloPercentage ?>%)</span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Detailed Results -->
            <div class="card" id="detailed">
                <h2>Detailed Question Analysis</h2>
                <p>Review each question, your answer, and the correct answer.</p>
                
                <div id="questionTabs" style="margin-bottom: 2rem;">
                    <button class="btn btn-primary" onclick="showSubjectQuestions('Math')" id="mathTab">Mathematics</button>
                    <button class="btn btn-secondary" onclick="showSubjectQuestions('English')" id="englishTab">English</button>
                </div>
                
                <?php 
                $groupedResults = [];
                foreach ($detailedResults as $result) {
                    $groupedResults[$result['subject']][$result['clo']][] = $result;
                }
                ?>
                
                <?php foreach ($groupedResults as $subject => $clos): ?>
                    <div class="subject-questions" id="<?= strtolower($subject) ?>Questions" style="display: none;">
                        <h3><?= $subject ?> Questions</h3>
                        
                        <?php foreach ($clos as $clo => $questions): ?>
                            <div style="margin-bottom: 2rem;">
                                <h4 style="color: var(--secondary-color); margin-bottom: 1rem;"><?= $clo ?></h4>
                                
                                <?php foreach ($questions as $index => $result): ?>
                                    <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 1rem; border-left: 4px solid <?= $result['is_correct'] ? 'var(--success-color)' : 'var(--accent-color)' ?>;">
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                                            <h5 style="margin: 0;">Question <?= $index + 1 ?></h5>
                                            <span class="btn btn-<?= $result['is_correct'] ? 'success' : 'danger' ?>" style="padding: 0.25rem 0.75rem;">
                                                <?= $result['is_correct'] ? 'Correct' : 'Incorrect' ?>
                                            </span>
                                        </div>
                                        
                                        <p style="font-weight: bold; margin-bottom: 1rem;"><?= htmlspecialchars($result['question']) ?></p>
                                        
                                        <div class="grid grid-2">
                                            <div>
                                                <h6>Options:</h6>
                                                <div style="margin-left: 1rem;">
                                                    <p style="color: <?= $result['selected_answer'] === 'A' ? ($result['is_correct'] ? 'var(--success-color)' : 'var(--accent-color)') : 'inherit' ?>;">
                                                        <strong>A)</strong> <?= htmlspecialchars($result['option_a']) ?>
                                                        <?= $result['selected_answer'] === 'A' ? ' ← Your Answer' : '' ?>
                                                    </p>
                                                    <p style="color: <?= $result['selected_answer'] === 'B' ? ($result['is_correct'] ? 'var(--success-color)' : 'var(--accent-color)') : 'inherit' ?>;">
                                                        <strong>B)</strong> <?= htmlspecialchars($result['option_b']) ?>
                                                        <?= $result['selected_answer'] === 'B' ? ' ← Your Answer' : '' ?>
                                                    </p>
                                                    <p style="color: <?= $result['selected_answer'] === 'C' ? ($result['is_correct'] ? 'var(--success-color)' : 'var(--accent-color)') : 'inherit' ?>;">
                                                        <strong>C)</strong> <?= htmlspecialchars($result['option_c']) ?>
                                                        <?= $result['selected_answer'] === 'C' ? ' ← Your Answer' : '' ?>
                                                    </p>
                                                    <p style="color: <?= $result['selected_answer'] === 'D' ? ($result['is_correct'] ? 'var(--success-color)' : 'var(--accent-color)') : 'inherit' ?>;">
                                                        <strong>D)</strong> <?= htmlspecialchars($result['option_d']) ?>
                                                        <?= $result['selected_answer'] === 'D' ? ' ← Your Answer' : '' ?>
                                                    </p>
                                                </div>
                                            </div>
                                            <div>
                                                <h6>Answer Summary:</h6>
                                                <p><strong>Your Answer:</strong> <span style="color: <?= $result['is_correct'] ? 'var(--success-color)' : 'var(--accent-color)' ?>;"><?= $result['selected_answer'] ?? 'Not Answered' ?></span></p>
                                                <p><strong>Correct Answer:</strong> <span style="color: var(--success-color);"><?= $result['correct_answer'] ?></span></p>
                                                <?php if (!$result['is_correct']): ?>
                                                    <p style="color: var(--success-color);">
                                                        <strong>Correct Option:</strong> 
                                                        <?= htmlspecialchars($result['option_' . strtolower($result['correct_answer'])]) ?>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Performance Insights -->
            <div class="card">
                <h2>Performance Insights</h2>
                
                <div class="grid grid-2">
                    <div>
                        <h3>Strengths</h3>
                        <?php
                        $strengths = [];
                        foreach ($testResults['clo_scores'] as $subject => $clos) {
                            foreach ($clos as $clo => $score) {
                                $percentage = $score['total'] > 0 ? ($score['correct'] / $score['total']) * 100 : 0;
                                if ($percentage >= 70) {
                                    $strengths[] = "{$subject} - {$clo}";
                                }
                            }
                        }
                        ?>
                        <?php if (!empty($strengths)): ?>
                            <ul style="color: var(--success-color);">
                                <?php foreach ($strengths as $strength): ?>
                                    <li><?= $strength ?> - Good Performance</li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p style="color: var(--warning-color);">Focus on improving all areas for better performance.</p>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <h3>Areas for Improvement</h3>
                        <?php
                        $improvements = [];
                        foreach ($testResults['clo_scores'] as $subject => $clos) {
                            foreach ($clos as $clo => $score) {
                                $percentage = $score['total'] > 0 ? ($score['correct'] / $score['total']) * 100 : 0;
                                if ($percentage < 60) {
                                    $improvements[] = "{$subject} - {$clo}";
                                }
                            }
                        }
                        ?>
                        <?php if (!empty($improvements)): ?>
                            <ul style="color: var(--accent-color);">
                                <?php foreach ($improvements as $improvement): ?>
                                    <li><?= $improvement ?> - Needs Focus</li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p style="color: var(--success-color);">Excellent! All areas show good performance.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Show Math questions by default
            showSubjectQuestions('Math');
            
            // Store results in localStorage for offline viewing
            const resultsData = {
                overall_percentage: <?= $testResults['overall_percentage'] ?>,
                subject_scores: <?= json_encode($testResults['subject_scores']) ?>,
                clo_scores: <?= json_encode($testResults['clo_scores']) ?>,
                submitted_at: '<?= $testResults['submitted_at'] ?>',
                student_email: '<?= $_SESSION['user_email'] ?>'
            };
            
            localStorage.setItem('testResults', JSON.stringify(resultsData));
            
            // Auto-scroll to sections
            const navLinks = document.querySelectorAll('.nav a[href^="#"]');
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('href').substring(1);
                    const targetElement = document.getElementById(targetId);
                    if (targetElement) {
                        targetElement.scrollIntoView({ behavior: 'smooth' });
                    }
                });
            });
        });
        
        function showSubjectQuestions(subject) {
            // Hide all subject questions
            const allSubjects = document.querySelectorAll('.subject-questions');
            allSubjects.forEach(div => div.style.display = 'none');
            
            // Show selected subject
            const targetDiv = document.getElementById(subject.toLowerCase() + 'Questions');
            if (targetDiv) {
                targetDiv.style.display = 'block';
            }
            
            // Update tab states
            const allTabs = document.querySelectorAll('#questionTabs button');
            allTabs.forEach(button => {
                button.className = 'btn btn-secondary';
            });
            
            const activeTab = document.getElementById(subject.toLowerCase() + 'Tab');
            if (activeTab) {
                activeTab.className = 'btn btn-primary';
            }
            
            // Store active tab in localStorage
            localStorage.setItem('activeResultsTab', subject);
        }
        
        // Add print functionality
        function printResults() {
            window.print();
        }
        
        // Add keyboard navigation
        document.addEventListener('keydown', function(e) {
            if (e.key === '1') showSubjectQuestions('Math');
            if (e.key === '2') showSubjectQuestions('English');
        });
    </script>
</body>
</html>