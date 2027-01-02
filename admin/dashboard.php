
<?php
// Start session and enforce admin-only access
session_start();
require_once "../auth.php";
requireRole(['admin'], "../login.php");

// Load database connection and shared staff layout helper
require_once "../db.php";
require_once "../includes/staff_layout.php";

// Retrieve logged-in admin name from session
$userName = $_SESSION['mindcareName'] ?? 'Admin';

// Query summary metric counts across users, counsellors, appointments, and assessments
$totalStudents = (int)$conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'student'")->fetch_assoc()['c'];
$totalCounsellors = (int)$conn->query("SELECT COUNT(*) AS c FROM counsellors")->fetch_assoc()['c'];
$totalAppts = (int)$conn->query("SELECT COUNT(*) AS c FROM appointments")->fetch_assoc()['c'];
$totalAssessments = (int)$conn->query("SELECT COUNT(*) AS c FROM assessments")->fetch_assoc()['c'];

// Fetch the 6 most recently registered user accounts
$recentUsers = [];
$uQ = $conn->query("SELECT full_name, email, role, status, created_at FROM users ORDER BY user_id DESC LIMIT 6");

while ($r = $uQ->fetch_assoc()) {
    $recentUsers[] = $r;
}

// Close database connection
$conn->close();

// Admin portal sidebar navigation items
$aNav = [
    'dashboard.php' => ['label' => 'Dashboard', 'svg' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
    'users.php' => ['label' => 'Manage Users', 'svg' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20a7 7 0 0 1 14 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 20a5 5 0 0 1 6 0"/>'],
    'counsellors.php' => ['label' => 'Counsellors', 'svg' => '<path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-3 2v-6.5A8.5 8.5 0 1 1 21 11.5Z"/>'],
    'resources.php' => ['label' => 'Wellness Resources', 'svg' => '<path d="M12 7v14"/><path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v18H5.5A2.5 2.5 0 0 0 3 23z"/><path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v18h6.5a2.5 2.5 0 0 1 2.5 2z"/>'],
    'profile.php' => ['label' => 'Account & Password', 'svg' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>'],
];

// Render staff layout header with active navigation state
renderStaffHeader("Admin Portal", "Admin Dashboard", "dashboard.php", $userName, $aNav, "01");
?>

<style>
    /* Recently registered accounts heading */
    .recent-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 14px;
    }

    .recent-heading h2 {
        margin-bottom: 0;
    }

    .recent-manage-link {
        font-size: 13px;
        color: #285d82;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }

    .recent-manage-link:hover {
        color: #5596bd;
    }

    /* Desktop table */
    .recent-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .recent-mobile-list {
        display: none;
    }

    /* Mobile account card */
    .recent-user-card {
        background: #ffffff;
        border: 1px solid #e5eef5;
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 12px;
        box-shadow: 0 3px 12px rgba(40, 93, 130, 0.04);
    }

    .recent-user-card:last-child {
        margin-bottom: 0;
    }

    .recent-user-name {
        color: #294c68;
        font-size: 14px;
        font-weight: 700;
        line-height: 1.5;
        margin-bottom: 7px;
        overflow-wrap: anywhere;
    }

    .recent-user-email {
        color: #71899c;
        font-size: 13px;
        line-height: 1.5;
        overflow-wrap: anywhere;
        word-break: break-word;
        margin-bottom: 13px;
    }

    .recent-user-details {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 9px;
        font-size: 12px;
        color: #56738a;
    }

    .recent-user-role {
        text-transform: capitalize;
        font-weight: 600;
        background: #edf6fc;
        padding: 5px 10px;
        border-radius: 20px;
    }

    .recent-user-date {
        color: #8197a9;
        font-size: 12px;
    }

    /* Mobile responsive layout */
    @media (max-width: 780px) {

        .recent-heading {
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
        }

        /* Hide desktop table on mobile */
        .recent-table-wrap {
            display: none;
        }

        /* Show mobile account cards */
        .recent-mobile-list {
            display: block;
            width: 100%;
        }

        .recent-user-card {
            padding: 15px;
        }

        .recent-user-details {
            gap: 8px;
        }
    }
</style>

<!-- Page title and overview subtitle -->
<h1 class="page-title">System Overview</h1>

<p class="page-description">
    Monitor users, counsellors, wellbeing assessments, and appointment activity across MindCare.
</p>

<!-- System-wide summary metric cards -->
<div class="stat-grid">

    <div class="stat-card">
        <div class="lbl">Registered Students</div>
        <div class="num"><?php echo $totalStudents; ?></div>
    </div>

    <div class="stat-card">
        <div class="lbl">Active Counsellors</div>
        <div class="num"><?php echo $totalCounsellors; ?></div>
    </div>

    <div class="stat-card">
        <div class="lbl">Total Appointments</div>
        <div class="num"><?php echo $totalAppts; ?></div>
    </div>

    <div class="stat-card">
        <div class="lbl">Assessments Taken</div>
        <div class="num"><?php echo $totalAssessments; ?></div>
    </div>

</div>

<!-- Recently Registered Accounts -->
<div class="card">

    <div class="recent-heading">

        <h2>Recently Registered Accounts</h2>

        <a href="users.php" class="recent-manage-link">
            Manage All Users →
        </a>

    </div>

    <!-- Original desktop table -->
    <div class="recent-table-wrap">

        <table>

            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($recentUsers as $u): ?>

                    <tr>

                        <td>
                            <strong>
                                <?php echo htmlspecialchars($u['full_name']); ?>
                            </strong>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($u['email']); ?>
                        </td>

                        <td style="text-transform:capitalize;">
                            <?php echo htmlspecialchars($u['role']); ?>
                        </td>

                        <td>
                            <span class="badge badge-<?php echo htmlspecialchars($u['status']); ?>">
                                <?php echo htmlspecialchars($u['status']); ?>
                            </span>
                        </td>

                        <td>
                            <?php echo htmlspecialchars(date("Y-m-d", strtotime($u['created_at']))); ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <!-- Mobile account cards -->
    <div class="recent-mobile-list">

        <?php foreach ($recentUsers as $u): ?>

            <div class="recent-user-card">

                <!-- User name -->
                <div class="recent-user-name">
                    <?php echo htmlspecialchars($u['full_name']); ?>
                </div>

                <!-- User email -->
                <div class="recent-user-email">
                    <?php echo htmlspecialchars($u['email']); ?>
                </div>

                <!-- User information -->
                <div class="recent-user-details">

                    <span class="recent-user-role">
                        <?php echo htmlspecialchars($u['role']); ?>
                    </span>

                    <span class="badge badge-<?php echo htmlspecialchars($u['status']); ?>">
                        <?php echo htmlspecialchars($u['status']); ?>
                    </span>

                    <span class="recent-user-date">
                        Joined:
                        <?php echo htmlspecialchars(date("Y-m-d", strtotime($u['created_at']))); ?>
                    </span>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

</div>

<?php
// Render staff layout footer and closing tags
renderStaffFooter();
?>
