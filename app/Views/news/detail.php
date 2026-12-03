<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
$news = $news ?? [];
$isOfficer = session()->get('isLoggedIn');

$rawCover = (string)($news['cover_image'] ?? '');
$isPlaceholder = empty($rawCover) || (strpos($rawCover, 'sane_muanglung.png') !== false);
$hasRealCover = !empty($rawCover) && !$isPlaceholder;
$coverSrc = $hasRealCover ? ((strpos($rawCover, 'http') === 0) ? $rawCover : base_url($rawCover)) : '';

$hasAttachments = !empty($news['attachments']) && is_array($news['attachments']) && count($news['attachments']) > 0;

$rawContent = trim((string)($news['content'] ?? ''));
$hasMediaInContent = (stripos($rawContent, '<img') !== false || stripos($rawContent, '<iframe') !== false);
$cleanContent = trim(strip_tags($rawContent));
$hasContentText = $hasMediaInContent || (!empty($cleanContent) && $cleanContent !== '-' && $cleanContent !== '&nbsp;');

// ดึงข่าวที่เกี่ยวข้องล่าสุด (คัดเฉพาะข่าวจริง ไม่เอาข่าวทดสอบระบบ เน้นหมวดเดียวกันก่อน แล้วเรียงวันที่ล่าสุดอยู่บนสุดเสมอ)
$sidebarNews = [];
if (function_exists('get_site_news')) {
    $curId = (string)($news['id'] ?? '');
    $curCat = trim((string)($news['category'] ?? ''));
    $addedIds = [$curId => true];

    $isTestNews = static function (array $item): bool {
        $t = (string)($item['title'] ?? '');
        return (mb_stripos($t, '[ทดสอบระบบ]') !== false || mb_stripos($t, 'ข่าวสารจำลองทดสอบ') !== false);
    };

    // 1. ดึงข่าวจริงในหมวดหมู่เดียวกันก่อน (เรียงจากล่าสุด)
    if ($curCat !== '') {
        $sameCat = get_site_news(15, $curCat, true, false, true);
        foreach ($sameCat as $ln) {
            $lid = (string)($ln['id'] ?? '');
            if (isset($addedIds[$lid]) || $isTestNews($ln)) continue;
            $addedIds[$lid] = true;
            $sidebarNews[] = $ln;
            if (count($sidebarNews) >= 5) break;
        }
    }
    // 2. เติมข่าวจริงล่าสุดหมวดอื่นให้ครบ 5 ข่าว
    if (count($sidebarNews) < 5) {
        $allLatest = get_site_news(20, null, true, false, true);
        foreach ($allLatest as $ln) {
            $lid = (string)($ln['id'] ?? '');
            if (isset($addedIds[$lid]) || $isTestNews($ln)) continue;
            $addedIds[$lid] = true;
            $sidebarNews[] = $ln;
            if (count($sidebarNews) >= 5) break;
        }
    }
    // 3. เรียงลำดับ 5 ข่าวที่แสดงให้ข่าววันที่ล่าสุดอยู่ด้านบนสุดเสมอ
    usort($sidebarNews, static function (array $a, array $b): int {
        $ta = strtotime((string)($a['created_at'] ?? '')) ?: 0;
        $tb = strtotime((string)($b['created_at'] ?? '')) ?: 0;
        if ($tb !== $ta) return $tb <=> $ta;
        return ((int)($b['id'] ?? 0)) <=> ((int)($a['id'] ?? 0));
    });
}
?>

