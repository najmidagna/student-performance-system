<?php
// Include the functions file where the function is defined
require_once __DIR__ . '/../includes/functions.php';

$studentId = $_GET['student_id'] ?? null;
$selectedStudent = null;

if ($studentId) {
    $selectedStudent = getStudent($pdo, $studentId);
}

$students = getStudents($pdo);
$notes = getCollaborativeNotes($pdo, $studentId);

// Handle form submission for adding a note
if ($_POST && isset($_POST['send_message'])) {
    $success = addCollaborativeNote(
        $pdo,
        $_POST['student_id'],
        $_POST['author_name'],
        $_POST['content'],
        $_POST['note_type'] ?? 'general',
        isset($_POST['is_private'])
    );
    
    // Redirect after adding the note
    header("Location: ?page=collaboration&student_id=" . $_POST['student_id']);
    exit;  // Ensure no further processing after redirect

}
?>

<!-- Teams-Style Chat Interface -->
<div style="height: calc(100vh - 120px); display: flex; background: #ffffff; border: 1px solid #e1e5e9; border-radius: 4px; overflow: hidden;">
    
    <!-- Left Sidebar -->
    <div style="width: 280px; background: #faf9f8; border-right: 1px solid #e1e5e9; display: flex; flex-direction: column;">
        <!-- Header -->
        <div style="padding: 16px; border-bottom: 1px solid #e1e5e9; background: #ffffff;">
            <h2 style="margin: 0 0 16px 0; font-size: 20px; font-weight: 600; color: #323130;">Select Student</h2>
            <div style="position: relative;">
                <i class="fas fa-search" style="position: absolute; left: 8px; top: 50%; transform: translateY(-50%); color: #605e5c; font-size: 14px;"></i>
                <input type="text" id="studentSearch" placeholder="Search students..." 
                       style="width: 100%; padding: 8px 8px 8px 32px; border: 1px solid #c8c6c4; border-radius: 2px; font-size: 14px; background: #ffffff;"
                       onkeyup="filterStudents()">
            </div>
        </div>
        
        <!-- Student List -->
        <div style="flex: 1; overflow-y: auto; padding: 0;">
            <?php foreach ($students as $student): ?>
    <div class="student-chat-item" 
         onclick="selectStudent('<?= $student['id'] ?>')"
         style="display: flex; align-items: center; gap: 12px; padding: 12px 16px; cursor: pointer; transition: background-color 0.2s; border-left: 3px solid transparent; <?= $selectedStudent && $selectedStudent['id'] == $student['id'] ? 'background: #deecf9; border-left-color: #0078d4;' : '' ?>"
         onmouseover="if(!'<?= $selectedStudent && $selectedStudent['id'] == $student['id'] ? 'selected' : '' ?>') this.style.background='#f3f2f1'"
         onmouseout="if(!'<?= $selectedStudent && $selectedStudent['id'] == $student['id'] ? 'selected' : '' ?>') this.style.background='transparent'">
        
        <div style="width: 36px; height: 36px; border-radius: 50%; background: #0078d4; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 14px; flex-shrink: 0;">
         <?= strtoupper(substr($student['name'], 0, 2)) ?>
        </div>

        <div style="flex: 1; min-width: 0;">
            <div style="font-weight: 600; font-size: 14px; margin-bottom: 2px; color: #323130; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                <?= sanitizeHtml($student['name']) ?>
            </div>
            <div style="font-size: 12px; color: #605e5c; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                <?= sanitizeHtml($student['student_id']) ?> • UEIS
            </div>
        </div>
    </div>
