<?php
// =========================================================================
// ส่วนแสดงผล: แบนเนอร์พระราชดำริ, แผนพัฒนาจังหวัด (ปกสมุด 3D), และนโยบายผู้ว่าราชการจังหวัด
// =========================================================================
$cfg = function_exists('get_site_settings') ? get_site_settings() : [];
$siteLogo = function_exists('get_site_logo') ? get_site_logo() : base_url('assets/images/slider/sane_muanglung.png');
$executives = function_exists('get_site_executives') ? get_site_executives() : [];
$governor = null;
if (!empty($executives)) {
    foreach ($executives as $ex) {
        if (!empty($ex['featured']) || strpos(($ex['position'] ?? ''), 'ผู้ว่าราชการ') !== false) {
            $governor = $ex;
            break;
        }
    }
    if (!$governor) $governor = $executives[0];
}

$govName = $governor['name'] ?? 'นายสุจินต์ วาจากิจ';
$govPosition = $governor['position'] ?? 'ผู้ว่าราชการจังหวัดพัทลุง';
$defaultQuote = 'รักเมืองลุง สร้างเมืองลุง ไปด้วยกัน ทำงานร่วมกัน ด้วยความสามัคคี การมีส่วนร่วม และการรับฟังความคิดเห็นของประชาชนในพื้นที่ เพื่อสร้างความเข้มแข็งจากฐานราก และยกระดับจังหวัดพัทลุง ให้มีความเจริญก้าวหน้าอย่างมั่นคง และยั่งยืนต่อไป';
$govQuote = function_exists('site_text') ? site_text('governor_policy_quote', (!empty($governor['quote']) ? $governor['quote'] : $defaultQuote), 'นโยบายและวิสัยทัศน์ผู้ว่าราชการจังหวัด', true) : (!empty($governor['quote']) ? $governor['quote'] : $defaultQuote);
$govQuote = strip_tags((string)$govQuote);
$govPhoto = !empty($governor['photo']) ? (strpos((string)$governor['photo'], 'http') === 0 ? $governor['photo'] : base_url($governor['photo'])) : base_url('uploads/executives/exec_1787543315_1787543315_5570c503c25f1ee9f002.jpg');

// Prepare Top Provincial Executives List (ผู้ว่าฯ และรองผู้ว่าราชการจังหวัด)
$topExecutives = [];
if ($governor) {
    $topExecutives[] = array_merge($governor, [
        'name' => $govName,
        'position' => $govPosition,
        'quote' => $govQuote,
        'photo' => $govPhoto,
        'is_governor' => true,
        'phone' => $governor['phone'] ?? '074-613409',
        'email' => $governor['email'] ?? 'phatthalung@moi.go.th',
    ]);
}

if (!empty($executives)) {
    foreach ($executives as $ex) {
        $exName = $ex['name'] ?? '';
        $exPos = $ex['position'] ?? '';
        if ($exName === $govName || $exPos === $govPosition) continue;
        if (isset($ex['active']) && !$ex['active']) continue;
        $exPhoto = !empty($ex['photo']) ? (strpos((string)$ex['photo'], 'http') === 0 ? $ex['photo'] : base_url($ex['photo'])) : '';
        $topExecutives[] = array_merge($ex, [
            'is_governor' => false,
            'photo' => $exPhoto,
            'quote' => !empty($ex['quote']) ? strip_tags((string)$ex['quote']) : 'ร่วมขับเคลื่อนการบริหารราชการและยกระดับการพัฒนาจังหวัดพัทลุงเพื่อประโยชน์สุขของพี่น้องประชาชน',
            'phone' => $ex['phone'] ?? '074-613409',
            'email' => $ex['email'] ?? 'phatthalung@moi.go.th',
        ]);
    }
}

// Fallback only if no executives are available at all
if (empty($topExecutives)) {
    $topExecutives[] = [
        'id' => 'exec-2',
        'name' => 'นายธราวุธ ช่วยเกิด',
        'position' => 'รองผู้ว่าราชการจังหวัดพัทลุง (ด้านเศรษฐกิจและสังคม)',
        'quote' => 'ขับเคลื่อนงานราชการและบริหารการปกครองเพื่อผลประโยชน์สูงสุดของพี่น้องชาวพัทลุง',
        'photo' => base_url('uploads/executives/exec_1787543811_1787543811_4407c907ad0b1649e32d.jpg'),
        'phone' => '074-613409',
        'email' => 'phatthalung@moi.go.th',
        'is_governor' => false,
    ];
}

// Strategic Plan Books (5-Year Plan & 1-Year Action Plan)
$strategyData = function_exists('get_site_strategy') ? get_site_strategy() : [];
$planBooks = $strategyData['plan_books'] ?? [];
$book5yr = $planBooks['book_5yr'] ?? [
    'title' => 'แผนพัฒนาจังหวัดพัทลุง',
    'period' => 'พ.ศ. 2566 - 2570',
    'type_label' => 'แผนพัฒนาจังหวัด 5 ปี',
    'vision_text' => "\"เมืองแห่งความยั่งยืน ด้านเศรษฐกิจ สังคม และความมั่นคง ทรัพยากรธรรมชาติและสิ่งแวดล้อม\"\n(Sustainability Phatthalung)",
    'button_text' => 'เปิดอ่านแผนพัฒนา 5 ปี',
    'cover_theme' => 'emerald',
    'url' => 'strategy'
];
$book1yr = $planBooks['book_1yr'] ?? [
    'title' => 'แผนปฏิบัติราชการประจำปี',
    'period' => 'พ.ศ. 2570',
    'type_label' => 'แผนปฏิบัติราชการ 1 ปี',
    'vision_text' => "\"ขับเคลื่อนโครงการและงบประมาณตามยุทธศาสตร์ สู่การปฏิบัติจริงเพื่อประโยชน์สุขของประชาชน\"",
    'button_text' => 'เปิดอ่านแผนปฏิบัติราชการ 2570',
    'cover_theme' => 'royal_blue',
    'url' => 'strategy'
];
$rawBook5yrUrl = $book5yr['url'] ?? '';
$rawBook1yrUrl = $book1yr['url'] ?? '';
$book5yrUrl = !empty($rawBook5yrUrl)
    ? (preg_match('/\.pdf(\?.*)?$/i', $rawBook5yrUrl) ? base_url('ebook/view?book=5yr') : (strpos($rawBook5yrUrl, 'http') === 0 ? $rawBook5yrUrl : base_url($rawBook5yrUrl)))
    : base_url('strategy');
$book1yrUrl = !empty($rawBook1yrUrl)
    ? (preg_match('/\.pdf(\?.*)?$/i', $rawBook1yrUrl) ? base_url('ebook/view?book=1yr') : (strpos($rawBook1yrUrl, 'http') === 0 ? $rawBook1yrUrl : base_url($rawBook1yrUrl)))
    : base_url('strategy');
?>