<!-- Article Header & Balanced 2-Column Content Area -->
<div class="container my-4 my-md-5 pt-2">

    <!-- Breadcrumbs Navigation (Full Width) -->
    <nav aria-label="breadcrumb" class="mb-3 px-1">
        <ol class="breadcrumb m-0 d-flex align-items-center" style="font-size: 0.92rem;">
            <li class="breadcrumb-item">
                <a href="<?= base_url() ?>" class="text-decoration-none fw-semibold text-success d-inline-flex align-items-center gap-1">
                    <i class="fa-solid fa-house" style="font-size: 0.85rem;"></i>
                    <span>หน้าหลัก</span>
                </a>
            </li>
            <li class="breadcrumb-item">
                <a href="<?= base_url('news') ?>" class="text-decoration-none fw-semibold text-success">
                    ข่าวสารและประกาศ
                </a>
            </li>
            <li class="breadcrumb-item active text-secondary text-truncate" style="max-width: 480px;" aria-current="page">
                <?= esc($news['title'] ?? 'รายละเอียดข่าว') ?>
            </li>
        </ol>
    </nav>

    <?php // ON-PAGE FRONTEND CMS BANNER FOR LOCAL NEWS (OFFICERS) — Full Width Row ?>
    <?php if ($isOfficer && empty($news['is_prd'])): ?>
        <div class="p-3.5 rounded-4 mb-4 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3" style="background: linear-gradient(135deg, #1e293b, #0f172a); border: 2px solid #38bdf8;">
            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-warning text-dark fs-6 px-3 py-2"><i class="fa-solid fa-wand-magic-sparkles me-1"></i>On-Page CMS</span>
                <div>
                    <h6 class="text-white fw-bold m-0">คุณกำลังรับชมในสิทธิ์เจ้าหน้าที่ผู้ดูแลระบบ</h6>
                    <small class="text-info">สามารถคลิกเพื่อแก้ไขเนื้อหา แนบไฟล์ หรือจัดการรูปภาพของบทความนี้ได้ทันทีโดยไม่ต้องเปลี่ยนหน้า</small>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" onclick="NewsStudio.togglePin('<?= $news['id'] ?>')" class="btn <?= !empty($news['is_pinned']) ? 'btn-danger text-white' : 'btn-outline-light' ?> px-3.5 py-2 rounded-pill fw-bold shadow-sm d-flex align-items-center gap-2">
                    <i class="fa-solid fa-thumbtack"></i>
                    <span><?= !empty($news['is_pinned']) ? 'ปักหมุดอยู่ (ยกเลิก)' : 'ปักหมุดบทความ' ?></span>
                </button>
                <button type="button" onclick="NewsStudio.toggleFeatured('<?= $news['id'] ?>')" class="btn <?= !empty($news['is_featured']) ? 'btn-warning text-dark' : 'btn-outline-light' ?> px-3.5 py-2 rounded-pill fw-bold shadow-sm d-flex align-items-center gap-2">
                    <i class="fa-<?= !empty($news['is_featured']) ? 'solid' : 'regular' ?> fa-star"></i>
                    <span><?= !empty($news['is_featured']) ? 'หัวข้อเด่นหน้าหลัก' : 'ตั้งเป็นหัวข้อเด่น' ?></span>
                </button>
                <button type="button" onclick="NewsStudio.open('<?= $news['id'] ?>')" class="btn btn-warning px-4 py-2 rounded-pill fw-bold text-dark shadow-sm hover-scale" style="background: linear-gradient(135deg, #f59e0b, #fbbf24); border: none;">
                    <i class="fa-solid fa-pen-to-square me-2"></i>แก้ไขบทความนี้ (Edit Article)
                </button>
                <button type="button" onclick="NewsStudio.deleteNews('<?= $news['id'] ?>')" class="btn btn-outline-danger px-3 py-2 rounded-pill fw-bold">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </div>
        </div>
    <?php elseif (!empty($news['is_prd'])): 
        $sourceTitle = !empty($news['source']) ? $news['source'] : 'สำนักข่าวกรมประชาสัมพันธ์ (NNT)';
        $btnLabel = (mb_stripos($sourceTitle, 'สปชส') !== false) ? 'เปิดอ่านต้นฉบับ สปชส.พัทลุง' : 'เปิดอ่านต้นฉบับ NNT';
    ?>
        <!-- Official PRD Source Alert Banner -->
        <div class="p-3.5 px-4 rounded-4 mb-4 shadow-xs d-flex flex-wrap align-items-center justify-content-between gap-3 prd-source-banner">
            <div class="d-flex align-items-center gap-3">
                <div class="p-2.5 rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 42px; height: 42px; background: #047857;">
                    <i class="fa-solid fa-bullhorn fs-5"></i>
                </div>
                <div>
                    <h6 class="fw-bold m-0 prd-source-title">ข่าวสารเผยแพร่จาก <?= esc($sourceTitle) ?></h6>
                    <small class="prd-source-sub">ข้อมูลข่าวและภาพถ่ายกิจกรรมอย่างเป็นทางการของพื้นที่จังหวัดพัทลุง</small>
                </div>
            </div>
            <?php if (!empty($news['source_url'])): ?>
                <a href="<?= esc($news['source_url']) ?>" target="_blank" class="btn btn-sm btn-success rounded-pill px-4 py-2 fw-bold d-inline-flex align-items-center gap-2 shadow-xs hover-scale" style="background: #047857; border: none; font-size: 0.9rem;">
                    <span><?= $btnLabel ?></span>
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="row g-4 align-items-start">
        <!-- LEFT COLUMN (8/12): Full Article Content -->
        <div class="col-lg-8">

            <!-- Full Article Reading Card -->
            <article class="article-reading-card p-4 p-md-5 rounded-4 shadow-sm">
                
                <!-- Category & Meta Info Row -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 pb-2 border-bottom" style="border-color: rgba(0,0,0,0.06) !important;">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge px-3 py-2 rounded-pill fw-semibold shadow-xs article-cat-tag">
                            <i class="fa-solid fa-folder me-1.5"></i><?= esc($news['category'] ?? 'ข่าวประชาสัมพันธ์') ?>
                        </span>
                        <?php if (!empty($news['is_pinned'])): ?>
                            <span class="badge rounded-pill px-3 py-1.5 text-white fw-bold shadow-xs bg-danger" style="font-size: 0.8rem;">
                                <i class="fa-solid fa-thumbtack me-1"></i> ปักหมุดสำคัญ
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($news['is_featured'])): ?>
                            <span class="badge rounded-pill px-3 py-1.5 text-dark fw-bold shadow-xs" style="background: linear-gradient(135deg, #f59e0b, #fbbf24); font-size: 0.8rem;">
                                <i class="fa-solid fa-star me-1 text-danger"></i> หัวข้อเด่นหน้าหลัก
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="article-meta-info small d-flex flex-wrap align-items-center gap-3">
                        <span><i class="fa-regular fa-calendar me-1 text-success"></i> วันที่ประกาศ: <?= date('d/m/Y H:i', strtotime($news['created_at'] ?? 'now')) ?> น.</span>
                        <span><i class="fa-regular fa-eye me-1 text-success"></i> ยอดเข้าชม <?= number_format($news['views'] ?? 1) ?> ครั้ง</span>
                    </div>
                </div>

                <!-- Article Title -->
                <h1 class="fw-bold article-title mb-3" style="font-size: 2rem; line-height: 1.45; letter-spacing: -0.01em;">
                    <?= esc($news['title']) ?>
                </h1>

                <!-- แถบเครื่องมือแชร์โซเชียล สั่งพิมพ์ และปรับขนาดตัวอักษร -->
                <div class="mb-4">
                    <?= $this->include('components/content_share_toolbar', ['shareTitle' => $news['title'] ?? '']) ?>
                </div>

                <!-- Main Cover Image (แสดงเมื่อมีภาพถ่าย/โปสเตอร์จริง) -->
                <?php if ($hasRealCover): ?>
                    <div class="rounded-4 overflow-hidden shadow-xs mb-4 text-center article-cover-wrapper position-relative" style="cursor: pointer;" onclick="openNewsGallery(0)" title="คลิกเพื่อชมภาพขนาดใหญ่">
                        <img src="<?= $coverSrc ?>" class="w-100 article-cover-img" style="max-height: 600px; object-fit: <?= esc($news['cover_fit'] ?? 'contain') ?>; background: rgba(0,0,0,0.02);" alt="<?= esc($news['title']) ?>">
                        <div class="position-absolute bottom-0 end-0 m-3 px-3 py-1.5 rounded-pill bg-dark bg-opacity-75 text-white small d-inline-flex align-items-center gap-1.5 shadow-sm" style="backdrop-filter: blur(8px); pointer-events: none;">
                            <i class="fa-solid fa-magnifying-glass-plus text-warning"></i>
                            <span>คลิกเพื่อดูภาพขนาดใหญ่</span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Event Calendar & GPS Navigation Spotlight Banner (if applicable) -->
                <?php if (!empty($news['is_event']) && ($news['is_event'] == true || $news['is_event'] === '1' || $news['is_event'] === 'true')): 
                    $sDate = !empty($news['event_start_date']) ? date('d/m/Y', strtotime($news['event_start_date'])) : '-';
                    $eDate = !empty($news['event_end_date']) && $news['event_end_date'] !== $news['event_start_date'] ? ' ถึง ' . date('d/m/Y', strtotime($news['event_end_date'])) : '';
                    $location = !empty($news['event_location']) ? $news['event_location'] : 'ไม่ระบุสถานที่';
                    $coords = !empty($news['event_coordinates']) ? $news['event_coordinates'] : 'จังหวัดพัทลุง ' . $location;
                    $mapLink = strpos($coords, 'http') === 0 ? $coords : "https://maps.google.com/?q=" . urlencode($coords);
                ?>
                <div class="card p-4 rounded-4 mb-4 border shadow-sm event-spotlight-card">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="p-3 rounded-4 bg-success bg-opacity-20 text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width: 60px; height: 60px; border: 1px solid rgba(16, 185, 129, 0.3);">
                                <i class="fa-solid fa-calendar-days fs-2"></i>
                            </div>
                            <div>
                                <span class="badge bg-success rounded-pill px-3 py-1 text-white mb-1.5 d-inline-block" style="font-size: 0.78rem;">ปฏิทินกิจกรรมจังหวัดพัทลุง</span>
                                <h5 class="fw-bold m-0 d-flex align-items-center gap-2" style="font-size: 1.15rem;">
                                    <i class="fa-solid fa-clock text-warning"></i>
                                    <span>กำหนดการ: <?= $sDate . $eDate ?></span>
                                </h5>
                                <p class="m-0 text-muted small mt-1">
                                    <i class="fa-solid fa-location-dot text-danger me-1"></i> สถานที่: <strong><?= esc($location) ?></strong>
                                </p>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <a href="<?= $mapLink ?>" target="_blank" class="btn btn-success fw-bold rounded-pill px-4 py-2 shadow-xs d-inline-flex align-items-center gap-2 hover-scale" style="background: #047857; border: none;">
                                <i class="fa-solid fa-map-location-dot"></i>
                                <span>นำทาง Google Maps</span>
                            </a>
                            <a href="<?= base_url('calendar') ?>" class="btn btn-outline-success rounded-pill px-3 py-2 small fw-bold" style="border-color: #047857; color: #047857;">
                                <i class="fa-solid fa-calendar me-1"></i> ปฏิทินทั้งหมด
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- DOWNLOAD ATTACHMENTS & DOCUMENT VIEWER BOX (แสดงด้านบนทันทีสำหรับกรณีเป็นเอกสาร/รายงาน) -->
                <?php if ($hasAttachments): ?>
                    <div class="p-4 rounded-4 mb-4 shadow-xs article-attach-box" style="background: linear-gradient(135deg, #f0fdf4 0%, #e0f2fe 100%); border: 1.5px solid #a7f3d0;">
                        <h5 class="fw-bold mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2" style="color: #047857; font-size: 1.15rem;">
                            <span class="d-flex align-items-center gap-2">
                                <i class="fa-solid fa-folder-open text-warning fs-4"></i>
                                <span>เอกสารและไฟล์ดาวน์โหลดที่เกี่ยวข้อง (Attachments)</span>
                            </span>
                            <span class="badge bg-success rounded-pill px-3 py-1 fw-bold"><?= count($news['attachments']) ?> รายการ</span>
                        </h5>
                        <div class="row g-3">
                            <?php 
                            $firstPdfUrl = null;
                            foreach ($news['attachments'] as $doc): 
                                $rawUrl = $doc['url'] ?? '';
                                if (!empty($doc['path'])) {
                                    $docLink = base_url($doc['path']);
                                } elseif (strpos($rawUrl, 'localhost') !== false || strpos($rawUrl, '127.0.0.1') !== false) {
                                    $parsed = parse_url($rawUrl, PHP_URL_PATH);
                                    $cleanPath = preg_replace('#^/?(webphatthalung/)?(public/)?#i', '', $parsed ?: '');
                                    $docLink = base_url(ltrim($cleanPath, '/'));
                                } elseif (strpos($rawUrl, 'http://') === 0 || strpos($rawUrl, 'https://') === 0) {
                                    $docLink = $rawUrl;
                                } else {
                                    $docLink = !empty($rawUrl) ? base_url(ltrim($rawUrl, '/')) : '#';
                                }
                                if (!$firstPdfUrl && (stripos($doc['name'] ?? '', '.pdf') !== false || stripos($docLink, '.pdf') !== false)) {
                                    $firstPdfUrl = $docLink;
                                }
                            ?>
                                <div class="col-md-6">
                                    <a href="<?= esc($docLink) ?>" target="_blank" class="text-decoration-none d-flex align-items-center justify-content-between p-3 rounded-3 shadow-xs transition-all hover-lift article-attach-item bg-white" style="border: 1px solid rgba(0,0,0,0.08);">
                                        <div class="d-flex align-items-center gap-3 overflow-hidden me-2">
                                            <i class="<?= esc($doc['icon'] ?? 'fa-solid fa-file-pdf') ?> fs-2 text-danger"></i>
                                            <div class="text-truncate">
                                                <h6 class="fw-bold m-0 text-truncate article-attach-title text-dark" style="font-size: 0.95rem;"><?= esc($doc['name'] ?? 'ไฟล์ดาวน์โหลด') ?></h6>
                                                <small class="text-muted"><?= esc($doc['size'] ?? 'PDF/Doc') ?></small>
                                            </div>
                                        </div>
                                        <div class="btn btn-sm btn-success px-3 py-1.5 rounded-pill fw-semibold flex-shrink-0" style="background: #047857; border: none; font-size: 0.82rem;">
                                            <i class="fa-solid fa-download me-1"></i> โหลด
                                        </div>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($firstPdfUrl): ?>
                            <!-- Embedded PDF Preview for Documents -->
                            <div class="mt-4 pt-3 border-top" style="border-color: rgba(4, 120, 87, 0.2) !important;">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="small fw-bold text-success d-inline-flex align-items-center gap-1.5">
                                        <i class="fa-solid fa-file-pdf"></i> แสดงตัวอย่างเอกสารฉบับเต็ม (PDF Preview)
                                    </span>
                                    <a href="<?= esc($firstPdfUrl) ?>" target="_blank" class="btn btn-xs btn-outline-success rounded-pill px-3 py-1 fw-bold">
                                        <i class="fa-solid fa-expand me-1"></i> เปิดดูเต็มจอ
                                    </a>
                                </div>
                                <div class="rounded-3 overflow-hidden shadow-xs border bg-white" style="height: 650px;">
                                    <iframe src="<?= esc($firstPdfUrl) ?>#toolbar=1" width="100%" height="100%" style="border:none;" title="PDF Preview"></iframe>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Rich Text Content Body (แสดงเฉพาะเมื่อมีข้อความเนื้อหาจริง ไม่ใช่แค่ขีด - ) -->
                <?php if ($hasContentText): ?>
                    <div class="article-body pe-1 mb-5" style="font-size: 1.12rem; line-height: 1.95; color: #334155;">
                        <?= $news['content'] ?? '' ?>
                    </div>
                <?php endif; ?>

                <!-- EXTRA IMAGE GALLERY EXHIBITION -->
                <?php 
                $galleryImages = !empty($news['images_gallery']) && is_array($news['images_gallery']) ? $news['images_gallery'] : [];
                $validGallery = [];
                foreach ($galleryImages as $gImg) {
                    if (!empty($gImg) && strpos($gImg, 'sane_muanglung.png') === false) {
                        $validGallery[] = $gImg;
                    }
                }
                if (count($validGallery) > 1 || (count($validGallery) === 1 && $validGallery[0] !== ($news['cover_image'] ?? ''))): 
                ?>
                    <div class="pt-4 border-top" style="border-color: rgba(0,0,0,0.06) !important;">
                        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                            <h5 class="fw-bold m-0 d-flex align-items-center gap-2" style="color: #047857; font-size: 1.15rem;">
                                <i class="fa-solid fa-camera-retro fs-4 text-success"></i>
                                <span>ภาพบรรยากาศและแกลลอรีกิจกรรมเพิ่มเติม (<?= count($galleryImages) ?> ภาพ)</span>
                            </h5>
                            <button type="button" onclick="openNewsGallery(0)" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 fw-semibold small">
                                <i class="fa-solid fa-expand me-1"></i> ดูอัลบั้มเต็ม
                            </button>
                        </div>
                        <div class="row g-3">
                            <?php foreach ($galleryImages as $idx => $imgPath): 
                                $gSrc = (strpos((string)$imgPath, 'http') === 0) ? $imgPath : base_url($imgPath);
                            ?>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <a href="<?= $gSrc ?>" onclick="event.preventDefault(); openNewsGallery(<?= $idx ?>);" class="d-block overflow-hidden rounded-3 shadow-xs hover-zoom position-relative group-gallery-item" style="height: 150px; border: 1px solid rgba(0,0,0,0.08);" title="คลิกเพื่อชมภาพขนาดใหญ่">
                                        <img src="<?= $gSrc ?>" class="w-100 h-100 object-fit-cover" alt="Gallery <?= $idx + 1 ?>" loading="lazy">
                                        <div class="position-absolute bottom-0 start-0 end-0 p-2 text-center text-white small" style="background: linear-gradient(to top, rgba(0, 0, 0, 0.75), transparent);">
                                            <i class="fa-solid fa-magnifying-glass-plus me-1 text-warning"></i> <span>ภาพที่ <?= $idx + 1 ?></span>
                                        </div>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Share Footer & Return Button -->
                <div class="mt-5 pt-4 border-top d-flex flex-wrap align-items-center justify-content-between gap-3" style="border-color: rgba(0,0,0,0.06) !important;">
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-secondary small fw-semibold">แชร์บทความนี้:</span>
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode(current_url()) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;" title="แชร์ไปยัง Facebook" aria-label="แชร์ไปยัง Facebook">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </a>
                        <a href="https://social-plugins.line.me/lineit/share?url=<?= urlencode(current_url()) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;" title="แชร์ไปยัง LINE" aria-label="แชร์ไปยัง LINE">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M24 10.304c0-5.369-5.383-9.738-12-9.738-6.616 0-12 4.369-12 9.738 0 4.814 4.269 8.846 10.036 9.608.391.084.922.258 1.057.592.121.303.079.777.039 1.085l-.171 1.027c-.053.303-.242 1.186 1.039.645 1.281-.54 6.911-4.069 9.428-6.967 1.739-1.907 2.572-3.843 2.572-5.99z"/></svg>
                        </a>
                        <a href="https://twitter.com/intent/tweet?text=<?= urlencode($news['title'] ?? '') ?>&url=<?= urlencode(current_url()) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-dark rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;" title="แชร์ไปยัง X" aria-label="แชร์ไปยัง X">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        </a>
                    </div>
                    <a href="<?= base_url('news') ?>" class="btn btn-outline-success px-4 py-2 rounded-pill fw-bold d-inline-flex align-items-center gap-2 shadow-xs" style="border-color: #047857; color: #047857; transition: all 0.2s ease;">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>กลับหน้ารวมข่าวสาร</span>
                    </a>
                </div>
            </article>
        </div>

        <!-- RIGHT COLUMN (4/12): Sticky Sidebar (ข่าวล่าสุด + บริการด่วนจังหวัดพัทลุง) -->
        <aside class="col-lg-4">
            <div style="position: sticky; top: 92px;">

                <!-- 1. Latest News Sidebar Card -->
                <div class="card border-0 rounded-4 shadow-sm p-4 mb-4 article-reading-card">
                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: rgba(0,0,0,0.06) !important;">
                        <h6 class="fw-bold m-0 d-flex align-items-center gap-2 text-dark">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 32px; height: 32px; background: #ecfdf5; color: #059669;">
                                <i class="fa-solid fa-newspaper"></i>
                            </span>
                            <span>ข่าวที่เกี่ยวข้องล่าสุด</span>
                        </h6>
                        <a href="<?= base_url('news') ?>" class="small fw-bold text-success text-decoration-none">ทั้งหมด &rarr;</a>
                    </div>

                    <?php if (empty($sidebarNews)): ?>
                        <p class="text-muted small mb-0">ยังไม่มีข่าวสารเพิ่มเติม</p>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($sidebarNews as $sn):
                                $snCover = !empty($sn['cover_image'])
                                    ? ((strpos((string)$sn['cover_image'], 'http') === 0) ? $sn['cover_image'] : base_url($sn['cover_image']))
                                    : base_url('assets/images/slider/sane_muanglung.png');
                                $snDate = !empty($sn['created_at']) ? date('d/m/Y', strtotime($sn['created_at'])) : '';
                            ?>
                                <a href="<?= base_url('news/' . urlencode((string)$sn['id'])) ?>" class="d-flex align-items-start gap-3 text-decoration-none sidebar-news-item p-2 rounded-3">
                                    <img src="<?= esc($snCover) ?>" alt="<?= esc($sn['title'] ?? '') ?>" class="rounded-3 flex-shrink-0" style="width: 78px; height: 60px; object-fit: cover; border: 1px solid rgba(0,0,0,0.06);" loading="lazy">
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="fw-bold text-dark sidebar-news-title mb-1" style="font-size: 0.88rem; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                            <?= esc($sn['title'] ?? '') ?>
                                        </div>
                                        <div class="text-muted" style="font-size: 0.74rem;">
                                            <i class="fa-regular fa-calendar me-1 text-success"></i><?= esc($snDate) ?>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 2. Quick Citizen Services Card -->
                <div class="card border-0 rounded-4 shadow-sm p-4 article-reading-card">
                    <h6 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2 text-dark" style="border-color: rgba(0,0,0,0.06) !important;">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 32px; height: 32px; background: #eff6ff; color: #2563eb;">
                            <i class="fa-solid fa-compass"></i>
                        </span>
                        <span>บริการสำคัญจังหวัดพัทลุง</span>
                    </h6>
                    <div class="d-flex flex-column gap-2">
                        <a href="<?= base_url('strategy') ?>" class="btn btn-light btn-sm rounded-3 text-start px-3 py-2 fw-semibold d-flex align-items-center justify-content-between sidebar-quick-link">
                            <span><i class="fa-solid fa-book-open text-success me-2"></i>ศูนย์เอกสารแผนพัฒนาจังหวัด</span>
                            <i class="fa-solid fa-chevron-right small text-muted"></i>
                        </a>
                        <a href="<?= base_url('calendar') ?>" class="btn btn-light btn-sm rounded-3 text-start px-3 py-2 fw-semibold d-flex align-items-center justify-content-between sidebar-quick-link">
                            <span><i class="fa-solid fa-calendar-days text-primary me-2"></i>ปฏิทินกิจกรรมจังหวัด</span>
                            <i class="fa-solid fa-chevron-right small text-muted"></i>
                        </a>
                        <a href="<?= base_url('budget') ?>" class="btn btn-light btn-sm rounded-3 text-start px-3 py-2 fw-semibold d-flex align-items-center justify-content-between sidebar-quick-link">
                            <span><i class="fa-solid fa-coins text-warning me-2"></i>สรุปงบประมาณจังหวัด</span>
                            <i class="fa-solid fa-chevron-right small text-muted"></i>
                        </a>
                        <a href="<?= base_url('procurement') ?>" class="btn btn-light btn-sm rounded-3 text-start px-3 py-2 fw-semibold d-flex align-items-center justify-content-between sidebar-quick-link">
                            <span><i class="fa-solid fa-gavel text-info me-2"></i>จัดซื้อจัดจ้างภาครัฐ (e-GP)</span>
                            <i class="fa-solid fa-chevron-right small text-muted"></i>
                        </a>
                        <a href="<?= base_url('damrongtham') ?>" class="btn btn-light btn-sm rounded-3 text-start px-3 py-2 fw-semibold d-flex align-items-center justify-content-between sidebar-quick-link">
                            <span><i class="fa-solid fa-headset text-danger me-2"></i>ศูนย์ดำรงธรรม 1567</span>
                            <i class="fa-solid fa-chevron-right small text-muted"></i>
                        </a>
                    </div>
                </div>

            </div>
        </aside>
    </div>
