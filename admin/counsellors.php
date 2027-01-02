<?php
// Start session and enforce admin-only access
session_start();
require_once "../auth.php";
requireRole(['admin'], "../login.php");

// Load database connection and shared staff layout helper
require_once "../db.php";
require_once "../includes/staff_layout.php";

// Initialize admin identity and status feedback variables
$userName = $_SESSION['mindcareName'] ?? 'Admin';
$msg = "";
$err = "";

// Fetch counsellor record for editing when an edit ID is supplied
$editRow = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $eStmt = $conn->prepare("SELECT counsellor_id, full_name, email, specialty, room_location, is_available FROM counsellors WHERE counsellor_id = ? LIMIT 1");
        $eStmt->bind_param("i", $editId);
        $eStmt->execute();
        $editRow = $eStmt->get_result()->fetch_assoc();
        $eStmt->close();
    }
}

// Handle create/update and availability toggle submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $cid = (int)($_POST['counsellor_id'] ?? 0);
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim(strtolower($_POST['email'] ?? ''));
        $specialty = trim($_POST['specialty'] ?? '');
        $room = trim($_POST['room_location'] ?? '');
        $avail = isset($_POST['is_available']) ? 1 : 0;

        // Validate required inputs and official UTeM staff email format
        if ($fullName === '' || $email === '' || $specialty === '') {
            $err = "Nama penuh, e-mel UTeM, dan kepakaran wajib diisi.";
        } elseif (($emailErr = validateOfficialEmail($email, 'counsellor')) !== '') {
            $err = $emailErr;
        } else {
            // Link counsellor profile to an existing counsellor user account if present
            $uStmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND role = 'counsellor' LIMIT 1");
            $uStmt->bind_param("s", $email);
            $uStmt->execute();
            $linkedUser = $uStmt->get_result()->fetch_assoc();
            $uStmt->close();
            $linkedUserId = $linkedUser ? (int)$linkedUser['user_id'] : null;

            if ($cid > 0) {
                // Update existing counsellor directory record
                $stmt = $conn->prepare(
                    "UPDATE counsellors
                     SET user_id = ?, full_name = ?, email = ?, specialty = ?, room_location = ?, is_available = ?
                     WHERE counsellor_id = ?"
                );
                $stmt->bind_param("issssii", $linkedUserId, $fullName, $email, $specialty, $room, $avail, $cid);
                $stmt->execute();
                $stmt->close();
                $msg = "Profil kaunselor berjaya dikemas kini.";
            } else {
                // Insert new counsellor directory record
                $stmt = $conn->prepare(
                    "INSERT INTO counsellors (user_id, full_name, email, specialty, room_location, is_available)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("issssi", $linkedUserId, $fullName, $email, $specialty, $room, $avail);
                $stmt->execute();
                $stmt->close();
                $msg = $linkedUserId
                    ? "Profil kaunselor ditambah dan dipautkan ke akaun pengguna sedia ada."
                    : "Profil kaunselor ditambah. Akaun log masuk akan aktif sebaik kaunselor mendaftar/diaktifkan di sistem.";
            }
        }
    } elseif ($action === 'toggle') {
        // Flip counsellor availability status
        $cid = (int)($_POST['counsellor_id'] ?? 0);
        $avail = (int)($_POST['is_available'] ?? 1);
        if ($cid > 0) {
            $tStmt = $conn->prepare("UPDATE counsellors SET is_available = ? WHERE counsellor_id = ?");
            $tStmt->bind_param("ii", $avail, $cid);
            $tStmt->execute();
            $tStmt->close();
            $msg = "Status ketersediaan kaunselor dikemas kini.";
        }
    }
}