<section class="provincial-policy-section mb-5">

    <!-- 1. Top Announcement / Vision Bar (แถบประกาศวิสัยทัศน์เมืองพัทลุง) -->
    <div class="gov-vision-announcement-bar mb-3 d-flex flex-wrap align-items-center shadow-xs overflow-hidden">
        <div class="gov-announce-badge d-flex align-items-center gap-2 px-3.5 py-2">
            <span class="announce-bell-icon d-inline-flex align-items-center justify-content-center">
                <i class="fa-solid fa-bell"></i>
            </span>
            <span class="announce-label fw-bold">ประกาศ</span>
        </div>
        <div class="gov-announce-ticker flex-grow-1 px-3 py-2">
            <div class="d-flex align-items-center gap-2">
                <span class="ticker-text fw-medium">
                    <?= site_text('provincial_vision_ticker', 'เมืองแห่งความยั่งยืนทางเศรษฐกิจ สังคม ความมั่นคง ทรัพยากรธรรมชาติและสิ่งแวดล้อม (Sustainability Phatthalung)', 'วิสัยทัศน์บนแถบประกาศ') ?>
                </span>
            </div>
        </div>
    </div>

    <!-- 2. Main 3-Column Policy & Strategic Hub Grid -->
    <div class="provincial-hub-container p-3 p-lg-4 rounded-4 shadow-sm">
        <div class="row g-3 align-items-stretch">
            
            <!-- Column 1: 2x2 Royal & Provincial Initiative Banner Links (ดึงจาก MySQL + จัดการได้หน้าเว็บทันที) -->
            <?php
            $royalBanners = function_exists('get_royal_initiative_banners') ? get_royal_initiative_banners() : [];
            $isPolicyOfficer = (bool) session()->get('isLoggedIn');
            ?>
            <div class="col-12 col-md-6 col-xl-4 d-flex flex-column">
                <div class="royal-banner-grid h-100 p-2 rounded-3">
                    <div class="row g-2 h-100">
                        <?php foreach ($royalBanners as $rb):
                            $slotNo   = (int) ($rb['slot_no'] ?? 1);
                            $rbTitle  = (string) ($rb['title'] ?? 'แบนเนอร์');
                            $rbRawUrl = trim((string) ($rb['link_url'] ?? '#'));
                            $rbUrl    = ($rbRawUrl === '' || $rbRawUrl === '#')
                                ? '#'
                                : (preg_match('#^https?://#i', $rbRawUrl) ? $rbRawUrl : base_url(ltrim($rbRawUrl, '/')));
                            $rbTarget = (($rb['target'] ?? '_self') === '_blank') ? '_blank' : '_self';
                            $rbImgRaw = trim((string) ($rb['image_path'] ?? ''));
                            $rbImgUrl = preg_match('#^https?://#i', $rbImgRaw) ? $rbImgRaw : base_url(ltrim($rbImgRaw, '/'));
                        ?>
                        <div class="col-6 position-relative">
                            <?php if ($isPolicyOfficer): ?>
                                <button type="button"
                                        onclick="event.preventDefault(); event.stopPropagation(); RoyalBannerStudio.openEdit(<?= $slotNo ?>);"
                                        class="btn btn-sm btn-light bg-white shadow rounded-circle border p-0 d-flex align-items-center justify-content-center position-absolute top-0 end-0 m-2"
                                        style="width: 28px; height: 28px; z-index: 12;"
                                        title="แก้ไขภาพและลิงก์แบนเนอร์ช่องที่ <?= $slotNo ?>">
                                    <i class="fa-solid fa-pen-to-square text-primary" style="font-size: 0.74rem;"></i>
                                </button>
                            <?php endif; ?>
                            <a href="<?= esc($rbUrl) ?>" <?= $rbTarget === '_blank' ? 'target="_blank" rel="noopener"' : '' ?> class="royal-banner-card d-flex flex-column h-100 rounded-3 overflow-hidden shadow-xs hover-lift" title="<?= esc($rbTitle) ?>">
                                <div class="royal-banner-img-wrap position-relative h-100 w-100 flex-grow-1">
                                    <img src="<?= esc($rbImgUrl) ?>" alt="<?= esc($rbTitle) ?>" loading="lazy">
                                    <div class="royal-banner-overlay d-flex align-items-end p-2">
                                        <span class="royal-banner-caption fw-bold"><?= esc($rbTitle) ?></span>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Column 2: 3D Provincial Strategic Plan Book Cover (ส่วนที่ 2: แบนเนอร์รูปปกสมุดแผนพัฒนาจังหวัด 5 ปี และ แผน 1 ปี) -->
            <div class="col-12 col-md-6 col-xl-3 d-flex flex-column justify-content-between align-items-center">
                <!-- Book Switcher Header -->
                <div class="plan-book-toggle-wrap mb-2 shadow-xs">
                    <button type="button" class="plan-toggle-btn active btn-emerald" id="btnToggle5yr" onclick="switchPlanBook('5yr')" title="คลิกเพื่อดูแผนพัฒนาจังหวัด 5 ปี">
                        <i class="fa-solid fa-book-bookmark"></i>
                        <span>แผน 5 ปี (<?= esc(preg_replace('/^พ\.ศ\.\s*/u', '', $book5yr['period'] ?? '2566 - 2570')) ?>)</span>
                    </button>
                    <button type="button" class="plan-toggle-btn btn-royal-blue" id="btnToggle1yr" onclick="switchPlanBook('1yr')" title="คลิกเพื่อดูแผนปฏิบัติราชการประจำปี 1 ปี">
                        <i class="fa-solid fa-file-contract"></i>
                        <span>แผน 1 ปี (<?= esc(preg_replace('/^พ\.ศ\.\s*/u', '', $book1yr['period'] ?? '2570')) ?>)</span>
                    </button>
                </div>

                <!-- Book 1: 5-Year Plan -->
                <div id="planBook5yr" class="plan-book-card-item w-100 flex-grow-1 d-flex flex-column align-items-center justify-content-center">
                    <a href="<?= esc($book5yrUrl) ?>" class="provincial-book-link text-decoration-none w-100 h-100 d-flex flex-column align-items-center justify-content-center" title="คลิกเพื่อเปิดอ่าน <?= esc($book5yr['title']) ?> (<?= esc($book5yr['period']) ?>)">
                        <div class="book-3d-wrapper">
                            <div class="book-3d-cover <?= ($book5yr['cover_theme'] ?? 'emerald') === 'royal_blue' ? 'theme-royal-blue' : '' ?> d-flex flex-column justify-content-between p-3.5 text-center text-white">
                                <!-- Top Header -->
                                <div class="book-header">
                                    <div class="book-type-badge mb-1"><?= esc($book5yr['type_label'] ?? 'แผนพัฒนาจังหวัด 5 ปี') ?></div>
                                    <h6 class="book-main-title fw-bold mb-1"><?= esc($book5yr['title'] ?? 'แผนพัฒนาจังหวัดพัทลุง') ?></h6>
                                    <span class="book-period badge rounded-pill px-2.5 py-0.5"><?= esc($book5yr['period'] ?? 'พ.ศ. 2566 - 2570') ?></span>
                                </div>
                                <!-- Emblem -->
                                <div class="book-emblem-wrap my-auto py-2">
                                    <div class="book-emblem-circle shadow-sm mx-auto">
                                        <img src="<?= $siteLogo ?: base_url('assets/images/slider/sane_muanglung.png') ?>" alt="ตราสัญลักษณ์จังหวัดพัทลุง" class="img-fluid">
                                    </div>
                                </div>
                                <!-- Footer -->
                                <div class="book-footer">
                                    <p class="book-vision-text mb-2"><?= nl2br(esc($book5yr['vision_text'] ?? '')) ?></p>
                                    <div class="book-cta-chip d-inline-flex align-items-center gap-1.5 px-3 py-1 rounded-pill fw-bold">
                                        <i class="fa-solid fa-book-open"></i>
                                        <span><?= esc($book5yr['button_text'] ?? 'เปิดอ่านแผนพัฒนา 5 ปี') ?></span>
                                    </div>
                                </div>
                                <!-- Effects -->
                                <div class="book-spine-effect"></div>
                                <div class="book-edge-shadow"></div>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Book 2: 1-Year Action Plan -->
                <div id="planBook1yr" class="plan-book-card-item w-100 flex-grow-1 d-flex flex-column align-items-center justify-content-center d-none">
                    <a href="<?= esc($book1yrUrl) ?>" class="provincial-book-link text-decoration-none w-100 h-100 d-flex flex-column align-items-center justify-content-center" title="คลิกเพื่อเปิดอ่าน <?= esc($book1yr['title']) ?> (<?= esc($book1yr['period']) ?>)">
                        <div class="book-3d-wrapper">
                            <div class="book-3d-cover theme-royal-blue d-flex flex-column justify-content-between p-3.5 text-center text-white">
                                <!-- Top Header -->
                                <div class="book-header">
                                    <div class="book-type-badge mb-1"><?= esc($book1yr['type_label'] ?? 'แผนปฏิบัติราชการ 1 ปี') ?></div>
                                    <h6 class="book-main-title fw-bold mb-1"><?= esc($book1yr['title'] ?? 'แผนปฏิบัติราชการประจำปี') ?></h6>
                                    <span class="book-period badge rounded-pill px-2.5 py-0.5"><?= esc($book1yr['period'] ?? 'พ.ศ. 2570') ?></span>
                                </div>
                                <!-- Emblem -->
                                <div class="book-emblem-wrap my-auto py-2">
                                    <div class="book-emblem-circle shadow-sm mx-auto">
                                        <img src="<?= $siteLogo ?: base_url('assets/images/slider/sane_muanglung.png') ?>" alt="ตราสัญลักษณ์จังหวัดพัทลุง" class="img-fluid">
                                    </div>
                                </div>
                                <!-- Footer -->
                                <div class="book-footer">
                                    <p class="book-vision-text mb-2"><?= nl2br(esc($book1yr['vision_text'] ?? '')) ?></p>
                                    <div class="book-cta-chip d-inline-flex align-items-center gap-1.5 px-3 py-1 rounded-pill fw-bold">
                                        <i class="fa-solid fa-book-open"></i>
                                        <span><?= esc($book1yr['button_text'] ?? 'เปิดอ่านแผนปฏิบัติราชการ 2570') ?></span>
                                    </div>
                                </div>
                                <!-- Effects -->
                                <div class="book-spine-effect"></div>
                                <div class="book-edge-shadow"></div>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Subtle Switch Indicator Dots -->
                <div class="d-flex align-items-center justify-content-center gap-1.5 mt-2">
                    <span class="plan-book-dot active" id="dotBook5yr" onclick="switchPlanBook('5yr')" title="แผนพัฒนา 5 ปี"></span>
                    <span class="plan-book-dot" id="dotBook1yr" onclick="switchPlanBook('1yr')" title="แผนปฏิบัติราชการ 1 ปี"></span>
                </div>
            </div>

            <!-- Column 3: Governor's Leadership Vision (ส่วนที่ 3: นโยบายการบริหารงานของผู้ว่าฯ) -->
            <div class="col-12 col-xl-5 d-flex">
                <div class="governor-vision-card p-3.5 p-lg-4 rounded-4 w-100 d-flex flex-column justify-content-between position-relative overflow-hidden shadow-xs">
                    
                    <!-- Card Header -->
                    <div class="gov-card-header mb-3 pb-2 border-bottom d-flex align-items-center justify-content-between" style="border-color: rgba(4, 120, 87, 0.12) !important;">
                        <h5 class="fw-bold mb-0 text-success d-flex align-items-center gap-2" style="font-size: 1.15rem; color: #047857 !important;">
                            <i class="fa-solid fa-user-tie"></i>
                            <span>ผู้ว่าราชการจังหวัดพัทลุง</span>
                        </h5>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 small fw-medium" role="button" data-bs-toggle="modal" data-bs-target="#governorPortraitModal" onclick="openGovernorModal(0)" title="คลิกเพื่อดูภาพและข้อมูลคณะผู้บริหารระดับสูง">
                            <i class="fa-solid fa-users-viewfinder me-1"></i> คณะผู้บริหาร
                        </span>
                    </div>

                    <!-- Card Body: Quote & Portrait Side by Side -->
                    <div class="gov-card-body-flex d-flex align-items-center gap-3.5 my-auto">
                        <!-- Quote -->
                        <div class="gov-quote-wrap flex-grow-1">
                            <div class="gov-quote-icon mb-1.5">
                                <i class="fa-solid fa-quote-left"></i>
                            </div>
                            <blockquote class="gov-quote-text mb-0">
                                “<?= esc($govQuote) ?>”
                            </blockquote>
                        </div>

                        <!-- Portrait Image (Clickable Lightbox Trigger) -->
                        <div class="gov-portrait-wrap flex-shrink-0 text-center">
                            <div class="gov-portrait-frame rounded-4 overflow-hidden position-relative" role="button" data-bs-toggle="modal" data-bs-target="#governorPortraitModal" onclick="openGovernorModal(0)" title="คลิกเพื่อเปิดดูภาพขนาดใหญ่และคณะผู้บริหารระดับสูง" tabindex="0">
                                <img src="<?= $govPhoto ?>" alt="<?= esc($govName) ?>" class="img-fluid" loading="lazy">
                                <div class="gov-portrait-hover-hint d-flex align-items-center justify-content-center position-absolute inset-0 w-100 h-100">
                                    <span class="badge rounded-pill bg-dark bg-opacity-80 text-white px-2.5 py-1.5 shadow-sm">
                                        <i class="fa-solid fa-users-viewfinder me-1 text-warning"></i> ดูภาพขยาย &amp; คณะผู้บริหาร
                                    </span>
                                </div>
                                <span class="gov-expand-badge position-absolute top-0 end-0 m-2 badge rounded-circle bg-dark bg-opacity-75 text-white d-flex align-items-center justify-content-center shadow-xs" style="width: 28px; height: 28px;">
                                    <i class="fa-solid fa-expand" style="font-size: 0.72rem;"></i>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Card Footer: Name & Office -->
                    <div class="gov-card-footer mt-3 pt-2.5 border-top d-flex align-items-center justify-content-between" style="border-color: rgba(4, 120, 87, 0.12) !important;">
                        <a href="<?= base_url('governor-hall') ?>" class="gov-hall-link text-decoration-none small fw-semibold text-success hover-underline d-inline-flex align-items-center gap-1.5">
                            <i class="fa-solid fa-crown text-warning"></i>
                            <span>ทำเนียบผู้ว่าราชการจังหวัด</span>
                            <i class="fa-solid fa-arrow-right small opacity-75"></i>
                        </a>
                        <div class="text-end" role="button" data-bs-toggle="modal" data-bs-target="#governorPortraitModal" onclick="openGovernorModal(0)" title="คลิกเพื่อดูข้อมูลผู้ว่าราชการจังหวัดและรองผู้ว่าฯ">
                            <span class="gov-footer-name fw-bold text-dark d-block"><?= esc($govName) ?></span>
                            <small class="gov-footer-pos text-success fw-medium d-block"><?= esc($govPosition) ?></small>
                        </div>
                    </div>

                    <!-- Decorative Watermark Seal -->
                    <div class="gov-watermark-seal">
                        <i class="fa-solid fa-landmark-dome"></i>
                    </div>
                </div>
            </div>

        </div>
    </div>