<?php endforeach; ?>

        </div>
    </div>
    
    <!-- Main Chat Area -->
    <div style="flex: 1; display: flex; flex-direction: column; background: #ffffff;">
        <?php if (!$selectedStudent): ?>
            <!-- Welcome State -->
            <div style="flex: 1; display: flex; align-items: center; justify-content: center; text-align: center; color: #605e5c;">
                <div>
                    <i class="fas fa-comments" style="font-size: 48px; margin-bottom: 16px; opacity: 0.3; color: #a19f9d;"></i>
                    <h3 style="margin: 0 0 8px 0; font-size: 20px; color: #323130;">Select a student to start chatting</h3>
                    <p style="margin: 0; font-size: 14px;">Choose a student from the left to begin a conversation</p>
                </div>
            </div>
        <?php else: ?>
            <!-- Chat Header -->
            <div style="padding: 12px 20px; border-bottom: 1px solid #e1e5e9; background: #ffffff; display: flex; align-items: center; gap: 12px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-comments" style="color: #0078d4; font-size: 16px;"></i>
                    <span style="font-size: 14px; color: #323130; font-weight: 500;"><?= sanitizeHtml($selectedStudent['name']) ?></span>
                </div>
                <div style="margin-left: auto; display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-video" style="color: #605e5c; font-size: 16px; cursor: pointer;" title="Start video call"></i>
                    <i class="fas fa-phone" style="color: #605e5c; font-size: 16px; cursor: pointer;" title="Start voice call"></i>
                    <i class="fas fa-ellipsis-h" style="color: #605e5c; font-size: 16px; cursor: pointer;" title="More options"></i>
                </div>
            </div>

            <!-- Messages Area -->
            <div style="flex: 1; background: #f3f2f1; display: flex; flex-direction: column; overflow: hidden;">
                <?php if (empty($notes)): ?>
                    <div style="flex: 1; display: flex; align-items: center; justify-content: center; text-align: center; color: #605e5c; padding: 40px;">
                        <div>
                            <div style="width: 80px; height: 80px; background: #e1e5e9; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                                <i class="fas fa-comments" style="font-size: 32px; color: #a19f9d;"></i>
                            </div>
                            <h3 style="margin: 0 0 8px 0; font-size: 18px; color: #323130; font-weight: 600;">Start a conversation</h3>
                            <p style="margin: 0; font-size: 14px; color: #605e5c;">Begin chatting with <?= sanitizeHtml($selectedStudent['name']) ?></p>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="flex: 1; overflow-y: auto; padding: 20px 20px 0;">
                        <div style="margin-bottom: 20px; text-align: center;">
                            <span style="background: #ffffff; padding: 4px 12px; border-radius: 16px; font-size: 12px; color: #605e5c; border: 1px solid #e1e5e9;">
                                Today, <?= date('F j') ?>
                            </span>
                        </div>
                        
                        <?php foreach ($notes as $note): ?>
                            <div style="margin-bottom: 20px; display: flex; align-items: flex-start; gap: 12px;">
                                <div style="width: 32px; height: 32px; border-radius: 50%; background: #0078d4; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 12px; flex-shrink: 0;">
                                    <?= strtoupper(substr($note['author_name'], 0, 2)) ?>
                                </div>
                                <div style="flex: 1; min-width: 0;">
                                    <div style="display: flex; align-items: baseline; gap: 8px; margin-bottom: 4px;">
                                        <span style="font-weight: 600; color: #323130; font-size: 14px;"><?= sanitizeHtml($note['author_name']) ?></span>
                                        <span style="font-size: 12px; color: #a19f9d;"><?= formatTime($note['created_at']) ?></span>
                                    </div>
                                    <div style="background: #ffffff; padding: 12px 16px; border-radius: 8px; border: 1px solid #e1e5e9; color: #323130; line-height: 1.4; font-size: 14px;">
                                        <?= nl2br(sanitizeHtml($note['content'])) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Message Input Area -->
                <div style="background: #ffffff; border-top: 1px solid #e1e5e9; padding: 16px 20px;">
                    <form method="POST" style="display: flex; flex-direction: column; gap: 12px;">
                        <input type="hidden" name="send_message" value="1">
                        <input type="hidden" name="student_id" value="<?= $selectedStudent['id'] ?>">
                        <input type="hidden" name="author_name" value="Program Leader">
                        
                        <!-- Message Input Box -->
                        <div style="border: 1px solid #c8c6c4; border-radius: 4px; background: #ffffff; position: relative;">
                            <div style="border-bottom: 1px solid #e1e5e9; padding: 8px 12px; background: #faf9f8; display: flex; align-items: center; gap: 12px; border-radius: 4px 4px 0 0;">
                                <i class="fas fa-bold" style="color: #605e5c; cursor: pointer; font-size: 14px;" title="Bold"></i>
                                <i class="fas fa-italic" style="color: #605e5c; cursor: pointer; font-size: 14px;" title="Italic"></i>
                                <i class="fas fa-underline" style="color: #605e5c; cursor: pointer; font-size: 14px;" title="Underline"></i>
                                <div style="width: 1px; height: 16px; background: #e1e5e9;"></div>
                                <i class="fas fa-paperclip" style="color: #605e5c; cursor: pointer; font-size: 14px;" title="Attach file"></i>
                                <i class="fas fa-smile" style="color: #605e5c; cursor: pointer; font-size: 14px;" title="Insert emoji"></i>
                                <div style="margin-left: auto;">
                                    <select name="note_type" style="padding: 4px 8px; border: 1px solid #c8c6c4; border-radius: 2px; font-size: 12px; background: white;">
                                        <option value="general">General Note</option>
                                        <option value="academic">Academic Note</option>
                                        <option value="counseling">Counseling Note</option>
                                        <option value="intervention">Intervention Note</option>
                                    </select>
                                </div>
                            </div>
                            <textarea name="content" placeholder="Type a message..." 
                                      style="width: 100%; min-height: 60px; padding: 12px; border: none; font-size: 14px; font-family: inherit; resize: none; outline: none; border-radius: 0 0 4px 4px;"
                                      required></textarea>
                        </div>
                        
                        <!-- Send Button -->
                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" name= "send_message" value="1" style="background: #0078d4; color: white; border: none; padding: 8px 20px; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: 500; display: flex; align-items: center; gap: 6px;"
                                    onmouseover="this.style.background='#106ebe'" onmouseout="this.style.background='#0078d4'">
                                <i class="fas fa-paper-plane" style="font-size: 12px;"></i>
                                Send
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>



