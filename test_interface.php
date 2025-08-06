<?php
// test_interface.php - Main test interface with timer and questions
require_once 'config.php';

requireRole('student');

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
    // Handle error silently
}

// Get questions for Math and English
$questions = [];
try {
    $stmt = $pdo->query("SELECT * FROM questions WHERE subject IN ('Math', 'English') ORDER BY subject, clo, id");
    $allQuestions = $stmt->fetchAll();
    
    // Group questions by subject and CLO
    foreach ($allQuestions as $q) {
        $questions[$q['subject']][$q['clo']][] = $q;
    }
} catch (PDOException $e) {
    $questions = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Entry Test Interface">
    <title>Entry Test - In Progress</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <!-- Timer Display -->
    <div id="timer" class="timer" role="timer" aria-live="polite" aria-atomic="true">
        <div id="timeDisplay">60:00</div>
        <div style="font-size: 0.8rem;">Time Remaining</div>
    </div>

    <div class="container">
        <header class="header">
            <h1>Entry Test - In Progress</h1>
        </header>
        
        <!-- Progress Bar -->
        <div class="progress" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="20">
            <div id="progressBar" class="progress-bar" style="width: 0%"></div>
        </div>
        <div style="text-align: center; margin-bottom: 1rem;">
            <span id="progressText">0 of 20 questions answered</span>
        </div>
        
        <main>
            <!-- Subject Selection -->
            <div id="subjectSelection" class="card">
                <h2>Select Subject</h2>
                <p>Choose a subject to start answering questions. You can switch between subjects at any time.</p>
                
                <div class="grid grid-2" style="margin-top: 2rem;">
                    <button class="btn btn-primary" onclick="selectSubject('Math')" 
                            style="padding: 2rem; font-size: 1.2rem; height: auto;"
                            aria-describedby="math-desc">
                        📊 Mathematics
                        <div style="font-size: 0.9rem; margin-top: 0.5rem; opacity: 0.9;">
                            10 questions across 5 CLOs
                        </div>
                        <div id="mathProgress" style="font-size: 0.8rem; margin-top: 0.5rem; color: var(--success-color);">
                            <!-- Progress will be updated by JS -->
                        </div>
                    </button>
                    
                    <button class="btn btn-primary" onclick="selectSubject('English')" 
                            style="padding: 2rem; font-size: 1.2rem; height: auto;"
                            aria-describedby="english-desc">
                        📚 English
                        <div style="font-size: 0.9rem; margin-top: 0.5rem; opacity: 0.9;">
                            10 questions across 5 CLOs
                        </div>
                        <div id="englishProgress" style="font-size: 0.8rem; margin-top: 0.5rem; color: var(--success-color);">
                            <!-- Progress will be updated by JS -->
                        </div>
                    </button>
                </div>
                
                <!-- Submit button for subject selection -->
                <div style="margin-top: 2rem; text-align: center;">
                    <button onclick="showSubmitOption()" class="btn btn-success" style="font-size: 1.1rem; padding: 0.75rem 2rem;">
                        Review & Submit Test
                    </button>
                    <div style="margin-top: 0.5rem; font-size: 0.8rem; color: #6c757d;">
                        <strong>Keyboard shortcut:</strong> Ctrl+Enter to submit
                    </div>
                </div>
                
                <!-- Hidden descriptions for accessibility -->
                <div id="math-desc" style="display: none;">Mathematics section with 5 CLOs containing 2 questions each</div>
                <div id="english-desc" style="display: none;">English section with 5 CLOs containing 2 questions each</div>
            </div>
            
            <!-- CLO Selection -->
            <div id="cloSelection" class="card" style="display: none;">
                <h2 id="subjectTitle">Subject CLOs</h2>
                <p>Select a Course Learning Outcome (CLO) to answer its questions.</p>
                <button onclick="backToSubjects()" class="btn btn-warning" style="margin-bottom: 1rem;" aria-label="Go back to subject selection">
                    ← Back to Subjects
                </button>
                
                <div class="grid grid-3" id="cloButtons" role="group" aria-label="CLO selection buttons">
                    <!-- CLO buttons will be populated by JavaScript -->
                </div>
                
                <!-- Submit button for CLO selection -->
                <div style="margin-top: 2rem; text-align: center;">
                    <button onclick="showSubmitOption()" class="btn btn-success" style="font-size: 1.1rem; padding: 0.75rem 2rem;">
                        Review & Submit Test
                    </button>
                    <div style="margin-top: 0.5rem; font-size: 0.8rem; color: #6c757d;">
                        <strong>Keyboard shortcut:</strong> Ctrl+Enter to submit
                    </div>
                </div>
            </div>
            
            <!-- Question Display -->
            <div id="questionDisplay" class="card" style="display: none;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap;">
                    <h2 id="questionTitle">Question</h2>
                    <button onclick="backToCLOs()" class="btn btn-warning" aria-label="Go back to CLO selection">
                        ← Back to CLOs
                    </button>
                </div>
                
                <div id="questionContent">
                    <!-- Question content will be populated by JavaScript -->
                </div>
                
                <div id="questionNavigation" style="margin-top: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                    <button id="prevQuestionBtn" class="btn btn-secondary" onclick="previousQuestion()" style="display: none;" aria-label="Go to previous question">
                        ← Previous Question
                    </button>
                    <span id="questionCounter" style="font-weight: bold; color: var(--primary-color);" role="status" aria-live="polite"></span>
                    <button id="nextQuestionBtn" class="btn btn-secondary" onclick="nextQuestion()" style="display: none;" aria-label="Go to next question">
                        Next Question →
                    </button>
                </div>
                
                <!-- Submit button for question display -->
                <div style="margin-top: 1rem; text-align: center;">
                    <button onclick="showSubmitOption()" class="btn btn-success" style="font-size: 1.1rem; padding: 0.75rem 2rem;">
                        Review & Submit Test
                    </button>
                    <div style="margin-top: 0.5rem; font-size: 0.8rem; color: #6c757d;">
                        <strong>Keyboard shortcuts:</strong> Ctrl+Enter to submit • ← → to navigate
                    </div>
                </div>
            </div>
            
            <!-- Submit Test -->
            <div id="submitSection" class="card" style="display: none;">
                <h2>Submit Test</h2>
                <p>You have answered all questions or the time has expired. Review your answers and submit the test.</p>
                
                <div id="testSummary" style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin: 1rem 0;">
                    <!-- Test summary will be populated by JavaScript -->
                </div>
                
                <div style="margin-top: 2rem;">
                    <button onclick="reviewAnswers()" class="btn btn-secondary" style="margin-right: 1rem;">
                        Review Answers
                    </button>
                    <button onclick="submitTest()" class="btn btn-success" style="font-size: 1.1rem; padding: 0.75rem 2rem;">
                        Submit Test
                    </button>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Hidden form for submitting answers -->
    <form id="submitForm" method="POST" action="submit_test.php" style="display: none;">
        <input type="hidden" id="answersData" name="answers" value="">
        <input type="hidden" id="timeData" name="time_taken" value="">
    </form>
    
    <script>
        // Test configuration and state
        const testConfig = {
            duration: 60 * 60 * 1000, // 60 minutes in milliseconds
            subjects: ['Math', 'English'],
            clos: ['CLO1', 'CLO2', 'CLO3', 'CLO4', 'CLO5'],
            questionsPerCLO: 2
        };
        
        // Questions data from PHP
        const questionsData = <?= json_encode($questions) ?>;
        
        // Test state
        let testState = {
            startTime: parseInt(localStorage.getItem('testStartTime')) || Date.now(),
            currentSubject: localStorage.getItem('currentSubject') || '',
            currentCLO: localStorage.getItem('currentCLO') || '',
            currentQuestionIndex: parseInt(localStorage.getItem('currentQuestionIndex')) || 0,
            answers: JSON.parse(localStorage.getItem('testAnswers') || '{}'),
            timeRemaining: 0,
            isSubmitted: false
        };
        
        // Timer variables
        let timerInterval;
        let timeWarningShown = false;
        
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize test
            initializeTest();
            startTimer();
            updateProgress();
            showSubjectSelection();
            
            // Add event listeners for browser events
            window.addEventListener('beforeunload', function(e) {
                if (!testState.isSubmitted) {
                    e.preventDefault();
                    e.returnValue = 'Are you sure you want to leave? Your test progress will be lost.';
                }
            });
            
            // Prevent going back
            window.addEventListener('popstate', function(e) {
                if (!testState.isSubmitted) {
                    window.history.pushState(null, null, window.location.pathname);
                    alert('You cannot navigate away during the test.');
                }
            });
            
            // Push initial state to prevent back navigation
            window.history.pushState(null, null, window.location.pathname);
        });
        
        function initializeTest() {
            // Validate test start
            const savedStartTime = localStorage.getItem('testStartTime');
            if (!savedStartTime) {
                alert('Invalid test session. Redirecting to dashboard.');
                window.location.href = 'student_dashboard.php';
                return;
            }
            
            // Check if time has expired
            const elapsed = Date.now() - testState.startTime;
            if (elapsed >= testConfig.duration) {
                alert('Test time has expired. Auto-submitting your answers.');
                submitTest();
                return;
            }
            
            testState.timeRemaining = testConfig.duration - elapsed;
            
            // Update progress display
            updateSubjectProgress();
        }
        
        function startTimer() {
            const timerDisplay = document.getElementById('timeDisplay');
            const timerElement = document.getElementById('timer');
            
            timerInterval = setInterval(function() {
                const elapsed = Date.now() - testState.startTime;
                testState.timeRemaining = testConfig.duration - elapsed;
                
                if (testState.timeRemaining <= 0) {
                    clearInterval(timerInterval);
                    alert('Time up! Auto-submitting your test.');
                    submitTest();
                    return;
                }
                
                // Update display
                const minutes = Math.floor(testState.timeRemaining / (1000 * 60));
                const seconds = Math.floor((testState.timeRemaining % (1000 * 60)) / 1000);
                timerDisplay.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                
                // Warning for last 5 minutes
                if (testState.timeRemaining <= 5 * 60 * 1000) {
                    timerElement.classList.add('warning');
                    
                    if (!timeWarningShown) {
                        timeWarningShown = true;
                        alert('Warning: Only 5 minutes remaining!');
                    }
                }
                
                // Update ARIA attributes
                timerElement.setAttribute('aria-label', `${minutes} minutes and ${seconds} seconds remaining`);
                
                // Save state
                localStorage.setItem('testTimeRemaining', testState.timeRemaining.toString());
            }, 1000);
        }
        
        function selectSubject(subject) {
            testState.currentSubject = subject;
            testState.currentCLO = '';
            testState.currentQuestionIndex = 0;
            
            localStorage.setItem('currentSubject', subject);
            localStorage.setItem('currentCLO', '');
            localStorage.setItem('currentQuestionIndex', '0');
            
            showCLOSelection();
        }
        
        function selectCLO(clo) {
            testState.currentCLO = clo;
            testState.currentQuestionIndex = 0;
            
            localStorage.setItem('currentCLO', clo);
            localStorage.setItem('currentQuestionIndex', '0');
            
            showQuestionDisplay();
        }
        
        function showSubjectSelection() {
            hideAllSections();
            document.getElementById('subjectSelection').style.display = 'block';
            updateSubjectProgress();
        }
        
        function showCLOSelection() {
            hideAllSections();
            const cloSection = document.getElementById('cloSelection');
            const subjectTitle = document.getElementById('subjectTitle');
            const cloButtons = document.getElementById('cloButtons');
            
            subjectTitle.textContent = `${testState.currentSubject} - Course Learning Outcomes`;
            
            // Generate CLO buttons
            let cloButtonsHTML = '';
            testConfig.clos.forEach(clo => {
                const cloQuestions = questionsData[testState.currentSubject] && questionsData[testState.currentSubject][clo] || [];
                const answeredCount = getAnsweredCount(testState.currentSubject, clo);
                const totalCount = cloQuestions.length;
                
                const isCompleted = answeredCount === totalCount && totalCount > 0;
                const buttonClass = isCompleted ? 'btn-success' : 'btn-primary';
                
                cloButtonsHTML += `
                    <button class="btn ${buttonClass}" onclick="selectCLO('${clo}')" 
                            style="padding: 1.5rem; height: auto;" 
                            aria-describedby="${clo}-desc">
                        ${clo}
                        <div style="font-size: 0.9rem; margin-top: 0.5rem; opacity: 0.9;">
                            ${totalCount} questions
                        </div>
                        <div style="font-size: 0.8rem; margin-top: 0.5rem;">
                            ${answeredCount}/${totalCount} answered
                        </div>
                    </button>
                `;
            });
            
            cloButtons.innerHTML = cloButtonsHTML;
            cloSection.style.display = 'block';
        }
        
        function showQuestionDisplay() {
            hideAllSections();
            const questionSection = document.getElementById('questionDisplay');
            displayCurrentQuestion();
            questionSection.style.display = 'block';
        }
        
        function displayCurrentQuestion() {
            const questions = questionsData[testState.currentSubject][testState.currentCLO];
            const question = questions[testState.currentQuestionIndex];
            const savedAnswer = testState.answers[`${testState.currentSubject}_${testState.currentCLO}_${question.id}`];
            
            document.getElementById('questionTitle').textContent = `${testState.currentSubject} - ${testState.currentCLO} - Question ${testState.currentQuestionIndex + 1} of ${questions.length}`;
            document.getElementById('questionCounter').textContent = `Question ${testState.currentQuestionIndex + 1} of ${questions.length}`;
            
            // Show/hide navigation buttons
            document.getElementById('prevQuestionBtn').style.display = testState.currentQuestionIndex > 0 ? 'block' : 'none';
            document.getElementById('nextQuestionBtn').style.display = testState.currentQuestionIndex < questions.length - 1 ? 'block' : 'none';
            
            document.getElementById('questionContent').innerHTML = `
                <div style="margin-bottom: 1.5rem;">
                    <h3 style="color: var(--primary-color); margin-bottom: 1rem;">Question ${testState.currentQuestionIndex + 1}</h3>
                    <p style="font-size: 1.1rem; line-height: 1.6; margin-bottom: 1.5rem;">${question.question}</p>
                </div>
                
                <div class="question-options">
                    <label class="option ${savedAnswer === 'A' ? 'selected' : ''}" onclick="selectAnswer('A', ${question.id})">
                        <input type="radio" name="question_${question.id}" value="A" 
                               ${savedAnswer === 'A' ? 'checked' : ''}
                               aria-label="Option A: ${question.option_a}">
                        <strong>A)</strong> ${question.option_a}
                    </label>
                    <label class="option ${savedAnswer === 'B' ? 'selected' : ''}" onclick="selectAnswer('B', ${question.id})">
                        <input type="radio" name="question_${question.id}" value="B" 
                               ${savedAnswer === 'B' ? 'checked' : ''}
                               aria-label="Option B: ${question.option_b}">
                        <strong>B)</strong> ${question.option_b}
                    </label>
                    <label class="option ${savedAnswer === 'C' ? 'selected' : ''}" onclick="selectAnswer('C', ${question.id})">
                        <input type="radio" name="question_${question.id}" value="C" 
                               ${savedAnswer === 'C' ? 'checked' : ''}
                               aria-label="Option C: ${question.option_c}">
                        <strong>C)</strong> ${question.option_c}
                    </label>
                    <label class="option ${savedAnswer === 'D' ? 'selected' : ''}" onclick="selectAnswer('D', ${question.id})">
                        <input type="radio" name="question_${question.id}" value="D" 
                               ${savedAnswer === 'D' ? 'checked' : ''}
                               aria-label="Option D: ${question.option_d}">
                        <strong>D)</strong> ${question.option_d}
                    </label>
                </div>
                
                <div style="margin-top: 1rem; padding: 0.5rem; background: #f8f9fa; border-radius: 4px; font-size: 0.9rem; color: #6c757d;">
                    <strong>Progress:</strong> ${getAnsweredCount(testState.currentSubject, testState.currentCLO)} of ${questions.length} questions answered in this CLO
                </div>
            `;
        }
        
        function selectAnswer(answer, questionId) {
            const answerKey = `${testState.currentSubject}_${testState.currentCLO}_${questionId}`;
            testState.answers[answerKey] = answer;
            
            // Save to localStorage
            localStorage.setItem('testAnswers', JSON.stringify(testState.answers));
            
            // Update UI
            const options = document.querySelectorAll('.option');
            options.forEach(option => option.classList.remove('selected'));
            
            const selectedOption = document.querySelector(`input[value="${answer}"]`).closest('.option');
            selectedOption.classList.add('selected');
            
            // Update progress
            updateProgress();
            updateSubjectProgress();
        }
        
        function previousQuestion() {
            if (testState.currentQuestionIndex > 0) {
                testState.currentQuestionIndex--;
                localStorage.setItem('currentQuestionIndex', testState.currentQuestionIndex.toString());
                displayCurrentQuestion();
            }
        }
        
        function nextQuestion() {
            const questions = questionsData[testState.currentSubject][testState.currentCLO];
            if (testState.currentQuestionIndex < questions.length - 1) {
                testState.currentQuestionIndex++;
                localStorage.setItem('currentQuestionIndex', testState.currentQuestionIndex.toString());
                displayCurrentQuestion();
            }
        }
        
        function backToSubjects() {
            testState.currentSubject = '';
            testState.currentCLO = '';
            testState.currentQuestionIndex = 0;
            
            localStorage.setItem('currentSubject', '');
            localStorage.setItem('currentCLO', '');
            localStorage.setItem('currentQuestionIndex', '0');
            
            showSubjectSelection();
        }
        
        function backToCLOs() {
            testState.currentCLO = '';
            testState.currentQuestionIndex = 0;
            
            localStorage.setItem('currentCLO', '');
            localStorage.setItem('currentQuestionIndex', '0');
            
            showCLOSelection();
        }
        
        function hideAllSections() {
            document.getElementById('subjectSelection').style.display = 'none';
            document.getElementById('cloSelection').style.display = 'none';
            document.getElementById('questionDisplay').style.display = 'none';
            document.getElementById('submitSection').style.display = 'none';
        }
        
        function getAnsweredCount(subject, clo) {
            let count = 0;
            const questions = questionsData[subject] && questionsData[subject][clo] || [];
            
            questions.forEach(q => {
                const answerKey = `${subject}_${clo}_${q.id}`;
                if (testState.answers[answerKey]) {
                    count++;
                }
            });
            
            return count;
        }
        
        function getTotalAnsweredCount() {
            return Object.keys(testState.answers).length;
        }
        
        function getTotalQuestionCount() {
            let total = 0;
            testConfig.subjects.forEach(subject => {
                if (questionsData[subject]) {
                    testConfig.clos.forEach(clo => {
                        if (questionsData[subject][clo]) {
                            total += questionsData[subject][clo].length;
                        }
                    });
                }
            });
            return total;
        }
        
        function updateProgress() {
            const answered = getTotalAnsweredCount();
            const total = getTotalQuestionCount();
            const percentage = total > 0 ? (answered / total) * 100 : 0;
            
            document.getElementById('progressBar').style.width = `${percentage}%`;
            document.getElementById('progressText').textContent = `${answered} of ${total} questions answered`;
            
            // Update progress bar ARIA attributes
            const progressBar = document.querySelector('.progress');
            progressBar.setAttribute('aria-valuenow', answered);
            progressBar.setAttribute('aria-valuemax', total);
            
            // Show submit section if all questions answered or time running out
            if (answered === total || testState.timeRemaining <= 2 * 60 * 1000) {
                showSubmitOption();
            }
        }
        
        function updateSubjectProgress() {
            // Update Math progress
            let mathAnswered = 0, mathTotal = 0;
            if (questionsData['Math']) {
                testConfig.clos.forEach(clo => {
                    if (questionsData['Math'][clo]) {
                        mathTotal += questionsData['Math'][clo].length;
                        mathAnswered += getAnsweredCount('Math', clo);
                    }
                });
            }
            
            // Update English progress
            let englishAnswered = 0, englishTotal = 0;
            if (questionsData['English']) {
                testConfig.clos.forEach(clo => {
                    if (questionsData['English'][clo]) {
                        englishTotal += questionsData['English'][clo].length;
                        englishAnswered += getAnsweredCount('English', clo);
                    }
                });
            }
            
            // Update UI
            const mathProgress = document.getElementById('mathProgress');
            const englishProgress = document.getElementById('englishProgress');
            
            if (mathProgress) {
                mathProgress.textContent = `${mathAnswered}/${mathTotal} completed`;
            }
            
            if (englishProgress) {
                englishProgress.textContent = `${englishAnswered}/${englishTotal} completed`;
            }
        }
        
        function showSubmitOption() {
            const answered = getTotalAnsweredCount();
            const total = getTotalQuestionCount();
            
            // If there are unanswered questions, show a confirmation dialog
            if (answered < total) {
                const unanswered = total - answered;
                const confirmSubmit = confirm(`You have ${unanswered} unanswered question(s). Are you sure you want to submit the test?\n\nYou can still go back to answer more questions if you want.`);
                if (!confirmSubmit) {
                    return;
                }
            }
            
            hideAllSections();
            const submitSection = document.getElementById('submitSection');
            const testSummary = document.getElementById('testSummary');
            
            testSummary.innerHTML = `
                <h3 style="margin-bottom: 1rem;">Test Summary</h3>
                <div class="grid grid-2">
                    <div>
                        <p><strong>Total Questions:</strong> ${total}</p>
                        <p><strong>Answered:</strong> ${answered}</p>
                        <p><strong>Remaining:</strong> ${total - answered}</p>
                    </div>
                    <div>
                        <p><strong>Time Remaining:</strong> ${formatTime(testState.timeRemaining)}</p>
                        <p><strong>Progress:</strong> ${Math.round((answered / total) * 100)}%</p>
                    </div>
                </div>
                ${answered < total ? '<p style="color: var(--warning-color); margin-top: 1rem;"><strong>Warning:</strong> You have unanswered questions. You can still submit the test or go back to answer more questions.</p>' : ''}
            `;
            
            submitSection.style.display = 'block';
        }
        
        function reviewAnswers() {
            showSubjectSelection();
        }
        
        function submitTest() {
            if (!confirm('Are you sure you want to submit the test? This action cannot be undone.')) {
                return;
            }
            
            // Clear timer
            clearInterval(timerInterval);
            testState.isSubmitted = true;
            
            // Calculate time taken
            const timeTaken = testConfig.duration - testState.timeRemaining;
            
            // Prepare form data
            document.getElementById('answersData').value = JSON.stringify(testState.answers);
            document.getElementById('timeData').value = timeTaken.toString();
            
            // Clear localStorage
            localStorage.removeItem('testStarted');
            localStorage.removeItem('testStartTime');
            localStorage.removeItem('testAnswers');
            localStorage.removeItem('currentSubject');
            localStorage.removeItem('currentCLO');
            localStorage.removeItem('currentQuestionIndex');
            localStorage.removeItem('testTimeRemaining');
            
            // Submit form
            document.getElementById('submitForm').submit();
        }
        
        function formatTime(milliseconds) {
            const totalSeconds = Math.floor(milliseconds / 1000);
            const minutes = Math.floor(totalSeconds / 60);
            const seconds = totalSeconds % 60;
            return `${minutes}:${seconds.toString().padStart(2, '0')}`;
        }
        
        // Prevent cheating attempts
        document.addEventListener('contextmenu', e => e.preventDefault());
        document.addEventListener('keydown', function(e) {
            if (e.key === 'F12' || 
                (e.ctrlKey && e.shiftKey && e.key === 'I') ||
                (e.ctrlKey && e.key === 'u') ||
                (e.ctrlKey && e.shiftKey && e.key === 'C')) {
                e.preventDefault();
                return false;
            }
            
            // Keyboard shortcuts for better accessibility
            if (e.ctrlKey && e.key === 'Enter') {
                e.preventDefault();
                showSubmitOption();
                return false;
            }
            
            // Arrow keys for navigation (only when on question page)
            if (document.getElementById('questionDisplay').style.display !== 'none') {
                if (e.key === 'ArrowLeft' && !e.ctrlKey && !e.shiftKey) {
                    e.preventDefault();
                    previousQuestion();
                } else if (e.key === 'ArrowRight' && !e.ctrlKey && !e.shiftKey) {
                    e.preventDefault();
                    nextQuestion();
                }
            }
        });
        
        // Track page visibility changes
        document.addEventListener('visibilitychange', function() {
            if (document.hidden && !testState.isSubmitted) {
                // Log suspicious activity
                const warnings = parseInt(localStorage.getItem('tabSwitchWarnings') || '0') + 1;
                localStorage.setItem('tabSwitchWarnings', warnings.toString());
                
                if (warnings >= 3) {
                    alert('Multiple tab switches detected. Please focus on the test.');
                }
            }
        });
    </script>
</body>
</html>