</div>

<script>
function openNewsGallery(idx) {
    <?php
    $allMedia = !empty($news['images_gallery']) && is_array($news['images_gallery']) && !empty($news['images_gallery']) 
        ? $news['images_gallery'] 
        : (!empty($coverSrc) ? [$coverSrc] : []);
    $allMediaUrls = array_values(array_map(function($p) {
        return (strpos((string)$p, 'http') === 0) ? $p : base_url($p);
    }, $allMedia));
    ?>
    const images = <?= json_encode($allMediaUrls) ?>;
    const title = <?= json_encode($news['title'] ?? 'ภาพข่าวกิจกรรม') ?>;
    
    if (typeof ShadowBox !== 'undefined' && typeof ShadowBox.open === 'function') {
        ShadowBox.open(images, idx || 0, title);
    } else {
        if (images && images[idx || 0]) {
            window.open(images[idx || 0], '_blank');
        }
    }
}
</script>

<style>
/* ==========================================================================
   News Detail Balanced & Harmonious UI System
   ========================================================================== */

/* PRD Source Alert Banner */
.prd-source-banner {
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #065f46;
}
.prd-source-title {
    color: #065f46;
}
.prd-source-sub {
    color: #047857;
    opacity: 0.9;
}

/* Category Pill Tag */
.article-cat-tag {
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
    font-size: 0.85rem;
}