</section>

<!-- =========================================================================
     EXECUTIVE OFFICIAL LIGHTBOX MODAL WITH TABS (กล่องดูภาพและข้อมูลผู้บริหารระดับสูง)
     ========================================================================= -->
<div class="modal fade" id="governorPortraitModal" tabindex="-1" aria-labelledby="governorPortraitModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 overflow-hidden shadow-2xl" style="background: #ffffff; border: 1.5px solid rgba(212, 175, 55, 0.4) !important;">
            
            <!-- Modal Header -->
            <div class="modal-header py-3 px-4 text-white d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #065f46 0%, #047857 60%, #10b981 100%); border-bottom: 2px solid #ffd700;">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="gov-modal-icon-badge rounded-circle bg-white text-success d-flex align-items-center justify-content-center shadow-xs" style="width: 38px; height: 38px; font-size: 1.15rem;">
                        <i class="fa-solid fa-users-viewfinder"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-white" id="governorPortraitModalLabel" style="font-size: 1.15rem;">
                            คณะผู้บริหารระดับสูง จังหวัดพัทลุง
                        </h5>
                        <small class="text-white-50" style="font-size: 0.8rem;">ศาลากลางจังหวัดพัทลุง • ผู้ว่าราชการจังหวัด และรองผู้ว่าราชการจังหวัด</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Executive Tabs Navigation Bar -->
            <div class="exec-modal-tab-bar px-3 py-2.5 bg-light border-bottom d-flex flex-wrap gap-2 align-items-center">
                <div class="small text-muted me-1 d-none d-sm-block fw-semibold" style="font-size: 0.82rem;">
                    <i class="fa-solid fa-hand-pointer text-success me-1"></i> เลือกผู้บริหาร:
                </div>
                <ul class="nav nav-pills gap-2 flex-grow-1" id="execModalTabs" role="tablist">
                    <?php foreach ($topExecutives as $idx => $ex): 
                        $exPhoto = !empty($ex['photo']) ? (strpos((string)$ex['photo'], 'http') === 0 ? $ex['photo'] : base_url($ex['photo'])) : base_url('uploads/executives/exec_1787543315_1787543315_5570c503c25f1ee9f002.jpg');
                        $isGov = !empty($ex['is_governor']);
                        $roleBadgeText = $isGov ? 'ผู้ว่าฯ' : 'รองผู้ว่าฯ';
                    ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?= $idx === 0 ? 'active' : '' ?> exec-tab-pill d-inline-flex align-items-center gap-2 rounded-pill shadow-xs" id="exec-tab-<?= $idx ?>" data-bs-toggle="pill" data-bs-target="#exec-pane-<?= $idx ?>" type="button" role="tab" aria-controls="exec-pane-<?= $idx ?>" aria-selected="<?= $idx === 0 ? 'true' : 'false' ?>">
                            <div class="exec-tab-avatar rounded-circle overflow-hidden flex-shrink-0 shadow-2xs">
                                <img src="<?= $exPhoto ?>" alt="<?= esc($ex['name']) ?>" class="w-100 h-100 object-fit-cover" style="object-position: top center;">
                            </div>
                            <span class="fw-bold"><?= esc($ex['name']) ?></span>
                            <span class="badge <?= $isGov ? 'bg-warning text-dark' : 'bg-secondary bg-opacity-25 text-body' ?> rounded-pill small px-2 py-0.5" style="font-size: 0.68rem;"><?= $roleBadgeText ?></span>
                        </button>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Modal Body: Tab Content for each Executive -->
            <div class="modal-body p-0">
                <div class="tab-content" id="execModalTabContent">
                    <?php foreach ($topExecutives as $idx => $ex): 
                        $exPhoto = !empty($ex['photo']) ? (strpos((string)$ex['photo'], 'http') === 0 ? $ex['photo'] : base_url($ex['photo'])) : base_url('uploads/executives/exec_1787543315_1787543315_5570c503c25f1ee9f002.jpg');
                        $isGov = !empty($ex['is_governor']);
                        $exQuote = !empty($ex['quote']) ? $ex['quote'] : ($isGov ? $govQuote : 'ร่วมขับเคลื่อนการบริหารราชการและยกระดับการพัฒนาจังหวัดพัทลุงเพื่อประโยชน์สุขของพี่น้องประชาชน');
                        $exPhone = $ex['phone'] ?? '074-613409';
                        $exEmail = $ex['email'] ?? 'phatthalung@moi.go.th';
                    ?>
                    <div class="tab-pane fade <?= $idx === 0 ? 'show active' : '' ?>" id="exec-pane-<?= $idx ?>" role="tabpanel" aria-labelledby="exec-tab-<?= $idx ?>" tabindex="0">
                        <div class="row g-0 align-items-stretch">
                            
                            <!-- Left: High-Resolution Portrait -->
                            <div class="col-12 col-md-5 d-flex flex-column align-items-center justify-content-center p-3 p-lg-4" style="background: linear-gradient(180deg, #f8fafc 0%, #eef5ee 100%); border-right: 1px solid rgba(4, 120, 87, 0.1);">
                                <div class="gov-modal-img-frame rounded-3 overflow-hidden shadow-md position-relative w-100 text-center" style="max-width: 280px; min-height: 240px; background: #ffffff; border: 3px solid #ffffff; outline: 1.5px solid <?= $isGov ? 'rgba(212, 175, 55, 0.6)' : 'rgba(4, 120, 87, 0.4)' ?>;">
                                    <img src="<?= $exPhoto ?>" alt="<?= esc($ex['name']) ?>" class="w-100 h-auto d-block mx-auto" style="object-fit: contain; max-height: 54vh;">
                                </div>
                                <div class="mt-3 d-flex gap-2">
                                    <a href="<?= $exPhoto ?>" target="_blank" download class="btn btn-sm btn-outline-success rounded-pill px-3 py-1.5 fw-medium shadow-xs">
                                        <i class="fa-solid fa-download me-1.5"></i> ดาวน์โหลดภาพทางการ
                                    </a>
                                    <a href="<?= $exPhoto ?>" target="_blank" class="btn btn-sm btn-light border rounded-pill px-2.5 py-1.5 text-muted" title="เปิดภาพต้นฉบับในแท็บใหม่">
                                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                    </a>
                                </div>
                            </div>

                            <!-- Right: Profile, Vision & Contact -->
                            <div class="col-12 col-md-7 p-4 d-flex flex-column justify-content-between">
                                <div>
                                    <!-- Badge & Province Tag -->
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="badge <?= $isGov ? 'bg-warning-subtle text-dark border border-warning' : 'bg-success-subtle text-success border border-success-subtle' ?> rounded-pill px-3 py-1 fw-semibold small">
                                            <i class="fa-solid <?= $isGov ? 'fa-crown text-warning' : 'fa-user-tie text-success' ?> me-1"></i> <?= $isGov ? 'ผู้บริหารสูงสุดของจังหวัด' : 'ผู้บริหารระดับสูง' ?>
                                        </span>
                                        <span class="badge bg-light text-muted border rounded-pill px-2.5 py-1 small">
                                            <i class="fa-solid fa-location-dot me-1 text-danger"></i> จังหวัดพัทลุง
                                        </span>
                                    </div>
                                    
                                    <h4 class="fw-bold text-dark mb-1" style="color: #0f172a !important;"><?= esc($ex['name']) ?></h4>
                                    <h6 class="text-success fw-semibold mb-3.5" style="color: #047857 !important;"><?= esc($ex['position']) ?></h6>

                                    <!-- Vision / Mission Blockquote -->
                                    <div class="gov-modal-quote rounded-3 p-3.5 mb-3.5 position-relative" style="background: rgba(4, 120, 87, 0.04); border-left: 4px solid #047857; border-top: 1px solid rgba(4, 120, 87, 0.08); border-right: 1px solid rgba(4, 120, 87, 0.08); border-bottom: 1px solid rgba(4, 120, 87, 0.08);">
                                        <div class="small fw-bold text-success mb-1.5 d-flex align-items-center gap-1.5">
                                            <i class="fa-solid fa-quote-left"></i>
                                            <span><?= $isGov ? 'วิสัยทัศน์และนโยบายการปฏิบัติราชการ' : 'แนวทางการปฏิบัติราชการ' ?></span>
                                        </div>
                                        <p class="mb-0 text-secondary" style="font-size: 0.95rem; line-height: 1.7; font-style: italic;">
                                            “<?= esc($exQuote) ?>”
                                        </p>
                                    </div>

                                    <!-- Key Contacts / Office Info -->
                                    <div class="gov-modal-office small text-muted p-2.5 rounded-2 bg-light border">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <i class="fa-solid fa-building text-success"></i>
                                            <span><strong>ที่ตั้ง:</strong> ศาลากลางจังหวัดพัทลุง ถนนราเมศวร์ ตำบลคูหาสวรรค์ อำเภอเมืองพัทลุง</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="fa-solid fa-phone text-success"></i>
                                            <span><strong>ติดต่อราชการ:</strong> <?= esc($exPhone) ?> (สำนักงานจังหวัดพัทลุง)</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Footer Actions -->
                                <div class="pt-3 mt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-color: rgba(0,0,0,0.08) !important;">
                                    <a href="<?= base_url('governor-hall') ?>" class="btn btn-success rounded-pill px-3.5 py-2 fw-medium shadow-xs d-inline-flex align-items-center gap-1.5">
                                        <i class="fa-solid fa-crown text-warning"></i>
                                        <span>ทำเนียบคณะผู้บริหาร</span>
                                        <i class="fa-solid fa-arrow-right small ms-1"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3.5 py-2 fw-medium" data-bs-dismiss="modal">
                                        <i class="fa-solid fa-xmark me-1"></i> ปิดหน้าต่าง
                                    </button>
                                </div>
                            </div>

                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* ==========================================================================
   Provincial Policy, Royal Initiatives & Strategic Hub Styles
   ========================================================================== */

