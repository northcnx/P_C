<?php
/**
 * ADMIN DASHBOARD — index.php
 * สิทธิ์: admin
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

require_role(['admin']);

$pdo = getDB();
$root = '../';
$role = $_SESSION['role'];
$name = $_SESSION['firstname'] . ' ' . $_SESSION['lastname'];
$remaining = session_remaining();
$page_title = "Dashboard";

// ── ดึงรายการปีทั้งหมด ──────────────────────────────
$sql_years = 'SELECT id AS year_id, year FROM admin_year ORDER BY year DESC';
$year_data = $pdo->query($sql_years)->fetchAll();

// ปีที่เลือก
$selected_year = isset($_GET['year']) ? (int) $_GET['year'] : ($year_data[0]['year_id'] ?? 0);
$year_label = '';
foreach ($year_data as $y) {
    if ($y['year_id'] == $selected_year) {
        $year_label = $y['year'];
        break;
    }
}

// ── จำนวนรายงานทั้งหมด (ไม่กรองปี: 1 รายงาน = 1 คณะ × 1 ปี) ────────────
$total_entries = (int) $pdo->query('
    SELECT COUNT(DISTINCT CONCAT(affiliation_id,"-",year_id))
    FROM user_item
')->fetchColumn();

// ── total emission ของปีที่เลือก ─────────────────────────────────────────
$summary = $pdo->prepare('
    SELECT COALESCE(SUM(ui.Vol * ai.AD), 0) AS total_emission
    FROM user_item ui
    JOIN admin_item ai ON ai.id = ui.admin_item_id
    WHERE ui.year_id = :y
');
$summary->execute([':y' => $selected_year]);
$sum = $summary->fetch();
$sum['total_entries'] = $total_entries;

// ── Scope 1, 2, 3 ────────────────────────────────────
$scope_sql = '
    SELECT ag.scope,
           COALESCE(SUM(ui.Vol * ai.AD), 0) AS total_emission
    FROM admin_item ai
    JOIN admin_g ag ON ag.id = ai.scope
    LEFT JOIN user_item ui ON ui.admin_item_id = ai.id AND ui.year_id = :y
    GROUP BY ag.scope
    ORDER BY ag.scope
';
$stmt_scope = $pdo->prepare($scope_sql);
$stmt_scope->execute([':y' => $selected_year]);
$scope_rows = $stmt_scope->fetchAll(PDO::FETCH_KEY_PAIR);   // scope => emission

$scope1 = $scope_rows[1] ?? 0;
$scope2 = $scope_rows[2] ?? 0;
$scope3 = $scope_rows[3] ?? 0;

// ── รายคณะ ───────────────────────────────────────────
$affil_sql = '
    SELECT a.id AS affil_id,
           a.affiliation_item,
           COALESCE(SUM(ui.Vol * ai.AD), 0) AS total_emission,
           COUNT(DISTINCT ui.id)             AS entry_count
    FROM user_item ui
    JOIN admin_item     ai ON ai.id = ui.admin_item_id
    JOIN affiliation_id a  ON a.id  = ui.affiliation_id
    WHERE ui.year_id = :y
    GROUP BY a.id, a.affiliation_item
    ORDER BY total_emission DESC
';
$stmt_affil = $pdo->prepare($affil_sql);
$stmt_affil->execute([':y' => $selected_year]);
$affil_rows = $stmt_affil->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — UP Net Zero</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= $root ?>assets/css/admin.css">
    <link rel="stylesheet" href="<?= $root ?>assets/css/dashboard.css">
</head>

<body class="light-theme">

    <?php include_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include_once __DIR__ . '/includes/header.php'; ?>

        <div class="page-content">

            <!-- ── Dashboard Header ── -->
            <div class="db-topbar">
                <h2 class="db-title">Dashboard</h2>
                <div class="db-year-select-wrap">
                    <span class="db-year-label">ผลรวมของปี</span>
                    <div class="db-year-dropdown">
                        <button class="db-year-btn" onclick="toggleYearDrop(event)">
                            <?= $year_label ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="6 9 12 15 18 9" />
                            </svg>
                        </button>
                        <div class="db-year-menu" id="yearMenu">
                            <?php foreach ($year_data as $yd): ?>
                                <a href="?year=<?= $yd['year_id'] ?>"
                                    class="db-year-option <?= $yd['year_id'] == $selected_year ? 'active' : '' ?>">
                                    <?= $yd['year'] ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Row 1: สองการ์ดบนสุด ── -->
            <div class="db-row2">

                <!-- จำนวนครั้งที่รายงาน -->
                <div class="db-card db-card-white">
                    <div class="db-card-inner">
                        <div class="db-card-text">
                            <div class="db-big-num"><?= number_format($sum['total_entries']) ?> <span
                                    class="db-big-unit">ครั้ง</span></div>
                            <div class="db-card-desc">จำนวนครั้งที่รายงาน</div>
                        </div>
                        <div class="db-card-illus">
                            <svg width="72" height="72" viewBox="0 0 72 72" fill="none">
                                <rect x="10" y="8" width="52" height="56" rx="8" fill="#FFF3CD" />
                                <rect x="18" y="20" width="36" height="5" rx="2.5" fill="#FBB03B" />
                                <rect x="18" y="31" width="28" height="4" rx="2" fill="#FBB03B" opacity=".5" />
                                <rect x="18" y="41" width="22" height="4" rx="2" fill="#FBB03B" opacity=".3" />
                                <rect x="24" y="6" width="24" height="8" rx="4" fill="#FBB03B" />
                            </svg>
                        </div>
                    </div>
                    <button onclick="openReportsModal()" class="db-card-btn db-btn-purple"
                        style="border:none;cursor:pointer;">
                        ดูรายละเอียด
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.5" stroke-linecap="round">
                            <polyline points="9 18 15 12 9 6" />
                        </svg>
                    </button>
                </div>

                <!-- การปล่อยก๊าซสะสม -->
                <div class="db-card db-card-white">
                    <div class="db-card-inner">
                        <div class="db-card-text">
                            <div class="db-big-num"><?= number_format($sum['total_emission'], 0) ?> <span
                                    class="db-big-unit">tCO₂e</span></div>
                            <div class="db-card-desc">การปล่อยก๊าซเรือนกระจกสะสม</div>
                        </div>
                        <div class="db-card-illus">
                            <svg width="72" height="72" viewBox="0 0 72 72" fill="none">
                                <circle cx="36" cy="36" r="30" fill="#E8F5E9" />
                                <ellipse cx="36" cy="36" rx="20" ry="20" fill="#A5D6A7" />
                                <ellipse cx="36" cy="36" rx="12" ry="12" fill="#4CAF50" />
                                <path d="M36 20 Q44 28 36 36 Q28 44 36 52" stroke="white" stroke-width="2.5"
                                    fill="none" />
                                <path d="M20 36 Q28 28 36 36 Q44 44 52 36" stroke="white" stroke-width="2.5"
                                    fill="none" />
                            </svg>
                        </div>
                    </div>
                    <a href="?year=<?= $selected_year ?>" class="db-card-btn db-btn-purple">
                        จำนวน tCO₂e
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.5" stroke-linecap="round">
                            <polyline points="9 18 15 12 9 6" />
                        </svg>
                    </a>
                </div>

            </div>

            <!-- ── Section: การปล่อยและดูดกลับ ── -->
            <div class="db-section-label">การปล่อยและดูดกลับก๊าซเรือนกระจก ปี <?= $year_label ?></div>

            <div class="db-row2">

                <!-- Total Emission -->
                <div class="db-card db-card-white">
                    <div class="db-card-inner">
                        <div class="db-card-text">
                            <div class="db-big-num"><?= number_format($sum['total_entries']) ?></div>
                            <div class="db-card-desc">การปล่อยก๊าซเรือนกระจกทั้งหมด</div>
                            <div class="db-card-subdesc">TOTAL EMISSION</div>
                        </div>
                        <div class="db-card-illus">
                            <svg width="72" height="72" viewBox="0 0 72 72" fill="none">
                                <ellipse cx="36" cy="44" rx="24" ry="14" fill="#B3E5FC" />
                                <ellipse cx="28" cy="34" rx="14" ry="10" fill="#81D4FA" />
                                <ellipse cx="44" cy="30" rx="16" ry="12" fill="#90CAF9" />
                                <ellipse cx="36" cy="26" rx="18" ry="13" fill="#E1F5FE" />
                            </svg>
                        </div>
                    </div>
                    <a href="?year=<?= $selected_year ?>" class="db-card-btn db-btn-purple">
                        <?= number_format($sum['total_emission'], 2) ?> tCO₂e
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.5" stroke-linecap="round">
                            <polyline points="9 18 15 12 9 6" />
                        </svg>
                    </a>
                </div>

                <!-- GHG Removal -->
                <div class="db-card db-card-white">
                    <div class="db-card-inner">
                        <div class="db-card-text">
                            <div class="db-big-num">0</div>
                            <div class="db-card-desc">GHG Removal</div>
                            <div class="db-card-subdesc">การดูดกลับก๊าซเรือนกระจกทั้งหมด</div>
                        </div>
                        <div class="db-card-illus">
                            <svg width="72" height="72" viewBox="0 0 72 72" fill="none">
                                <path
                                    d="M36 60 C36 60 14 46 14 30 C14 20 24 12 36 16 C48 12 58 20 58 30 C58 46 36 60 36 60Z"
                                    fill="#C8E6C9" />
                                <path
                                    d="M36 52 C36 52 20 42 20 30 C20 22 28 16 36 19 C44 16 52 22 52 30 C52 42 36 52 36 52Z"
                                    fill="#81C784" />
                                <circle cx="36" cy="30" r="8" fill="#4CAF50" />
                                <path d="M32 30 L36 24 L40 30" stroke="white" stroke-width="2" fill="none"
                                    stroke-linecap="round" />
                            </svg>
                        </div>
                    </div>
                    <a href="#" class="db-card-btn db-btn-purple">
                        0 tCO₂e
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.5" stroke-linecap="round">
                            <polyline points="9 18 15 12 9 6" />
                        </svg>
                    </a>
                </div>

            </div>

            <!-- ── Scope Cards ── -->
            <div class="db-scope-row">

                <!-- Scope 1 -->
                <div class="db-card db-card-scope1">
                    <div class="db-card-inner">
                        <div class="db-card-text">
                            <div class="db-big-num db-num-s1"><?= number_format($scope1, 0) ?></div>
                            <div class="db-scope-label db-scope-s1">Scope 1</div>
                        </div>
                        <div class="db-card-illus">
                            <svg width="64" height="64" viewBox="0 0 64 64" fill="none">
                                <rect x="8" y="30" width="26" height="22" rx="4" fill="#F97316" opacity=".15" />
                                <rect x="14" y="36" width="14" height="14" rx="2" fill="#F97316" opacity=".4" />
                                <path d="M18 36 L18 22 Q18 16 24 16 L28 16" stroke="#F97316" stroke-width="3"
                                    stroke-linecap="round" fill="none" />
                                <ellipse cx="32" cy="14" rx="6" ry="8" fill="#FED7AA" />
                                <ellipse cx="32" cy="14" rx="4" ry="5" fill="#F97316" opacity=".6" />
                                <path d="M36 28 L44 28 L50 36 L50 52 L36 52 Z" fill="#FB923C" opacity=".3" />
                                <rect x="38" y="40" width="8" height="10" rx="1" fill="#F97316" opacity=".5" />
                            </svg>
                        </div>
                    </div>
                    <a href="?year=<?= $selected_year ?>" class="db-card-btn db-btn-scope1">
                        การปล่อยก๊าซเรือนกระจกตรง
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.5" stroke-linecap="round">
                            <polyline points="9 18 15 12 9 6" />
                        </svg>
                    </a>
                </div>

                <!-- Scope 2 -->
                <div class="db-card db-card-scope2">
                    <div class="db-card-inner">
                        <div class="db-card-text">
                            <div class="db-big-num db-num-s2"><?= number_format($scope2, 0) ?></div>
                            <div class="db-scope-label db-scope-s2">Scope 2</div>
                        </div>
                        <div class="db-card-illus">
                            <svg width="64" height="64" viewBox="0 0 64 64" fill="none">
                                <rect x="16" y="20" width="32" height="28" rx="4" fill="#EC4899" opacity=".15" />
                                <rect x="22" y="14" width="20" height="8" rx="2" fill="#EC4899" opacity=".3" />
                                <path d="M32 8 L32 14" stroke="#EC4899" stroke-width="3" stroke-linecap="round" />
                                <path d="M24 26 L32 18 L40 26" stroke="#DB2777" stroke-width="2.5" fill="none"
                                    stroke-linecap="round" />
                                <rect x="22" y="34" width="8" height="12" rx="2" fill="#EC4899" opacity=".5" />
                                <rect x="34" y="34" width="8" height="12" rx="2" fill="#EC4899" opacity=".5" />
                                <path d="M28 26 L28 34" stroke="#DB2777" stroke-width="2" stroke-linecap="round" />
                                <path d="M36 26 L36 34" stroke="#DB2777" stroke-width="2" stroke-linecap="round" />
                            </svg>
                        </div>
                    </div>
                    <a href="?year=<?= $selected_year ?>" class="db-card-btn db-btn-scope2">
                        การปล่อยก๊าซเรือนกระจกทางอ้อม
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.5" stroke-linecap="round">
                            <polyline points="9 18 15 12 9 6" />
                        </svg>
                    </a>
                </div>

                <!-- Scope 3 -->
                <div class="db-card db-card-scope3">
                    <div class="db-card-inner">
                        <div class="db-card-text">
                            <div class="db-big-num db-num-s3"><?= number_format($scope3, 0) ?></div>
                            <div class="db-scope-label db-scope-s3">Scope 3</div>
                        </div>
                        <div class="db-card-illus">
                            <svg width="64" height="64" viewBox="0 0 64 64" fill="none">
                                <ellipse cx="32" cy="38" rx="22" ry="8" fill="#3B82F6" opacity=".15" />
                                <path d="M10 38 Q16 18 32 22 Q36 22 40 20 L54 26 Q58 28 54 32 L42 38 Q36 42 20 40 Z"
                                    fill="#93C5FD" opacity=".5" />
                                <path d="M12 38 Q18 20 32 24 Q38 24 42 22 L54 28" stroke="#3B82F6" stroke-width="2"
                                    fill="none" stroke-linecap="round" />
                                <circle cx="46" cy="32" r="4" fill="#3B82F6" opacity=".4" />
                                <path d="M42 36 L50 36" stroke="#3B82F6" stroke-width="2" stroke-linecap="round" />
                            </svg>
                        </div>
                    </div>
                    <a href="?year=<?= $selected_year ?>" class="db-card-btn db-btn-scope3">
                        การปล่อยก๊าซเรือนกระจกทางอ้อม
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.5" stroke-linecap="round">
                            <polyline points="9 18 15 12 9 6" />
                        </svg>
                    </a>
                </div>

            </div>

            <!-- ── ตารางรายคณะ ── -->
            <div class="admin-table-container" style="margin-top: 2.5rem;">
                <div
                    style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem;">
                    <div>
                        <h3 style="font-size:1.25rem; font-weight:800; color:#374151; margin-bottom:0.25rem;">
                            สรุปปริมาณก๊าซเรือนกระจก จำแนกตามคณะ/หน่วยงาน
                        </h3>
                        <p style="color:#6B7280; font-size:0.95rem;">ปี <?= $year_label ?> —
                            เรียงจากหน่วยงานที่ปล่อยก๊าซสูงสุด</p>
                    </div>
                </div>

                <table class="data-table">
                    <thead>
                        <tr>
                            <th width="45%">ชื่อหน่วยงาน / คณะ</th>
                            <th style="text-align:center;">รายการที่บันทึก</th>
                            <th style="text-align:right;">Total Emission (tCO₂e)</th>
                            <th style="text-align:center;">รายละเอียด</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($affil_rows)): ?>
                            <tr>
                                <td colspan="4" style="text-align:center; padding:40px; color:var(--text-muted);">
                                    ยังไม่มีข้อมูลกิจกรรมในปีนี้</td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($affil_rows as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['affiliation_item']) ?></td>
                                <td style="text-align:center;"><span class="badge"><?= $row['entry_count'] ?> รายการ</span>
                                </td>
                                <td style="text-align:right; font-weight:700; color:var(--clr-primary);">
                                    <?= number_format($row['total_emission'], 2) ?>
                                </td>
                                <td style="text-align:center;">
                                    <button class="btn-detail"
                                        onclick="openDetail(<?= $row['affil_id'] ?>, '<?= htmlspecialchars(addslashes($row['affiliation_item'])) ?>', <?= $selected_year ?>)">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                                            style="margin-right:6px;">
                                            <circle cx="12" cy="12" r="10" />
                                            <line x1="12" y1="8" x2="12" y2="12" />
                                            <line x1="12" y1="16" x2="12.01" y2="16" />
                                        </svg>
                                        รายละเอียด
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </div><!-- /page-content -->
    </main>

    <!-- ── Detail Modal (รายละเอียดรายการคณะ) ── -->
    <div class="modal-overlay" id="detailModal" onclick="if(event.target===this)closeDetail()">
        <div class="modal-box detail-modal-box">
            <button class="modal-close-btn" onclick="closeDetail()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                    stroke-linecap="round">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
            <div class="detail-modal-header">
                <div class="detail-icon">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                        <polyline points="14 2 14 8 20 8" />
                        <line x1="16" y1="13" x2="8" y2="13" />
                        <line x1="16" y1="17" x2="8" y2="17" />
                    </svg>
                </div>
                <div>
                    <div class="detail-modal-label">รายละเอียดการกรอกข้อมูล</div>
                    <h3 class="detail-modal-title" id="detailModalTitle">—</h3>
                </div>
            </div>
            <div id="detailModalBody" class="detail-modal-body">
                <div class="detail-loading">
                    <div class="spinner"></div><span>กำลังโหลดข้อมูล...</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Reports Modal (จำนวนครั้งที่รายงาน) ── -->
    <div class="modal-overlay" id="reportsModal" onclick="if(event.target===this)closeReportsModal()">
        <div class="modal-box detail-modal-box">
            <button class="modal-close-btn" onclick="closeReportsModal()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                    stroke-linecap="round">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
            <div class="detail-modal-header">
                <div class="detail-icon">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" />
                        <line x1="16" y1="2" x2="16" y2="6" />
                        <line x1="8" y1="2" x2="8" y2="6" />
                        <line x1="3" y1="10" x2="21" y2="10" />
                    </svg>
                </div>
                <div>
                    <div class="detail-modal-label">สรุปการรายงานทั้งหมด</div>
                    <h3 class="detail-modal-title" id="reportsModalTitle">จำนวนครั้งที่รายงาน</h3>
                </div>
            </div>
            <!-- breadcrumb -->
            <div id="reportsBreadcrumb"
                style="display:none; padding:0.75rem 2.75rem 0; font-size:0.88rem; color:var(--text-muted);">
                <span style="cursor:pointer; color:var(--clr-primary); font-weight:600;" onclick="backToReportsList()">←
                    กลับรายการคณะ</span>
            </div>
            <div id="reportsModalBody" class="detail-modal-body">
                <div class="detail-loading">
                    <div class="spinner"></div><span>กำลังโหลดข้อมูล...</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Item Detail Modal (Level 4: ชื่อ/จำนวน/ไฟล์) ── -->
    <div class="modal-overlay" id="itemDetailModal" onclick="if(event.target===this)closeItemDetail()">
        <div class="modal-box detail-modal-box">
            <button class="modal-close-btn" onclick="closeItemDetail()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                    stroke-linecap="round">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
            <div class="detail-modal-header">
                <div class="detail-icon">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10" />
                        <line x1="12" y1="8" x2="12" y2="12" />
                        <line x1="12" y1="16" x2="12.01" y2="16" />
                    </svg>
                </div>
                <div>
                    <div class="detail-modal-label">รายละเอียดรายการ</div>
                    <h3 class="detail-modal-title" id="itemDetailTitle">—</h3>
                </div>
            </div>
            <div id="itemDetailBody" class="detail-modal-body">
                <div class="detail-loading">
                    <div class="spinner"></div><span>กำลังโหลดข้อมูล...</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Lightbox (Evidence Gallery Popup) ── -->
    <div id="lightboxOverlay" onclick="if(event.target===this)closeLightbox()"
        style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:9999;align-items:center;justify-content:center;backdrop-filter:blur(4px);">

        <div style="background:white; width:90%; max-width:850px; height:80vh; border-radius:24px; display:flex; flex-direction:column; box-shadow:0 24px 60px rgba(0,0,0,0.2); overflow:hidden; position:relative;">
            <!-- header bar -->
            <div
                style="display:flex;align-items:center;justify-content:space-between;padding:1rem 1.5rem;flex-shrink:0;border-bottom:1px solid #F3F4F6;">
                <button id="lbBackBtn" onclick="showLbGallery()"
                    style="display:none;background:rgba(98,54,139,0.08);border:none;color:var(--clr-primary);padding:8px 16px;border-radius:10px;cursor:pointer;font-family:'Kanit',sans-serif;font-size:0.95rem;font-weight:600;align-items:center;gap:6px;"
                    onmouseover="this.style.background='rgba(98,54,139,0.15)'"
                    onmouseout="this.style.background='rgba(98,54,139,0.08)'">
                    ← แกลเลอรี
                </button>
                <div id="lbCounter"
                    style="color:var(--text-secondary);font-size:0.95rem;font-weight:600;font-family:'Kanit',sans-serif;">
                </div>
                <button onclick="closeLightbox()"
                    style="background:rgba(0,0,0,0.05);border:none;color:var(--text-primary);width:38px;height:38px;border-radius:10px;cursor:pointer;font-size:1.4rem;display:flex;align-items:center;justify-content:center;transition:all 0.2s;"
                    onmouseover="this.style.background='rgba(239,68,68,0.1)';this.style.color='#EF4444';"
                    onmouseout="this.style.background='rgba(0,0,0,0.05)';this.style.color='var(--text-primary)';">&times;</button>
            </div>

            <!-- gallery view -->
            <div id="lbGallery"
                style="flex:1;overflow-y:auto;padding:1.5rem;display:flex;flex-wrap:wrap;gap:1rem;align-content:flex-start;justify-content:center;">
            </div>

            <!-- single view -->
            <div id="lbSingle"
                style="display:none;flex:1;position:relative;align-items:center;justify-content:center;background:#F9FAFB;padding:2rem;">
                <button id="lbPrev" onclick="prevFile()"
                    style="position:absolute;left:1.5rem;background:white;border:1px solid var(--border);color:var(--clr-primary);width:48px;height:48px;border-radius:50%;cursor:pointer;font-size:1.8rem;display:flex;align-items:center;justify-content:center;z-index:2;box-shadow:0 4px 12px rgba(0,0,0,0.05);transition:all 0.2s;"
                    onmouseover="this.style.background='var(--clr-primary)';this.style.color='white';this.style.transform='scale(1.05)'"
                    onmouseout="this.style.background='white';this.style.color='var(--clr-primary)';this.style.transform='scale(1)'">&lsaquo;</button>
                <div id="lbContent"
                    style="width:100%;max-height:55vh;display:flex;align-items:center;justify-content:center;"></div>
                <button id="lbNext" onclick="nextFile()"
                    style="position:absolute;right:1.5rem;background:white;border:1px solid var(--border);color:var(--clr-primary);width:48px;height:48px;border-radius:50%;cursor:pointer;font-size:1.8rem;display:flex;align-items:center;justify-content:center;z-index:2;box-shadow:0 4px 12px rgba(0,0,0,0.05);transition:all 0.2s;"
                    onmouseover="this.style.background='var(--clr-primary)';this.style.color='white';this.style.transform='scale(1.05)'"
                    onmouseout="this.style.background='white';this.style.color='var(--clr-primary)';this.style.transform='scale(1)'">&rsaquo;</button>
            </div>

            <!-- footer download -->
            <div id="lbFooter" style="text-align:center;padding:1rem;flex-shrink:0;background:#F9FAFB;border-top:1px solid #F3F4F6;"></div>
        </div>
    </div>

    <script>
        /* Year dropdown toggle */
        function toggleYearDrop(e) {
            e.stopPropagation();
            document.getElementById('yearMenu').classList.toggle('open');
        }
        document.addEventListener('click', () => document.getElementById('yearMenu').classList.remove('open'));

        /* ═══ Scroll lock helpers — prevents layout shift from scrollbar disappearing ═══ */
        function lockScroll() {
            const sb = window.innerWidth - document.documentElement.clientWidth;
            document.body.style.paddingRight = sb + 'px';
            document.body.style.overflow = 'hidden';
        }
        function unlockScroll() {
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
        }

        function openDetail(affilId, affilName, yearId) {
            document.getElementById('detailModalTitle').textContent = affilName;
            document.getElementById('detailModalBody').innerHTML =
                '<div class="detail-loading"><div class="spinner"></div><span>กำลังโหลดข้อมูล...</span></div>';
            document.getElementById('detailModal').style.display = 'flex';
            lockScroll();

            fetch(`api_affil_detail.php?affil_id=${affilId}&year_id=${yearId}`)
                .then(r => r.json())
                .then(data => renderDetail(data))
                .catch(() => {
                    document.getElementById('detailModalBody').innerHTML =
                        '<p class="no-data-msg">เกิดข้อผิดพลาดในการโหลดข้อมูล</p>';
                });
        }

        function renderDetail(data) {
            if (!data || data.length === 0) {
                document.getElementById('detailModalBody').innerHTML =
                    '<p class="no-data-msg">ยังไม่มีข้อมูลที่กรอกสำหรับคณะนี้</p>';
                return;
            }
            let totalEmission = data.reduce((s, r) => s + parseFloat(r.emission), 0);
            let html = `
        <div class="detail-summary">
            <div class="detail-stat">
                <div class="detail-stat-label">รายการทั้งหมด</div>
                <div class="detail-stat-value">${data.length} รายการ</div>
            </div>
            <div class="detail-stat">
                <div class="detail-stat-label">Total Emission</div>
                <div class="detail-stat-value">${totalEmission.toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} <small style="font-size:.9rem;opacity:.5;">tCO₂e</small></div>
            </div>
        </div>
        <table class="detail-table">
            <thead><tr>
                <th>#</th><th>รายการกิจกรรม</th><th>Scope</th>
                <th>หน่วย</th><th style="text-align:right;">ปริมาณ (Vol)</th>
                <th style="text-align:right;">Emission (tCO₂e)</th>
            </tr></thead>
            <tbody>`;
            data.forEach((r, i) => {
                const sc = r.scope == 1 ? 's1' : (r.scope == 2 ? 's2' : 's3');
                html += `<tr>
                <td style="color:var(--text-muted);font-weight:600;">${i + 1}</td>
                <td>${r.name_tiem}</td>
                <td><span class="scope-pill ${sc}">Scope ${r.scope}</span></td>
                <td>${r.unit}</td>
                <td style="text-align:right;">${parseFloat(r.vol).toLocaleString('th-TH', { minimumFractionDigits: 4, maximumFractionDigits: 4 })}</td>
                <td style="text-align:right;font-weight:700;color:var(--clr-primary);">${parseFloat(r.emission).toLocaleString('th-TH', { minimumFractionDigits: 4, maximumFractionDigits: 4 })}</td>
            </tr>`;
            });
            html += '</tbody></table>';
            document.getElementById('detailModalBody').innerHTML = html;
        }

        function closeDetail() {
            document.getElementById('detailModal').style.display = 'none';
            unlockScroll();
        }

        /* ═══ Reports Modal (จำนวนครั้งที่รายงาน — รายคณะ) ═══ */
        function openReportsModal() {
            document.getElementById('reportsModalTitle').textContent = 'จำนวนครั้งที่รายงาน';
            document.getElementById('reportsBreadcrumb').style.display = 'none';
            document.getElementById('reportsModalBody').innerHTML =
                '<div class="detail-loading"><div class="spinner"></div><span>กำลังโหลดข้อมูล...</span></div>';
            document.getElementById('reportsModal').style.display = 'flex';
            lockScroll();


            fetch('api_reports_list.php?mode=list')
                .then(r => r.json())
                .then(data => renderReportsList(data))
                .catch(() => {
                    document.getElementById('reportsModalBody').innerHTML =
                        '<p class="no-data-msg">เกิดข้อผิดพลาดในการโหลดข้อมูล</p>';
                });
        }

        /* ═══ Search helper ═══ */
        function filterTable(inputEl, tbodyId) {
            const q = inputEl.value.toLowerCase();
            document.querySelectorAll('#' + tbodyId + ' tr').forEach(tr => {
                const text = tr.textContent.toLowerCase();
                tr.style.display = text.includes(q) ? '' : 'none';
            });
        }

        function renderReportsList(data) {
            if (!data || data.length === 0) {
                document.getElementById('reportsModalBody').innerHTML =
                    '<p class="no-data-msg">ยังไม่มีข้อมูลการรายงาน</p>';
                return;
            }
            let totalReports = data.reduce((s, r) => s + parseInt(r.year_count || 0), 0);
            let html = `
        <div class="detail-summary">
            <div class="detail-stat">
                <div class="detail-stat-label">จำนวนคณะ/หน่วยงาน</div>
                <div class="detail-stat-value">${data.length} คณะ</div>
            </div>
            <div class="detail-stat">
                <div class="detail-stat-label">รายงานทั้งหมด (คณะ × ปี)</div>
                <div class="detail-stat-value">${totalReports} ครั้ง</div>
            </div>
        </div>
        <div class="modal-search-wrap">
            <input type="text" class="modal-search-input" placeholder="ค้นหาชื่อคณะ..." oninput="filterTable(this,'tbody-l1')">
        </div>
        <table class="detail-table">
            <thead><tr>
                <th>ชื่อคณะ / หน่วยงาน</th>
                <th style="text-align:center;">จำนวนปีที่รายงาน</th>
                <th style="text-align:center;">รายละเอียด</th>
            </tr></thead>
            <tbody id="tbody-l1">`;
            data.forEach((r, i) => {
                const cnt = parseInt(r.year_count || 0);
                const badgeColor = cnt > 0 ? 'var(--clr-primary)' : '#9CA3AF';
                html += `<tr>
                <td style="font-weight:600;">${r.affil_name}</td>
                <td style="text-align:center;">
                    <span style="display:inline-block;padding:4px 14px;border-radius:999px;font-size:0.82rem;font-weight:700;background:${cnt > 0 ? '#F3EAFF' : '#F3F4F6'};color:${badgeColor};">${cnt} ปี</span>
                </td>
                <td style="text-align:center;">
                    ${cnt > 0
                        ? `<button class="btn-detail" onclick="openReportsYears(${r.affil_id}, '${r.affil_name.replace(/'/g, "\\'")}')">ดูปีที่กรอก</button>`
                        : `<span style="color:#9CA3AF;font-size:0.85rem;">ไม่มีข้อมูล</span>`
                    }
                </td>
            </tr>`;
            });
            html += '</tbody></table>';
            document.getElementById('reportsModalBody').innerHTML = html;
        }

        function openReportsYears(affilId, affilName) {
            document.getElementById('reportsModalTitle').textContent = affilName;
            document.getElementById('reportsBreadcrumb').style.display = 'block';
            document.getElementById('reportsModalBody').innerHTML =
                '<div class="detail-loading"><div class="spinner"></div><span>กำลังโหลดข้อมูล...</span></div>';

            fetch(`api_reports_list.php?mode=years&affil_id=${affilId}`)
                .then(r => r.json())
                .then(data => renderReportsYears(data, affilId))
                .catch(() => {
                    document.getElementById('reportsModalBody').innerHTML =
                        '<p class="no-data-msg">เกิดข้อผิดพลาด</p>';
                });
        }

        function renderReportsYears(data, affilId) {
            if (!data || data.length === 0) {
                document.getElementById('reportsModalBody').innerHTML =
                    '<p class="no-data-msg">ยังไม่มีข้อมูลที่กรอกสำหรับคณะนี้</p>';
                return;
            }
            let html = `
        <div class="detail-summary">
            <div class="detail-stat">
                <div class="detail-stat-label">จำนวนปีที่รายงาน</div>
                <div class="detail-stat-value">${data.length} ปี</div>
            </div>
        </div>
        <table class="detail-table">
            <thead><tr>
                <th>ปีงบประมาณ</th>
                <th style="text-align:center;">จำนวนรายการที่บันทึก</th>
                <th style="text-align:center;">ดูรายละเอียด</th>
            </tr></thead>
            <tbody>`;
            data.forEach((r, i) => {
                html += `<tr>
                <td style="font-weight:700;">${r.year_label}</td>
                <td style="text-align:center;">
                    <span style="display:inline-block;padding:4px 14px;border-radius:999px;font-size:0.82rem;font-weight:700;background:#F3EAFF;color:var(--clr-primary);">${r.item_count} รายการ</span>
                </td>
                <td style="text-align:center;">
                    <button class="btn-detail" onclick="openReportsItems(${affilId}, document.getElementById('reportsModalTitle').textContent, ${r.year_id}, '${r.year_label}')">ดูประเภท</button>
                </td>
            </tr>`;
            });
            html += '</tbody></table>';
            document.getElementById('reportsModalBody').innerHTML = html;
        }

        function openDetailFromReports(affilId, affilName, yearId) {
            closeReportsModal();
            openDetail(affilId, affilName, yearId);
        }

        // Level 3: แสดงประเภทที่กรอกในปีนั้น
        let _prevAffilId = null, _prevAffilName = null;
        function openReportsItems(affilId, affilName, yearId, yearLabel) {
            _prevAffilId = affilId;
            _prevAffilName = affilName;
            document.getElementById('reportsModalTitle').textContent = affilName + ' — ' + yearLabel;
            document.getElementById('reportsBreadcrumb').style.display = 'block';
            document.getElementById('reportsBreadcrumb').innerHTML =
                `<span style="cursor:pointer;color:var(--clr-primary);font-weight:600;" onclick="backToReportsYears(${affilId},'${affilName.replace(/'/g, "\\'")}')">← กลับปีที่รายงาน</span>`;
            document.getElementById('reportsModalBody').innerHTML =
                '<div class="detail-loading"><div class="spinner"></div><span>กำลังโหลดข้อมูล...</span></div>';

            fetch(`api_affil_detail.php?affil_id=${affilId}&year_id=${yearId}`)
                .then(r => r.json())
                .then(data => renderReportsItems(data))
                .catch(() => {
                    document.getElementById('reportsModalBody').innerHTML =
                        '<p class="no-data-msg">เกิดข้อผิดพลาด</p>';
                });
        }

        // cache สำหรับ Level 4
        let _itemsCache = {};

        function renderReportsItems(data) {
            if (!data || data.length === 0) {
                document.getElementById('reportsModalBody').innerHTML =
                    '<p class="no-data-msg">ยังไม่มีข้อมูลที่กรอก</p>';
                return;
            }

            // จัดกลุ่ม unique ตาม activity_type
            const seen = new Set();
            const unique = [];
            _itemsCache = {};
            data.forEach(r => {
                if (!seen.has(r.activity_type)) {
                    seen.add(r.activity_type);
                    unique.push(r);
                    _itemsCache[r.activity_type] = [];
                }
                _itemsCache[r.activity_type].push(r);
            });

            let html = `
        <div class="modal-search-wrap">
            <input type="text" class="modal-search-input" placeholder="ค้นหาประเภทกิจกรรม..." oninput="filterTable(this,'tbody-l3')">
        </div>
        <table class="detail-table">
            <thead><tr>
                <th style="text-align:center;">Scope</th>
                <th>ประเภทกิจกรรม</th>
                <th style="text-align:center;">ดูรายละเอียด</th>
            </tr></thead>
            <tbody id="tbody-l3">`;
            unique.forEach(r => {
                const sc = r.scope == 1 ? 's1' : (r.scope == 2 ? 's2' : 's3');
                html += `<tr>
                <td style="text-align:center;"><span class="scope-pill ${sc}">Scope ${r.scope}</span></td>
                <td>${r.activity_type}</td>
                <td style="text-align:center;">
                    <button class="btn-detail" onclick="openItemDetailGroup('${r.activity_type.replace(/'/g, "\\'")}')">ดูรายละเอียด</button>
                </td>
            </tr>`;
            });
            html += '</tbody></table>';
            document.getElementById('reportsModalBody').innerHTML = html;
        }

        /* ═══ Level 4: Item Detail (Vol + Files) ═══ */

        // เปิด detail จาก group (ประเภทกิจกรรม) — แสดงรายการย่อยทั้งหมดในกลุ่มนั้น
        function openItemDetailGroup(activityType) {
            const items = _itemsCache[activityType] || [];
            document.getElementById('itemDetailTitle').textContent = activityType;
            document.getElementById('itemDetailModal').style.display = 'flex';
            lockScroll();

            if (items.length === 0) {
                document.getElementById('itemDetailBody').innerHTML =
                    '<p class="no-data-msg">ไม่มีข้อมูล</p>';
                return;
            }

            // แสดงตารางรายการย่อย (name_tiem, Vol, emission) + ลิงก์ไฟล์ต่อแถว
            let html = `
            <div class="modal-search-wrap">
                <input type="text" class="modal-search-input" placeholder="ค้นหารายการ..." oninput="filterTable(this,'tbody-l4')">
            </div>
            <table class="detail-table">
                <thead><tr>
                    <th>รายการ</th>     
                    <th>หน่วย</th>
                    <th style="text-align:right;">จำนวน</th>
                    <th style="text-align:center;">ไฟล์</th>
                </tr></thead>
                <tbody id="tbody-l4">`;
            items.forEach((r, i) => {
                html += `<tr>
                    <td>${r.name_tiem}</td>
                    <td>${r.unit}</td>
                    <td style="text-align:right;">${parseFloat(r.vol).toLocaleString('th-TH', { maximumFractionDigits: 4 })}</td>
                    <td style="text-align:center;">
                        <button class="btn-detail" style="padding:5px 12px;font-size:0.8rem;" onclick="openFilesLightbox(${r.user_item_id}, '${r.name_tiem.replace(/'/g, "\'")}')">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            ไฟล์
                        </button>
                    </td>
                </tr>`;
            });
            html += '</tbody></table>';
            document.getElementById('itemDetailBody').innerHTML = html;
        }

        function openItemDetail(userItemId, itemName) {
            document.getElementById('itemDetailTitle').textContent = itemName;
            document.getElementById('itemDetailBody').innerHTML =
                '<div class="detail-loading"><div class="spinner"></div><span>กำลังโหลดข้อมูล...</span></div>';
            document.getElementById('itemDetailModal').style.display = 'flex';
            lockScroll();

            fetch(`api_item_detail.php?user_item_id=${userItemId}`)
                .then(r => r.json())
                .then(res => renderItemDetail(res))
                .catch(() => {
                    document.getElementById('itemDetailBody').innerHTML =
                        '<p class="no-data-msg">เกิดข้อผิดพลาด</p>';
                });
        }

        function renderItemDetail(res) {
            if (!res.success || !res.item) {
                document.getElementById('itemDetailBody').innerHTML =
                    '<p class="no-data-msg">ไม่พบข้อมูล</p>';
                return;
            }
            const it = res.item;
            const sc = it.scope == 1 ? 's1' : (it.scope == 2 ? 's2' : 's3');
            const files = res.files || [];

            // store files globally for lightbox
            window._lbFiles = files;

            const filesBtnHtml = files.length === 0
                ? `<div style="display:inline-flex;align-items:center;gap:8px;padding:10px 18px;background:#F9FAFB;border:1.5px solid #E5E7EB;border-radius:12px;color:var(--text-muted);font-size:0.9rem;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><polyline points="13 2 13 9 20 9"/></svg>
                    ไม่มีไฟล์แนบ
                  </div>`
                : `<button class="btn-detail" onclick="openLightbox(0)" style="gap:10px;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    ดูไฟล์หลักฐาน <span style="background:rgba(255,255,255,0.25);border-radius:999px;padding:1px 9px;font-size:0.82rem;">${files.length}</span>
                  </button>`;

            document.getElementById('itemDetailBody').innerHTML = `
                <div class="detail-summary" style="margin-bottom:1.25rem;">
                    <div class="detail-stat">
                        <div class="detail-stat-label">Scope</div>
                        <div><span class="scope-pill ${sc}" style="font-size:0.95rem;">Scope ${it.scope}</span></div>
                    </div>
                    <div class="detail-stat">
                        <div class="detail-stat-label">จำนวน (Vol)</div>
                        <div class="detail-stat-value">${parseFloat(it.Vol).toLocaleString('th-TH', { maximumFractionDigits: 4 })} <small style="font-size:.85rem;opacity:.5;">${it.unit}</small></div>
                    </div>
                    <div class="detail-stat">
                        <div class="detail-stat-label">ค่า Emission</div>
                        <div class="detail-stat-value">${parseFloat(it.emission).toLocaleString('th-TH', { maximumFractionDigits: 4 })} <small style="font-size:.85rem;opacity:.5;">tCO₂e</small></div>
                    </div>
                </div>
                <div style="margin-top:1rem;">
                    <div style="font-size:0.78rem;font-weight:800;text-transform:uppercase;letter-spacing:0.07em;color:var(--text-muted);margin-bottom:0.8rem;">ไฟล์หลักฐาน (${files.length} ไฟล์)</div>
                    ${filesBtnHtml}
                </div>`;
        }

        /* ═══ Lightbox (Gallery + Single mode) ═══ */
        let _lbIdx = 0;
        let _lbMode = 'gallery'; // 'gallery' | 'single'

        function openFilesLightbox(userItemId, itemName) {
            fetch(`api_item_detail.php?user_item_id=${userItemId}`)
                .then(r => r.json())
                .then(res => {
                    if (!res.success) return;
                    window._lbFiles = res.files || [];
                    window._lbTitle = itemName || '';
                    openLightbox();
                })
                .catch(() => alert('โหลดไฟล์ไม่ได้'));
        }

        function openLightbox(startIdx) {
            document.getElementById('lightboxOverlay').style.display = 'flex';
            if (typeof startIdx === 'number') {
                _lbIdx = startIdx;
                showLbSingle();
            } else {
                showLbGallery();
            }
        }

        function closeLightbox() {
            document.getElementById('lightboxOverlay').style.display = 'none';
        }

        /* -- Gallery view -- */
        function showLbGallery() {
            _lbMode = 'gallery';
            const files = window._lbFiles || [];
            document.getElementById('lbBackBtn').style.display = 'none';
            document.getElementById('lbGallery').style.display = 'flex';
            document.getElementById('lbSingle').style.display = 'none';
            document.getElementById('lbFooter').innerHTML = '';

            if (files.length === 0) {
                document.getElementById('lbCounter').textContent = '';
                document.getElementById('lbGallery').innerHTML = `
                    <div style="width:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:4rem;gap:1rem;">
                        <div style="font-size:4.5rem;">📂</div>
                        <div style="color:var(--text-muted);font-size:1.1rem;font-weight:600;font-family:'Kanit',sans-serif;">ไม่มีไฟล์แนบ</div>
                    </div>`;
                return;
            }

            document.getElementById('lbCounter').textContent = `ไฟล์ทั้งหมด ${files.length} ไฟล์`;

            let galleryHtml = '';
            files.forEach((f, i) => {
                const isImg = f.file_type && f.file_type.startsWith('image');
                const filePath = `../assets/images/evidence/${f.file_path}`;
                const ext = f.file_path.split('.').pop().toUpperCase();
                if (isImg) {
                    galleryHtml += `
                        <div onclick="showLbSingle(${i})" style="cursor:pointer;border-radius:16px;overflow:hidden;border:2px solid #E5E7EB;transition:all 0.2s;width:180px;height:140px;flex-shrink:0;background:#F9FAFB;box-shadow:0 2px 8px rgba(0,0,0,0.04);"
                            onmouseover="this.style.borderColor='var(--clr-primary)';this.style.transform='translateY(-4px)';this.style.boxShadow='0 12px 24px rgba(98,54,139,0.15)'"
                            onmouseout="this.style.borderColor='#E5E7EB';this.style.transform='translateY(0)';this.style.boxShadow='0 2px 8px rgba(0,0,0,0.04)'">
                            <img src="${filePath}" style="width:100%;height:100%;object-fit:cover;display:block;"
                                onerror="this.parentElement.innerHTML='<div style=\'width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#9CA3AF;font-size:0.8rem;font-weight:600;\'>โหลดไม่ได้</div>'">
                        </div>`;
                } else {
                    galleryHtml += `
                        <div onclick="showLbSingle(${i})" style="cursor:pointer;border-radius:16px;border:2px solid #E5E7EB;background:#F9FAFB;width:160px;height:140px;flex-shrink:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:0.5rem;transition:all 0.2s;box-shadow:0 2px 8px rgba(0,0,0,0.04);"
                            onmouseover="this.style.borderColor='var(--clr-primary)';this.style.transform='translateY(-4px)';this.style.boxShadow='0 12px 24px rgba(98,54,139,0.15)'"
                            onmouseout="this.style.borderColor='#E5E7EB';this.style.transform='translateY(0)';this.style.boxShadow='0 2px 8px rgba(0,0,0,0.04)'">
                            <div style="font-size:2.5rem;color:var(--clr-primary);">📄</div>
                            <div style="color:var(--text-primary);font-weight:800;font-size:0.9rem;">${ext}</div>
                            <div style="color:var(--text-muted);font-size:0.75rem;font-weight:600;text-align:center;padding:0 12px;word-break:break-all;">${f.file_path.split('/').pop().substring(0, 24)}</div>
                        </div>`;
                }
            });
            document.getElementById('lbGallery').innerHTML = galleryHtml;
        }

        /* -- Single view -- */
        function showLbSingle(idx) {
            if (typeof idx === 'number') _lbIdx = idx;
            _lbMode = 'single';
            const files = window._lbFiles || [];
            const f = files[_lbIdx];
            const total = files.length;
            document.getElementById('lbGallery').style.display = 'none';
            document.getElementById('lbSingle').style.display = 'flex';
            document.getElementById('lbBackBtn').style.display = total > 1 ? 'flex' : 'none';
            document.getElementById('lbPrev').style.display = total > 1 ? 'flex' : 'none';
            document.getElementById('lbNext').style.display = total > 1 ? 'flex' : 'none';
            document.getElementById('lbCounter').textContent = total > 1 ? `${_lbIdx + 1} / ${total}` : '';

            const filePath = `../assets/images/evidence/${f.file_path}`;
            const isImg = f.file_type && f.file_type.startsWith('image');
            const ext = f.file_path.split('.').pop().toUpperCase();

            if (isImg) {
                document.getElementById('lbContent').innerHTML =
                    `<img src="${filePath}" style="max-width:100%;max-height:55vh;border-radius:12px;box-shadow:0 12px 30px rgba(0,0,0,0.1);border:1px solid #E5E7EB;object-fit:contain;" onerror="this.alt='โหลดไม่ได้'">`;
                document.getElementById('lbFooter').innerHTML =
                    `<a href="${filePath}" download target="_blank" style="display:inline-flex;align-items:center;gap:8px;color:white;text-decoration:none;font-size:0.9rem;font-weight:700;font-family:'Kanit',sans-serif;padding:10px 24px;background:var(--clr-primary);border-radius:12px;box-shadow:0 4px 12px rgba(98,54,139,0.25);transition:all 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        ดาวน์โหลดภาพ
                     </a>`;
            } else {
                document.getElementById('lbContent').innerHTML = `
                    <div style="background:white;border-radius:24px;padding:3rem 4rem;text-align:center;box-shadow:0 32px 80px rgba(0,0,0,0.5);">
                        <div style="font-size:4rem;margin-bottom:1rem;">📄</div>
                        <div style="font-size:1.2rem;font-weight:700;color:#111;margin-bottom:0.4rem;">${ext} ไฟล์</div>
                        <div style="font-size:0.82rem;color:#6B7280;margin-bottom:1.5rem;word-break:break-all;max-width:300px;">${f.file_path.split('/').pop()}</div>
                        <a href="${filePath}" download target="_blank" style="display:inline-flex;align-items:center;gap:8px;background:var(--clr-primary);color:white;padding:12px 24px;border-radius:12px;text-decoration:none;font-weight:700;font-family:'Kanit',sans-serif;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            ดาวน์โหลด
                        </a>
                    </div>`;
                document.getElementById('lbFooter').innerHTML = '';
            }
        }

        function prevFile() { _lbIdx = (_lbIdx - 1 + (window._lbFiles || []).length) % (window._lbFiles || []).length; showLbSingle(); }
        function nextFile() { _lbIdx = (_lbIdx + 1) % (window._lbFiles || []).length; showLbSingle(); }

        document.getElementById('lightboxOverlay').addEventListener('click', function (e) {
            if (e.target === this) closeLightbox();
        });

        function closeItemDetail() {
            document.getElementById('itemDetailModal').style.display = 'none';
            unlockScroll();
        }
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') { closeDetail(); closeReportsModal(); closeItemDetail(); }
        });

        function backToReportsYears(affilId, affilName) {
            document.getElementById('reportsModalTitle').textContent = affilName;
            document.getElementById('reportsBreadcrumb').innerHTML =
                `<span style="cursor:pointer;color:var(--clr-primary);font-weight:600;" onclick="backToReportsList()">← กลับรายการคณะ</span>`;
            document.getElementById('reportsModalBody').innerHTML =
                '<div class="detail-loading"><div class="spinner"></div><span>กำลังโหลดข้อมูล...</span></div>';
            fetch(`api_reports_list.php?mode=years&affil_id=${affilId}`)
                .then(r => r.json())
                .then(data => renderReportsYears(data, affilId))
                .catch(() => {
                    document.getElementById('reportsModalBody').innerHTML =
                        '<p class="no-data-msg">เกิดข้อผิดพลาด</p>';
                });
        }

        function backToReportsList() {
            document.getElementById('reportsModalTitle').textContent = 'จำนวนครั้งที่รายงาน';
            document.getElementById('reportsBreadcrumb').style.display = 'none';
            document.getElementById('reportsModalBody').innerHTML =
                '<div class="detail-loading"><div class="spinner"></div><span>กำลังโหลดข้อมูล...</span></div>';
            fetch('api_reports_list.php?mode=list')
                .then(r => r.json())
                .then(data => renderReportsList(data))
                .catch(() => {
                    document.getElementById('reportsModalBody').innerHTML =
                        '<p class="no-data-msg">เกิดข้อผิดพลาด</p>';
                });
        }

        function closeReportsModal() {
            document.getElementById('reportsModal').style.display = 'none';
            unlockScroll();
        }

        document.addEventListener('keydown', e => {
            const lb = document.getElementById('lightboxOverlay');
            if (lb && lb.style.display !== 'none') {
                if (e.key === 'Escape') { closeLightbox(); return; }
                if (e.key === 'ArrowLeft') { prevFile(); return; }
                if (e.key === 'ArrowRight') { nextFile(); return; }
            }
            if (e.key === 'Escape') {
                document.getElementById('itemDetailModal').style.display = 'none';
                document.getElementById('reportsModal').style.display = 'none';
                document.getElementById('detailModal').style.display = 'none';
                unlockScroll();
            }
        });
    </script>

</body>

</html>