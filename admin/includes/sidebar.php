<?php
/**
 * Sidebar Component for Super Admin
 */
$current_page = basename($_SERVER['PHP_SELF']);
$admin_name = isset($_SESSION['firstname']) && isset($_SESSION['lastname']) ? $_SESSION['firstname'] . ' ' . $_SESSION['lastname'] : 'ADMIN CESM';
$admin_role = isset($_SESSION['role']) ? $_SESSION['role'] : 'Admin';
?>
<aside class="sidebar-body">
    <!-- Logo -->
    <div class="sidebar-logo">
        <img src="<?= $root ?? '../' ?>assets/images/logol.webp" alt="UP Logo" style="max-width: 100%; height: auto;"
            loading="lazy">
    </div>

    <!-- User Profile Area (ตามแบบ Figma) -->
    <div class="figma-profile-area" style="position: relative;">
        <!-- Avatar Wrapper -->
        <a href="<?= $root ?? '../' ?>admin/profile.php"
            style="text-decoration: none; display: block; position: relative;" title="คลิกเพื่อเปลี่ยนโปรไฟล์">
            <div class="figma-avatar" style="overflow: hidden; cursor: pointer; position: relative; margin-bottom: 0;">
                <?php if (!empty($_SESSION['profile_image'])): ?>
                    <?php
                    $p_img = $_SESSION['profile_image'];
                    $webp_img = pathinfo($p_img, PATHINFO_FILENAME) . '.webp';
                    ?>
                    <img src="<?= $root ?? '../' ?>assets/images/profiles/<?= htmlspecialchars($webp_img) ?>" alt="Profile"
                        style="width: 100%; height: 100%; object-fit: cover;" loading="lazy">
                <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                <?php endif; ?>
            </div>
            <!-- Small camera icon indicator -->
            <div
                style="position: absolute; bottom: 0; right: 0; background: #E1CBAF; color: #62368B; border-radius: 50%; width: 22px; height: 22px; display: flex; align-items: center; justify-content: center; border: 2px solid #FFF;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    style="width: 12px; height: 12px;">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="3"></circle>
                </svg>
            </div>
        </a>
        <div class="figma-name" style="margin-top: 12px;"><?= htmlspecialchars(strtoupper($admin_name)) ?></div>
    </div>

    <!-- Navigation Scroll Area -->
    <nav class="sidebar-nav">
        <a href="<?= $root ?? '../' ?>admin/index.php"
            class="nav-item <?= ($current_page == 'index.php') ? 'active' : '' ?>">
            <div class="nav-icon-box">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path d="M21.21 15.89A10 10 0 1 1 8 2.83M22 12A10 10 0 0 0 12 2v10z"></path>
                </svg>
            </div>
            Dashboard
        </a>

        <!-- Category: กรอกข้อมูล -->
        <div class="nav-category">กรอกข้อมูล</div>
        <?php $is_data_entry_active = ($current_page == 'items.php' || $current_page == 'data_entry.php' || $current_page == 'data_entry_items.php' || $current_page == 'ghg.php' || $current_page == 'calculation.php'); ?>
        <a href="<?= $root ?? '../' ?>admin/items.php" id="data-entry-toggle"
            class="nav-item <?= $is_data_entry_active ? 'active' : '' ?>">
            <div class="nav-icon-box">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                    <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
            </div>
            กรอกข้อมูล
        </a>

        <!-- Sub menu items (Accordion Container) -->
        <div class="sub-nav-wrapper <?= $is_data_entry_active ? 'expanded' : '' ?>" id="data-entry-submenu">
            <div class="sub-nav">
                <!-- 1. UP Net Zero -->
                <a href="<?= $root ?? '../' ?>admin/items.php"
                    class="sub-item <?= ($current_page == 'items.php' || $current_page == 'data_entry.php' || $current_page == 'data_entry_items.php') ? 'active' : '' ?>">
                    <svg class="sub-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2.5C7 4.5 4 9 4 14C4 18.5 8 21.5 12 22.5V2.5Z" fill="#E1CBAF" />
                        <path d="M12 2.5C17 4.5 20 9 20 14C20 18.5 16 21.5 12 22.5" stroke="#BC8E5C" stroke-width="1.8"
                            stroke-linecap="round" />
                        <path d="M12 2.5V22.5" stroke="#BC8E5C" stroke-width="1.8" />
                        <path d="M12 7.5L17 6.5" stroke="#BC8E5C" stroke-width="1.8" stroke-linecap="round" />
                        <path d="M12 12.5L18.5 10.5" stroke="#BC8E5C" stroke-width="1.8" stroke-linecap="round" />
                        <path d="M12 17.5L16.5 15.5" stroke="#BC8E5C" stroke-width="1.8" stroke-linecap="round" />
                    </svg>
                    UP Net Zero
                </a>
                <!-- 2. GHG -->
                <a href="<?= $root ?? '../' ?>admin/ghg.php"
                    class="sub-item <?= ($current_page == 'ghg.php') ? 'active' : '' ?>">
                    <svg class="sub-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2.5C7 4.5 4 9 4 14C4 18.5 8 21.5 12 22.5V2.5Z" fill="#E1CBAF" />
                        <path d="M12 2.5C17 4.5 20 9 20 14C20 18.5 16 21.5 12 22.5" stroke="#BC8E5C" stroke-width="1.8"
                            stroke-linecap="round" />
                        <path d="M12 2.5V22.5" stroke="#BC8E5C" stroke-width="1.8" />
                        <path d="M12 7.5L17 6.5" stroke="#BC8E5C" stroke-width="1.8" stroke-linecap="round" />
                        <path d="M12 12.5L18.5 10.5" stroke="#BC8E5C" stroke-width="1.8" stroke-linecap="round" />
                        <path d="M12 17.5L16.5 15.5" stroke="#BC8E5C" stroke-width="1.8" stroke-linecap="round" />
                    </svg>
                    GHG Removal
                </a>
                <!-- 3. การคำนวณกิจกรรม -->
                <a href="<?= $root ?? '../' ?>admin/calculation.php"
                    class="sub-item <?= ($current_page == 'calculation.php') ? 'active' : '' ?>">
                    <svg class="sub-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2.5C7 4.5 4 9 4 14C4 18.5 8 21.5 12 22.5V2.5Z" fill="#E1CBAF" />
                        <path d="M12 2.5C17 4.5 20 9 20 14C20 18.5 16 21.5 12 22.5" stroke="#BC8E5C" stroke-width="1.8"
                            stroke-linecap="round" />
                        <path d="M12 2.5V22.5" stroke="#BC8E5C" stroke-width="1.8" />
                        <path d="M12 7.5L17 6.5" stroke="#BC8E5C" stroke-width="1.8" stroke-linecap="round" />
                        <path d="M12 12.5L18.5 10.5" stroke="#BC8E5C" stroke-width="1.8" stroke-linecap="round" />
                        <path d="M12 17.5L16.5 15.5" stroke="#BC8E5C" stroke-width="1.8" stroke-linecap="round" />
                    </svg>
                    การคำนวณกิจกรรม
                </a>
            </div>
        </div>

        <!-- Category: ตั้งค่า -->
        <div class="nav-category">ตั้งค่า</div>
        <a href="<?= $root ?? '../' ?>admin/settings.php"
            class="nav-item <?= ($current_page == 'settings.php' || $current_page == 'users.php') ? 'active' : '' ?>">
            <div class="nav-icon-box">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <circle cx="12" cy="12" r="3"></circle>
                    <path
                        d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z">
                    </path>
                </svg>
            </div>
            ตั้งค่าผู้ใช้งาน
        </a>

        <!-- Category: LABELS -->
        <div class="nav-category">LABELS</div>
        <a href="<?= $root ?? '../' ?>admin/profile.php"
            class="nav-item <?= ($current_page == 'profile.php') ? 'active' : '' ?>">
            <div class="nav-icon-box">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </div>
            เปลี่ยนโปรไฟล์
        </a>
        <a href="<?= $root ?? '../' ?>logout.php" class="nav-item logout-item">
            <div class="nav-icon-box">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" style="margin-right:0;">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
            </div>
            ลงชื่อออก
        </a>
    </nav>
