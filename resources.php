<?php
// Start session and enforce student-only access
session_start();
require_once "auth.php";
requireRole(['student'], "login.php");

// Load database connection and shared student layout components
require_once "db.php";
require_once "includes/student_layout.php";

// Retrieve logged-in student name from session
$studentName = $_SESSION['mindcareName'] ?? 'Student';

// Fetch curated wellness resources from the database (newest first)
$dbResources = [];
$res = $conn->query("SELECT category, title, description, resource_link FROM resources ORDER BY resource_id DESC");
while ($row = $res->fetch_assoc()) {
    $dbResources[] = $row;
}

// Close database connection
$conn->close();

// Render the shared student header and navigation
renderStudentHeader("Resources", "resources.php", $studentName, "07");
?>
<style>
    /* =========================================
       INTRO BANNER & SECTION HEADINGS
    ========================================= */
    .intro-box {
        background: linear-gradient(120deg, #285d82, #5596bd); color: white;
        padding: 30px; border-radius: 18px; margin-bottom: 32px;
        box-shadow: 0 8px 22px rgba(40, 93, 130, .12);
    }
    .intro-box h2 { font-size: 21px; margin-bottom: 10px; }
    .intro-box p { font-size: 14px; line-height: 1.8; max-width: 760px; color: rgba(255, 255, 255, .92); }
    .section-title { font-size: 20px; color: #285d82; margin-bottom: 18px; }

    /* =========================================
       RESOURCE CARDS GRID
    ========================================= */
    .resource-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 22px; margin-bottom: 34px; }
    .resource-card {
        background: white; padding: 25px; border-radius: 16px; border: 1px solid #e5eef5;
        box-shadow: 0 5px 18px rgba(40, 93, 130, .05); transition: .3s ease;
        display: flex; flex-direction: column;
    }
    .resource-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(40, 93, 130, .1); }
    .resource-icon {
        width: 48px; height: 48px; background: #edf6fc; border-radius: 13px;
        display: flex; align-items: center; justify-content: center; font-size: 23px; margin-bottom: 16px;
    }
    .cat-tag {
        display: inline-block; font-size: 11px; font-weight: 700; color: #285d82;
        background: #edf6fc; padding: 4px 10px; border-radius: 20px; margin-bottom: 10px; align-self: flex-start;
    }
    .resource-card h3 { font-size: 17px; color: #315d7c; margin-bottom: 10px; }
    .resource-card p { font-size: 13px; line-height: 1.7; color: #8498a9; margin-bottom: 20px; flex: 1; }
    .read-more {
        background: #edf6fc; color: #285d82; border: none; padding: 11px 17px; border-radius: 9px;
        font-size: 12px; font-weight: 700; cursor: pointer; transition: .25s ease;
        align-self: flex-start; text-decoration: none; display: inline-block;
    }
    .read-more:hover { background: #285d82; color: white; }

    /* =========================================
       SELF-CARE REMINDER BANNER
    ========================================= */
    .reminder-box {
        margin-top: 10px; padding: 23px; background: #f5faff; border: 1px solid #e1edf5;
        border-radius: 15px; display: flex; align-items: center; gap: 15px;
    }
    .reminder-icon { font-size: 26px; }
    .reminder-box h3 { color: #315d7c; font-size: 15px; margin-bottom: 5px; }
    .reminder-box p { font-size: 12px; color: #8498a9; line-height: 1.6; }

    /* =========================================
       ARTICLE MODAL POPUP
    ========================================= */
    .modal {
        display: none; position: fixed; inset: 0; background: rgba(24, 48, 66, .55);
        z-index: 200; align-items: center; justify-content: center; padding: 20px; backdrop-filter: blur(4px);
    }
    .modal.show { display: flex; }
    .modal-content {
        background: white; width: 100%; max-width: 650px; max-height: 85vh; overflow-y: auto;
        padding: 35px; border-radius: 18px; position: relative;
    }
    .modal-content h2 { color: #285d82; font-size: 23px; margin-bottom: 18px; padding-right: 25px; }
    .modal-content p { color: #647d91; font-size: 14px; line-height: 1.85; margin-bottom: 14px; }
    .close-modal {
        position: absolute; right: 20px; top: 17px; border: none; background: #edf6fc;
        color: #285d82; width: 32px; height: 32px; border-radius: 50%; font-size: 19px; cursor: pointer;
    }
    .close-button {
        margin-top: 12px; background: #285d82; color: white; border: none;
        padding: 11px 22px; border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 600;
    }

    /* =========================================
       RESPONSIVE BREAKPOINTS
    ========================================= */
    @media (max-width: 1000px) { .resource-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 700px) { .resource-grid { grid-template-columns: 1fr; } }
</style>

<!-- Page title and description -->
<h1 class="page-title">Resources</h1>
<p class="page-description">Simple ideas and curated guides to support your everyday wellbeing.</p>

<!-- Welcome banner introducing the resources section -->
<div class="intro-box">
    <h2>Your wellbeing journey starts here 🌱</h2>
    <p>
        Taking care of your mental health is just as important as taking care of your physical health. Explore these interactive guides and campus-curated articles to manage emotions, build healthy habits, and maintain balance.
    </p>
</div>

<!-- Built-in interactive self-care guide cards -->
<h2 class="section-title">Quick Self-Care Guides</h2>
<div class="resource-grid">
    <div class="resource-card">
        <div class="resource-icon">🌿</div>
        <h3>Managing Stress</h3>
        <p>Learn practical ways to manage stress, understand your emotions and stay calm during challenging times.</p>
        <button class="read-more" onclick="openArticle('stress')">Read Guide →</button>
    </div>
    <div class="resource-card">
        <div class="resource-icon">🌙</div>
        <h3>Better Sleep Habits</h3>
        <p>Discover healthy sleeping habits that can improve your energy, concentration and emotional wellbeing.</p>
        <button class="read-more" onclick="openArticle('sleep')">Read Guide →</button>
    </div>
    <div class="resource-card">
        <div class="resource-icon">⚖️</div>
        <h3>Study-Life Balance</h3>
        <p>Find ways to balance your academic responsibilities, personal life and mental health.</p>
        <button class="read-more" onclick="openArticle('balance')">Read Guide →</button>
    </div>
</div>

<!-- Dynamic articles loaded from the database -->
<?php if (!empty($dbResources)): ?>
    <h2 class="section-title">Curated Campus & Global Articles</h2>
    <div class="resource-grid">
        <?php foreach ($dbResources as $item): ?>
            <div class="resource-card">
                <span class="cat-tag"><?php echo htmlspecialchars($item['category']); ?></span>
                <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                <p><?php echo htmlspecialchars($item['description']); ?></p>
                <a href="<?php echo htmlspecialchars($item['resource_link']); ?>" target="_blank" rel="noopener noreferrer" class="read-more">Open Resource ↗</a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Supportive self-care reminder notice -->
<div class="reminder-box">
    <div class="reminder-icon">💙</div>
    <div>
        <h3>Remember to take care of yourself</h3>
        <p>You do not have to be productive all the time. Give yourself permission to rest, recharge and ask for help when you need it.</p>
    </div>
</div>

<!-- Modal dialog for displaying selected self-care guide -->
<div class="modal" id="articleModal" onclick="if(event.target.id==='articleModal') closeArticle();">
    <div class="modal-content">
        <button class="close-modal" onclick="closeArticle()" aria-label="Close modal">×</button>
        <h2 id="articleTitle"></h2>
        <div id="articleBody"></div>
        <button class="close-button" onclick="closeArticle()">Close</button>
    </div>
</div>

<script>
// Static content for the built-in self-care guide modals
const articles = {
    stress: {
        title: "Managing Stress",
        body: `
            <p>Stress is a normal part of university life, especially with deadlines and exams. Learning healthy coping strategies helps protect your mental wellbeing.</p>
            <p><strong>1. Identify your stress triggers:</strong> Pay attention to situations that make you feel overwhelmed so you can plan ahead.</p>
            <p><strong>2. Practise deep breathing:</strong> Inhale slowly for 4 seconds, hold briefly, and exhale gently for 6 seconds.</p>
            <p><strong>3. Break assignments into small steps:</strong> Focus on one manageable task at a time rather than the entire workload at once.</p>
            <p><strong>4. Take regular breaks:</strong> Short 5-to-10-minute breaks between study blocks restore focus and prevent burnout.</p>
        `
    },
    sleep: {
        title: "Better Sleep Habits",
        body: `
            <p>Consistent, restorative sleep strengthens memory, focus, and emotional resilience.</p>
            <p><strong>1. Keep a regular sleep schedule:</strong> Aim to sleep and wake around the same time daily, even on weekends.</p>
            <p><strong>2. Wind down from screens:</strong> Put away phones and laptops 30 minutes before bed to let your mind relax.</p>
            <p><strong>3. Keep your room cool and quiet:</strong> A comfortable environment signals your body that it is time to rest.</p>
            <p><strong>4. Limit late caffeine:</strong> Avoid coffee or energy drinks in the late afternoon and evening.</p>
        `
    },
    balance: {
        title: "Study-Life Balance",
        body: `
            <p>A healthy university experience leaves space for academics, rest, hobbies, and supportive friendships.</p>
            <p><strong>1. Plan realistic daily schedules:</strong> Include meals, rest, and downtime alongside study blocks.</p>
            <p><strong>2. Prioritise what matters most:</strong> Complete high-priority tasks first instead of trying to do everything simultaneously.</p>
            <p><strong>3. Make time for hobbies and movement:</strong> Even a short walk outdoors refreshes your mood.</p>
            <p><strong>4. Know your limits:</strong> It is okay to say no to extra commitments when you need time to recharge.</p>
        `
    }
};

// Populate and display the guide modal for the selected key
function openArticle(key) {
    const a = articles[key];
    if (!a) return;
    document.getElementById("articleTitle").textContent = a.title;
    document.getElementById("articleBody").innerHTML = a.body;
    document.getElementById("articleModal").classList.add("show");
}

// Hide the guide modal
function closeArticle() {
    document.getElementById("articleModal").classList.remove("show");
}
</script>
<?php
// Render the shared student footer and close layout tags
renderStudentFooter();
?>