/* Article Reading Card */
.article-reading-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05);
}

.article-title {
    color: #0f172a;
}

.article-meta-info {
    color: #64748b;
    font-weight: 500;
}

.article-cover-wrapper {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}

/* Attachments Box */
.article-attach-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}

.article-attach-item {
    background: #ffffff;
    border: 1px solid #cbd5e1;
}

.article-attach-title {
    color: #0f172a;
}

/* Event Spotlight Card */
.event-spotlight-card {
    background: #f0fdf4;
    border-color: #bbf7d0 !important;
}

/* Custom prose styling for article readings */
.article-body img {
    max-width: 100%;
    height: auto;
    border-radius: 12px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.08);
    margin: 20px auto;
    display: block;
    border: 1px solid #e2e8f0;
}
.article-body p {
    margin-bottom: 1.4rem;
}
.article-body h2, .article-body h3, .article-body h4 {
    color: #047857;
    margin-top: 1.8rem;
    margin-bottom: 1rem;
    font-weight: 700;
}

/* Sticky Sidebar Styles */
.sidebar-news-item {
    transition: background 0.2s ease, transform 0.2s ease;
}
.sidebar-news-item:hover {
    background: #f0fdf4;
    transform: translateX(3px);
}
.sidebar-news-item:hover .sidebar-news-title {
    color: #047857 !important;
}
.sidebar-quick-link {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #1e293b;
    transition: all 0.18s ease;
}
.sidebar-quick-link:hover {
    background: #ecfdf5;
    border-color: #a7f3d0;
    color: #065f46;
}