<script>
function selectStudent(studentId) {
    if (studentId) {
        window.location.href = '?page=collaboration&student_id=' + studentId;
    } else {
        window.location.href = '?page=collaboration';
    }
}

function filterStudents() {
    const searchInput = document.getElementById('studentSearch');
    const searchTerm = searchInput.value.toLowerCase();
    const studentItems = document.querySelectorAll('.student-chat-item');
    
    studentItems.forEach(item => {
        const studentName = item.querySelector('div:nth-child(2) div:first-child').textContent.toLowerCase();
        const studentId = item.querySelector('div:nth-child(2) div:last-child').textContent.toLowerCase();
        
        if (studentName.includes(searchTerm) || studentId.includes(searchTerm)) {
            item.style.display = 'flex';
        } else {
            item.style.display = 'none';
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const messageInput = document.querySelector('textarea[name="content"]');
    if (messageInput) {
        messageInput.focus();
    }
});


// Simplified chat functionality - no modal needed

// Simulate real-time collaboration
function updateActiveUsers() {
    // In a real implementation, this would use WebSockets
    const activeUsers = document.getElementById('activeUsers');
    if (activeUsers) {
        // Simulate random collaborators joining/leaving
        const mockUsers = ['Academic Advisor', 'Counselor', 'Department Head'];
        const randomUser = mockUsers[Math.floor(Math.random() * mockUsers.length)];
        
        // Occasionally add a new user
        if (Math.random() > 0.95) {
            const newUserElement = document.createElement('div');
            newUserElement.style.cssText = 'display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem; background: #dbeafe; border-radius: 0.375rem; margin-top: 0.5rem;';
            newUserElement.innerHTML = `
                <div style="width: 8px; height: 8px; background: #3b82f6; border-radius: 50%;"></div>
                <span style="font-size: 0.875rem;">${randomUser}</span>
            `;
            
            activeUsers.appendChild(newUserElement);
            
            // Remove after 10 seconds
            setTimeout(() => {
                if (newUserElement.parentNode) {
                    newUserElement.remove();
                }
            }, 10000);
        }
    }
}

// Update active users every 5 seconds
if (<?= $selectedStudent ? 'true' : 'false' ?>) {
    setInterval(updateActiveUsers, 5000);
}

// Auto-save functionality (simulated)
let autoSaveTimeout;
function setupAutoSave() {
    const textarea = document.querySelector('textarea[name="content"]');
    if (textarea) {
        textarea.addEventListener('input', function() {
            clearTimeout(autoSaveTimeout);
            autoSaveTimeout = setTimeout(() => {
                // In a real implementation, this would save a draft
                console.log('Auto-saving draft...');
            }, 2000);
        });
    }
}

// Initialize auto-save when modal is shown
const originalShowModal = showAddNoteModal;
showAddNoteModal = function() {
    originalShowModal();
    setTimeout(setupAutoSave, 100);
};
</script>