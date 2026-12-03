<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$themes    = $themes ?? [];
$gdCount   = (int) ($gdCount ?? 0);
$odCount   = (int) ($odCount ?? 0);
$orgs      = $orgs ?? [];
$formats   = $formats ?? [];
$dataTypes = $dataTypes ?? [];
$popData   = $popData ?? [];
$isOfficer = (bool) ($isOfficer ?? session()->get('isLoggedIn'));

// คำนวณตัวเลข KPI สำหรับ Dashboard
$orgCountMap = [];
foreach ($orgs as $o) {
    $orgCountMap[$o['name'] ?? ''] = (int) ($o['count'] ?? 0);
}
$themeStats = [];
foreach ($themes as $th) {
    if (($th['key'] ?? '') === 'all') continue;
    $sum = 0;
    foreach (($th['orgs'] ?? []) as $oKey) {
        $sum += ($orgCountMap[$oKey] ?? 0);
    }
    $themeStats[] = [
        'key'   => $th['key'],
        'label' => $th['label'],
        'color' => $th['color'],
        'count' => $sum,
    ];
}
$machineReadableCount = 0;
$formatMap = [];
foreach ($formats as $f) {
    $fn = strtoupper((string)($f['name'] ?? ''));
    if ($fn === 'XLXS') $fn = 'XLSX';
    $cnt = (int)($f['count'] ?? 0);
    $formatMap[$fn] = ($formatMap[$fn] ?? 0) + $cnt;
    if (in_array($fn, ['CSV', 'XLSX', 'XLS', 'JSON', 'API'], true)) {
        $machineReadableCount += $cnt;
    }
}
$statDataCount = 0;
foreach ($dataTypes as $dt) {
    if (mb_strpos((string)($dt['name'] ?? ''), 'สถิติ') !== false) {
        $statDataCount += (int)($dt['count'] ?? 0);
    }
}
$topOrgs = array_slice($orgs, 0, 8);
?>

<style>
/* ==================== PROVINCIAL DATA HUB (DATA CATALOG & OPEN DATA) ==================== */
.dc-hero {
    background: linear-gradient(135deg, #0b2922 0%, #0f4c3a 52%, #0f3b66 100%);
    color: #ffffff;
    border-radius: 26px;
    padding: 2rem 2.25rem;
    position: relative;
    overflow: hidden;
    box-shadow: 0 18px 40px rgba(11, 41, 34, 0.22);
}
.dc-hero::after {
    content: '';
    position: absolute;
    top: -35%;
    right: -6%;
    width: 340px;
    height: 340px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(52, 211, 153, 0.22) 0%, transparent 70%);
    pointer-events: none;
}

.dc-kpi-box {
    background: rgba(255, 255, 255, 0.11);
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 16px;
    padding: 0.85rem 1.1rem;
    backdrop-filter: blur(8px);
}

/* Source Switcher Pills */
.dc-source-btn {
    border-radius: 999px;
    padding: 0.55rem 1.2rem;
    font-size: 0.86rem;
    font-weight: 700;
    border: 1px solid rgba(255, 255, 255, 0.28);
    background: rgba(255, 255, 255, 0.12);
    color: #ffffff;
    transition: all 0.2s ease;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}
.dc-source-btn:hover {
    background: rgba(255, 255, 255, 0.22);
    color: #ffffff;
}
.dc-source-btn.active {
    background: #ffffff;
    color: #065f46;
    border-color: #ffffff;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.18);
}

/* Sidebar Thematic Menu */
.dc-sidebar-card {
    background: #ffffff;
    border: 1px solid rgba(15, 23, 42, 0.07);
    border-radius: 20px;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
}
.dc-menu-btn {
    width: 100%;
    text-align: left;
    border: 1px solid transparent;
    background: transparent;
    border-radius: 13px;
    padding: 0.65rem 0.85rem;
    display: flex;
    align-items: center;
    gap: 0.7rem;
    font-size: 0.88rem;
    font-weight: 600;
    color: #1e293b;
    transition: all 0.18s ease;
    cursor: pointer;
}
.dc-menu-btn:hover {
    background: #f0fdf4;
    color: #047857;
}
.dc-menu-btn.active {
    background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
    border-color: #6ee7b7;
    color: #065f46;
    font-weight: 700;
}
.dc-menu-icon {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 0.9rem;
}

