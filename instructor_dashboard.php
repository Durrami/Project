<?php
// instructor_dashboard.php - Test management for instructors
require_once 'config.php';

requireRole('instructor');

$message = '';
$messageType = '';

// Handle question addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {
    $subject = $_POST['subject'] ?? '';
    $clo = $_POST['clo'] ?? '';
    $question = $_POST['question'] ?? '';
    $option_a = $_POST['option_a'] ?? '';
    $option_b = $_POST['option_b'] ?? '';
    $option_c = $_POST['option_c'] ?? '';
    $option_d = $_POST['option_d'] ?? '';
    $correct_answer = $_POST['correct_answer'] ?? '';
    
    if (!empty($subject) && !empty($clo) && !empty($question) && !empty($option_a) && !empty($option_b) && !empty($option_c) && !empty($option_d) && !empty($correct_answer)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO questions (subject, clo, question, option_a, option_b, option_c, option_d, correct_answer) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$subject, $clo, $question, $option_a, $option_b, $option_c, $option_d, $correct_answer]);
            $message = 'Question added successfully!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Error adding question: ' . $e->getMessage();
            $messageType = 'error';
        }
    } else {
        $message = 'Please fill in all fields';
        $messageType = 'error';
    }
}

// Handle question deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_question'])) {
    $question_id = $_POST['question_id'] ?? '';
    if (!empty($question_id)) {
        try {
            $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
            $stmt->execute([$question_id]);
            $message = 'Question deleted successfully!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Error deleting question: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Handle JSON upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['json_file'])) {
    $uploadedFile = $_FILES['json_file'];
    if ($uploadedFile['error'] === UPLOAD_ERR_OK) {
        $jsonContent = file_get_contents($uploadedFile['tmp_name']);
        $questionsData = json_decode($jsonContent, true);
        
        if ($questionsData && is_array($questionsData)) {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO questions (subject, clo, question, option_a, option_b, option_c, option_d, correct_answer) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                
                $addedCount = 0;
                foreach ($questionsData as $q) {
                    if (isset($q['subject'], $q['clo'], $q['question'], $q['option_a'], $q['option_b'], $q['option_c'], $q['option_d'], $q['correct_answer'])) {
                        $stmt->execute([$q['subject'], $q['clo'], $q['question'], $q['option_a'], $q['option_b'], $q['option_c'], $q['option_d'], $q['correct_answer']]);
                        $addedCount++;
                    }
                }
                
                $pdo->commit();
                $message = "Successfully added {$addedCount} questions from JSON file!";
                $messageType = 'success';
            } catch (PDOException $e) {
                $pdo->rollBack();
                $message = 'Error uploading questions: ' . $e->getMessage();
                $messageType = 'error';
            }
        } else {
            $message = 'Invalid JSON format';
            $messageType = 'error';
        }
    } else {
        $message = 'Error uploading file';
        $messageType = 'error';
    }
}
// Get all questions
$conn = getConnection();
try {
    $result = $conn->query("SELECT * FROM questions ORDER BY subject, clo, id");
    if ($result) {
        $questions = [];
        while ($row = $result->fetch_assoc()) {
            $questions[] = $row;
        }
    } else {
        $questions = [];
    }
} catch (Exception $e) {
    $questions = [];
}