// Query counsellor directory with optional search filter
$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $like = '%' . $search . '%';
    $qStmt = $conn->prepare(
        "SELECT c.counsellor_id, c.user_id, c.full_name, c.email, c.specialty, c.room_location, c.is_available
         FROM counsellors c
         WHERE c.full_name LIKE ? OR c.email LIKE ? OR c.specialty LIKE ?
         ORDER BY c.counsellor_id ASC"
    );
    $qStmt->bind_param("sss", $like, $like, $like);
    $qStmt->execute();
    $res = $qStmt->get_result();
    $counsellors = $res->fetch_all(MYSQLI_ASSOC);
    $qStmt->close();
} else {
    $counsellors = $conn->query(
        "SELECT counsellor_id, user_id, full_name, email, specialty, room_location, is_available
         FROM counsellors ORDER BY counsellor_id ASC"
    )->fetch_all(MYSQLI_ASSOC);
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
renderStaffHeader("Admin Portal", "Manage Counsellors", "counsellors.php", $userName, $aNav, "03");
?>
<style>
    /* Form grid, toolbar, and action buttons */
    .grid-form { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 12px; }
    .grid-form input { padding: 10px 12px; border: 1px solid #c6d9e7; border-radius: 9px; font-size: 13px; }
    .toolbar { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
    .toolbar input { padding: 9px 13px; border: 1px solid #c6d9e7; border-radius: 9px; font-size: 13px; min-width: 260px; }
    .btn-primary { background: #285d82; color: white; border: none; padding: 10px 18px; border-radius: 9px; font-size: 13px; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-block; }
    .btn-light { background: #edf6fc; color: #285d82; border: none; padding: 6px 11px; border-radius: 7px; font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-block; }

    /* Responsive form layout */
    @media (max-width: 900px) { .grid-form { grid-template-columns: 1fr; } }
</style>

<!-- Page title and description -->
<h1 class="page-title">Manage Counsellors</h1>
<p class="page-description">Daftar dan kemas kini direktori kaunselor menggunakan e-mel rasmi UTeM sedia ada.</p>

<!-- Status and validation alerts -->
<?php if ($msg !== ""): ?><div class="msg-ok"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
<?php if ($err !== ""): ?><div class="msg-err"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

<!-- Counsellor create/edit form card -->
<div class="card">
    <h2><?php echo $editRow ? 'Edit Profil Kaunselor' : 'Daftar Profil Kaunselor'; ?></h2>
    <form method="POST" action="counsellors.php">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="counsellor_id" value="<?php echo (int)($editRow['counsellor_id'] ?? 0); ?>">
        <div class="grid-form">
            <input type="text" name="full_name" value="<?php echo htmlspecialchars($editRow['full_name'] ?? ''); ?>" placeholder="Nama Penuh (cth. Dr. Hana)" required>
            <input type="email" name="email"
                   value="<?php echo htmlspecialchars($editRow['email'] ?? ''); ?>"
                   pattern="^[a-zA-Z0-9._%+-]+@utem\.edu\.my$"
                   title="E-mel rasmi staf mesti berakhir dengan @utem.edu.my"
                   placeholder="E-mel UTeM sedia ada (@utem.edu.my)" required>
            <input type="text" name="specialty" value="<?php echo htmlspecialchars($editRow['specialty'] ?? ''); ?>" placeholder="Kepakaran (cth. Academic Stress)" required>
            <input type="text" name="room_location" value="<?php echo htmlspecialchars($editRow['room_location'] ?? ''); ?>" placeholder="Lokasi Bilik (cth. Bilik 204)">
        </div>
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
            <label style="font-size:13px; display:flex; align-items:center; gap:8px;">
                <input type="checkbox" name="is_available" value="1" <?php echo (!isset($editRow['is_available']) || (int)$editRow['is_available'] === 1) ? 'checked' : ''; ?>>
                Tersedia untuk tempahan pelajar
            </label>
            <div style="display:flex; gap:8px;">
                <button type="submit" class="btn-primary"><?php echo $editRow ? 'Simpan Perubahan' : '+ Simpan Direktori'; ?></button>
                <?php if ($editRow): ?><a href="counsellors.php" class="btn-light" style="padding:10px 14px;">Batal</a><?php endif; ?>
            </div>
        </div>
    </form>
</div>

<!-- Counsellor directory search and table card -->
<div class="card">
    <div class="toolbar">
        <h2 style="margin-bottom:0;">Direktori Kaunselor</h2>
        <form method="GET" action="counsellors.php" style="display:flex; gap:8px;">
            <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cari nama, e-mel, atau kepakaran...">
            <button type="submit" class="btn-primary">Cari</button>
        </form>
    </div>
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>E-mel UTeM</th>
                    <th>Kepakaran</th>
                    <th>Lokasi</th>
                    <th>Akaun</th>
                    <th>Ketersediaan</th>
                    <th>Tindakan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($counsellors as $c): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($c['full_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($c['email']); ?></td>
                        <td><?php echo htmlspecialchars($c['specialty']); ?></td>
                        <td><?php echo htmlspecialchars($c['room_location'] ?: '—'); ?></td>
                        <td><span class="badge <?php echo $c['user_id'] ? 'badge-Active' : 'badge-Pending'; ?>"><?php echo $c['user_id'] ? 'Dipautkan' : 'Belum Dipaut'; ?></span></td>
                        <td><span class="badge <?php echo $c['is_available'] ? 'badge-Active' : 'badge-Inactive'; ?>"><?php echo $c['is_available'] ? 'Available' : 'Unavailable'; ?></span></td>
                        <td style="display:flex; gap:6px; flex-wrap:wrap;">
                            <a href="counsellors.php?edit=<?php echo (int)$c['counsellor_id']; ?>" class="btn-light">Edit</a>
                            <!-- Toggle availability form -->
                            <form method="POST" action="counsellors.php" style="display:inline;">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="counsellor_id" value="<?php echo (int)$c['counsellor_id']; ?>">
                                <input type="hidden" name="is_available" value="<?php echo $c['is_available'] ? 0 : 1; ?>">
                                <button type="submit" class="btn-light">Toggle</button>
                            </form>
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