</aside>

<link rel="stylesheet" href="<?= $root ?? '../' ?>assets/css/sidebar.css">

<!-- Script SPA Router & Accordion -->
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const navLinks = document.querySelectorAll('.sidebar-nav .nav-item, .sidebar-nav .sub-item');
        let isNavigating = false;

        // สร้างแผ่นใสๆ (ที่ตอนนี้ปรับให้ทึบ/หรี่แสง) มาบังจอไว้เวลาโหลด
        const overlay = document.createElement('div');
        overlay.style.position = 'fixed';
        overlay.style.top = '0';
        overlay.style.left = '0';
        overlay.style.width = '100vw';
        overlay.style.height = '100vh';
        overlay.style.backgroundColor = 'rgba(0,0,0,0.4)'; // ทำให้จอมืดลงเล็กน้อยระหว่างโหลด
        overlay.style.backdropFilter = 'blur(2px)'; // เบลอพื้นหลังเล็กน้อย
        overlay.style.zIndex = '9999';
        overlay.style.display = 'none';
        overlay.style.cursor = 'wait';
        document.body.appendChild(overlay);

        navLinks.forEach(link => {
            link.addEventListener('click', function (e) {

                const nextEl = this.nextElementSibling;
                const hasSubmenu = nextEl && nextEl.classList.contains('sub-nav-wrapper');
                const isSubItem = this.classList.contains('sub-item');

                // ถ้ารายการปัจจุบัน Active อยู่แล้ว
                if (this.classList.contains('active')) {
                    // ถ้าเมนูนี้มีเมนูย่อย (Accordion) ให้เปิด/ปิด
                    if (hasSubmenu) {
                        e.preventDefault();
                        // ปิด Accordion ตัวอื่นก่อน
                        document.querySelectorAll('.sub-nav-wrapper').forEach(w => {
                            if (w !== nextEl) w.classList.remove('expanded');
                        });
                        nextEl.classList.toggle('expanded');
                    } else {
                        e.preventDefault(); // กันการรีเฟรชถ้าคลิกหน้าที่อยู่แล้ว
                    }
                    return;
                }

                if (isNavigating) {
                    e.preventDefault();
                    return;
                }

                if (!this.classList.contains('logout-item')) {
                    e.preventDefault(); // ใช้โหมด SPA
                    const url = this.getAttribute('href');
                    if (!url || url === '#') return;

                    // Toggle Accordion ถ้าคลิกตอนที่มันยังไม่กาง
                    if (hasSubmenu) {
                        nextEl.classList.add('expanded');
                    }
                    // ถ้าไม่ใช่เมนูย่อย ให้ซ่อน Accordion อื่นให้หมด
                    if (!isSubItem) {
                        document.querySelectorAll('.sub-nav-wrapper').forEach(w => {
                            if (w !== nextEl) w.classList.remove('expanded');
                        });
                    }

                    isNavigating = true;
                    overlay.style.display = 'block';

                    fetch(url)
                        .then(res => res.text())
                        .then(html => {
                            const parser = new DOMParser();
                            const doc = parser.parseFromString(html, 'text/html');

                            if (doc.title) document.title = doc.title;

                            const newMain = doc.querySelector('.main-content');
                            const currentMain = document.querySelector('.main-content');

                            if (newMain && currentMain) {
                                currentMain.innerHTML = newMain.innerHTML;

                                const scripts = currentMain.querySelectorAll('script');
                                scripts.forEach(oldScript => {
                                    const newScript = document.createElement('script');
                                    Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                                    newScript.appendChild(document.createTextNode(oldScript.innerHTML));
                                    oldScript.parentNode.replaceChild(newScript, oldScript);
                                });

                                window.history.pushState(null, '', url);

                                // ลบ active ออกให้หมดก่อน
                                navLinks.forEach(nav => nav.classList.remove('active'));
                                this.classList.add('active'); // ใส่ให้ตัวเอง

                                // ถ้ากดซับเมนู ต้องไฮไลต์ปุ่มแม่
                                if (isSubItem) {
                                    const parentNav = this.closest('.sub-nav-wrapper').previousElementSibling;
                                    if (parentNav) parentNav.classList.add('active');
                                }

                                // ถ้ากดแม่ที่มี Submenu ต้องเลือกอันแรกในเมนูย่อยด้วย
                                if (hasSubmenu) {
                                    const firstSub = nextEl.querySelector('.sub-item');
                                    if (firstSub) firstSub.classList.add('active');
                                }

                            } else {
                                window.location.href = url;
                            }
                        })
                        .catch(err => {
                            window.location.href = url;
                        })
                        .finally(() => {
                            isNavigating = false;
                            overlay.style.display = 'none';
                        });
                }
            });
        });

        // เวลาผู้ใช้กดย้อนกลับ (Back Button) ให้เคลียร์สถานะบล็อกหน้าจอทันที
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) { // หากเป็นการโหลดจาก Cache ย้อนหลัง
                isNavigating = false;
                overlay.style.display = 'none';
            }
        });
    });
</script>