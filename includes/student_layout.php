<?php
// Render the shared student portal header, sidebar navigation, and top bar
function renderStudentHeader(string $pageTitle, string $activePage, string $studentName, string $pageNumber = "01", string $avatarUrl = ""): void
{
    // Escape display values and resolve user avatar from session if not passed
    $safeName = htmlspecialchars($studentName);
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $initial = htmlspecialchars(strtoupper(substr(trim($studentName) !== '' ? $studentName : 'S', 0, 1)));
    if ($avatarUrl === '' && !empty($_SESSION['avatar_path']) && strpos($_SESSION['avatar_path'], 'uploads/avatars/') === 0) {
        $avatarUrl = $_SESSION['avatar_path'];
    }

    // Student portal navigation links and SVG icons
    $navItems = [
        'dashboard.php' => ['label' => 'Dashboard', 'svg' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
        'assessment.php' => ['label' => 'Self-Assessment', 'svg' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2h6v2"/><path d="M9 10h6M9 14h6M9 18h3"/>'],
        'resources.php' => ['label' => 'Resources', 'svg' => '<path d="M12 7v14"/><path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v18H5.5A2.5 2.5 0 0 0 3 23z"/><path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v18h6.5a2.5 2.5 0 0 1 2.5 2z"/>'],
        'counselling.php' => ['label' => 'Counselling', 'svg' => '<path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-3 2v-6.5A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8 11h8M8 15h5"/>'],
        'progress.php' => ['label' => 'My Progress', 'svg' => '<path d="M3 3v18h18"/><path d="m7 14 4-4 4 3 6-7"/>'],
        'profile.php' => ['label' => 'My Profile', 'svg' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>'],
    ];
    $currentLabel = $navItems[$activePage]['label'] ?? $pageTitle;
?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>MindCare | <?php echo htmlspecialchars($pageTitle); ?></title>
        <style>
            /* Reset and base portal styling */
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

            /* Fixed sidebar navigation */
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
                transition: transform .25s ease;
            }

            .sidebar-menu a:hover .menu-icon svg {
                transform: scale(1.1);
            }

            /* Sidebar support box and sign-out action */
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

            /* Main workspace and sticky top header */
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

            /* Content container, headings, footer, and mobile drawer */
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

                .page-title {
                    font-size: 26px;
                }
            }
        </style>
    </head>

    <body data-user-id="<?php echo $userId; ?>">
        <!-- Student sidebar navigation -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-logo">
                <a href="index.php"><img src="gambar/logo.png" alt="MindCare Logo"></a>
                <p>STUDENT WELLBEING</p>
            </div>

            <!-- Portal menu links -->
            <nav class="sidebar-menu">
                <?php foreach ($navItems as $href => $item): ?>
                    <a href="<?php echo $href; ?>" class="<?php echo $activePage === $href ? 'active' : ''; ?>">
                        <span class="menu-icon"><svg viewBox="0 0 24 24"><?php echo $item['svg']; ?></svg></span>
                        <?php echo htmlspecialchars($item['label']); ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <!-- Support note and sign-out button -->
            <div class="sidebar-bottom">
                <div class="help-box">
                    <h4>Need someone to talk to?</h4>
                    <p>Your mental wellbeing matters. Reach out whenever you need support.</p>
                </div>
                <a href="logout.php" class="signout" onclick="return confirm('Are you sure you want to sign out?');">
                    <span class="menu-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M10 17l5-5-5-5" />
                            <path d="M15 12H3" />
                            <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7" />
                        </svg>
                    </span>
                    Sign Out
                </a>
            </div>
        </aside>

        <!-- Mobile sidebar backdrop -->
        <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

        <!-- Main page container -->
        <main class="main-content">
            <!-- Sticky header with breadcrumb and student profile link -->
            <header class="top-header">
                <div style="display:flex; align-items:center; gap:13px;">
                    <button class="mobile-menu" onclick="toggleSidebar()" aria-label="Open navigation menu" id="menuButton">☰</button>
                    <div class="breadcrumb">MindCare / Student Portal / <span><?php echo htmlspecialchars($currentLabel); ?></span></div>
                </div>
                <div class="header-right">
                    <a href="profile.php" class="user-info" title="My Profile">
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

        // Render the closing student layout tags, footer, and drawer scripts
        function renderStudentFooter(): void
        {
            ?>
            </section>
            <footer>© 2026 MindCare. All Rights Reserved.</footer>
        </main>
        <script>
            // Toggle mobile sidebar drawer
            function toggleSidebar() {
                document.getElementById("sidebar").classList.toggle("show");
                document.getElementById("sidebarOverlay").classList.toggle("show");
            }

            // Close mobile sidebar drawer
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