/* Dark Mode Overrides */
[data-theme="dark"] .prd-source-banner {
    background: rgba(16, 185, 129, 0.15);
    border-color: rgba(16, 185, 129, 0.35);
    color: #ecfdf5;
}
[data-theme="dark"] .prd-source-title {
    color: #6ee7b7;
}
[data-theme="dark"] .prd-source-sub {
    color: #a7f3d0;
}
[data-theme="dark"] .article-cat-tag {
    background: rgba(16, 185, 129, 0.2);
    color: #34d399;
    border-color: rgba(16, 185, 129, 0.4);
}
[data-theme="dark"] .article-reading-card {
    background: rgba(30, 41, 59, 0.7);
    border-color: rgba(255, 255, 255, 0.12);
}
[data-theme="dark"] .article-title {
    color: #f8fafc;
}
[data-theme="dark"] .article-body {
    color: #cbd5e1 !important;
}
[data-theme="dark"] .article-meta-info {
    color: #94a3b8;
}
[data-theme="dark"] .article-cover-wrapper {
    background: #0f172a;
    border-color: rgba(255, 255, 255, 0.1);
}
[data-theme="dark"] .article-attach-box {
    background: rgba(15, 23, 42, 0.85);
    border-color: rgba(56, 189, 248, 0.3);
}
[data-theme="dark"] .article-attach-item {
    background: rgba(30, 41, 59, 0.8);
    border-color: rgba(255, 255, 255, 0.12);
}
[data-theme="dark"] .article-attach-title {
    color: #ffffff;
}
[data-theme="dark"] .event-spotlight-card {
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.15), rgba(5, 150, 105, 0.25));
    border-color: rgba(16, 185, 129, 0.5) !important;
}
[data-theme="dark"] .article-body img {
    border-color: rgba(255, 255, 255, 0.15);
    box-shadow: 0 10px 25px rgba(0,0,0,0.35);
}
</style>

<?= $this->endSection() ?>
