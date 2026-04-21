<?php
/**
 * ROUTER.PHP
 * จัดการการกำหนดเส้นทางตามบทบาท (Role-based Routing)
 * เพื่อคัดแยกผู้ใช้งาน (user) และผู้ดูแลส่วนกลาง (admin) ให้ชัดเจน
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ถ้ายังไม่ได้ล็อกอินหรือ session หาย ให้เตะไปหน้า login
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'];

// ── กฎการกำหนดเส้นทาง (Routing Rules) ──

if ($role === 'admin') {
    // Super Admin: หน้าแดชบอร์ดส่วนกลาง สำหรับดูภาพรวมทุกหน่วยงานและระบบ
    header('Location: admin/');
    exit;
} elseif (in_array($role, ['admin_c', 'user', 'user_n'])) {
    // Faculty Admin & User: หน้าแดชบอร์ดหน่วยงาน (อิงดีไซน์ Figma ใหม่)
    header('Location: user/');
    exit;
} else {
    // สิทธิ์ไม่ถูกต้อง ลบ session ทิ้งแล้วกลับไปหน้าล็อกอิน
    session_destroy();
    header('Location: login.php?error=invalid_role');
    exit;
}
