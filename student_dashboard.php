<?php
// student_dashboard.php - Entry test for students
require_once 'config.php';

requireRole('student');

$message = '';
$messageType = '';

// Handle reset request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    $resetReason = $_POST['reset_reason'] ?? '';
    $resetDetails = $_POST['reset_details'] ?? '';
    
    if (!empty($resetReason)) {
        try {
            // Store reset request in database (we'll need to create this table)
            // For now, we'll store it in a simple way
            $stmt = $pdo->prepare("INSERT INTO reset_requests (user_id, user_email, reason, details, requested_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$_SESSION['user_id'], $_SESSION['user_email'], $resetReason, $resetDetails]);
            
            $message = 'Your reset request has been submitted successfully. Your instructor will review it and contact you if approved.';
            $messageType = 'success';
        } catch (PDOException $e) {
            // If table doesn't exist, just show a message
            $message = 'Reset request submitted. Please contact your instructor directly at instructor@nu.edu.pk with your request.';
            $messageType = 'info';
        }
    } else {
        $message = 'Please select a reason for the reset request.';
        $messageType = 'error';
    }
}

// Check if test is already completed
$testCompleted = false;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM test_results WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch();
    $testCompleted = $result['count'] > 0;
} catch (PDOException $e) {
    // Handle error silently
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Student Dashboard - Entry Test">
    <title>Student Dashboard - Entry Test System</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <h1>Student Dashboard</h1>
        </header>
        
        <nav class="nav">
            <ul>
                <li><a href="#instructions">Instructions</a></li>
                <?php if (!$testCompleted): ?>
                    <li><a href="#test-start">Start Test</a></li>
                <?php else: ?>
                    <li><a href="test_results.php">View Results</a></li>
                <?php endif; ?>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        
        <main>
            <div class="card">
                <h2>Welcome, <?= htmlspecialchars($_SESSION['user_email']) ?></h2>
                <?php if ($testCompleted): ?>
                    <div class="alert alert-info" role="alert">
                        <p>You have already completed the entry test. <a href="test_results.php">View your results</a></p>
                    </div>
                <?php else: ?>
                    <p>You are about to take the entry test. Please read the instructions carefully before starting.</p>
                <?php endif; ?>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?= $messageType ?>" role="alert" aria-live="polite">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Test Instructions -->
            <div class="card" id="instructions">
                <h2>Test Instructions</h2>
                <div style="line-height: 1.8;">
                    <h3 style="color: var(--secondary-color); margin-bottom: 1rem;">Important Guidelines:</h3>
                    <ul style="margin-left: 2rem; margin-bottom: 2rem;">
                        <li><strong>Time Limit:</strong> You have 60 minutes to complete the entire test</li>
                        <li><strong>Subjects:</strong> Math and English (2 functional sections)</li>
                        <li><strong>Structure:</strong> Each subject has 5 CLOs with 2 questions each</li>
                        <li><strong>Total Questions:</strong> 20 questions (10 Math + 10 English)</li>
                        <li><strong>Question Format:</strong> Multiple Choice Questions (MCQs)</li>
                        <li><strong>Submission:</strong> Once submitted, you cannot retake the test</li>
                    </ul>
                    
                    <h3 style="color: var(--secondary-color); margin-bottom: 1rem;">Test Sections:</h3>
                    <div class="grid grid-2">
                        <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px;">
                            <h4 style="color: var(--primary-color);">Mathematics</h4>
                            <p>5 CLOs × 2 questions = 10 questions</p>
                            <ul style="font-size: 0.9rem; margin-top: 0.5rem;">
                                <li>CLO1: Basic arithmetic</li>
                                <li>CLO2: Algebra</li>
                                <li>CLO3: Geometry</li>
                                <li>CLO4: Statistics</li>
                                <li>CLO5: Problem solving</li>
                            </ul>
                        </div>
                        <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px;">
                            <h4 style="color: var(--primary-color);">English</h4>
                            <p>5 CLOs × 2 questions = 10 questions</p>
                            <ul style="font-size: 0.9rem; margin-top: 0.5rem;">
                                <li>CLO1: Grammar</li>
                                <li>CLO2: Vocabulary</li>
                                <li>CLO3: Reading comprehension</li>
                                <li>CLO4: Writing skills</li>
                                <li>CLO5: Communication</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 1rem; border-radius: 8px; margin-top: 2rem;">
                        <h4 style="color: #856404; margin-bottom: 0.5rem;">⚠️ Important Notes:</h4>
                        <ul style="color: #856404; margin: 0;">
                            <li>Make sure you have a stable internet connection</li>
                            <li>Do not refresh or close the browser during the test</li>
                            <li>Your progress will be automatically saved</li>
                            <li>You can navigate between questions within a CLO</li>
                            <li>Timer will be visible throughout the test</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <?php if (!$testCompleted): ?>
            <!-- Test Start Section -->
            <div class="card" id="test-start">
                <h2>Start Your Entry Test</h2>
                <p>Once you click "Start Test", the timer will begin and you cannot pause the test.</p>
                
                <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 1.5rem; border-radius: 8px; margin: 2rem 0;">
                    <h3 style="color: #155724; margin-bottom: 1rem;">Ready to Begin?</h3>
                    <p style="color: #155724; margin-bottom: 1.5rem;">
                        Make sure you are in a quiet environment and have enough time to complete the test.
                    </p>
                    
                    <div id="pre-test-checks" style="margin-bottom: 2rem;">
                        <h4 style="color: #155724; margin-bottom: 1rem;">Pre-test Checklist:</h4>
                        <label class="option" style="display: flex; align-items: center; margin-bottom: 0.5rem; cursor: pointer;">
                            <input type="checkbox" id="check1" required style="margin-right: 0.5rem;">
                            <span>I have read and understood the instructions</span>
                        </label>
                        <label class="option" style="display: flex; align-items: center; margin-bottom: 0.5rem; cursor: pointer;">
                            <input type="checkbox" id="check2" required style="margin-right: 0.5rem;">
                            <span>I am ready to start the 60-minute test</span>
                        </label>
                        <label class="option" style="display: flex; align-items: center; margin-bottom: 0.5rem; cursor: pointer;">
                            <input type="checkbox" id="check3" required style="margin-right: 0.5rem;">
                            <span>I understand I cannot retake this test</span>
                        </label>
                    </div>
                    
                    <button id="startTestBtn" class="btn btn-success" style="font-size: 1.2rem; padding: 1rem 2rem;" disabled>
                        🚀 Start Entry Test
                    </button>
                </div>
            </div>
            <?php else: ?>
            <!-- Test Completed Section -->
            <div class="card">
                <h2>Test Completed</h2>
                <div class="alert alert-success">
                    <p>Congratulations! You have successfully completed the entry test.</p>
                </div>
                <p>You can view your detailed results and performance analysis.</p>
                <a href="test_results.php" class="btn btn-primary">View Test Results</a>
            </div>
            
            <!-- Reset Request Section -->
            <div class="card">
                <h2>Request Test Reset</h2>
                <p>If you need to retake the test (e.g., due to technical issues or special circumstances), you can request a reset from your instructor.</p>
                
                <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 1rem; border-radius: 8px; margin: 1rem 0;">
                    <h4 style="color: #856404; margin-bottom: 0.5rem;">⚠️ Important Information:</h4>
                    <ul style="color: #856404; margin: 0;">
                        <li>Test resets are only granted for valid reasons (technical issues, emergencies, etc.)</li>
                        <li>Your instructor will review your request and may approve or deny it</li>
                        <li>If approved, your current test results will be permanently deleted</li>
                        <li>You will need to complete the entire test again from the beginning</li>
                    </ul>
                </div>
                
                <form method="POST" onsubmit="return confirm('Are you sure you want to request a test reset? This will notify your instructor.')">
                    <div class="form-group">
                        <label for="resetReason">Reason for Reset Request:</label>
                        <select id="resetReason" name="reset_reason" class="form-control" required>
                            <option value="">Select a reason</option>
                            <option value="technical_issue">Technical Issue (Browser/Internet problems)</option>
                            <option value="emergency">Emergency/Personal Issue</option>
                            <option value="time_issue">Time Management Issue</option>
                            <option value="other">Other (Please specify)</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="resetDetails">Additional Details:</label>
                        <textarea id="resetDetails" name="reset_details" class="form-control" rows="4" 
                                  placeholder="Please provide specific details about why you need a test reset..."></textarea>
                    </div>
                    
                    <button type="submit" name="request_reset" class="btn btn-warning">Request Test Reset</button>
                </form>
                
                <div style="margin-top: 1rem; font-size: 0.9rem; color: #6c757d;">
                    <strong>Contact Instructor:</strong> If you need immediate assistance, contact your instructor directly at instructor@nu.edu.pk
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Check if test was already started
            const testStarted = localStorage.getItem('testStarted');
            const testStartTime = localStorage.getItem('testStartTime');
            
            if (testStarted && testStartTime) {
                const currentTime = Date.now();
                const elapsed = currentTime - parseInt(testStartTime);
                const testDuration = 60 * 60 * 1000; // 60 minutes in milliseconds
                
                if (elapsed < testDuration) {
                    // Test is still active, redirect to test interface
                    window.location.href = 'test_interface.php';
                    return;
                }
            }
            
            // Pre-test checklist validation
            const checkboxes = document.querySelectorAll('#pre-test-checks input[type="checkbox"]');
            const startTestBtn = document.getElementById('startTestBtn');
            
            if (checkboxes.length > 0 && startTestBtn) {
                // Function to check if all checkboxes are checked
                function validateChecklist() {
                    const allChecked = Array.from(checkboxes).every(checkbox => checkbox.checked);
                    startTestBtn.disabled = !allChecked;
                    
                    // Store checklist state in localStorage
                    localStorage.setItem('checklistComplete', allChecked.toString());
                    
                    // Update button appearance
                    if (allChecked) {
                        startTestBtn.classList.remove('btn-disabled');
                        startTestBtn.setAttribute('aria-describedby', 'startHelp');
                    } else {
                        startTestBtn.classList.add('btn-disabled');
                        startTestBtn.removeAttribute('aria-describedby');
                    }
                }
                
                // Add event listeners to checkboxes
                checkboxes.forEach((checkbox, index) => {
                    checkbox.addEventListener('change', validateChecklist);
                    
                    // Load saved state
                    const savedState = localStorage.getItem(`checkbox_${index}`);
                    if (savedState === 'true') {
                        checkbox.checked = true;
                    }
                    
                    // Save state on change
                    checkbox.addEventListener('change', function() {
                        localStorage.setItem(`checkbox_${index}`, this.checked.toString());
                    });
                });
                
                // Initial validation
                validateChecklist();
                
                // Start test button click handler
                startTestBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // Final validation
                    const allChecked = Array.from(checkboxes).every(checkbox => checkbox.checked);
                    if (!allChecked) {
                        alert('Please complete all checklist items before starting the test.');
                        return;
                    }
                    
                    // Confirm start
                    if (confirm('Are you sure you want to start the test? The timer will begin immediately.')) {
                        // Set test start data
                        const startTime = Date.now();
                        localStorage.setItem('testStarted', 'true');
                        localStorage.setItem('testStartTime', startTime.toString());
                        localStorage.setItem('testDuration', (60 * 60 * 1000).toString()); // 60 minutes
                        
                        // Clear checklist data
                        checkboxes.forEach((checkbox, index) => {
                            localStorage.removeItem(`checkbox_${index}`);
                        });
                        localStorage.removeItem('checklistComplete');
                        
                        // Store student session info
                        localStorage.setItem('studentId', '<?= $_SESSION['user_id'] ?>');
                        localStorage.setItem('studentEmail', '<?= $_SESSION['user_email'] ?>');
                        
                        // Initialize test progress
                        localStorage.setItem('currentSubject', '');
                        localStorage.setItem('currentCLO', '');
                        localStorage.setItem('testProgress', '0');
                        localStorage.setItem('answeredQuestions', '0');
                        
                        // Redirect to test interface
                        window.location.href = 'test_interface.php';
                    }
                });
            }
            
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
                        localStorage.setItem('lastDashboardSection', targetId);
                    }
                });
            });
            
            // Restore last visited section
            const lastSection = localStorage.getItem('lastDashboardSection');
            if (lastSection) {
                const element = document.getElementById(lastSection);
                if (element) {
                    setTimeout(() => {
                        element.scrollIntoView({ behavior: 'smooth' });
                    }, 500);
                }
            }
            
            // Add accessibility enhancements
            const instructionList = document.querySelectorAll('#instructions ul li');
            instructionList.forEach((item, index) => {
                item.setAttribute('role', 'listitem');
                item.setAttribute('aria-label', `Instruction ${index + 1}: ${item.textContent}`);
            });
            
            // Add ARIA labels to checkboxes
            checkboxes.forEach((checkbox, index) => {
                const labels = [
                    'Confirmation of reading instructions',
                    'Confirmation of time readiness',
                    'Understanding of test retake policy'
                ];
                checkbox.setAttribute('aria-label', labels[index] || `Checklist item ${index + 1}`);
            });
            
            // Page visibility handling (prevent cheating)
            let visibilityWarnings = parseInt(localStorage.getItem('visibilityWarnings') || '0');
            
            document.addEventListener('visibilitychange', function() {
                if (document.hidden) {
                    localStorage.setItem('pageHidden', Date.now().toString());
                } else {
                    const hiddenTime = localStorage.getItem('pageHidden');
                    if (hiddenTime) {
                        const hiddenDuration = Date.now() - parseInt(hiddenTime);
                        if (hiddenDuration > 5000) { // More than 5 seconds
                            visibilityWarnings++;
                            localStorage.setItem('visibilityWarnings', visibilityWarnings.toString());
                            
                            if (visibilityWarnings >= 3) {
                                alert('Warning: Multiple tab switches detected. This behavior is logged.');
                            }
                        }
                        localStorage.removeItem('pageHidden');
                    }
                }
            });
            
            // Prevent right-click and common shortcuts
            document.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                return false;
            });
            
            document.addEventListener('keydown', function(e) {
                // Prevent F12, Ctrl+Shift+I, Ctrl+U, etc.
                if (e.key === 'F12' || 
                    (e.ctrlKey && e.shiftKey && e.key === 'I') ||
                    (e.ctrlKey && e.key === 'u') ||
                    (e.ctrlKey && e.shiftKey && e.key === 'C')) {
                    e.preventDefault();
                    return false;
                }
            });
            
            // Store dashboard visit
            localStorage.setItem('dashboardVisited', Date.now().toString());
            localStorage.setItem('dashboardVisitCount', 
                (parseInt(localStorage.getItem('dashboardVisitCount') || '0') + 1).toString());
        });
        
        // Function to format time
        function formatTime(milliseconds) {
            const seconds = Math.floor(milliseconds / 1000);
            const minutes = Math.floor(seconds / 60);
            const hours = Math.floor(minutes / 60);
            
            if (hours > 0) {
                return `${hours}h ${minutes % 60}m ${seconds % 60}s`;
            } else if (minutes > 0) {
                return `${minutes}m ${seconds % 60}s`;
            } else {
                return `${seconds}s`;
            }
        }
        
        // Function to check browser compatibility
        function checkBrowserCompatibility() {
            const isSupported = 
                typeof(Storage) !== "undefined" && // localStorage support
                typeof(Promise) !== "undefined" && // Promise support
                typeof(fetch) !== "undefined"; // fetch API support
                
            if (!isSupported) {
                alert('Your browser may not be fully compatible with this test system. Please use a modern browser like Chrome, Firefox, or Safari.');
            }
            
            return isSupported;
        }
        
        // Check compatibility on load
        checkBrowserCompatibility();
        
        // Performance monitoring
        if ('performance' in window) {
            window.addEventListener('load', function() {
                const loadTime = performance.timing.loadEventEnd - performance.timing.navigationStart;
                localStorage.setItem('dashboardLoadTime', loadTime.toString());
            });
        }
    </script>
</body>
</html>