/* 0. Provincial Motto & Cultural Identity Banner */
.provincial-motto-banner {
    background: #ffffff;
    border: 1px solid #cce3cc;
    min-height: 160px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

.motto-background-layer {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    opacity: 0.75;
    pointer-events: none;
    overflow: hidden;
}

.motto-background-layer img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center center;
    filter: saturate(1.1);
}

.motto-gradient-overlay {
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.88) 0%, rgba(255, 255, 255, 0.42) 60%, rgba(240, 253, 244, 0.6) 100%);
}

.motto-diamond-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    background: #fef08a;
    color: #b45309;
    border: 1px solid #facc15;
    border-radius: 50%;
    font-size: 0.68rem;
    box-shadow: 0 2px 6px rgba(250, 204, 21, 0.35);
}

.motto-heading {
    color: #065f46;
    font-size: 1.15rem;
    letter-spacing: 0.3px;
    text-shadow: 0 1px 2px rgba(255, 255, 255, 0.8);
}

.motto-text {
    color: #0f172a;
    font-size: 1.25rem;
    letter-spacing: 0.2px;
    text-shadow: 0 1px 3px rgba(255, 255, 255, 0.9);
    line-height: 1.55;
}

.motto-bottom-border {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #047857 0%, #10b981 50%, #ffd700 100%);
}

