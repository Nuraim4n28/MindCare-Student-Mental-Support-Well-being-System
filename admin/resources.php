<?php
// Start session and enforce admin-only access
session_start();
require_once "../auth.php";
requireRole(['admin'], "../login.php");

// Load database connection and shared staff layout helper
require_once "../db.php";
require_once "../includes/staff_layout.php";

// Initialize admin identity and alert message variables
$userName = $_SESSION['mindcareName'] ?? 'Admin';
$msg = "";
$err = "";

// Validate that a resource URL uses an explicit HTTP or HTTPS scheme
function isValidHttpUrl(string $url): bool {
    $parts = parse_url($url);
    if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
        return false;
    }
    return in_array(strtolower($parts['scheme']), ['http', 'https'], true);
}

// Fetch existing resource data when editing a specific record
$editResource = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $eStmt = $conn->prepare("SELECT resource_id, category, title, description, resource_link FROM resources WHERE resource_id = ? LIMIT 1");
        $eStmt->bind_param("i", $editId);
        $eStmt->execute();
        $editResource = $eStmt->get_result()->fetch_assoc();
        $eStmt->close();
    }
}

// Handle resource create, update, and delete submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $rid = (int)($_POST['resource_id'] ?? 0);
        $cat = trim($_POST['category'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $link = trim($_POST['resource_link'] ?? '');

        if ($cat === '' || $title === '' || $link === '' || $desc === '') {
            $err = "Category, title, link, and description are required.";
        } elseif (!isValidHttpUrl($link)) {
            $err = "Resource link must be a valid http:// or https:// URL.";
        } else {
            if ($rid > 0) {
                // Update existing wellness resource
                $stmt = $conn->prepare("UPDATE resources SET category = ?, title = ?, description = ?, resource_link = ? WHERE resource_id = ?");
                $stmt->bind_param("ssssi", $cat, $title, $desc, $link, $rid);
                if ($stmt->execute()) {
                    $msg = "Wellness resource updated.";
                    $editResource = null;
                } else {
                    $err = "Unable to update resource.";
                }
                $stmt->close();
            } else {
                // Publish a new wellness resource
                $stmt = $conn->prepare("INSERT INTO resources (category, title, description, resource_link) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $cat, $title, $desc, $link);
                if ($stmt->execute()) {
                    $msg = "Wellness resource published.";
                } else {
                    $err = "Unable to publish resource.";
                }
                $stmt->close();
            }
        }
    } elseif ($action === 'delete') {
        // Delete selected wellness resource by ID
        $rid = (int)($_POST['resource_id'] ?? 0);
        if ($rid > 0) {
            $del = $conn->prepare("DELETE FROM resources WHERE resource_id = ?");
            $del->bind_param("i", $rid);
            if ($del->execute()) {
                $msg = "Resource removed.";
            } else {
                $err = "Unable to remove resource.";
            }
            $del->close();
        }
    }
}

// Fetch all published wellness resources ordered newest first
$resources = [];
$res = $conn->query("SELECT resource_id, category, title, description, resource_link FROM resources ORDER BY resource_id DESC");
while ($r = $res->fetch_assoc()) {
    $resources[] = $r;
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
renderStaffHeader("Admin Portal", "Wellness Resources", "resources.php", $userName, $aNav, "04");
?>
<style>
    /* Resource form grid, action buttons, and responsive layout */
    .res-form { display: grid; grid-template-columns: 1fr 1.5fr 1.5fr; gap: 12px; margin-bottom: 12px; }
    .res-form input { padding: 10px 12px; border: 1px solid #c6d9e7; border-radius: 9px; font-size: 13px; }
    .btn-primary { background: #285d82; color: white; border: none; padding: 11px 20px; border-radius: 9px; font-size: 13px; font-weight: 700; cursor: pointer; }
    .btn-cancel { background: #edf6fc; color: #285d82; text-decoration: none; padding: 11px 16px; border-radius: 9px; font-size: 13px; font-weight: 700; display: inline-block; }
    .action-group { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
    .btn-edit { background: #edf6fc; color: #285d82; text-decoration: none; padding: 6px 11px; border-radius: 7px; font-size: 12px; font-weight: 700; display: inline-block; }
    @media (max-width: 900px) { .res-form { grid-template-columns: 1fr; } }
</style>

<!-- Page title and description -->
<h1 class="page-title">Wellness Resources</h1>
<p class="page-description">Publish curated articles and wellbeing links visible on the Student Resources page.</p>

<!-- Status and validation alerts -->
<?php if ($msg !== ""): ?><div class="msg-ok"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
<?php if ($err !== ""): ?><div class="msg-err"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

<!-- Add/edit wellness resource form card -->
<div class="card">
    <h2><?php echo $editResource ? 'Edit Resource' : 'Add New Resource'; ?></h2>
    <form method="POST" action="resources.php<?php echo $editResource ? '?edit=' . (int)$editResource['resource_id'] : ''; ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="resource_id" value="<?php echo (int)($editResource['resource_id'] ?? 0); ?>">
        <div class="res-form">
            <input type="text" name="category" value="<?php echo htmlspecialchars($editResource['category'] ?? ''); ?>" placeholder="Category (e.g. Stress Relief)" required>
            <input type="text" name="title" value="<?php echo htmlspecialchars($editResource['title'] ?? ''); ?>" placeholder="Resource Title" required>
            <input type="url" name="resource_link" value="<?php echo htmlspecialchars($editResource['resource_link'] ?? ''); ?>" placeholder="https://..." required>
        </div>
        <div style="margin-bottom:12px;">
            <input type="text" name="description" value="<?php echo htmlspecialchars($editResource['description'] ?? ''); ?>" placeholder="Short summary for students..." style="width:100%;padding:10px 12px;border:1px solid #c6d9e7;border-radius:9px;font-size:13px;" required>
        </div>
        <div class="action-group">
            <button type="submit" class="btn-primary"><?php echo $editResource ? 'Save Changes' : '+ Publish Resource'; ?></button>
            <?php if ($editResource): ?>
                <a href="resources.php" class="btn-cancel">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Published wellness resources table card -->
<div class="card">
    <h2>Published Resources</h2>
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Title</th>
                    <th>Description</th>
                    <th>Link</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($resources as $r): ?>
                    <tr>
                        <td><span class="badge badge-Completed"><?php echo htmlspecialchars($r['category']); ?></span></td>
                        <td><strong><?php echo htmlspecialchars($r['title']); ?></strong></td>
                        <td><?php echo htmlspecialchars($r['description']); ?></td>
                        <td><a href="<?php echo htmlspecialchars($r['resource_link']); ?>" target="_blank" rel="noopener noreferrer" style="color:#285d82;font-weight:700;">Open ↗</a></td>
                        <td>
                            <div class="action-group">
                                <a href="resources.php?edit=<?php echo (int)$r['resource_id']; ?>" class="btn-edit">Edit</a>
                                <!-- Delete resource confirmation form -->
                                <form method="POST" action="resources.php" onsubmit="return confirm('Delete this resource?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="resource_id" value="<?php echo (int)$r['resource_id']; ?>">
                                    <button type="submit" style="background:#fdecea;color:#c0392b;border:none;padding:6px 11px;border-radius:7px;font-size:12px;font-weight:700;cursor:pointer;">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
// Render staff layout footer and closing tags
renderStaffFooter();
?>