.dc-org-list {
    max-height: 260px;
    overflow-y: auto;
    padding-right: 4px;
}
.dc-org-item {
    width: 100%;
    text-align: left;
    border: none;
    background: transparent;
    border-radius: 10px;
    padding: 0.45rem 0.65rem;
    font-size: 0.81rem;
    color: #334155;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    cursor: pointer;
    transition: background 0.15s ease;
}
.dc-org-item:hover { background: #f1f5f9; color: #0f172a; }
.dc-org-item.active { background: #dcfce7; color: #065f46; font-weight: 700; }

.dc-format-pill {
    border-radius: 999px;
    padding: 0.28rem 0.72rem;
    font-size: 0.75rem;
    font-weight: 700;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    cursor: pointer;
    transition: all 0.15s ease;
}
.dc-format-pill:hover { border-color: #10b981; color: #047857; }
.dc-format-pill.active { background: #059669; border-color: #059669; color: #ffffff; }

/* Dataset Cards */
.dc-card {
    background: #ffffff;
    border: 1px solid rgba(15, 23, 42, 0.08);
    border-radius: 18px;
    padding: 1.25rem;
    height: 100%;
    display: flex;
    flex-direction: column;
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
}
.dc-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 14px 30px rgba(15, 23, 42, 0.09);
    border-color: #6ee7b7;
}
.dc-card-title {
    font-size: 0.98rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.45;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.dc-card-notes {
    font-size: 0.83rem;
    color: #64748b;
    line-height: 1.55;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Format Badges */
.fmt-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 0.69rem;
    font-weight: 800;
    letter-spacing: 0.02em;
}
.fmt-CSV  { background: #dcfce7; color: #166534; }
.fmt-XLSX, .fmt-XLS { background: #dbeafe; color: #1e40af; }
.fmt-PDF  { background: #fee2e2; color: #991b1b; }
.fmt-JSON, .fmt-API { background: #fef3c7; color: #92400e; }
.fmt-HTML { background: #f3e8ff; color: #6b21a8; }
.fmt-DEF  { background: #f1f5f9; color: #475569; }

/* Table Preview */
.dc-preview-table {
    font-size: 0.8rem;
}
.dc-preview-table th {
    background: #ecfdf5;
    color: #065f46;
    font-weight: 700;
    white-space: nowrap;
}

/* Executive Dashboard Cards */
.dc-dash-kpi {
    background: #ffffff;
    border: 1px solid rgba(15, 23, 42, 0.07);
    border-radius: 18px;
    padding: 1.15rem 1.25rem;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
    display: flex;
    align-items: center;
    gap: 1rem;
    height: 100%;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.dc-dash-kpi:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
}
.dc-dash-kpi-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    flex-shrink: 0;
}
.dc-chart-card {
    background: #ffffff;
    border: 1px solid rgba(15, 23, 42, 0.07);
    border-radius: 20px;
    padding: 1.25rem 1.35rem;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
    height: 100%;
    display: flex;
    flex-direction: column;
}
.dc-chart-canvas-wrap {
    position: relative;
    flex-grow: 1;
    min-height: 240px;
}

[data-theme="dark"] .dc-sidebar-card,
[data-theme="dark"] .dc-card,
[data-theme="dark"] .dc-dash-kpi,
[data-theme="dark"] .dc-chart-card {
    background: #1e293b;
    border-color: rgba(255, 255, 255, 0.1);
}
[data-theme="dark"] .dc-card-title,
[data-theme="dark"] .dc-menu-btn {
    color: #f1f5f9;
}
[data-theme="dark"] .dc-org-item { color: #cbd5e1; }
</style>

<div class="container py-4">

    <!-- 1. HERO HEADER & SOURCE SWITCHER -->
    <section class="dc-hero mb-4">
        <div class="position-relative z-2">
            <nav aria-label="breadcrumb" class="mb-2">
                <ol class="breadcrumb mb-0" style="font-size: 0.85rem;">
                    <li class="breadcrumb-item">
                        <a href="<?= base_url() ?>" class="text-white text-opacity-75 text-decoration-none">
                            <i class="fa-solid fa-house me-1"></i>หน้าแรก
                        </a>
                    </li>
                    <li class="breadcrumb-item active text-warning fw-bold" aria-current="page">ระบบฐานข้อมูลจังหวัดพัทลุง</li>
                </ol>
            </nav>

            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-warning bg-opacity-20 border border-warning border-opacity-30 text-warning fw-bold small mb-2">
                        <i class="fa-solid fa-database"></i> Phatthalung Provincial Data Hub (CKAN Open API)
                    </div>
                    <h1 class="h2 fw-bold text-white mb-2">
                        ระบบฐานข้อมูลจังหวัดพัทลุง (Data Catalog &amp; Open Data)
                    </h1>
                    <p class="text-white text-opacity-85 small mb-3">
                        เชื่อมโยงชุดข้อมูลเปิดภาครัฐแบบเรียลไทม์จาก <strong>บัญชีข้อมูลจังหวัดพัทลุง (phatthalung.gdcatalog.go.th)</strong> และ <strong>ศูนย์กลางข้อมูลเปิดภาครัฐ (data.go.th)</strong> ค้นหา ดูตัวอย่างตาราง และดาวน์โหลดไฟล์มาตรฐานเปิดได้ทันที
                    </p>

                    <!-- Source Switcher -->
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="dc-source-btn active" id="srcBtnGd" onclick="DataHub.switchSource('gdcatalog')">
                            <i class="fa-solid fa-building-columns"></i>
                            <span>บัญชีข้อมูลจังหวัดพัทลุง (GD Catalog)</span>
                            <span class="badge bg-success text-white rounded-pill"><?= number_format($gdCount) ?></span>
                        </button>
                        <button type="button" class="dc-source-btn" id="srcBtnOd" onclick="DataHub.switchSource('opendata')">
                            <i class="fa-solid fa-globe"></i>
                            <span>ข้อมูลเปิดภาครัฐ (data.go.th)</span>
                            <span class="badge bg-primary text-white rounded-pill"><?= number_format($odCount) ?></span>
                        </button>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="row g-2.5">
                        <div class="col-6">
                            <div class="dc-kpi-box">
                                <div class="small text-white-50">ชุดข้อมูลจังหวัดพัทลุง</div>
                                <div class="h4 fw-bold text-white mb-0"><?= number_format($gdCount + $odCount) ?>+</div>
                                <div class="text-warning" style="font-size: 0.72rem;"><i class="fa-solid fa-circle-check me-1"></i>เชื่อมโยง API อัตโนมัติ</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="dc-kpi-box">
                                <div class="small text-white-50">หน่วยงานเจ้าของข้อมูล</div>
                                <div class="h4 fw-bold text-white mb-0"><?= count($orgs) ?>+ หน่วยงาน</div>
                                <div class="text-info" style="font-size: 0.72rem;"><i class="fa-solid fa-file-csv me-1"></i>CSV / XLSX / JSON / PDF</div>
                            </div>
                        </div>
                        <div class="col-12 d-flex flex-wrap gap-2 mt-2">
                            <a href="https://phatthalung.gdcatalog.go.th" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light rounded-pill px-3 fw-semibold">
                                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>เปิด phatthalung.gdcatalog.go.th
                            </a>
                            <a href="https://data.go.th/dataset?q=%E0%B8%9E%E0%B8%B1%E0%B8%97%E0%B8%A5%E0%B8%B8%E0%B8%87" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light rounded-pill px-3 fw-semibold">
                                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>เปิด data.go.th
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 1.5 EXECUTIVE DATA DASHBOARD (Chart.js Interactive Analytics) -->
    <section class="mb-4" id="dcDashboardSection">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success" style="width: 34px; height: 34px;">
                    <i class="fa-solid fa-chart-pie"></i>
                </span>
                <div>
                    <h2 class="h6 fw-bold mb-0 text-dark">แดชบอร์ดภาพรวมฐานข้อมูลเปิดจังหวัดพัทลุง (Executive Data Dashboard)</h2>
                    <div class="text-muted" style="font-size: 0.76rem;">คลิกที่แท่งกราฟหรือสัดส่วนหมวดหมู่เพื่อกรองชุดข้อมูลด้านล่างได้ทันที</div>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold" id="dcToggleDashBtn" onclick="DataHub.toggleDashboard()">
                <i class="fa-solid fa-chevron-up me-1"></i>ซ่อนแดชบอร์ด
            </button>
        </div>

        <div id="dcDashboardBody">
            <!-- 4 KPI Summary Cards -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-xl-3">
                    <div class="dc-dash-kpi">
                        <div class="dc-dash-kpi-icon" style="background: #ecfdf5; color: #059669;">
                            <i class="fa-solid fa-database"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-muted small text-truncate">ชุดข้อมูลเปิดรวมทั้งหมด</div>
                            <div class="h4 fw-bold text-dark mb-0"><?= number_format($gdCount + $odCount) ?></div>
                            <div class="text-success fw-semibold" style="font-size: 0.72rem;">GD <?= number_format($gdCount) ?> • OpenData <?= number_format($odCount) ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="dc-dash-kpi">
                        <div class="dc-dash-kpi-icon" style="background: #eff6ff; color: #2563eb;">
                            <i class="fa-solid fa-chart-line"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-muted small text-truncate">ชุดข้อมูลสถิติทางการ</div>
                            <div class="h4 fw-bold text-dark mb-0"><?= number_format($statDataCount) ?></div>
                            <div class="text-primary fw-semibold" style="font-size: 0.72rem;"><?= $gdCount > 0 ? round(($statDataCount / $gdCount) * 100) : 0 ?>% ของบัญชีข้อมูลจังหวัด</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="dc-dash-kpi">
                        <div class="dc-dash-kpi-icon" style="background: #fef3c7; color: #d97706;">
                            <i class="fa-solid fa-file-csv"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-muted small text-truncate">ไฟล์พร้อมวิเคราะห์ (CSV/XLSX/JSON)</div>
                            <div class="h4 fw-bold text-dark mb-0"><?= number_format($machineReadableCount) ?></div>
                            <div class="text-warning-emphasis fw-semibold" style="font-size: 0.72rem;">Machine-Readable Standard</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="dc-dash-kpi">
                        <div class="dc-dash-kpi-icon" style="background: #f3e8ff; color: #7c3aed;">
                            <i class="fa-solid fa-building-columns"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-muted small text-truncate">หน่วยงานเครือข่ายที่เชื่อมโยง</div>
                            <div class="h4 fw-bold text-dark mb-0"><?= count($orgs) ?>+</div>
                            <div class="fw-semibold" style="font-size: 0.72rem; color: #7c3aed;">ส่วนราชการจังหวัดพัทลุง</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3 Interactive Bento Charts -->
            <div class="row g-3">
                <div class="col-lg-5">
                    <div class="dc-chart-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="fw-bold small mb-0 text-dark">
                                <i class="fa-solid fa-ranking-star text-success me-1.5"></i>8 อันดับหน่วยงานเปิดเผยข้อมูลมากที่สุด
                            </h6>
                            <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.68rem;">คลิกเพื่อกรอง</span>
                        </div>
                        <div class="dc-chart-canvas-wrap">
                            <canvas id="dcOrgBarChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="dc-chart-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="fw-bold small mb-0 text-dark">
                                <i class="fa-solid fa-layer-group text-primary me-1.5"></i>สัดส่วนตามกลุ่มภารกิจจังหวัด
                            </h6>
                            <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.68rem;">คลิกเพื่อกรอง</span>
                        </div>
                        <div class="dc-chart-canvas-wrap">
                            <canvas id="dcThemeDoughnutChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3">
                    <div class="dc-chart-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="fw-bold small mb-0 text-dark">
                                <i class="fa-solid fa-file-code text-warning me-1.5"></i>รูปแบบไฟล์มาตรฐานเปิด
                            </h6>
                            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill" style="font-size: 0.68rem;">คลิกเพื่อกรอง</span>
                        </div>
                        <div class="dc-chart-canvas-wrap">
                            <canvas id="dcFormatBarChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 1.8 PHATTHALUNG 11-DISTRICT POPULATION DASHBOARD (BORA / OPEN DATA HYBRID) -->
    <?php
    $popTotal   = (int) ($popData['total_pop'] ?? 0);
    $popMale    = (int) ($popData['total_male'] ?? 0);
    $popFemale  = (int) ($popData['total_female'] ?? 0);
    $popHouses  = (int) ($popData['total_houses'] ?? 0);
    $popList    = $popData['districts'] ?? [];
    $malePct    = $popTotal > 0 ? round(($popMale / $popTotal) * 100, 1) : 0;
    $femalePct  = $popTotal > 0 ? round(($popFemale / $popTotal) * 100, 1) : 0;
    $avgPerHouse = $popHouses > 0 ? round($popTotal / $popHouses, 2) : 0;
    ?>
    <section class="mb-4" id="dcPopulationSection">
        <div class="dc-chart-card">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                <div class="d-flex align-items-center gap-2.5">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 38px; height: 38px; background: #eff6ff; color: #2563eb;">
                        <i class="fa-solid fa-people-roof"></i>
                    </span>
                    <div>
                        <h2 class="h6 fw-bold mb-0 text-dark">แดชบอร์ดสถิติประชากรจังหวัดพัทลุง ราย 11 อำเภอ</h2>
                        <div class="text-muted" style="font-size: 0.76rem;">
                            งวดข้อมูล: <strong class="text-primary"><?= esc($popData['period'] ?? '-') ?></strong> • แหล่งข้อมูล: <?= esc($popData['source'] ?? 'กรมการปกครอง') ?>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-1.5">
                    <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold" onclick="DataHub.jumpToPopDatasets()">
                        <i class="fa-solid fa-database me-1"></i>ชุดข้อมูลประชากร Open Data
                    </button>
                    <a href="https://stat.bora.dopa.go.th/stat/statnew/statMONTH/statmonth/#/displayData" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>ระบบสถิติ BORA
                    </a>
                    <?php if ($isOfficer): ?>
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-bold shadow-xs" data-bs-toggle="modal" data-bs-target="#popUploadModal">
                            <i class="fa-solid fa-file-arrow-up me-1"></i>อัปเดตไฟล์ประชากรรายเดือน
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 4 Population KPI Cards -->
            <div class="row g-2.5 mb-3">
                <div class="col-6 col-lg-3">
                    <div class="p-3 rounded-4 border" style="background: linear-gradient(135deg, #ecfdf5 0%, #ffffff 100%);">
                        <div class="small text-muted">ประชากรรวมทั้งจังหวัด</div>
                        <div class="h4 fw-bold text-success mb-0"><?= number_format($popTotal) ?> <span class="fs-6 fw-normal">คน</span></div>
                        <div class="text-muted" style="font-size: 0.72rem;">ครอบคลุมครบ 11 อำเภอ</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="p-3 rounded-4 border" style="background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%);">
                        <div class="small text-muted"><i class="fa-solid fa-mars text-primary me-1"></i>ประชากรชาย</div>
                        <div class="h4 fw-bold text-primary mb-0"><?= number_format($popMale) ?></div>
                        <div class="text-primary fw-semibold" style="font-size: 0.72rem;">คิดเป็น <?= $malePct ?>%</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="p-3 rounded-4 border" style="background: linear-gradient(135deg, #fdf2f8 0%, #ffffff 100%);">
                        <div class="small text-muted"><i class="fa-solid fa-venus text-danger me-1"></i>ประชากรหญิง</div>
                        <div class="h4 fw-bold text-danger mb-0"><?= number_format($popFemale) ?></div>
                        <div class="text-danger fw-semibold" style="font-size: 0.72rem;">คิดเป็น <?= $femalePct ?>%</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="p-3 rounded-4 border" style="background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%);">
                        <div class="small text-muted"><i class="fa-solid fa-house-chimney text-warning me-1"></i>จำนวนบ้าน (หลังคาเรือน)</div>
                        <div class="h4 fw-bold text-warning-emphasis mb-0"><?= number_format($popHouses) ?></div>
                        <div class="text-muted" style="font-size: 0.72rem;">เฉลี่ย <?= $avgPerHouse ?> คน / หลังคาเรือน</div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row g-3 align-items-stretch mb-3">
                <div class="col-lg-8">
                    <div class="p-3 rounded-4 border bg-light bg-opacity-50 h-100">
                        <div class="small fw-bold text-dark mb-2">
                            <i class="fa-solid fa-chart-column text-primary me-1.5"></i>เปรียบเทียบประชากรชาย - หญิง แยกรายอำเภอ (11 อำเภอ)
                        </div>
                        <div style="position: relative; height: 270px;">
                            <canvas id="dcPopDistrictChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="p-3 rounded-4 border bg-light bg-opacity-50 h-100 d-flex flex-column">
                        <div class="small fw-bold text-dark mb-2">
                            <i class="fa-solid fa-venus-mars text-danger me-1.5"></i>สัดส่วนเพศประชากรจังหวัดพัทลุง
                        </div>
                        <div style="position: relative; height: 195px;" class="my-auto">
                            <canvas id="dcPopGenderChart"></canvas>
                        </div>
                        <div class="text-center mt-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold" onclick="document.getElementById('dcPopTableCollapse').classList.toggle('d-none')">
                                <i class="fa-solid fa-table me-1"></i>ดู / ซ่อน ตารางตัวเลข 11 อำเภอ
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Collapsible 11-District Detail Table -->
            <div id="dcPopTableCollapse" class="d-none">
                <div class="table-responsive rounded-3 border">
                    <table class="table table-sm table-striped table-hover align-middle mb-0 dc-preview-table">
                        <thead>
                            <tr>
                                <th class="text-center">#</th>
                                <th>อำเภอ</th>
                                <th class="text-end">ชาย (คน)</th>
                                <th class="text-end">หญิง (คน)</th>
                                <th class="text-end">รวมประชากร (คน)</th>
                                <th class="text-end">สัดส่วน</th>
                                <th class="text-end">จำนวนบ้าน (หลัง)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($popList as $i => $d):
                                $pct = $popTotal > 0 ? round(($d['total'] / $popTotal) * 100, 1) : 0;
                            ?>
                            <tr>
                                <td class="text-center text-muted"><?= $i + 1 ?></td>
                                <td class="fw-bold text-dark"><?= esc($d['name']) ?></td>
                                <td class="text-end text-primary"><?= number_format($d['male']) ?></td>
                                <td class="text-end text-danger"><?= number_format($d['female']) ?></td>
                                <td class="text-end fw-bold text-success"><?= number_format($d['total']) ?></td>
                                <td class="text-end text-muted"><?= $pct ?>%</td>
                                <td class="text-end"><?= number_format($d['houses']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. MAIN 2-COLUMN WORKSPACE -->
    <div class="row g-4">

        <!-- LEFT SIDEBAR: เมนูข้อมูลจังหวัด + ตัวกรอง -->
        <aside class="col-lg-3">
            <!-- หมวดหมู่ข้อมูลจังหวัด (Thematic Menus) -->
            <div class="dc-sidebar-card p-3 mb-3">
                <div class="d-flex align-items-center justify-content-between mb-2.5 px-1">
                    <h6 class="fw-bold mb-0 text-dark small">
                        <i class="fa-solid fa-compass text-success me-1.5"></i>เมนูข้อมูลจังหวัดพัทลุง
                    </h6>
                </div>
                <div class="d-flex flex-column gap-1" id="dcThemeMenuList">
                    <?php foreach ($themes as $idx => $th): ?>
                        <button type="button"
                                class="dc-menu-btn <?= $idx === 0 ? 'active' : '' ?>"
                                data-theme="<?= esc($th['key']) ?>"
                                onclick="DataHub.selectTheme('<?= esc($th['key']) ?>', this)">
                            <span class="dc-menu-icon" style="background: <?= esc($th['color']) ?>18; color: <?= esc($th['color']) ?>;">
                                <i class="<?= esc($th['icon']) ?>"></i>
                            </span>
                            <span class="min-w-0">
                                <span class="d-block text-truncate"><?= esc($th['label']) ?></span>
                                <small class="text-muted fw-normal d-block text-truncate" style="font-size: 0.7rem;"><?= esc($th['desc']) ?></small>
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- กรองตามรูปแบบไฟล์ -->
            <div class="dc-sidebar-card p-3 mb-3">
                <h6 class="fw-bold mb-2.5 px-1 text-dark small">
                    <i class="fa-solid fa-file-code text-primary me-1.5"></i>รูปแบบไฟล์ข้อมูล
                </h6>
                <div class="d-flex flex-wrap gap-1.5" id="dcFormatFilterWrap">
                    <button type="button" class="dc-format-pill active" data-fmt="" onclick="DataHub.selectFormat('', this)">ทั้งหมด</button>
                    <?php
                    $topFormats = ['CSV', 'XLSX', 'PDF', 'JSON', 'HTML', 'API'];
                    foreach ($topFormats as $fmt):
                    ?>
                        <button type="button" class="dc-format-pill" data-fmt="<?= esc($fmt) ?>" onclick="DataHub.selectFormat('<?= esc($fmt) ?>', this)">
                            <?= esc($fmt) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- กรองตามหน่วยงาน (เฉพาะ GD Catalog) -->
            <div class="dc-sidebar-card p-3 mb-3" id="dcOrgFilterCard">
                <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                    <h6 class="fw-bold mb-0 text-dark small">
                        <i class="fa-solid fa-sitemap text-warning me-1.5"></i>หน่วยงานเจ้าของข้อมูล
                    </h6>
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none small d-none" id="dcClearOrgBtn" onclick="DataHub.selectOrg('', null)">ล้าง</button>
                </div>
                <div class="dc-org-list" id="dcOrgList">
                    <?php foreach ($orgs as $org): ?>
                        <button type="button"
                                class="dc-org-item"
                                data-org="<?= esc($org['name'] ?? '') ?>"
                                onclick="DataHub.selectOrg('<?= esc($org['name'] ?? '') ?>', this)">
                            <span class="text-truncate"><?= esc(trim((string)($org['display_name'] ?? $org['name'] ?? ''))) ?></span>
                            <span class="badge bg-light text-secondary border rounded-pill"><?= (int)($org['count'] ?? 0) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ประเภทข้อมูล -->
            <?php if (!empty($dataTypes)): ?>
            <div class="dc-sidebar-card p-3" id="dcTypeFilterCard">
                <h6 class="fw-bold mb-2 px-1 text-dark small">
                    <i class="fa-solid fa-tags text-info me-1.5"></i>ประเภทชุดข้อมูล
                </h6>
                <div class="d-flex flex-column gap-1">
                    <button type="button" class="dc-org-item active" data-dtype="" onclick="DataHub.selectDataType('', this)">
                        <span>ทุกประเภทข้อมูล</span>
                    </button>
                    <?php foreach ($dataTypes as $dt): ?>
                        <button type="button" class="dc-org-item" data-dtype="<?= esc($dt['name'] ?? '') ?>" onclick="DataHub.selectDataType('<?= esc($dt['name'] ?? '') ?>', this)">
                            <span class="text-truncate"><?= esc($dt['display_name'] ?? $dt['name'] ?? '') ?></span>
                            <span class="badge bg-light text-secondary border rounded-pill"><?= (int)($dt['count'] ?? 0) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </aside>

        <!-- RIGHT MAIN AREA: ค้นหา + รายการชุดข้อมูล -->
        <main class="col-lg-9">
            <!-- Search & Sort Toolbar -->
            <div class="dc-sidebar-card p-3.5 mb-3">
                <div class="row g-2.5 align-items-center">
                    <div class="col-md-7">
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 rounded-start-pill ps-3 text-success">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </span>
                            <input type="text"
                                   id="dcSearchInput"
                                   class="form-control border-start-0 rounded-end-pill bg-light shadow-none"
                                   placeholder="ค้นหาชุดข้อมูล เช่น ประชากร, เกษตร, อุบัติเหตุ, ท่องเที่ยว, สาธารณสุข..."
                                   oninput="DataHub.onSearchInput()">
                        </div>
                    </div>
                    <div class="col-md-5 d-flex align-items-center justify-content-md-end gap-2">
                        <select id="dcSortSelect" class="form-select form-select-sm rounded-pill bg-light border-0 fw-semibold" style="max-width: 210px;" onchange="DataHub.load(1)">
                            <option value="metadata_modified desc">เรียงตาม: อัปเดตล่าสุด</option>
                            <option value="score desc, metadata_modified desc">เรียงตาม: เกี่ยวข้องมากที่สุด</option>
                            <option value="title_string asc">เรียงตาม: ชื่อ ก-ฮ</option>
                        </select>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold flex-shrink-0" onclick="DataHub.resetAll()" title="ล้างตัวกรองทั้งหมด">
                            <i class="fa-solid fa-rotate-left me-1"></i>รีเซ็ต
                        </button>
                    </div>
                </div>

                <!-- Status bar -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2.5 pt-2.5 border-top small">
                    <div class="text-muted">
                        พบชุดข้อมูลทั้งหมด <strong class="text-success" id="dcResultCount">...</strong> รายการ
                        <span id="dcActiveFilterText" class="ms-1 text-primary fw-semibold"></span>
                    </div>
                    <div class="text-muted" style="font-size: 0.76rem;">
                        <i class="fa-solid fa-plug-circle-check text-success me-1"></i>แหล่งข้อมูล: <strong id="dcSourceLabel">บัญชีข้อมูลจังหวัดพัทลุง (phatthalung.gdcatalog.go.th)</strong>
                    </div>
                </div>
            </div>

            <!-- Loading Skeleton -->
            <div id="dcLoadingBox" class="text-center py-5">
                <div class="spinner-border text-success mb-2" role="status"></div>
                <div class="small text-muted fw-semibold">กำลังดึงข้อมูลจากศูนย์บัญชีข้อมูลเปิดภาครัฐ...</div>
            </div>

            <!-- Dataset Cards Grid -->
            <div id="dcGrid" class="row g-3 d-none"></div>

            <!-- Empty / Error State -->
            <div id="dcEmptyBox" class="dc-sidebar-card text-center py-5 px-3 d-none">
                <i class="fa-solid fa-database fs-1 text-muted opacity-50 mb-2 d-block"></i>
                <h6 class="fw-bold text-dark mb-1" id="dcEmptyTitle">ไม่พบชุดข้อมูลที่ตรงกับเงื่อนไข</h6>
                <p class="small text-muted mb-3" id="dcEmptyDesc">ลองเปลี่ยนคำค้นหา หรือล้างตัวกรองเพื่อดูชุดข้อมูลทั้งหมด</p>
                <button type="button" class="btn btn-sm btn-success rounded-pill px-4 fw-bold" onclick="DataHub.resetAll()">แสดงชุดข้อมูลทั้งหมด</button>
            </div>

            <!-- Pagination -->
            <div id="dcPaginationWrap" class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-4 d-none">
                <div class="small text-muted" id="dcPageInfo">หน้า 1 / 1</div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3.5 fw-bold" id="dcPrevBtn" onclick="DataHub.prevPage()">
                        <i class="fa-solid fa-chevron-left me-1"></i>ก่อนหน้า
                    </button>
                    <button type="button" class="btn btn-sm btn-success rounded-pill px-3.5 fw-bold" id="dcNextBtn" onclick="DataHub.nextPage()">
                        ถัดไป<i class="fa-solid fa-chevron-right ms-1"></i>
                    </button>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- ==================== DATASET DETAIL & LIVE TABLE PREVIEW MODAL ==================== -->
<div class="modal fade" id="datasetDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
            <div class="modal-header border-0 py-3 px-4" style="background: linear-gradient(135deg, #0b2922 0%, #0f4c3a 100%); color: #ffffff;">
                <div class="min-w-0 pe-3">
                    <span class="badge bg-warning text-dark rounded-pill mb-1" id="dmSourceBadge">GD Catalog พัทลุง</span>
                    <h5 class="modal-title fw-bold fs-6 mb-0" id="dmTitle">รายละเอียดชุดข้อมูล</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Metadata Grid -->
                <div class="row g-3 mb-4">
                    <div class="col-md-8">
                        <div class="p-3 rounded-3 bg-light border h-100">
                            <div class="small fw-bold text-success mb-1"><i class="fa-solid fa-circle-info me-1"></i>คำอธิบายชุดข้อมูล</div>
                            <p class="small text-dark mb-2" id="dmNotes" style="white-space: pre-line;"></p>
                            <div class="d-flex flex-wrap gap-1.5" id="dmTags"></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded-3 bg-light border h-100 small">
                            <div class="mb-2"><span class="text-muted">หน่วยงาน:</span> <strong class="text-dark d-block" id="dmOrg">-</strong></div>
                            <div class="mb-2"><span class="text-muted">ประเภทข้อมูล:</span> <strong class="text-dark" id="dmType">-</strong></div>
                            <div class="mb-2"><span class="text-muted">สัญญาอนุญาต:</span> <strong class="text-dark" id="dmLicense">-</strong></div>
                            <div><span class="text-muted">อัปเดตล่าสุด:</span> <strong class="text-success" id="dmModified">-</strong></div>
                        </div>
                    </div>
                </div>

                <!-- Resources List -->
                <h6 class="fw-bold text-dark mb-2.5">
                    <i class="fa-solid fa-folder-arrow-down text-success me-1.5"></i>ไฟล์ข้อมูลและบริการ API ในชุดข้อมูลนี้ (<span id="dmResCount">0</span> รายการ)
                </h6>
                <div class="list-group rounded-3 mb-4" id="dmResourceList"></div>

                <!-- Live Interactive Chart & Table Visualizer Area -->
                <div id="dmPreviewSection" class="d-none">
                    <div class="p-3 rounded-4 border bg-light mb-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2.5">
                            <h6 class="fw-bold text-success mb-0 small">
                                <i class="fa-solid fa-chart-column me-1.5"></i>แสดงผลกราฟและตารางข้อมูล: <span id="dmPreviewName" class="text-dark"></span>
                            </h6>
                            <div class="d-flex flex-wrap align-items-center gap-1.5">
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-2.5 py-0.5 fw-semibold" onclick="DataHub.downloadResourceChart()" title="ดาวน์โหลดภาพกราฟ PNG">
                                    <i class="fa-solid fa-download me-1"></i>บันทึกภาพกราฟ
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-0.5" onclick="document.getElementById('dmPreviewSection').classList.add('d-none')">ซ่อน</button>
                            </div>
                        </div>

                        <!-- Chart Builder Controls -->
                        <div id="dmChartControls" class="row g-2 align-items-end d-none">
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-muted mb-1" style="font-size: 0.72rem;">รูปแบบกราฟ</label>
                                <select id="dmChartType" class="form-select form-select-sm rounded-3" onchange="DataHub.renderResourceChart()">
                                    <option value="bar">กราฟแท่ง (Bar)</option>
                                    <option value="hbar">กราฟแท่งแนวนอน</option>
                                    <option value="line">กราฟเส้น (Line)</option>
                                    <option value="doughnut">กราฟโดนัท (Doughnut)</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-muted mb-1" style="font-size: 0.72rem;">แกนหมวดหมู่ (X)</label>
                                <select id="dmChartLabelCol" class="form-select form-select-sm rounded-3" onchange="DataHub.renderResourceChart()"></select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-muted mb-1" style="font-size: 0.72rem;">ค่าที่แสดง (Y)</label>
                                <select id="dmChartValueCol" class="form-select form-select-sm rounded-3" onchange="DataHub.renderResourceChart()"></select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-muted mb-1" style="font-size: 0.72rem;">มุมมอง</label>
                                <select id="dmViewMode" class="form-select form-select-sm rounded-3" onchange="DataHub.applyPreviewMode()">
                                    <option value="both">กราฟ + ตาราง</option>
                                    <option value="chart">เฉพาะกราฟ</option>
                                    <option value="table">เฉพาะตาราง</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="dmPreviewLoading" class="text-center py-4 bg-light rounded-3 d-none">
                        <div class="spinner-border spinner-border-sm text-success me-2"></div>
                        <span class="small text-muted">กำลังวิเคราะห์ข้อมูลและสร้างกราฟ...</span>
                    </div>
                    <div id="dmPreviewError" class="alert alert-warning small py-2 mb-0 d-none"></div>

                    <!-- Interactive Chart Canvas -->
                    <div id="dmChartCanvasBox" class="p-3 rounded-4 border bg-white mb-3 d-none">
                        <div style="position: relative; height: 320px;">
                            <canvas id="dmResourceChartCanvas"></canvas>
                        </div>
                    </div>

                    <!-- Data Table -->
                    <div id="dmPreviewTableWrap" class="table-responsive rounded-3 border d-none" style="max-height: 320px;"></div>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light px-4 py-3 d-flex justify-content-between">
                <a href="#" id="dmSourceLink" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success rounded-pill px-3.5 fw-bold">
                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>ดูหน้าชุดข้อมูลต้นทาง
                </a>
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-4 fw-bold" data-bs-dismiss="modal">ปิดหน้าต่าง</button>
            </div>
        </div>
    </div>
</div>

<?php if ($isOfficer): ?>
<!-- ==================== POPULATION MONTHLY FILE UPLOAD MODAL ==================== -->
<div class="modal fade" id="popUploadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
            <div class="modal-header border-0 py-3 px-4" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%); color: #fff;">
                <div>
                    <h5 class="modal-title fw-bold fs-6 mb-0"><i class="fa-solid fa-file-arrow-up me-1.5"></i>อัปเดตสถิติประชากรรายเดือน (11 อำเภอ)</h5>
                    <div class="small text-white-50" style="font-size: 0.74rem;">รองรับไฟล์ Export จาก stat.bora.dopa.go.th (.xlsx / .csv) หรือไฟล์ต้นแบบ</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="popUploadForm" onsubmit="DataHub.uploadPopulation(event)" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">งวดข้อมูลประจำเดือน / ปี พ.ศ. <span class="text-danger">*</span></label>
                        <input type="text" name="period" class="form-control rounded-3" required placeholder="เช่น พฤศจิกายน 2569">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">แหล่งที่มาข้อมูล</label>
                        <input type="text" name="source" class="form-control rounded-3" value="สำนักบริหารการทะเบียน กรมการปกครอง (stat.bora.dopa.go.th)">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">เลือกไฟล์สถิติประชากร (.csv หรือ .xlsx) <span class="text-danger">*</span></label>
                        <input type="file" name="pop_file" class="form-control rounded-3" accept=".csv,.xlsx" required>
                        <div class="form-text small">
                            ระบบจะจับคู่ชื่อทั้ง 11 อำเภอของจังหวัดพัทลุง (ชาย / หญิง / จำนวนบ้าน) และอัปเดตกราฟให้อัตโนมัติ
                        </div>
                    </div>
                    <div class="p-2.5 rounded-3 bg-light border d-flex align-items-center justify-content-between gap-2">
                        <span class="small text-muted"><i class="fa-solid fa-file-csv text-success me-1"></i>ต้องการไฟล์ต้นแบบกรอกตัวเลขเอง?</span>
                        <a href="<?= base_url('datacatalog/population/template') ?>" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold">ดาวน์โหลด CSV ต้นแบบ</a>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light px-4 py-3">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-4 fw-bold" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" id="popUploadBtn" class="btn btn-sm btn-primary rounded-pill px-4 fw-bold">
                        <i class="fa-solid fa-cloud-arrow-up me-1"></i>นำเข้าและอัปเดตแดชบอร์ด
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const DC_SEARCH_API  = <?= json_encode(base_url('datacatalog/api/search')) ?>;
const DC_PREVIEW_API = <?= json_encode(base_url('datacatalog/api/preview')) ?>;
const DC_POP_UPLOAD_URL = <?= json_encode(base_url('datacatalog/population/upload')) ?>;
const DC_CSRF_HEADER = <?= json_encode(csrf_header()) ?>;
const DC_CSRF_TOKEN  = <?= json_encode(csrf_hash()) ?>;
const DC_DASH_DATA = {
    topOrgs: <?= json_encode(array_values($topOrgs), JSON_UNESCAPED_UNICODE) ?>,
    themes:  <?= json_encode(array_values($themeStats), JSON_UNESCAPED_UNICODE) ?>,
    formats: <?= json_encode($formatMap, JSON_UNESCAPED_UNICODE) ?>,
    pop:     <?= json_encode($popData, JSON_UNESCAPED_UNICODE) ?>
};

function escDc(str) {
    return String(str || '').replace(/[&<>"']/g, s => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[s]));
}

function fmtBadgeClass(fmt) {
    const f = String(fmt || '').toUpperCase();
    if (['CSV','XLSX','XLS','PDF','JSON','API','HTML'].includes(f)) return 'fmt-' + f;
    return 'fmt-DEF';
}

const DataHub = {
    state: {
        source: 'gdcatalog',
        theme: 'all',
        org: '',
        format: '',
        data_type: '',
        page: 1,
        totalPages: 1,
        items: [],
    },
    debounceTimer: null,
    modal: null,

    switchSource(src) {
        if (this.state.source === src) return;
        this.state.source = src;
        this.state.org = '';
        this.state.data_type = '';
        document.getElementById('srcBtnGd')?.classList.toggle('active', src === 'gdcatalog');
        document.getElementById('srcBtnOd')?.classList.toggle('active', src === 'opendata');
        document.getElementById('dcOrgFilterCard')?.classList.toggle('d-none', src === 'opendata');
        document.getElementById('dcTypeFilterCard')?.classList.toggle('d-none', src === 'opendata');
        document.getElementById('dcSourceLabel').textContent = src === 'opendata'
            ? 'ศูนย์กลางข้อมูลเปิดภาครัฐ (data.go.th)'
            : 'บัญชีข้อมูลจังหวัดพัทลุง (phatthalung.gdcatalog.go.th)';
        this.load(1);
    },

    selectTheme(themeKey, btnEl) {
        this.state.theme = themeKey;
        this.state.org = '';
        document.querySelectorAll('#dcThemeMenuList .dc-menu-btn').forEach(b => b.classList.remove('active'));
        if (btnEl) btnEl.classList.add('active');
        document.querySelectorAll('#dcOrgList .dc-org-item').forEach(b => b.classList.remove('active'));
        document.getElementById('dcClearOrgBtn')?.classList.add('d-none');
        this.load(1);
    },

    selectOrg(orgSlug, btnEl) {
        this.state.org = orgSlug;
        document.querySelectorAll('#dcOrgList .dc-org-item').forEach(b => b.classList.remove('active'));
        if (btnEl && orgSlug) btnEl.classList.add('active');
        document.getElementById('dcClearOrgBtn')?.classList.toggle('d-none', !orgSlug);
        this.load(1);
    },

    selectFormat(fmt, btnEl) {
        this.state.format = fmt;
        document.querySelectorAll('#dcFormatFilterWrap .dc-format-pill').forEach(b => b.classList.remove('active'));
        if (btnEl) btnEl.classList.add('active');
        this.load(1);
    },

    selectDataType(dtype, btnEl) {
        this.state.data_type = dtype;
        document.querySelectorAll('#dcTypeFilterCard .dc-org-item').forEach(b => b.classList.remove('active'));
        if (btnEl) btnEl.classList.add('active');
        this.load(1);
    },

    onSearchInput() {
        clearTimeout(this.debounceTimer);
        this.debounceTimer = setTimeout(() => this.load(1), 350);
    },

    resetAll() {
        this.state.theme = 'all';
        this.state.org = '';
        this.state.format = '';
        this.state.data_type = '';
        const inp = document.getElementById('dcSearchInput');
        if (inp) inp.value = '';
        const sortSel = document.getElementById('dcSortSelect');
        if (sortSel) sortSel.value = 'metadata_modified desc';
        document.querySelectorAll('#dcThemeMenuList .dc-menu-btn').forEach((b, i) => b.classList.toggle('active', i === 0));
        document.querySelectorAll('#dcFormatFilterWrap .dc-format-pill').forEach((b, i) => b.classList.toggle('active', i === 0));
        document.querySelectorAll('#dcOrgList .dc-org-item').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('#dcTypeFilterCard .dc-org-item').forEach((b, i) => b.classList.toggle('active', i === 0));
        document.getElementById('dcClearOrgBtn')?.classList.add('d-none');
        this.load(1);
    },

    prevPage() {
        if (this.state.page > 1) this.load(this.state.page - 1);
    },

    nextPage() {
        if (this.state.page < this.state.totalPages) this.load(this.state.page + 1);
    },

    async load(page = 1) {
        this.state.page = page;
        const q = (document.getElementById('dcSearchInput')?.value || '').trim();
        const sort = document.getElementById('dcSortSelect')?.value || 'metadata_modified desc';

        document.getElementById('dcLoadingBox').classList.remove('d-none');
        document.getElementById('dcGrid').classList.add('d-none');
        document.getElementById('dcEmptyBox').classList.add('d-none');
        document.getElementById('dcPaginationWrap').classList.add('d-none');

        const params = new URLSearchParams({
            source: this.state.source,
            theme: this.state.theme,
            org: this.state.org,
            format: this.state.format,
            data_type: this.state.data_type,
            q,
            sort,
            page: String(page),
            rows: '12',
        });

        try {
            const res = await fetch(DC_SEARCH_API + '?' + params.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            document.getElementById('dcLoadingBox').classList.add('d-none');

            if (data.status !== 'success') {
                document.getElementById('dcResultCount').textContent = '0';
                document.getElementById('dcEmptyTitle').textContent = 'ไม่สามารถโหลดข้อมูลได้ชั่วคราว';
                document.getElementById('dcEmptyDesc').textContent = data.message || 'กรุณาลองใหม่อีกครั้ง';
                document.getElementById('dcEmptyBox').classList.remove('d-none');
                return;
            }

            this.state.items = data.items || [];
            this.state.totalPages = data.total_pages || 1;
            document.getElementById('dcResultCount').textContent = Number(data.count || 0).toLocaleString('th-TH');

            if (this.state.items.length === 0) {
                document.getElementById('dcEmptyTitle').textContent = 'ไม่พบชุดข้อมูลที่ตรงกับเงื่อนไข';
                document.getElementById('dcEmptyDesc').textContent = 'ลองเปลี่ยนคำค้นหา หรือกดปุ่มรีเซ็ตเพื่อดูชุดข้อมูลทั้งหมด';
                document.getElementById('dcEmptyBox').classList.remove('d-none');
                return;
            }

            this.renderCards(this.state.items);
            this.renderPagination();
        } catch (err) {
            document.getElementById('dcLoadingBox').classList.add('d-none');
            document.getElementById('dcEmptyTitle').textContent = 'การเชื่อมต่อขัดข้อง';
            document.getElementById('dcEmptyDesc').textContent = 'กรุณาลองใหม่อีกครั้งในภายหลัง';
            document.getElementById('dcEmptyBox').classList.remove('d-none');
        }
    },

    renderCards(items) {
        const grid = document.getElementById('dcGrid');
        let html = '';
        items.forEach((item, idx) => {
            const fmts = (item.formats || []).slice(0, 5).map(f =>
                `<span class="fmt-badge ${fmtBadgeClass(f)}">${escDc(f)}</span>`
            ).join(' ');

            html += `
                <div class="col-md-6">
                    <div class="dc-card">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <span class="badge bg-success-subtle text-success rounded-pill text-truncate" style="max-width: 72%; font-size: 0.72rem;" title="${escDc(item.org_title)}">
                                <i class="fa-solid fa-building me-1"></i>${escDc(item.org_title)}
                            </span>
                            <span class="text-muted flex-shrink-0" style="font-size: 0.72rem;">
                                <i class="fa-regular fa-clock me-1"></i>${escDc(item.modified_th)}
                            </span>
                        </div>

                        <h6 class="dc-card-title mb-1.5" title="${escDc(item.title)}">${escDc(item.title)}</h6>
                        <p class="dc-card-notes mb-3">${escDc(item.notes || 'ชุดข้อมูลเปิดภาครัฐจังหวัดพัทลุง พร้อมดาวน์โหลดและนำไปใช้ประโยชน์')}</p>

                        <div class="mt-auto">
                            <div class="d-flex flex-wrap gap-1 mb-3">${fmts || '<span class="fmt-badge fmt-DEF">DATA</span>'}</div>
                            <div class="d-flex align-items-center justify-content-between gap-1.5 pt-2.5 border-top flex-wrap">
                                <div class="d-flex align-items-center gap-1.5">
                                    ${(item.resources || []).some(r => r.can_preview) ? `<button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-bold" onclick="DataHub.openChart(${idx})"><i class="fa-solid fa-chart-column me-1"></i>ดูกราฟ</button>` : ''}
                                    <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-bold" onclick="DataHub.openDetail(${idx})">
                                        <i class="fa-solid fa-folder-open me-1"></i>ไฟล์ (${item.num_resources})
                                    </button>
                                </div>
                                <a href="${escDc(item.source_url)}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5" title="เปิดดูหน้าต้นทาง">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
        grid.innerHTML = html;
        grid.classList.remove('d-none');
    },

    renderPagination() {
        const wrap = document.getElementById('dcPaginationWrap');
        document.getElementById('dcPageInfo').textContent = `หน้า ${this.state.page} / ${this.state.totalPages}`;
        document.getElementById('dcPrevBtn').disabled = (this.state.page <= 1);
        document.getElementById('dcNextBtn').disabled = (this.state.page >= this.state.totalPages);
        wrap.classList.remove('d-none');
    },

    openDetail(idx) {
        const item = this.state.items[idx];
        if (!item) return;

        document.getElementById('dmSourceBadge').textContent = item.source_label || 'GD Catalog พัทลุง';
        document.getElementById('dmTitle').textContent = item.title || '';
        document.getElementById('dmNotes').textContent = item.notes || 'ไม่มีคำอธิบายเพิ่มเติม';
        document.getElementById('dmOrg').textContent = item.org_title || '-';
        document.getElementById('dmType').textContent = item.data_type || item.data_category || 'ชุดข้อมูลเปิด';
        document.getElementById('dmLicense').textContent = item.license || 'Open Data';
        document.getElementById('dmModified').textContent = item.modified_th || '-';
        document.getElementById('dmSourceLink').href = item.source_url || '#';
        document.getElementById('dmResCount').textContent = String((item.resources || []).length);

        const tagsHtml = (item.tags || []).map(t => `<span class="badge bg-white text-secondary border rounded-pill">#${escDc(t)}</span>`).join('');
        document.getElementById('dmTags').innerHTML = tagsHtml;

        const resList = document.getElementById('dmResourceList');
        if (!item.resources || item.resources.length === 0) {
            resList.innerHTML = '<div class="list-group-item small text-muted text-center py-3">ยังไม่มีไฟล์แนบในชุดข้อมูลนี้</div>';
        } else {
            resList.innerHTML = item.resources.map((r, rIdx) => `
                <div class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2 py-2.5">
                    <div class="d-flex align-items-center gap-2.5 min-w-0 flex-grow-1">
                        <span class="fmt-badge ${fmtBadgeClass(r.format)} flex-shrink-0">${escDc(r.format)}</span>
                        <div class="min-w-0">
                            <div class="fw-bold small text-dark text-truncate">${escDc(r.name)}</div>
                            ${r.description ? `<div class="text-muted text-truncate" style="font-size: 0.75rem;">${escDc(r.description)}</div>` : ''}
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                        ${r.can_preview ? `<button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold" onclick="DataHub.loadPreview(${idx}, ${rIdx})"><i class="fa-solid fa-chart-column me-1"></i>ดูกราฟ &amp; ตาราง</button>` : ''}
                        ${r.url ? `<a href="${escDc(r.url)}" target="_blank" rel="noopener" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold"><i class="fa-solid fa-download me-1"></i>ดาวน์โหลด</a>` : ''}
                    </div>
                </div>
            `).join('');
        }

        // Reset preview section
        document.getElementById('dmPreviewSection').classList.add('d-none');
        document.getElementById('dmPreviewTableWrap').innerHTML = '';

        if (!this.modal) {
            this.modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('datasetDetailModal'));
        }
        this.modal.show();
    },

    previewData: { headers: [], rows: [], title: '' },
    resourceChart: null,

    openChart(idx) {
        this.openDetail(idx);
        const item = this.state.items[idx];
        if (!item || !item.resources) return;
        const firstIdx = item.resources.findIndex(r => r.can_preview);
        if (firstIdx >= 0) {
            this.loadPreview(idx, firstIdx);
        }
    },

    parseNumericCell(val) {
        if (val === null || val === undefined) return NaN;
        const cleaned = String(val).replace(/[,%\s฿บาท]/g, '').trim();
        if (cleaned === '' || cleaned === '-') return NaN;
        const num = Number(cleaned);
        return Number.isFinite(num) ? num : NaN;
    },

    async loadPreview(itemIdx, resIdx) {
        const resObj = this.state.items[itemIdx]?.resources?.[resIdx];
        if (!resObj || !resObj.url) return;

        const sec = document.getElementById('dmPreviewSection');
        const loading = document.getElementById('dmPreviewLoading');
        const errEl = document.getElementById('dmPreviewError');
        const wrap = document.getElementById('dmPreviewTableWrap');
        const chartBox = document.getElementById('dmChartCanvasBox');
        const controls = document.getElementById('dmChartControls');

        sec.classList.remove('d-none');
        loading.classList.remove('d-none');
        errEl.classList.add('d-none');
        chartBox.classList.add('d-none');
        controls.classList.add('d-none');
        wrap.classList.add('d-none');
        wrap.innerHTML = '';
        document.getElementById('dmPreviewName').textContent = resObj.name || '';
        sec.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

        try {
            const url = DC_PREVIEW_API + '?' + new URLSearchParams({ url: resObj.url, format: resObj.format }).toString();
            const resp = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await resp.json();
            loading.classList.add('d-none');

            if (data.status !== 'success' || !data.headers?.length) {
                errEl.textContent = data.message || 'ไม่สามารถแสดงตัวอย่างกราฟและตารางได้ กรุณากดดาวน์โหลดไฟล์ต้นฉบับ';
                errEl.classList.remove('d-none');
                return;
            }

            this.previewData = {
                headers: data.headers,
                rows: data.rows || [],
                title: resObj.name || 'ข้อมูล'
            };

            // สร้างตารางข้อมูล
            const thead = '<thead><tr>' + data.headers.map(h => `<th>${escDc(h)}</th>`).join('') + '</tr></thead>';
            const tbody = '<tbody>' + (data.rows || []).map(row =>
                '<tr>' + row.map(cell => `<td>${escDc(cell)}</td>`).join('') + '</tr>'
            ).join('') + '</tbody>';
            wrap.innerHTML = `<table class="table table-sm table-striped table-hover mb-0 dc-preview-table">${thead}${tbody}</table>`;

            // วิเคราะห์คอลัมน์เพื่อเลือกแกน X (หมวดหมู่) และแกน Y (ตัวเลข) อัตโนมัติ
            const labelSel = document.getElementById('dmChartLabelCol');
            const valSel = document.getElementById('dmChartValueCol');
            const numericCols = [];
            const textCols = [];

            data.headers.forEach((h, colIdx) => {
                const sample = (data.rows || []).slice(0, 30).map(r => r[colIdx]).filter(v => String(v || '').trim() !== '');
                if (!sample.length) return;
                const numCount = sample.filter(v => !Number.isNaN(this.parseNumericCell(v))).length;
                if (numCount / sample.length >= 0.65) {
                    numericCols.push({ idx: colIdx, name: h });
                } else {
                    textCols.push({ idx: colIdx, name: h });
                }
            });

            labelSel.innerHTML = data.headers.map((h, i) => `<option value="${i}">${escDc(h)}</option>`).join('');
            const defaultLabelIdx = textCols.length ? textCols[0].idx : 0;
            labelSel.value = String(defaultLabelIdx);

            // เลือกคอลัมน์ตัวเลขที่ไม่ใช่คอลัมน์รหัส/ปี (ถ้ามี) เป็นค่าเริ่มต้น
            let valOptions = '';
            numericCols.forEach(c => {
                valOptions += `<option value="${c.idx}">${escDc(c.name)}</option>`;
            });
            valOptions += `<option value="__count__">นับจำนวนรายการ (Count)</option>`;
            valSel.innerHTML = valOptions;

            if (numericCols.length > 0) {
                const nonIdCol = numericCols.find(c => !/^(id|no|ลำดับ|รหัส|ปี)/i.test(String(c.name || '').trim()) && c.idx !== defaultLabelIdx);
                valSel.value = String((nonIdCol || numericCols[0]).idx);
            } else {
                valSel.value = '__count__';
            }

            controls.classList.remove('d-none');
            this.applyPreviewMode();
            this.renderResourceChart();
        } catch (err) {
            loading.classList.add('d-none');
            errEl.textContent = 'เกิดข้อผิดพลาดในการโหลดข้อมูล กรุณากดดาวน์โหลดไฟล์ต้นฉบับ';
            errEl.classList.remove('d-none');
        }
    },

    applyPreviewMode() {
        const mode = document.getElementById('dmViewMode')?.value || 'both';
        document.getElementById('dmChartCanvasBox')?.classList.toggle('d-none', mode === 'table');
        document.getElementById('dmPreviewTableWrap')?.classList.toggle('d-none', mode === 'chart');
    },

    renderResourceChart() {
        if (typeof Chart === 'undefined') return;
        const canvas = document.getElementById('dmResourceChartCanvas');
        if (!canvas || !this.previewData.rows.length) return;

        const rawType = document.getElementById('dmChartType')?.value || 'bar';
        const labelIdx = parseInt(document.getElementById('dmChartLabelCol')?.value || '0', 10);
        const valKey = document.getElementById('dmChartValueCol')?.value || '__count__';
        const isCountMode = (valKey === '__count__');
        const valIdx = isCountMode ? -1 : parseInt(valKey, 10);

        // รวมกลุ่มข้อมูลตาม Label (ป้องกันป้ายชื่อซ้ำ)
        const grouped = new Map();
        this.previewData.rows.forEach(row => {
            const lblRaw = String(row[labelIdx] ?? '').trim() || 'ไม่ระบุ';
            if (isCountMode) {
                grouped.set(lblRaw, (grouped.get(lblRaw) || 0) + 1);
            } else {
                const n = this.parseNumericCell(row[valIdx]);
                if (!Number.isNaN(n)) {
                    grouped.set(lblRaw, (grouped.get(lblRaw) || 0) + n);
                }
            }
        });

        let entries = Array.from(grouped.entries());
        if (entries.length > 20) {
            entries = entries.slice(0, 20);
        }

        const labels = entries.map(([k]) => k.length > 26 ? (k.slice(0, 25) + '…') : k);
        const fullLabels = entries.map(([k]) => k);
        const values = entries.map(([, v]) => Math.round(v * 100) / 100);
        const metricLabel = isCountMode ? 'จำนวนรายการ' : (this.previewData.headers[valIdx] || 'ค่าข้อมูล');

        const palette = [
            '#059669','#2563eb','#d97706','#e11d48','#7c3aed','#0d9488','#0284c7','#16a34a',
            '#ea580c','#db2777','#4f46e5','#0891b2','#65a30d','#ca8a04','#9333ea','#0f766e',
            '#1d4ed8','#be123c','#15803d','#b45309'
        ];

        const chartType = rawType === 'hbar' ? 'bar' : rawType;
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        const txtColor = isDark ? '#cbd5e1' : '#334155';
        const gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.07)';
        const fontFamily = "'Sarabun', 'Prompt', sans-serif";

        if (this.resourceChart) {
            this.resourceChart.destroy();
        }

        this.resourceChart = new Chart(canvas, {
            type: chartType,
            data: {
                labels,
                datasets: [{
                    label: metricLabel,
                    data: values,
                    backgroundColor: chartType === 'line' ? 'rgba(5, 150, 105, 0.16)' : labels.map((_, i) => palette[i % palette.length]),
                    borderColor: chartType === 'line' ? '#059669' : (chartType === 'doughnut' ? '#ffffff' : labels.map((_, i) => palette[i % palette.length])),
                    borderWidth: chartType === 'line' ? 3 : (chartType === 'doughnut' ? 2 : 0),
                    borderRadius: chartType === 'bar' ? 8 : 0,
                    fill: chartType === 'line',
                    tension: 0.3,
                    pointRadius: chartType === 'line' ? 4 : 0
                }]
            },
            options: {
                indexAxis: rawType === 'hbar' ? 'y' : 'x',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: chartType === 'doughnut',
                        position: 'right',
                        labels: { color: txtColor, boxWidth: 12, font: { family: fontFamily, size: 11 } }
                    },
                    tooltip: {
                        callbacks: {
                            title: (items) => fullLabels[items[0].dataIndex] || '',
                            label: (ctx) => {
                                const val = chartType === 'doughnut' ? ctx.parsed : (rawType === 'hbar' ? ctx.parsed.x : ctx.parsed.y);
                                return ` ${metricLabel}: ${Number(val).toLocaleString('th-TH')}`;
                            }
                        }
                    }
                },
                scales: chartType === 'doughnut' ? {} : {
                    x: { grid: { color: rawType === 'hbar' ? gridColor : 'transparent' }, ticks: { color: txtColor, font: { family: fontFamily, size: 11 } } },
                    y: { grid: { color: rawType === 'hbar' ? 'transparent' : gridColor }, ticks: { color: txtColor, font: { family: fontFamily, size: 11 } } }
                }
            }
        });
    },

    downloadResourceChart() {
        const canvas = document.getElementById('dmResourceChartCanvas');
        if (!canvas) return;
        const link = document.createElement('a');
        link.download = 'phatthalung-chart-' + Date.now() + '.png';
        link.href = canvas.toDataURL('image/png', 1.0);
        link.click();
    },

    toggleDashboard() {
        const body = document.getElementById('dcDashboardBody');
        const btn = document.getElementById('dcToggleDashBtn');
        if (!body || !btn) return;
        const hidden = body.classList.toggle('d-none');
        btn.innerHTML = hidden
            ? '<i class="fa-solid fa-chevron-down me-1"></i>แสดงแดชบอร์ด'
            : '<i class="fa-solid fa-chevron-up me-1"></i>ซ่อนแดชบอร์ด';
    },

    initCharts() {
        if (typeof Chart === 'undefined') return;
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        const txtColor = isDark ? '#cbd5e1' : '#334155';
        const gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.06)';
        const fontFamily = "'Sarabun', 'Prompt', sans-serif";

        // 1. Top 8 Agencies Horizontal Bar Chart
        const orgCtx = document.getElementById('dcOrgBarChart');
        if (orgCtx && DC_DASH_DATA.topOrgs.length) {
            const orgLabels = DC_DASH_DATA.topOrgs.map(o => {
                const name = String(o.display_name || o.name || '').trim()
                    .replace(/^สำนักงาน/u, 'สนง.')
                    .replace(/จังหวัดพัทลุง$/u, ' พท.');
                return name.length > 24 ? (name.slice(0, 23) + '…') : name;
            });
            const orgCounts = DC_DASH_DATA.topOrgs.map(o => Number(o.count || 0));
            new Chart(orgCtx, {
                type: 'bar',
                data: {
                    labels: orgLabels,
                    datasets: [{
                        label: 'ชุดข้อมูล',
                        data: orgCounts,
                        backgroundColor: ['#059669','#0d9488','#0284c7','#2563eb','#4f46e5','#7c3aed','#d97706','#e11d48'],
                        borderRadius: 8,
                        barThickness: 16
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: (items) => DC_DASH_DATA.topOrgs[items[0].dataIndex]?.display_name || '',
                                label: (ctx) => ` ${ctx.parsed.x} ชุดข้อมูล (คลิกเพื่อดูรายการ)`
                            }
                        }
                    },
                    scales: {
                        x: { grid: { color: gridColor }, ticks: { color: txtColor, font: { family: fontFamily, size: 11 } } },
                        y: { grid: { display: false }, ticks: { color: txtColor, font: { family: fontFamily, size: 11, weight: '600' } } }
                    },
                    onClick: (_, elements) => {
                        if (!elements.length) return;
                        const orgObj = DC_DASH_DATA.topOrgs[elements[0].index];
                        if (!orgObj?.name) return;
                        if (this.state.source !== 'gdcatalog') this.switchSource('gdcatalog');
                        const btn = document.querySelector(`#dcOrgList .dc-org-item[data-org="${orgObj.name}"]`);
                        this.selectOrg(orgObj.name, btn);
                        document.getElementById('dcGrid')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                }
            });
        }

        // 2. Thematic Domains Doughnut Chart
        const thCtx = document.getElementById('dcThemeDoughnutChart');
        if (thCtx && DC_DASH_DATA.themes.length) {
            const validThemes = DC_DASH_DATA.themes.filter(t => t.count > 0);
            new Chart(thCtx, {
                type: 'doughnut',
                data: {
                    labels: validThemes.map(t => t.label),
                    datasets: [{
                        data: validThemes.map(t => t.count),
                        backgroundColor: validThemes.map(t => t.color),
                        borderWidth: 2,
                        borderColor: isDark ? '#1e293b' : '#ffffff',
                        hoverOffset: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '60%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: txtColor, boxWidth: 10, padding: 8, font: { family: fontFamily, size: 11 } }
                        },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => ` ${ctx.label}: ${ctx.parsed} ชุดข้อมูล (คลิกเพื่อกรอง)`
                            }
                        }
                    },
                    onClick: (_, elements) => {
                        if (!elements.length) return;
                        const thObj = validThemes[elements[0].index];
                        if (!thObj?.key) return;
                        const btn = document.querySelector(`#dcThemeMenuList .dc-menu-btn[data-theme="${thObj.key}"]`);
                        this.selectTheme(thObj.key, btn);
                        document.getElementById('dcGrid')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                }
            });
        }

        // 3. Open File Formats Bar Chart
        const fmtCtx = document.getElementById('dcFormatBarChart');
        if (fmtCtx && DC_DASH_DATA.formats) {
            const fmtKeys = ['CSV', 'XLSX', 'PDF', 'HTML', 'JSON', 'API'].filter(k => (DC_DASH_DATA.formats[k] || 0) > 0);
            const fmtVals = fmtKeys.map(k => DC_DASH_DATA.formats[k] || 0);
            const fmtColors = { CSV: '#16a34a', XLSX: '#2563eb', PDF: '#dc2626', HTML: '#9333ea', JSON: '#d97706', API: '#0891b2' };
            new Chart(fmtCtx, {
                type: 'bar',
                data: {
                    labels: fmtKeys,
                    datasets: [{
                        label: 'จำนวนไฟล์',
                        data: fmtVals,
                        backgroundColor: fmtKeys.map(k => fmtColors[k] || '#64748b'),
                        borderRadius: 8,
                        barThickness: 22
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => ` ${ctx.parsed.y} รายการ (คลิกเพื่อกรอง)`
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: txtColor, font: { family: fontFamily, size: 11, weight: '700' } } },
                        y: { grid: { color: gridColor }, ticks: { color: txtColor, font: { family: fontFamily, size: 11 } } }
                    },
                    onClick: (_, elements) => {
                        if (!elements.length) return;
                        const fmt = fmtKeys[elements[0].index];
                        if (!fmt) return;
                        const btn = document.querySelector(`#dcFormatFilterWrap .dc-format-pill[data-fmt="${fmt}"]`);
                        this.selectFormat(fmt, btn);
                        document.getElementById('dcGrid')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                }
            });
        }

        // 4. Phatthalung 11-District Population Charts
        const pop = DC_DASH_DATA.pop || {};
        const districts = pop.districts || [];
        const popBarCtx = document.getElementById('dcPopDistrictChart');
        if (popBarCtx && districts.length) {
            new Chart(popBarCtx, {
                type: 'bar',
                data: {
                    labels: districts.map(d => String(d.name || '').replace(/^อำเภอ/u, '')),
                    datasets: [
                        {
                            label: 'ชาย',
                            data: districts.map(d => Number(d.male || 0)),
                            backgroundColor: '#3b82f6',
                            borderRadius: 6
                        },
                        {
                            label: 'หญิง',
                            data: districts.map(d => Number(d.female || 0)),
                            backgroundColor: '#ec4899',
                            borderRadius: 6
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top', labels: { color: txtColor, boxWidth: 12, font: { family: fontFamily, size: 11, weight: '700' } } },
                        tooltip: {
                            callbacks: {
                                title: (items) => districts[items[0].dataIndex]?.name || '',
                                afterBody: (items) => {
                                    const d = districts[items[0].dataIndex];
                                    if (!d) return '';
                                    return `รวม: ${Number(d.total || 0).toLocaleString('th-TH')} คน • บ้าน: ${Number(d.houses || 0).toLocaleString('th-TH')} หลัง`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: { stacked: true, grid: { display: false }, ticks: { color: txtColor, font: { family: fontFamily, size: 11, weight: '600' } } },
                        y: { stacked: true, grid: { color: gridColor }, ticks: { color: txtColor, font: { family: fontFamily, size: 11 } } }
                    }
                }
            });
        }

        const popGenderCtx = document.getElementById('dcPopGenderChart');
        if (popGenderCtx && (pop.total_male || pop.total_female)) {
            new Chart(popGenderCtx, {
                type: 'doughnut',
                data: {
                    labels: ['ประชากรชาย', 'ประชากรหญิง'],
                    datasets: [{
                        data: [Number(pop.total_male || 0), Number(pop.total_female || 0)],
                        backgroundColor: ['#3b82f6', '#ec4899'],
                        borderWidth: 2,
                        borderColor: isDark ? '#1e293b' : '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: { position: 'bottom', labels: { color: txtColor, boxWidth: 12, font: { family: fontFamily, size: 11, weight: '600' } } },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => ` ${ctx.label}: ${Number(ctx.parsed).toLocaleString('th-TH')} คน`
                            }
                        }
                    }
                }
            });
        }
    },

    jumpToPopDatasets() {
        const btn = document.querySelector('#dcThemeMenuList .dc-menu-btn[data-theme="society"]');
        this.selectTheme('society', btn);
        document.getElementById('dcGrid')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },

    async uploadPopulation(e) {
        e.preventDefault();
        const form = document.getElementById('popUploadForm');
        const btn = document.getElementById('popUploadBtn');
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>กำลังนำเข้า...';

        try {
            const metaToken = document.querySelector('meta[name="X-CSRF-TOKEN"]')?.getAttribute('content');
            const metaHeader = document.querySelector('meta[name="X-CSRF-HEADER"]')?.getAttribute('content');
            const res = await fetch(DC_POP_UPLOAD_URL, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    [metaHeader || DC_CSRF_HEADER]: metaToken || DC_CSRF_TOKEN
                },
                body: new FormData(form)
            });
            const data = await res.json();
            if (data.status === 'success') {
                if (window.App && App.toast) App.toast(data.message, 'success');
                else alert(data.message);
                setTimeout(() => window.location.reload(), 700);
            } else {
                if (window.App && App.toast) App.toast(data.message || 'ไม่สามารถนำเข้าข้อมูลได้', 'error');
                else alert(data.message || 'ไม่สามารถนำเข้าข้อมูลได้');
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        } catch (err) {
            if (window.App && App.toast) App.toast('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
            else alert('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }
};

document.addEventListener('DOMContentLoaded', () => {
    DataHub.initCharts();
    DataHub.load(1);
});
</script>

<?= $this->endSection() ?>