/* Main Container */
.provincial-hub-container {
    background: #eaf3ea;
    background-image: radial-gradient(circle at 50% 50%, rgba(255,255,255,0.4) 0%, transparent 80%), repeating-linear-gradient(45deg, rgba(4, 120, 87, 0.02) 0px, rgba(4, 120, 87, 0.02) 2px, transparent 2px, transparent 12px);
    border: 1px solid #cce3cc;
    transition: all 0.3s ease;
}

/* 1. Top Announcement Bar */
.gov-vision-announcement-bar {
    background: #ffffff;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    border-left: 5px solid #047857;
}

.gov-announce-badge {
    background: linear-gradient(135deg, #047857 0%, #065f46 100%);
    color: #ffffff;
    border-radius: 6px;
    margin: 4px;
}

.announce-bell-icon {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: rgba(255,255,255,0.2);
    color: #fef08a;
    font-size: 0.85rem;
}

.announce-label {
    font-size: 0.92rem;
    letter-spacing: 0.3px;
}

.ticker-text {
    color: #1e293b;
    font-size: 0.95rem;
}

/* 2. Royal Banner 2x2 Grid */
.royal-banner-grid {
    background: #477b47;
    border: 2px solid #5a945a;
}

.royal-banner-card {
    background: #1b5e20;
    border: 1.5px solid #ffffff;
    transition: all 0.25s ease;
    display: flex;
    flex-direction: column;
}

.royal-banner-img-wrap {
    height: 100%;
    min-height: 110px;
    width: 100%;
    overflow: hidden;
    background: #f1f5f9;
}

.royal-banner-img-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.35s ease;
}

.royal-banner-card:hover .royal-banner-img-wrap img {
    transform: scale(1.06);
}

.royal-banner-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(0, 0, 0, 0.75) 0%, rgba(0, 0, 0, 0.2) 60%, transparent 100%);
}

