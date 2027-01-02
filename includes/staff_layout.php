<?php
// Render the shared staff (admin/counsellor) layout header, sidebar, and top bar
function renderStaffHeader(string $roleTitle, string $pageTitle, string $activePage, string $userName, array $navItems, string $pageNumber = "01", string $avatarUrl = ""): void
{
    // Sanitize display values and resolve active breadcrumb label
    $safeName = htmlspecialchars($userName);
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $initial = htmlspecialchars(strtoupper(substr(trim($userName) !== '' ? $userName : 'U', 0, 1)));
    $currentLabel = $navItems[$activePage]['label'] ?? $pageTitle;
?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>MindCare | <?php echo htmlspecialchars($pageTitle); ?></title>
        <style>
            /* Reset and base page styling */
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
                font-family: 'Segoe UI', Arial, sans-serif;
            }

            body {
                min-height: 100vh;
                background: #eff6fb;
                color: #294c68;
            }

            /* Fixed left navigation sidebar */
            .sidebar {
                width: 245px;
                background: rgba(255, 255, 255, .96);
                backdrop-filter: blur(15px);
                -webkit-backdrop-filter: blur(15px);
                padding: 25px 18px;
                border-right: 1px solid #e1ebf2;
                position: fixed;
                height: 100vh;
                left: 0;
                top: 0;
                z-index: 100;
                display: flex;
                flex-direction: column;
                transition: transform .3s ease;
            }

            .sidebar-logo {
                text-align: center;
                margin-bottom: 30px;
            }

            .sidebar-logo a {
                display: inline-block;
            }

            .sidebar-logo img {
                width: 175px;
                max-height: 60px;
                object-fit: contain;
                display: block;
            }

            .sidebar-logo p {
                font-size: 10px;
                letter-spacing: 2px;
                color: #7892a7;
                margin-top: 7px;
                font-weight: 700;
            }

            .sidebar-menu {
                display: flex;
                flex-direction: column;
                gap: 7px;
            }

            .sidebar-menu a {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 12px 13px;
                border-radius: 10px;
                text-decoration: none;
                color: #56738a;
                font-size: 14px;
                font-weight: 500;
                transition: .25s ease;
            }

            .sidebar-menu a:hover {
                background: #edf6fc;
                color: #285d82;
            }

            .sidebar-menu a.active {
                background: linear-gradient(120deg, #285d82, #5596bd);
                color: white;
                box-shadow: 0 4px 12px rgba(40, 93, 130, .18);
                font-weight: 600;
            }

            .menu-icon {
                width: 22px;
                height: 22px;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }

            .menu-icon svg {
                width: 19px;
                height: 19px;
                fill: none;
                stroke: currentColor;
                stroke-width: 1.7;
                stroke-linecap: round;
                stroke-linejoin: round;
            }

            /* Sidebar bottom notice and sign-out button */
            .sidebar-bottom {
                margin-top: auto;
            }

            .help-box {
                background: #edf6fc;
                border-radius: 12px;
                padding: 14px;
                margin-bottom: 14px;
            }

            .help-box h4 {
                font-size: 13px;
                margin-bottom: 5px;
                color: #285d82;
            }

            .help-box p {
                font-size: 11px;
                line-height: 1.5;
                color: #71899c;
            }

            .signout {
                display: flex;
                align-items: center;
                gap: 12px;
                width: 100%;
                padding: 12px;
                border: none;
                background: transparent;
                border-radius: 10px;
                color: #b45d65;
                font-size: 14px;
                font-weight: 600;
                cursor: pointer;
                text-decoration: none;
                transition: .25s ease;
            }

            .signout:hover {
                background: #fff0f0;
            }

            /* Main content wrapper and sticky top header */
            .main-content {
                margin-left: 245px;
                width: calc(100% - 245px);
                min-height: 100vh;
                display: flex;
                flex-direction: column;
            }

            .top-header {
                height: 75px;
                padding: 0 40px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                background: rgba(255, 255, 255, .88);
                backdrop-filter: blur(15px);
                -webkit-backdrop-filter: blur(15px);
                border-bottom: 1px solid #e1ebf2;
                position: sticky;
                top: 0;
                z-index: 50;
            }

            .breadcrumb {
                font-size: 13px;
                color: #8298aa;
            }

            .breadcrumb span {
                color: #285d82;
                font-weight: 600;
            }

            .header-right {
                display: flex;
                align-items: center;
                gap: 12px;
            }

            .user-info {
                display: flex;
                align-items: center;
                gap: 10px;
                text-decoration: none;
            }

            .user-circle {
                width: 38px;
                height: 38px;
                border-radius: 50%;
                background: linear-gradient(135deg, #285d82, #73afd0);
                color: white;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 14px;
                font-weight: 700;
                overflow: hidden;
            }

            .user-circle img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }

            .user-name {
                font-size: 13px;
                font-weight: 600;
                color: #365c78;
            }

            .mobile-menu {
                display: none;
                border: none;
                background: #edf6fc;
                color: #285d82;
                width: 40px;
                height: 40px;
                border-radius: 10px;
                cursor: pointer;
                font-size: 22px;
            }

            /* Page body, cards, metrics, tables, and alerts */
            .content {
                padding: 38px 40px;
                max-width: 1380px;
                width: 100%;
                margin: 0 auto;
                flex: 1;
            }

            .page-label {
                font-size: 11px;
                letter-spacing: 2px;
                font-weight: 700;
                color: #83a9c3;
                margin-bottom: 10px;
            }

            .page-title {
                font-size: 32px;
                color: #285d82;
                margin-bottom: 8px;
            }

            .page-description {
                font-size: 14px;
                color: #8197a9;
                margin-bottom: 28px;
            }

            footer {
                text-align: center;
                padding: 24px;
                color: #9aabba;
                font-size: 12px;
            }

            .sidebar-overlay {
                display: none;
            }

            .card {
                background: white;
                border: 1px solid #e5eef5;
                border-radius: 18px;
                padding: 26px;
                box-shadow: 0 5px 18px rgba(40, 93, 130, 0.05);
                margin-bottom: 24px;
            }

            .card h2 {
                font-size: 19px;
                color: #285d82;
                margin-bottom: 14px;
            }

            .stat-grid {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 20px;
                margin-bottom: 28px;
            }

            .stat-card {
                background: white;
                border: 1px solid #e5eef5;
                border-radius: 16px;
                padding: 22px;
                box-shadow: 0 5px 18px rgba(40, 93, 130, 0.05);
            }

            .stat-card .lbl {
                font-size: 12px;
                color: #7e95a8;
                font-weight: 600;
                margin-bottom: 8px;
            }

            .stat-card .num {
                font-size: 30px;
                font-weight: 800;
                color: #285d82;
            }

            table {
                width: 100%;
                border-collapse: collapse;
            }

            th,
            td {
                text-align: left;
                padding: 13px 12px;
                border-bottom: 1px solid #eaf1f7;
                font-size: 13px;
            }

            th {
                color: #285d82;
                background: #f5faff;
                font-weight: 700;
            }

            .badge {
                padding: 4px 11px;
                border-radius: 20px;
                font-size: 11px;
                font-weight: 700;
                display: inline-block;
            }

            .badge-Pending,
            .badge-Moderate {
                background: #fff4e5;
                color: #b26a00;
            }

            .badge-Confirmed,
            .badge-Active,
            .badge-Lower {
                background: #e6f4ea;
                color: #1e7e34;
            }

            .badge-Completed {
                background: #e8f1fb;
                color: #285d82;
            }

            .badge-Cancelled,
            .badge-Inactive,
            .badge-Higher {
                background: #fdecea;
                color: #c0392b;
            }

            .msg-ok {
                background: #eafaf1;
                color: #1e7e34;
                border: 1px solid #c3e6cb;
                padding: 12px 15px;
                border-radius: 10px;
                font-size: 13px;
                margin-bottom: 18px;
            }

            .msg-err {
                background: #fff0f0;
                color: #c0392b;
                border: 1px solid #f1caca;
                padding: 12px 15px;
                border-radius: 10px;
                font-size: 13px;
                margin-bottom: 18px;
            }

            /* Responsive drawer and grid adjustments */
            @media (max-width: 1050px) {
                .stat-grid {
                    grid-template-columns: repeat(2, 1fr);
                }
            }

            @media (max-width: 780px) {
                .sidebar {
                    transform: translateX(-100%);
                    width: 245px;
                }

                .sidebar.show {
                    transform: translateX(0);
                }

                .sidebar-overlay.show {
                    display: block;
                    position: fixed;
                    inset: 0;
                    background: rgba(20, 40, 55, .35);
                    z-index: 90;
                }

                .main-content {
                    margin-left: 0;
                    width: 100%;
                }

                .top-header {
                    height: 65px;
                    padding: 0 18px;
                }

                .mobile-menu {
                    display: block;
                }

                .user-name {
                    display: none;
                }

                .content {
                    padding: 24px 18px;
                }

                .stat-grid {
                    grid-template-columns: 1fr;
                }
            }
        </style>
    </head>

    <body data-user-id="<?php echo $userId; ?>">
        <!-- Left navigation sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-logo">
                <a href="../index.php"><img src="../gambar/logo.png" alt="MindCare Logo"></a>
                <p><?php echo htmlspecialchars(strtoupper($roleTitle)); ?></p>
            </div>
            <!-- Dynamic role navigation links -->
            <nav class="sidebar-menu">
                <?php foreach ($navItems as $href => $item): ?>
                    <a href="<?php echo $href; ?>" class="<?php echo $activePage === $href ? 'active' : ''; ?>">
                        <span class="menu-icon"><svg viewBox="0 0 24 24"><?php echo $item['svg']; ?></svg></span>
                        <?php echo htmlspecialchars($item['label']); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <!-- Confidentiality note and sign-out action -->
            <div class="sidebar-bottom">
                <div class="help-box">
                    <h4>Confidentiality Notice</h4>
                    <p>All student assessment logs and session notes are protected under campus privacy policy.</p>
                </div>
                <a href="../logout.php" class="signout" onclick="return confirm('Are you sure you want to sign out?');">
                    <span class="menu-icon"><svg viewBox="0 0 24 24">
                            <path d="M10 17l5-5-5-5" />
                            <path d="M15 12H3" />
                            <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7" />
                        </svg></span>
                    Sign Out
                </a>
            </div>
        </aside>

        <!-- Backdrop overlay for mobile sidebar -->
        <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

        <!-- Main workspace container -->
        <main class="main-content">
            <!-- Sticky top bar with breadcrumb and profile link -->
            <header class="top-header">
                <div style="display:flex; align-items:center; gap:13px;">
                    <button class="mobile-menu" onclick="toggleSidebar()" aria-label="Open navigation menu">☰</button>
                    <div class="breadcrumb">MindCare / <?php echo htmlspecialchars($roleTitle); ?> / <span><?php echo htmlspecialchars($currentLabel); ?></span></div>
                </div>
                <div class="header-right">
                    <a href="profile.php" class="user-info" title="Account & Password Settings">
                        <div class="user-circle" id="headerAvatar">
                            <?php if ($avatarUrl !== ''): ?>
                                <img src="<?php echo htmlspecialchars($avatarUrl); ?>" alt="Profile">
                            <?php else: ?>
                                <?php echo $initial; ?>
                            <?php endif; ?>
                        </div>
                        <span class="user-name"><?php echo $safeName; ?></span>
                    </a>
                </div>
            </header>

            <!-- Page content slot -->
            <section class="content">
                <p class="page-label"><?php echo htmlspecialchars($pageNumber); ?> / MINDCARE</p>
            <?php
        }

        // Render the closing staff layout tags, copyright footer, and drawer scripts
        function renderStaffFooter(): void
        {
            ?>
            </section>
            <footer>© 2026 MindCare. All Rights Reserved.</footer>
        </main>
        <script>
            // Toggle mobile sidebar drawer and backdrop
            function toggleSidebar() {
                document.getElementById("sidebar").classList.toggle("show");
                document.getElementById("sidebarOverlay").classList.toggle("show");
            }

            // Close mobile sidebar drawer and backdrop
            function closeSidebar() {
                document.getElementById("sidebar").classList.remove("show");
                document.getElementById("sidebarOverlay").classList.remove("show");
            }
        </script>
    </body>

    </html>
<?php
        }
?>