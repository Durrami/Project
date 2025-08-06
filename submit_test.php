<?php
// submit_test.php - Process test submission and calculate results
require_once 'config.php';

requireRole('student');

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['answers'])) {
    header('Location: student_dashboard.php');
    exit();
}

// Check if test is already completed
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM test_results WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch();
    if ($result['count'] > 0) {
        header('Location: test_results.php');
        exit();
    }
} catch (PDOException $e) {
    die('Database error: ' . $e->getMessage());
}

// Get submitted data
$answers = json_decode($_POST['answers'], true);
$timeTaken = intval($_POST['time_taken'] ?? 0);

if (!is_array($answers)) {
    die('Invalid answers format');
}

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // Get all questions for Math and English
    $stmt = $pdo->query("SELECT * FROM questions WHERE subject IN ('Math', 'English') ORDER BY subject, clo, id");
    $questions = $stmt->fetchAll();
    
    $totalQuestions = count($questions);
    $correctAnswers = 0;
    $subjectScores = ['Math' => ['correct' => 0, 'total' => 0], 'English' => ['correct' => 0, 'total' => 0]];
    $cloScores = [];
    
    // Process each question
    foreach ($questions as $question) {
        $questionId = $question['id'];
        $subject = $question['subject'];
        $clo = $question['clo'];
        $correctAnswer = $question['correct_answer'];
        
        // Initialize CLO scores
        if (!isset($cloScores[$subject])) {
            $cloScores[$subject] = [];
        }
        if (!isset($cloScores[$subject][$clo])) {
            $cloScores[$subject][$clo] = ['correct' => 0, 'total' => 0];
        }
        
        // Find student's answer
        $answerKey = "{$subject}_{$clo}_{$questionId}";
        $selectedAnswer = isset($answers[$answerKey]) ? $answers[$answerKey] : null;
        
        // Check if answer is correct
        $isCorrect = ($selectedAnswer === $correctAnswer);
        
        if ($isCorrect) {
            $correctAnswers++;
            $subjectScores[$subject]['correct']++;
            $cloScores[$subject][$clo]['correct']++;
        }
        
        $subjectScores[$subject]['total']++;
        $cloScores[$subject][$clo]['total']++;
        
        // Insert into test_results table
        $stmt = $pdo->prepare("INSERT INTO test_results (user_id, subject, clo, question_id, selected_answer, is_correct, submitted_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $_SESSION['user_id'],
            $subject,
            $clo,
            $questionId,
            $selectedAnswer,
            $isCorrect ? 1 : 0
        ]);
    }
    
    // Calculate overall score
    $overallPercentage = $totalQuestions > 0 ? round(($correctAnswers / $totalQuestions) * 100, 2) : 0;
    
    // Store test summary in session for display
    $_SESSION['test_results'] = [
        'total_questions' => $totalQuestions,
        'correct_answers' => $correctAnswers,
        'overall_percentage' => $overallPercentage,
        'subject_scores' => $subjectScores,
        'clo_scores' => $cloScores,
        'time_taken' => $timeTaken,
        'submitted_at' => date('Y-m-d H:i:s')
    ];
    
    // Commit transaction
    $pdo->commit();
    
    // Redirect to results page
    header('Location: test_results.php');
    exit();
    
} catch (Exception $e) {
    // Rollback transaction
    $pdo->rollBack();
    die('Error processing test submission: ' . $e->getMessage());
}
?>