.royal-banner-caption {
    color: #ffffff;
    font-size: 0.72rem;
    line-height: 1.25;
    text-shadow: 0 1px 3px rgba(0,0,0,0.8);
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* 3. 3D Strategic Plan Book Cover */
.book-3d-wrapper {
    perspective: 800px;
    width: 100%;
    max-width: 240px;
    height: 100%;
    min-height: 220px;
    display: flex;
}

.book-3d-cover {
    width: 100%;
    background: linear-gradient(135deg, #1b5e20 0%, #2e7d32 60%, #1e4620 100%);
    border: 2px solid #ffd700;
    border-radius: 4px 12px 12px 4px;
    box-shadow: -4px 6px 16px rgba(0, 0, 0, 0.25), 0 2px 4px rgba(0, 0, 0, 0.1);
    position: relative;
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.provincial-book-link:hover .book-3d-cover {
    transform: translateY(-4px) rotateY(-6deg);
    box-shadow: -8px 12px 24px rgba(4, 120, 87, 0.3), 0 0 15px rgba(255, 215, 0, 0.3);
}

.book-spine-effect {
    position: absolute;
    top: 0;
    bottom: 0;
    left: 0;
    width: 14px;
    background: linear-gradient(to right, rgba(255,255,255,0.3) 0%, rgba(0,0,0,0.3) 40%, rgba(255,255,255,0.15) 70%, transparent 100%);
    border-right: 1px solid rgba(0,0,0,0.2);
}

.book-main-title {
    font-size: 0.95rem;
    color: #ffffff;
    text-shadow: 0 1px 2px rgba(0,0,0,0.5);
    letter-spacing: 0.2px;
}

.book-period {
    background: #fef08a;
    color: #14532d;
    font-size: 0.72rem;
    font-weight: 700;
}

.book-emblem-circle {
    width: 58px;
    height: 58px;
    border-radius: 50%;
    background: #ffffff;
    padding: 4px;
    border: 2px solid #ffd700;
    display: flex;
    align-items: center;
    justify-content: center;
}

.book-emblem-circle img {
    max-height: 100%;
    max-width: 100%;
    object-fit: contain;
}

.book-vision-text {
    font-size: 0.68rem;
    color: #e2e8f0;
    line-height: 1.35;
    opacity: 0.95;
}

.book-cta-chip {
    background: rgba(255, 255, 255, 0.95);
    color: #14532d;
    font-size: 0.72rem;
    border: 1px solid #ffd700;
    transition: all 0.2s ease;
}

.provincial-book-link:hover .book-cta-chip {
    background: #ffd700;
    color: #052e16;
}

/* Dual Book Themes & Toggle Controls */
.book-3d-cover.theme-royal-blue {
    background: linear-gradient(135deg, #0b1f44 0%, #1e3a8a 50%, #1d4ed8 100%);
    border: 2px solid #93c5fd;
    box-shadow: -4px 6px 16px rgba(15, 23, 42, 0.3), 0 2px 4px rgba(0, 0, 0, 0.1);
}

.provincial-book-link:hover .book-3d-cover.theme-royal-blue {
    transform: translateY(-4px) rotateY(-6deg);
    box-shadow: -8px 12px 24px rgba(29, 78, 216, 0.35), 0 0 16px rgba(147, 197, 253, 0.4);
}

.book-3d-cover.theme-royal-blue .book-period {
    background: #dbeafe;
    color: #1e3a8a;
}

.book-3d-cover.theme-royal-blue .book-emblem-circle {
    border-color: #60a5fa;
}

.book-3d-cover.theme-royal-blue .book-cta-chip {
    color: #1e3a8a;
    border-color: #93c5fd;
}

.provincial-book-link:hover .book-3d-cover.theme-royal-blue .book-cta-chip {
    background: #2563eb;
    color: #ffffff;
    border-color: #60a5fa;
}

.book-type-badge {
    font-size: 0.65rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: rgba(255, 255, 255, 0.9);
    background: rgba(0, 0, 0, 0.28);
    padding: 1.5px 8px;
    border-radius: 9999px;
    display: inline-block;
}

.plan-book-toggle-wrap {
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 9999px;
    padding: 3px;
    display: inline-flex;
    gap: 3px;
}

.plan-toggle-btn {
    border: none;
    background: transparent;
    padding: 4px 10px;
    border-radius: 9999px;
    font-size: 0.73rem;
    font-weight: 700;
    color: #64748b;
    transition: all 0.2s ease;
    cursor: pointer;
    line-height: 1.2;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.plan-toggle-btn:hover {
    color: #1e293b;
}

.plan-toggle-btn.active.btn-emerald {
    background: #047857;
    color: #ffffff;
    box-shadow: 0 2px 6px rgba(4, 120, 87, 0.35);
}

.plan-toggle-btn.active.btn-royal-blue {
    background: #1d4ed8;
    color: #ffffff;
    box-shadow: 0 2px 6px rgba(29, 78, 216, 0.35);
}

.plan-book-card-item {
    transition: opacity 0.25s ease, transform 0.25s ease;
}

.plan-book-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #cbd5e1;
    cursor: pointer;
    transition: all 0.25s ease;
}

.plan-book-dot.active {
    width: 22px;
    border-radius: 9999px;
    background: #047857;
}

#dotBook1yr.plan-book-dot.active {
    background: #1d4ed8;
}

/* 4. Governor Vision Card */
.governor-vision-card {
    background: #ffffff;
    background-image: linear-gradient(145deg, #ffffff 0%, #f7fbf7 60%, #eef7ee 100%);
    border: 1.5px solid #c8e6c9;
    border-radius: 16px;
    box-shadow: 0 4px 16px rgba(4, 120, 87, 0.06);
    transition: all 0.3s ease;
}

.governor-vision-card:hover {
    box-shadow: 0 8px 24px rgba(4, 120, 87, 0.1);
}

.gov-quote-icon {
    color: #10b981;
    font-size: 1.35rem;
    opacity: 0.35;
    line-height: 1;
}

.gov-quote-text {
    font-size: 0.88rem;
    color: #1e293b;
    line-height: 1.65;
    font-style: italic;
    position: relative;
    z-index: 2;
    letter-spacing: 0.15px;
}

.gov-portrait-wrap {
    position: relative;
    z-index: 2;
}

.gov-portrait-frame {
    width: 220px;
    height: 275px;
    background: #f1f5f9;
    border: 3.5px solid #ffffff;
    outline: 2px solid rgba(212, 175, 55, 0.6); /* Regal gold frame */
    border-radius: 14px;
    box-shadow: 0 12px 28px -4px rgba(4, 120, 87, 0.2), 0 4px 12px rgba(0, 0, 0, 0.08);
    transition: transform 0.35s ease, box-shadow 0.35s ease, outline-color 0.35s ease;
    cursor: pointer;
}

.gov-portrait-hover-hint {
    background: rgba(4, 30, 18, 0.52);
    backdrop-filter: blur(2px);
    opacity: 0;
    visibility: hidden;
    transition: all 0.25s ease;
    z-index: 2;
}

.gov-portrait-frame:hover .gov-portrait-hover-hint {
    opacity: 1;
    visibility: visible;
}

.gov-expand-badge {
    transition: transform 0.25s ease, background 0.25s ease;
    z-index: 3;
}

.gov-portrait-frame:hover .gov-expand-badge {
    transform: scale(1.15);
    background: rgba(4, 120, 87, 0.95) !important;
}

.gov-portrait-frame:hover {
    transform: translateY(-3px) scale(1.015);
    outline-color: rgba(212, 175, 55, 0.9);
    box-shadow: 0 16px 36px -4px rgba(4, 120, 87, 0.28), 0 6px 16px rgba(0, 0, 0, 0.1);
}

.gov-portrait-frame img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center 8%;
    display: block;
}

@media (min-width: 1400px) {
    .gov-portrait-frame {
        width: 240px;
        height: 300px;
    }
    .gov-quote-text {
        font-size: 0.92rem;
        line-height: 1.7;
    }
}

@media (max-width: 575.98px) {
    .gov-card-body-flex {
        flex-direction: column-reverse;
        text-align: center;
    }
    .gov-portrait-frame {
        width: 190px;
        height: 238px;
        margin-bottom: 0.75rem;
    }
    .gov-card-footer {
        flex-direction: column;
        gap: 0.5rem;
        text-align: center;
    }
    .gov-card-footer .text-end {
        text-align: center !important;
    }
}

.gov-hall-link {
    transition: all 0.2s ease;
    padding: 3px 6px;
    border-radius: 6px;
}

.gov-hall-link:hover {
    color: #065f46 !important;
    background: rgba(4, 120, 87, 0.06);
}

.gov-footer-name {
    font-size: 1.02rem;
    color: #0f172a;
    letter-spacing: 0.2px;
}

.gov-footer-pos {
    font-size: 0.82rem;
}

.gov-watermark-seal {
    position: absolute;
    right: -10px;
    bottom: -15px;
    font-size: 6rem;
    color: rgba(4, 120, 87, 0.035);
    pointer-events: none;
    z-index: 1;
}

/* 5. Quick Navigation Buttons */
.gov-quick-nav-btn {
    background: #1b5e20;
    color: #ffffff !important;
    border: 1px solid #2e7d32;
    font-size: 0.85rem;
    transition: all 0.2s ease;
}

.gov-quick-nav-btn:hover {
    background: #2e7d32;
    color: #fef08a !important;
    transform: translateX(3px);
    box-shadow: 0 4px 10px rgba(27, 94, 32, 0.25);
}

.gov-quick-nav-btn i {
    font-size: 0.72rem;
    opacity: 0.8;
    transition: transform 0.2s ease;
}

.gov-quick-nav-btn:hover i {
    transform: translateX(2px);
    opacity: 1;
}

/* Dark Mode Support */
[data-theme="dark"] .provincial-hub-container {
    background: #102a18;
    border-color: rgba(16, 185, 129, 0.2);
}
[data-theme="dark"] .gov-vision-announcement-bar {
    background: #1e293b;
    border-color: rgba(255, 255, 255, 0.1);
}
[data-theme="dark"] .ticker-text {
    color: #f8fafc;
}
[data-theme="dark"] .governor-vision-card {
    background: #163820;
    border-color: rgba(16, 185, 129, 0.3);
}
[data-theme="dark"] .gov-quote-text {
    color: #e2e8f0;
}
[data-theme="dark"] .gov-card-footer span {
    color: #ffffff !important;
}
[data-theme="dark"] .gov-portrait-frame {
    border-color: rgba(255, 255, 255, 0.2);
    outline-color: rgba(212, 175, 55, 0.5);
}
[data-theme="dark"] .gov-footer-name {
    color: #ffffff !important;
}
[data-theme="dark"] .gov-footer-pos {
    color: #6ee7b7 !important;
}

/* Governor Modal Custom Styling */
#governorPortraitModal .modal-content {
    border-radius: 20px;
    box-shadow: 0 25px 60px -10px rgba(4, 120, 87, 0.4);
}

#governorPortraitModal .modal-header {
    border-radius: 20px 20px 0 0;
}

.gov-modal-img-frame {
    transition: transform 0.3s ease;
}

.gov-modal-img-frame:hover {
    transform: scale(1.02);
}

[data-theme="dark"] #governorPortraitModal .modal-content {
    background: #143320 !important;
    border-color: rgba(16, 185, 129, 0.35) !important;
    color: #f1f5f9;
}

