<?php
/**
 * ADMIN DASHBOARD — index.php
 * ----------------------------
 * สิทธิ์: admin
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

require_role(['admin_c', 'user', 'user_n']);

$pdo  = getDB();
$root = '../';
$affil_id = (int)$_SESSION['affiliation_id'];
$affil_name = $_SESSION['affiliation_name'];
$role = $_SESSION['role'];
$name = $_SESSION['firstname'] . ' ' . $_SESSION['lastname'];
$remaining = session_remaining();
$page_title = "Dashboard";
// ดึงปีเพื่อทำ Cards
// Only show years that have been initialized (exists in user_item)
$sql_years = "
    SELECT y.id AS year_id, y.year, 
           (SELECT COALESCE(SUM(ui.Vol * ai.AD), 0) 
            FROM user_item ui 
            JOIN admin_item ai ON ai.id = ui.admin_item_id 
            WHERE ui.year_id = y.id AND ui.affiliation_id = :affil1) AS total_emission
    FROM admin_year y
    WHERE EXISTS (SELECT 1 FROM user_item WHERE year_id = y.id AND affiliation_id = :affil2)
    ORDER BY y.year DESC
";
$stmt_years = $pdo->prepare($sql_years);
$stmt_years->execute([':affil1' => $affil_id, ':affil2' => $affil_id]);
$year_data = $stmt_years->fetchAll();

// ปีที่เลือกล่าสุด หรือปีที่ถูกส่งมาทาง URL
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : ($year_data[0]['year_id'] ?? 0);

// หา year_label เพื่อแสดงหัวตาราง
$year_label = '';
foreach ($year_data as $y) {
    if ($y['year_id'] == $selected_year) {
        $year_label = $y['year'];
        break;
    }
}

// ตารางสรุปรายขอบเขตกิจกรรม (Scopes)
$scope_sql = '
    SELECT ag.scope, ag.name_tiem AS group_name,
           COALESCE(SUM(ui.Vol * ai.AD), 0) AS total_emission,
           COUNT(DISTINCT ui.id) AS entry_count
    FROM admin_item ai
    JOIN admin_g ag ON ag.id = ai.scope
    LEFT JOIN user_item ui ON ui.admin_item_id = ai.id AND ui.affiliation_id = :affil AND ui.year_id = :year
    GROUP BY ag.scope, ag.name_tiem
    ORDER BY ag.scope ASC
';
$stmt_scope = $pdo->prepare($scope_sql);
$stmt_scope->execute([':affil' => $affil_id, ':year' => $selected_year]);
$scope_rows = $stmt_scope->fetchAll();

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — UP Net Zero</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $root ?>assets/css/admin.css">
</head>
<body class="light-theme">

    <?php include_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include_once __DIR__ . '/includes/header.php'; ?>

        <div class="page-content">
            <div class="page-heading">
                <h2>ภาพรวมการปล่อยก๊าซเรือนกระจก (<?= htmlspecialchars($affil_name) ?>)</h2>
                <p>ข้อมูลรวมของหน่วยงาน แยกตามปีและตาม Scope กิจกรรม</p>
            </div>

            <!-- Unified Year Tabs Restore -->
            <div class="tab-nav">
                <?php foreach ($year_data as $yd): ?>
                    <a href="?year=<?= $yd['year_id'] ?>" class="tab-item <?= $yd['year_id'] == $selected_year ? 'active' : '' ?>">
                        ปีงบประมาณ <?= htmlspecialchars($yd['year']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <!-- Cards Section (Enhanced UI) -->
            <div class="year-cards-container">
                <?php foreach ($year_data as $yd): ?>
                    <?php $isActive = ($yd['year_id'] == $selected_year); ?>
                    <div class="year-card <?= $isActive ? 'selected' : '' ?>">
                        <div class="card-header">
                            <div class="icon-circle" style="background: var(--clr-accent); color: white;">
                                <svg viewBox="0 0 24 24" fill="none" class="chart-icon">
                                    <path d="M18 20V10M12 20V4M6 20v-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                            <h3 class="card-title">ปี <?= htmlspecialchars($yd['year']) ?></h3>
                        </div>
                        
                        <div class="card-body">
                            <div class="emission-value">
                                <?= number_format($yd['total_emission'], 2) ?> 
                                <span class="unit">tCO2e</span>
                            </div>
                        </div>
 
                        <div class="card-footer">
                            <a href="?year=<?= $yd['year_id'] ?>" class="btn-edit" 
                               style="background: <?= $isActive ? 'var(--clr-primary)' : 'var(--clr-accent)' ?>;">
                                <?= $isActive ? 'กำลังดูสถิติราย Scope' : 'ดูสถิติราย Scope' ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
 
            <!-- Breakdown Table (Enhanced UI) -->
            <div class="admin-table-container" style="margin-top: 2rem;">
                <?php if (empty($year_data)): ?>
                    <div style="text-align: center; padding: 4rem 2rem; background: #fff; border-radius: 20px; border: 2px dashed #E5E7EB;">
                        <div style="background: #F3F4F6; width: 64px; height: 64px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
                            <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="#9CA3AF" stroke-width="2">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                        </div>
                        <h3 style="color: #374151; font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">ยังไม่มีปีงบประมาณ</h3>
                        <p style="color: #6B7280; margin-bottom: 2rem; max-width: 400px; margin-left: auto; margin-right: auto;">
                            กรุณาสร้างปีงบประมาณและดึงข้อมูลกิจกรรมเพื่อเริ่มต้นบันทึกปริมาณการปล่อยก๊าซเรือนกระจก
                        </p>
                        <a href="items.php" class="btn-primary" style="text-decoration: none; padding: 12px 32px; display: inline-block;">
                            ไปที่หน้าจัดการปีงบประมาณ
                        </a>
                    </div>
                <?php else: ?>
                    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 1.5rem;">
                        <div>
                            <h3 style="font-size: 1.25rem; font-weight: 700; color: #374151; margin-bottom: 0.25rem;">
                                สรุปปริมาณก๊าซเรือนกระจก (ปี <?= $year_label ?>)
                            </h3>
                            <p style="color: #6B7280; font-size: 0.95rem;">จำแนกตามขอบเขตกิจกรรม Scope 1, 2 และ 3</p>
                        </div>
                    </div>
                    
                    <table class="data-table">
                    <thead>
                        <tr>
                            <th width="50%">ขอบเขตกิจกรรม (Scope)</th>
                            <th style="text-align: center;">รายการที่บันทึกแล้ว</th>
                            <th style="text-align: right;">Total Emission (tCO2e)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($scope_rows)): ?>
                        <tr><td colspan="3" style="text-align:center; padding: 30px; color: var(--text-muted);">ยังไม่มีข้อมูลกิจกรรมในปีนี้</td></tr>
                        <?php endif; ?>
                        
                        <?php foreach($scope_rows as $row): ?>
                        <tr>
                            <td><strong>Scope <?= $row['scope'] ?></strong>: <?= htmlspecialchars($row['group_name']) ?></td>
                            <td style="text-align: center;"><span class="badge"><?= $row['entry_count'] ?> รายการ</span></td>
                            <td style="text-align: right; font-weight: 700; color: var(--clr-primary);">
                                <?= number_format($row['total_emission'], 2) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

        </div>
    </main>

</body>
</html>