// Get question counts by subject and CLO
try {
    $result = $conn->query("SELECT subject, clo, COUNT(*) as count FROM questions GROUP BY subject, clo ORDER BY subject, clo");
    if ($result) {
        $questionCounts = [];
        while ($row = $result->fetch_assoc()) {
            $questionCounts[] = $row;
        }
    } else {
        $questionCounts = [];
    }
} catch (Exception $e) {
    $questionCounts = [];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Instructor Dashboard - Entry Test Management">
    <title>Instructor Dashboard - Entry Test System</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <h1>Instructor Dashboard</h1>
        </header>
        
        <nav class="nav">
            <ul>
                <li><a href="#add-question">Add Questions</a></li>
                <li><a href="#manage-questions">Manage Questions</a></li>
                <li><a href="#upload-json">Upload JSON</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        
        <main>
            <div class="card">
                <h2>Welcome, <?= htmlspecialchars($_SESSION['user_email']) ?></h2>
                <p>Manage your entry test questions and monitor student performance.</p>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?= $messageType ?>" role="alert" aria-live="polite">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Question Statistics -->
            <div class="card">
                <h2>Question Statistics</h2>
                <div class="grid grid-2">
                    <?php
                    $subjectStats = [];
                    foreach ($questionCounts as $count) {
                        $subjectStats[$count['subject']][] = $count;
                    }
                    ?>
                    <?php foreach (['Math', 'English'] as $subject): ?>
                        <div>
                            <h3><?= $subject ?></h3>
                            <?php
                            $subjectQuestions = $subjectStats[$subject] ?? [];
                            for ($clo = 1; $clo <= 5; $clo++): 
                                $cloCount = 0;
                                foreach ($subjectQuestions as $stat) {
                                    if ($stat['clo'] == "CLO{$clo}") {
                                        $cloCount = $stat['count'];
                                        break;
                                    }
                                }
                            ?>
                                <p>CLO<?= $clo ?>: <?= $cloCount ?> questions 
                                    <?php if ($cloCount < 2): ?>
                                        <span style="color: var(--accent-color);">(Need <?= 2 - $cloCount ?> more)</span>
                                    <?php endif; ?>
                                </p>
                            <?php endfor; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Add Question Form -->
            <div class="card" id="add-question">
                <h2>Add New Question</h2>
                <form method="POST" id="questionForm">
                    <div class="grid grid-2">
                        <div class="form-group">
                            <label for="subject">Subject:</label>
                            <select id="subject" name="subject" class="form-control" required>
                                <option value="">Select Subject</option>
                                <option value="Math">Math</option>
                                <option value="English">English</option>
                                <option value="Urdu">Urdu</option>
                                <option value="Computers">Computers</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="clo">CLO:</label>
                            <select id="clo" name="clo" class="form-control" required>
                                <option value="">Select CLO</option>
                                <option value="CLO1">CLO1</option>
                                <option value="CLO2">CLO2</option>
                                <option value="CLO3">CLO3</option>
                                <option value="CLO4">CLO4</option>
                                <option value="CLO5">CLO5</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="question">Question:</label>
                        <textarea id="question" name="question" class="form-control" rows="3" required 
                                  aria-describedby="questionHelp"></textarea>
                        <small id="questionHelp">Enter the question text</small>
                    </div>
                    
                    <div class="grid grid-2">
                        <div class="form-group">
                            <label for="option_a">Option A:</label>
                            <input type="text" id="option_a" name="option_a" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="option_b">Option B:</label>
                            <input type="text" id="option_b" name="option_b" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="option_c">Option C:</label>
                            <input type="text" id="option_c" name="option_c" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="option_d">Option D:</label>
                            <input type="text" id="option_d" name="option_d" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="correct_answer">Correct Answer:</label>
                        <select id="correct_answer" name="correct_answer" class="form-control" required>
                            <option value="">Select Correct Answer</option>
                            <option value="A">Option A</option>
                            <option value="B">Option B</option>
                            <option value="C">Option C</option>
                            <option value="D">Option D</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="add_question" class="btn btn-primary">
                        Add Question
                    </button>
                </form>
            </div>
            
            <!-- Upload JSON -->
            <div class="card" id="upload-json">
                <h2>Upload Questions from JSON</h2>
                <p>Upload a JSON file containing multiple questions. Expected format:</p>
                <pre style="background: #f8f9fa; padding: 1rem; border-radius: 4px; overflow-x: auto;">[
  {
    "subject": "Math",
    "clo": "CLO1",
    "question": "What is 2 + 2?",
    "option_a": "3",
    "option_b": "4",
    "option_c": "5",
    "option_d": "6",
    "correct_answer": "B"
  }
]</pre>
                
                <form method="POST" enctype="multipart/form-data" id="uploadForm">
                    <div class="form-group">
                        <label for="json_file">JSON File:</label>
                        <input type="file" id="json_file" name="json_file" class="form-control" 
                               accept=".json" required aria-describedby="fileHelp">
                        <small id="fileHelp">Select a JSON file containing questions</small>
                    </div>
                    
                    <button type="submit" class="btn btn-success">
                        Upload Questions
                    </button>
                </form>
            </div>
            
            <!-- Manage Questions -->
            <div class="card" id="manage-questions">
                <h2>Manage Questions</h2>
                <div class="table-container" style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Subject</th>
                                <th>CLO</th>
                                <th>Question</th>
                                <th>Options</th>
                                <th>Correct</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($questions)): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; color: #666;">
                                        No questions found. Add some questions to get started.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($questions as $q): ?>
                                    <tr>
                                        <td><?= $q['id'] ?></td>
                                        <td><?= htmlspecialchars($q['subject']) ?></td>
                                        <td><?= htmlspecialchars($q['clo']) ?></td>
                                        <td><?= htmlspecialchars(substr($q['question'], 0, 50)) ?>...</td>
                                        <td>
                                            <small>
                                                A: <?= htmlspecialchars(substr($q['option_a'], 0, 20)) ?>...<br>
                                                B: <?= htmlspecialchars(substr($q['option_b'], 0, 20)) ?>...<br>
                                                C: <?= htmlspecialchars(substr($q['option_c'], 0, 20)) ?>...<br>
                                                D: <?= htmlspecialchars(substr($q['option_d'], 0, 20)) ?>...
                                            </small>
                                        </td>
                                        <td><strong><?= $q['correct_answer'] ?></strong></td>
                                        <td>
                                            <button onclick="viewQuestion(<?= htmlspecialchars(json_encode($q)) ?>)" 
                                                    class="btn btn-primary" style="margin-right: 0.5rem;">View</button>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="question_id" value="<?= $q['id'] ?>">
                                                <button type="submit" name="delete_question" 
                                                        class="btn btn-danger"
                                                        onclick="return confirm('Are you sure you want to delete this question?')">
                                                    Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Question View Modal -->
    <div id="questionModal" class="modal" role="dialog" aria-labelledby="modalTitle" aria-hidden="true">
        <div class="modal-content">
            <button class="modal-close" onclick="closeModal()" aria-label="Close modal">&times;</button>
            <h2 id="modalTitle">Question Details</h2>
            <div id="modalBody">
                <!-- Content will be populated by JavaScript -->
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Save form data to localStorage
            const questionForm = document.getElementById('questionForm');
            const uploadForm = document.getElementById('uploadForm');
            
            // Auto-save form data
            const formInputs = questionForm.querySelectorAll('input, select, textarea');
            formInputs.forEach(input => {
                // Load saved data
                const savedValue = localStorage.getItem(`instructor_${input.name}`);
                if (savedValue && input.type !== 'submit') {
                    input.value = savedValue;
                }
                
                // Save data on change
                input.addEventListener('input', function() {
                    localStorage.setItem(`instructor_${this.name}`, this.value);
                });
            });
            
            // Clear saved data on successful form submission
            questionForm.addEventListener('submit', function(e) {
                const formData = new FormData(this);
                let isValid = true;
                
                // Validate all required fields
                for (let [key, value] of formData.entries()) {
                    if (!value.trim()) {
                        isValid = false;
                        break;
                    }
                }
                
                if (isValid) {
                    // Clear localStorage on successful submission
                    setTimeout(() => {
                        formInputs.forEach(input => {
                            localStorage.removeItem(`instructor_${input.name}`);
                        });
                    }, 100);
                }
            });
            
            // File upload validation
            const fileInput = document.getElementById('json_file');
            fileInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    if (!file.name.toLowerCase().endsWith('.json')) {
                        alert('Please select a JSON file');
                        this.value = '';
                        return;
                    }
                    
                    if (file.size > 5 * 1024 * 1024) { // 5MB limit
                        alert('File size should be less than 5MB');
                        this.value = '';
                        return;
                    }
                    
                    // Store file info in localStorage
                    localStorage.setItem('uploadFileName', file.name);
                    localStorage.setItem('uploadFileSize', file.size.toString());
                }
            });
            
            // Enhanced form validation
            const requiredFields = questionForm.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                field.addEventListener('blur', function() {
                    if (!this.value.trim()) {
                        this.setCustomValidity('This field is required');
                    } else {
                        this.setCustomValidity('');
                    }
                });
            });
            
            // Subject and CLO validation
            const subjectSelect = document.getElementById('subject');
            const cloSelect = document.getElementById('clo');
            
            subjectSelect.addEventListener('change', function() {
                // Update CLO availability based on subject
                const subject = this.value;
                if (subject) {
                    localStorage.setItem('selectedSubject', subject);
                    // You can add subject-specific CLO logic here if needed
                }
            });
            
            // Auto-scroll to sections
            const navLinks = document.querySelectorAll('.nav a[href^="#"]');
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('href').substring(1);
                    const targetElement = document.getElementById(targetId);
                    if (targetElement) {
                        targetElement.scrollIntoView({ behavior: 'smooth' });
                        // Store last visited section
                        localStorage.setItem('lastSection', targetId);
                    }
                });
            });
            
            // Restore last visited section
            const lastSection = localStorage.getItem('lastSection');
            if (lastSection) {
                const element = document.getElementById(lastSection);
                if (element) {
                    setTimeout(() => {
                        element.scrollIntoView({ behavior: 'smooth' });
                    }, 500);
                }
            }
        });
        
        // Modal functions
        function viewQuestion(question) {
            const modal = document.getElementById('questionModal');
            const modalBody = document.getElementById('modalBody');
            
            modalBody.innerHTML = `
                <div style="margin-bottom: 1rem;">
                    <strong>Subject:</strong> ${question.subject} | <strong>CLO:</strong> ${question.clo}
                </div>
                <div style="margin-bottom: 1rem;">
                    <strong>Question:</strong><br>
                    <p style="background: #f8f9fa; padding: 1rem; border-radius: 4px; margin: 0.5rem 0;">
                        ${question.question}
                    </p>
                </div>
                <div style="margin-bottom: 1rem;">
                    <strong>Options:</strong><br>
                    <div style="margin: 0.5rem 0;">
                        <span style="font-weight: bold; color: ${question.correct_answer === 'A' ? 'var(--success-color)' : 'inherit'};">
                            A) ${question.option_a}
                        </span>
                    </div>
                    <div style="margin: 0.5rem 0;">
                        <span style="font-weight: bold; color: ${question.correct_answer === 'B' ? 'var(--success-color)' : 'inherit'};">
                            B) ${question.option_b}
                        </span>
                    </div>
                    <div style="margin: 0.5rem 0;">
                        <span style="font-weight: bold; color: ${question.correct_answer === 'C' ? 'var(--success-color)' : 'inherit'};">
                            C) ${question.option_c}
                        </span>
                    </div>
                    <div style="margin: 0.5rem 0;">
                        <span style="font-weight: bold; color: ${question.correct_answer === 'D' ? 'var(--success-color)' : 'inherit'};">
                            D) ${question.option_d}
                        </span>
                    </div>
                </div>
                <div>
                    <strong>Correct Answer:</strong> 
                    <span style="color: var(--success-color); font-weight: bold;">${question.correct_answer}</span>
                </div>
            `;
            
            modal.classList.add('active');
            modal.setAttribute('aria-hidden', 'false');
            
            // Focus management for accessibility
            const closeButton = modal.querySelector('.modal-close');
            closeButton.focus();
            
            // Store modal state in localStorage
            localStorage.setItem('lastViewedQuestion', JSON.stringify(question));
        }
        
        function closeModal() {
            const modal = document.getElementById('questionModal');
            modal.classList.remove('active');
            modal.setAttribute('aria-hidden', 'true');
            
            // Return focus to trigger element if available
            const viewButtons = document.querySelectorAll('button[onclick^="viewQuestion"]');
            if (viewButtons.length > 0) {
                viewButtons[0].focus();
            }
        }
        
        // Close modal on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
        
        // Close modal on outside click
        document.getElementById('questionModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>