[data-theme="dark"] #governorPortraitModal .modal-body > .row > div:first-child {
    background: #0f2416 !important;
    border-color: rgba(255, 255, 255, 0.1) !important;
}

[data-theme="dark"] #governorPortraitModal h4 {
    color: #ffffff !important;
}

[data-theme="dark"] #governorPortraitModal .gov-modal-quote {
    background: rgba(16, 185, 129, 0.12) !important;
    border-color: rgba(16, 185, 129, 0.35) !important;
}

[data-theme="dark"] #governorPortraitModal .gov-modal-quote p {
    color: #e2e8f0 !important;
}

[data-theme="dark"] #governorPortraitModal .gov-modal-office {
    background: #0f2416 !important;
    border-color: rgba(255, 255, 255, 0.1) !important;
    color: #cbd5e1 !important;
}

/* Executive Modal Tabs Styling */
.exec-modal-tab-bar {
    background: #f8fafc;
    border-bottom: 1px solid rgba(4, 120, 87, 0.12);
}

.exec-tab-pill {
    background: #ffffff;
    border: 1.5px solid #d1fae5 !important;
    color: #1e293b !important;
    font-size: 0.85rem;
    padding: 6px 14px;
    transition: all 0.25s ease;
}

.exec-tab-pill:hover {
    background: #ecfdf5 !important;
    border-color: #10b981 !important;
    color: #047857 !important;
    transform: translateY(-1px);
}

.exec-tab-pill.active {
    background: linear-gradient(135deg, #047857 0%, #065f46 100%) !important;
    color: #ffffff !important;
    border-color: #047857 !important;
    box-shadow: 0 4px 14px rgba(4, 120, 87, 0.28);
}

.exec-tab-pill.active .badge {
    background: #ffd700 !important;
    color: #14532d !important;
}

.exec-tab-avatar {
    width: 28px;
    height: 28px;
    border: 1.5px solid #ffffff;
}

/* Dark mode for Executive Tabs */
[data-theme="dark"] .exec-modal-tab-bar {
    background: #0f2918 !important;
    border-color: rgba(255, 255, 255, 0.1) !important;
}

[data-theme="dark"] .exec-tab-pill {
    background: #163820 !important;
    border-color: rgba(16, 185, 129, 0.3) !important;
    color: #f1f5f9 !important;
}

[data-theme="dark"] .exec-tab-pill:hover {
    background: #1b4728 !important;
    border-color: #34d399 !important;
}

[data-theme="dark"] .exec-tab-pill.active {
    background: linear-gradient(135deg, #10b981 0%, #047857 100%) !important;
    color: #ffffff !important;
    border-color: #10b981 !important;
}
</style>

<script>
function switchPlanBook(bookType) {
    var book5yr = document.getElementById('planBook5yr');
    var book1yr = document.getElementById('planBook1yr');
    var btn5yr = document.getElementById('btnToggle5yr');
    var btn1yr = document.getElementById('btnToggle1yr');
    var dot5yr = document.getElementById('dotBook5yr');
    var dot1yr = document.getElementById('dotBook1yr');

    if (!book5yr || !book1yr) return;

    if (bookType === '5yr') {
        book5yr.classList.remove('d-none');
        book1yr.classList.add('d-none');
        if (btn5yr) btn5yr.classList.add('active');
        if (btn1yr) btn1yr.classList.remove('active');
        if (dot5yr) dot5yr.classList.add('active');
        if (dot1yr) dot1yr.classList.remove('active');
    } else {
        book1yr.classList.remove('d-none');
        book5yr.classList.add('d-none');
        if (btn1yr) btn1yr.classList.add('active');
        if (btn5yr) btn5yr.classList.remove('active');
        if (dot1yr) dot1yr.classList.add('active');
        if (dot5yr) dot5yr.classList.remove('active');
    }
}

function openGovernorModal(tabIndex) {
    var modalEl = document.getElementById('governorPortraitModal');
    if (!modalEl) return;

    var targetIdx = (typeof tabIndex === 'number') ? tabIndex : 0;
    var tabTrigger = document.getElementById('exec-tab-' + targetIdx);
    if (tabTrigger && typeof bootstrap !== 'undefined' && bootstrap.Tab) {
        var tabInstance = bootstrap.Tab.getOrCreateInstance(tabTrigger);
        tabInstance.show();
    }

    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        var modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInstance.show();
    }
}

<?php if (!empty($isPolicyOfficer)): ?>
window.ROYAL_BANNERS_DATA = <?= json_encode(array_values($royalBanners ?? []), JSON_UNESCAPED_UNICODE) ?>;
window.ROYAL_BANNER_BASE  = <?= json_encode(rtrim(base_url(), '/')) ?>;
window.ROYAL_BANNER_SAVE  = <?= json_encode(base_url('admin/royal-banners/save')) ?>;
window.ROYAL_BANNER_CSRF_HEADER = <?= json_encode(csrf_header()) ?>;
window.ROYAL_BANNER_CSRF_TOKEN  = <?= json_encode(csrf_hash()) ?>;

window.RoyalBannerStudio = {
    modal: null,
    openEdit: function(slotNo) {
        var item = (window.ROYAL_BANNERS_DATA || []).find(function(b) { return Number(b.slot_no) === Number(slotNo); });
        if (!item) return;
        document.getElementById('rbSlotNo').value = item.slot_no;
        document.getElementById('rbModalSlotLabel').textContent = 'ช่องที่ ' + item.slot_no;
        document.getElementById('rbTitle').value = item.title || '';
        document.getElementById('rbLinkUrl').value = item.link_url || '';
        document.getElementById('rbTarget').value = (item.target === '_blank') ? '_blank' : '_self';
        var fileInput = document.getElementById('rbImageFile');
        if (fileInput) fileInput.value = '';

        var imgPath = item.image_path || '';
        var imgUrl = /^https?:\/\//i.test(imgPath) ? imgPath : (window.ROYAL_BANNER_BASE + '/' + imgPath.replace(/^\/+/, ''));
        var prev = document.getElementById('rbImagePreview');
        if (prev) prev.src = imgUrl;

        var el = document.getElementById('royalBannerEditModal');
        if (el && typeof bootstrap !== 'undefined') {
            if (el.parentNode !== document.body) document.body.appendChild(el);
            this.modal = bootstrap.Modal.getOrCreateInstance(el);
            this.modal.show();
        }
    },
    previewFile: function(input) {
        if (input && input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var prev = document.getElementById('rbImagePreview');
                if (prev) prev.src = e.target.result;
            };
            reader.readAsDataURL(input.files[0]);
        }
    },
    save: async function(e) {
        e.preventDefault();
        var form = document.getElementById('royalBannerEditForm');
        var btn = document.getElementById('rbSaveBtn');
        var origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>กำลังบันทึก...';
        try {
            var metaToken = document.querySelector('meta[name="X-CSRF-TOKEN"]')?.getAttribute('content');
            var metaHeader = document.querySelector('meta[name="X-CSRF-HEADER"]')?.getAttribute('content');
            var res = await fetch(window.ROYAL_BANNER_SAVE, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    [metaHeader || window.ROYAL_BANNER_CSRF_HEADER]: metaToken || window.ROYAL_BANNER_CSRF_TOKEN
                },
                body: new FormData(form)
            });
            var data = await res.json();
            if (data.status === 'success') {
                if (window.App && App.toast) App.toast(data.message, 'success');
                else alert(data.message);
                if (this.modal) this.modal.hide();
                setTimeout(function() { window.location.reload(); }, 600);
            } else {
                if (window.App && App.toast) App.toast(data.message || 'ไม่สามารถบันทึกได้', 'error');
                else alert(data.message || 'ไม่สามารถบันทึกได้');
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
<?php endif; ?>
</script>

<?php if (!empty($isPolicyOfficer)): ?>
<!-- ==================== ROYAL / INITIATIVE 4-TILE BANNER STUDIO MODAL ==================== -->
<div class="modal fade" id="royalBannerEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
            <div class="modal-header border-0 py-3 px-4" style="background: linear-gradient(135deg, #065f46 0%, #059669 100%); color: #fff;">
                <div>
                    <h5 class="modal-title fw-bold fs-6 mb-0">
                        <i class="fa-solid fa-image me-1.5 text-warning"></i>แก้ไขแบนเนอร์ (<span id="rbModalSlotLabel">ช่องที่ 1</span>)
                    </h5>
                    <div class="small text-white-50" style="font-size: 0.74rem;">บันทึกข้อมูลลงฐานข้อมูล MySQL อัตโนมัติ</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="royalBannerEditForm" onsubmit="RoyalBannerStudio.save(event)" enctype="multipart/form-data">
                <input type="hidden" name="slot_no" id="rbSlotNo">
                <div class="modal-body p-4">
                    <div class="text-center mb-3">
                        <img id="rbImagePreview" src="" alt="ตัวอย่างแบนเนอร์" class="rounded-3 border shadow-xs" style="width: 170px; height: 155px; object-fit: cover;">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">ชื่อป้ายข้อความบนแบนเนอร์ <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="rbTitle" class="form-control rounded-3" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">ลิงก์ปลายทาง (URL หรือเส้นทางในเว็บ)</label>
                        <input type="text" name="link_url" id="rbLinkUrl" class="form-control rounded-3" placeholder="เช่น https://... หรือ volunteer, damrongtham, datacatalog">
                    </div>
                    <div class="row g-2.5 mb-3">
                        <div class="col-md-5">
                            <label class="form-label fw-bold small mb-1">ลักษณะการเปิดลิงก์</label>
                            <select name="target" id="rbTarget" class="form-select rounded-3">
                                <option value="_blank">เปิดแท็บใหม่</option>
                                <option value="_self">เปิดในหน้าเดิม</option>
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label fw-bold small mb-1">อัปโหลดภาพใหม่ (ไม่บังคับ)</label>
                            <input type="file" name="image_file" id="rbImageFile" class="form-control rounded-3" accept=".jpg,.jpeg,.png,.webp" onchange="RoyalBannerStudio.previewFile(this)">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light px-4 py-3">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-4 fw-bold" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" id="rbSaveBtn" class="btn btn-sm btn-success rounded-pill px-4 fw-bold shadow-sm">
                        <i class="fa-solid fa-floppy-disk me-1"></i>บันทึกการเปลี่ยนแปลง
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
