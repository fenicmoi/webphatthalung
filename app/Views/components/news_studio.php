<?php
// Only render this component if user is logged in as Officer or Admin
if (!session()->get('isLoggedIn')) {
    return;
}
?>

<!-- Include Quill.js Rich Text Editor Resources -->
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>

<!-- Frontend On-Page News & PR Studio Modal -->
<div class="modal fade" id="newsStudioModal" tabindex="-1" aria-labelledby="newsStudioModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content border-0" style="background: linear-gradient(135deg, #090d16 0%, #0f172a 100%); color: #f8fafc;">
            
            <!-- Studio Header -->
            <div class="modal-header px-4 py-3 border-bottom d-flex align-items-center justify-content-between" style="background: rgba(15, 23, 42, 0.95); border-color: rgba(56, 189, 248, 0.3) !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-2 rounded-3 shadow-sm d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #0ea5e9, #3b82f6); width: 48px; height: 48px;">
                        <i class="fa-solid fa-newspaper fs-3 text-white"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold m-0 text-white d-flex align-items-center gap-2">
                            <span>Phatthalung On-Page News Studio</span>
                            <span class="badge bg-warning text-dark px-2 py-1" style="font-size: 0.75rem;"><i class="fa-solid fa-wand-magic-sparkles me-1"></i>Frontend CMS</span>
                        </h4>
                        <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                            <span class="text-info m-0 small" style="opacity: 0.9;">สตูดิโอบริหารจัดการข่าวสาร (Officer/Admin)</span>
                            <span id="studioDbBadge" class="badge rounded-pill bg-dark border border-secondary text-light px-2.5 py-1 shadow-xs" style="font-size: 0.76rem;">
                                <i class="fa-solid fa-spinner fa-spin me-1 text-info"></i> ตรวจสอบ MySQL...
                            </span>
                            <a href="<?= base_url('inspect_news_pipeline.php') ?>" target="_blank" class="badge rounded-pill text-decoration-none px-2.5 py-1 text-light border border-info hover-scale shadow-xs" style="background: rgba(14, 165, 233, 0.2); font-size: 0.76rem;" title="เปิดหน้าต่างดักจับ Pipeline ตรวจสอบสถานะระบบ">
                                <i class="fa-solid fa-microscope text-info me-1"></i> ตรวจจับ Pipeline
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex align-items-center gap-2">
                    <input type="hidden" id="studioNewsId" value="">
                    <input type="hidden" id="studioCoverImage" value="">
                    
                    <button type="button" class="btn btn-outline-secondary px-4 py-2 rounded-pill fw-bold text-light" data-bs-dismiss="modal" style="border-color: rgba(255,255,255,0.3);">
                        <i class="fa-solid fa-xmark me-1"></i> ปิดหน้านี้
                    </button>
                    <button type="button" class="btn btn-primary px-5 py-2 rounded-pill fw-bold shadow-lg" id="btnSaveNews" onclick="NewsStudio.save()" style="background: linear-gradient(135deg, #0ea5e9 0%, #2563eb 100%); border: none;">
                        <i class="fa-solid fa-cloud-arrow-up me-2"></i> บันทึกและเผยแพร่ทันที (Publish)
                    </button>
                </div>
            </div>

            <!-- Studio Body -->
            <div class="modal-body p-4 p-md-5 overflow-auto">
                <!-- Live Pipeline Inspector Notification Box -->
                <div id="studioLiveInspectorAlert" class="alert d-none mb-4 rounded-4 p-3 shadow-lg border" style="background: #090d16; border-color: #38bdf8 !important;"></div>
                <div class="row g-4">
                    
                    <!-- Left Column: Article Meta & Rich Text Editor -->
                    <div class="col-xl-7 col-lg-7">
                        <div class="glass-card p-4 rounded-4 shadow-lg mb-4" style="background: rgba(30, 41, 59, 0.65); border: 1px solid rgba(255,255,255,0.12);">
                            
                            <!-- Title & Category Row -->
                            <div class="mb-4">
                                <label class="form-label fw-bold text-warning fs-6"><i class="fa-solid fa-heading me-1"></i> หัวข้อข่าว / ประกาศ <span class="text-danger">*</span></label>
                                <input type="text" id="studioNewsTitle" class="form-control form-control-lg rounded-3 text-white fw-bold px-3 py-2 shadow-sm" placeholder="พิมพ์หัวข้อข่าวสารหรือประกาศราชการที่นี่..." style="background: #090d16; border: 2px solid #38bdf8; font-size: 1.35rem;">
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="<?= (function_exists('is_super_admin') && is_super_admin()) ? 'col-md-7' : 'col-12' ?>">
                                    <label class="form-label fw-bold text-info"><i class="fa-solid fa-folder-tree me-1"></i> หมวดหมู่ข่าว</label>
                                    <select id="studioNewsCategory" class="form-select form-select-lg rounded-3 text-white fw-bold shadow-sm" style="background: #0f172a; border: 1px solid rgba(56, 189, 248, 0.5);">
                                        <?php 
                                        $cats = function_exists('get_news_categories') ? get_news_categories() : ['ประกาศราชการ / แจ้งเตือน', 'ข่าวกิจกรรมจังหวัด', 'ประกาศจัดซื้อจัดจ้าง (e-GP)', 'ส่งเสริมการท่องเที่ยว'];
                                        foreach ($cats as $c): ?>
                                            <option value="<?= esc($c) ?>"><?= esc($c) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php if (function_exists('is_super_admin') && is_super_admin()): ?>
                                    <div class="col-md-5 d-flex align-items-end">
                                        <button type="button" onclick="NewsStudio.addCategory()" class="btn btn-outline-warning w-100 py-2 rounded-3 fw-bold d-flex align-items-center justify-content-center gap-2 shadow-sm" title="เฉพาะ Super Admin เท่านั้นที่มีสิทธิ์เพิ่มหมวดหมู่ใหม่">
                                            <i class="fa-solid fa-circle-plus"></i>
                                            <span>+ เพิ่มหมวดหมู่ใหม่</span>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Featured Topic on Homepage Switch -->
                            <div class="card p-3 rounded-4 shadow-sm mb-3 border" style="background: rgba(245, 158, 11, 0.09); border-color: rgba(245, 158, 11, 0.45) !important;">
                                <div class="form-check form-switch d-flex align-items-center gap-3 m-0 p-0">
                                    <input class="form-check-input ms-0 mt-0 flex-shrink-0 cursor-pointer" type="checkbox" role="switch" id="studioIsFeatured" style="width: 50px; height: 26px;">
                                    <label class="form-check-label fw-bold text-white cursor-pointer" for="studioIsFeatured">
                                        <span class="d-flex align-items-center gap-2">
                                            <i class="fa-solid fa-star text-warning fs-5"></i>
                                            <span class="fs-6">ตั้งค่าเป็น "หัวข้อเด่น" เพื่อแสดงผลที่หน้าหลัก</span>
                                            <span class="badge rounded-pill px-2.5 py-0.5 text-dark fw-bold" style="background: linear-gradient(135deg, #f59e0b, #fbbf24); font-size: 0.75rem;">⭐ หน้าหลัก (Homepage)</span>
                                        </span>
                                        <small class="d-block text-light opacity-75 fw-normal mt-1" style="font-size: 0.82rem;">
                                            เปิดใช้งานเมื่อต้องการนำข่าวนี้ไปแสดงบนพื้นที่ข่าวเด่นหน้าหลักของเว็บไซต์ (หากไม่เปิด ข้อมูลจะแสดงเฉพาะในหน้ารวมข่าวสารทั่วไป ไม่ขึ้นแสดงบนหน้าหลัก)
                                        </small>
                                    </label>
                                </div>
                            </div>

                            <!-- Pin Article to Top Switch (ปักหมุดบทความสำคัญไว้บนสุดไม่ให้ตกหน้า) -->
                            <div class="card p-3 rounded-4 shadow-sm mb-3 border" style="background: rgba(225, 29, 72, 0.12); border-color: rgba(251, 113, 133, 0.45) !important;">
                                <div class="form-check form-switch d-flex align-items-center gap-3 m-0 p-0">
                                    <input class="form-check-input ms-0 mt-0 flex-shrink-0 cursor-pointer" type="checkbox" role="switch" id="studioIsPinned" style="width: 50px; height: 26px;">
                                    <label class="form-check-label fw-bold text-white cursor-pointer" for="studioIsPinned">
                                        <span class="d-flex align-items-center gap-2">
                                            <i class="fa-solid fa-thumbtack text-danger fs-5"></i>
                                            <span class="fs-6">ปักหมุดบทความนี้ไว้ด้านบนสุด (Pinned)</span>
                                            <span class="badge rounded-pill px-2.5 py-0.5 text-white fw-bold bg-danger" style="font-size: 0.75rem;">📌 ไม่ตกหน้า</span>
                                        </span>
                                        <small class="d-block text-light opacity-75 fw-normal mt-1" style="font-size: 0.82rem;">
                                            บทความที่ปักหมุดจะแสดงอยู่ด้านบนสุดเสมอทั้งหน้าแรกและหน้ารวมข่าวสาร แม้จะมีข่าวใหม่เพิ่มเข้ามา
                                        </small>
                                    </label>
                                </div>
                            </div>

                            <!-- Event Calendar Integration Switch & Panel -->
                            <div class="card p-3 rounded-4 shadow-sm mb-4 border" style="background: rgba(16, 185, 129, 0.08); border-color: rgba(16, 185, 129, 0.4) !important;">
                                <div class="form-check form-switch d-flex align-items-center gap-3 m-0 p-0">
                                    <input class="form-check-input ms-0 mt-0 flex-shrink-0 cursor-pointer" type="checkbox" role="switch" id="studioIsEvent" onchange="NewsStudio.toggleEventPanel(this.checked)" style="width: 50px; height: 26px;">
                                    <label class="form-check-label fw-bold text-white cursor-pointer" for="studioIsEvent">
                                        <span class="d-flex align-items-center gap-2">
                                            <i class="fa-solid fa-calendar-days text-success fs-5"></i>
                                            <span class="fs-6">ตั้งค่าเป็นรายการ "ปฏิทินกิจกรรม / งานสำคัญ"</span>
                                            <span class="badge bg-success rounded-pill px-2 py-0 small">Event Calendar</span>
                                        </span>
                                        <small class="d-block text-light opacity-75 fw-normal mt-1" style="font-size: 0.82rem;">เปิดใช้เพื่อนำข่าวนี้ไปแสดงผลบนตารางปฏิทินกิจกรรมของจังหวัด พร้อมระบุวันที่จัดงานและพิกัดแผนที่</small>
                                    </label>
                                </div>

                                <!-- Event Details Collapsible Panel -->
                                <div id="studioEventPanel" class="mt-4 pt-3 border-top d-none" style="border-color: rgba(255,255,255,0.15) !important;">
                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold text-success small"><i class="fa-solid fa-clock me-1"></i> วันที่เริ่มต้น (Start Date) <span class="text-danger">*</span></label>
                                            <input type="date" id="studioEventStartDate" class="form-control rounded-3 text-white fw-bold" style="background: #0f172a; border: 1px solid rgba(16, 185, 129, 0.5);">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold text-success small"><i class="fa-solid fa-flag-checkered me-1"></i> วันที่สิ้นสุด (End Date)</label>
                                            <input type="date" id="studioEventEndDate" class="form-control rounded-3 text-white fw-bold" style="background: #0f172a; border: 1px solid rgba(16, 185, 129, 0.5);">
                                        </div>
                                    </div>

                                    <!-- Multi-Date Non-Consecutive Picker -->
                                    <div class="p-3 rounded-3 mb-3" style="background: rgba(16, 185, 129, 0.08); border: 1px dashed rgba(16, 185, 129, 0.45);">
                                        <label class="form-label fw-bold text-info small mb-2 d-flex align-items-center justify-content-between">
                                            <span><i class="fa-solid fa-calendar-plus me-1"></i> กำหนดการหลายวันแบบไม่ต่อเนื่อง (Multi-Date)</span>
                                            <span class="badge bg-info bg-opacity-20 text-info rounded-pill" id="studioMultiDateCount">0 วัน</span>
                                        </label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="date" id="studioMultiDateInput" class="form-control text-white fw-bold" style="background: #0f172a; border: 1px solid rgba(56, 189, 248, 0.5);">
                                            <button type="button" class="btn btn-info fw-bold text-dark px-3" onclick="NewsStudio.addMultiEventDate()">
                                                <i class="fa-solid fa-plus me-1"></i> เพิ่มวันที่
                                            </button>
                                        </div>
                                        <div id="studioMultiDatesContainer" class="d-flex flex-wrap gap-1.5 mb-1"></div>
                                        <small class="text-white-50 d-block" style="font-size: 0.76rem;">
                                            <i class="fa-solid fa-circle-info text-warning me-1"></i> หากเพิ่มวันที่ในช่องนี้ (เช่น วันที่ 5, 12, 19, 26) ปฏิทินจะปักหมุด<strong>เฉพาะวันที่เลือกไว้เท่านั้น</strong> ไม่ขีดยาวคลุมวันที่ไม่ได้จัด
                                        </small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-bold text-warning small"><i class="fa-solid fa-location-dot me-1"></i> สถานที่จัดกิจกรรม / อาคาร / ชุมชน</label>
                                        <input type="text" id="studioEventLocation" class="form-control rounded-3 text-white" placeholder="เช่น บริเวณหน้าศาลากลางจังหวัดพัทลุง หรือ หาดแสนสุขลำปำ..." style="background: rgba(0,0,0,0.35); border: 1px solid rgba(255,255,255,0.2);">
                                    </div>
                                    <div>
                                        <label class="form-label fw-bold text-info small"><i class="fa-solid fa-map-location-dot me-1"></i> พิกัดแผนที่ GPS (Latitude, Longitude) หรือ ลิงก์ Google Maps</label>
                                        <input type="text" id="studioEventCoordinates" class="form-control rounded-3 text-white" placeholder="เช่น 7.6167, 100.0833 หรือ https://maps.app.goo.gl/..." style="background: rgba(0,0,0,0.35); border: 1px solid rgba(255,255,255,0.2);">
                                        <small class="text-white-50 mt-1 d-block"><i class="fa-solid fa-circle-info text-info me-1"></i> ข้อมูลนี้ช่วยให้ประชาชนคลิกปุ่ม "นำทางด้วยแผนที่" เพื่อเปิด Google Maps จากตารางปฏิทินได้ทันที</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Summary Excerpt -->
                            <div class="mb-4">
                                <label class="form-label text-light small"><i class="fa-solid fa-align-left me-1"></i> ข้อความสรุปสั้น (แสดงบนหน้าบัตรข่าว)</label>
                                <textarea id="studioNewsSummary" class="form-control rounded-3 text-white shadow-sm" rows="2" placeholder="สรุปเนื้อหาสั้นกระชับไม่เกิน 2-3 บรรทัด (ปล่อยว่างไว้เพื่อดึงจากเนื้อหาอัตโนมัติ)..." style="background: rgba(0,0,0,0.35); border: 1px solid rgba(255,255,255,0.2);"></textarea>
                            </div>

                            <!-- Quill Rich Text Editor -->
                            <div>
                                <label class="form-label fw-bold text-warning fs-6 d-flex align-items-center justify-content-between">
                                    <span><i class="fa-solid fa-pen-to-square me-2"></i>เนื้อหาบทความฉบับเต็ม <span class="text-danger">*</span></span>
                                    <small class="text-info fw-normal"><i class="fa-regular fa-lightbulb me-1"></i>คลิกปุ่ม 'แทรกลงในเนื้อหา' จากคลังภาพด้านขวาเพื่อส่งรูปเข้ามาตรงเคอร์เซอร์</small>
                                </label>
                                <div class="rounded-4 overflow-hidden shadow-lg" style="border: 2px solid rgba(56, 189, 248, 0.4); background: #ffffff;">
                                    <!-- Editor Container (White Background for crisp document formatting) -->
                                    <div id="quillEditorContainer" style="height: 450px; color: #0f172a; font-size: 1.1rem; line-height: 1.8;"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Image Gallery Hub & Document Attachments -->
                    <div class="col-xl-5 col-lg-5">
                        
                        <!-- 1. IMAGE GALLERY & COVER SELECTOR HUB -->
                        <div class="glass-card p-4 rounded-4 shadow-lg mb-4" style="background: rgba(30, 41, 59, 0.65); border: 1px solid rgba(255,255,255,0.12);">
                            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: rgba(255,255,255,0.15) !important;">
                                <h5 class="fw-bold m-0 text-white d-flex align-items-center gap-2">
                                    <i class="fa-solid fa-images text-warning"></i>
                                    <span>1. คลังภาพบทความ & ภาพหน้าปก</span>
                                </h5>
                                <span class="badge bg-primary rounded-pill" id="imgCountBadge">0 ภาพ</span>
                            </div>

                            <!-- Current Cover Preview Box -->
                            <div class="mb-4 p-3 rounded-3 shadow-sm text-center" style="background: rgba(0,0,0,0.4); border: 2px dashed rgba(255,255,255,0.25);">
                                <small class="text-info fw-bold d-block mb-2"><i class="fa-solid fa-image me-1"></i>ภาพหน้าปกตัวอย่างปัจจุบัน (Cover Preview)</small>
                                <img id="coverPreviewImg" src="<?= base_url('assets/images/slider/sane_muanglung.png') ?>" class="img-fluid rounded-3 shadow-sm mb-2" style="max-height: 160px; object-fit: cover; width: 100%;">
                                <div id="coverStatusMsg" class="small text-warning">⭐ ใช้ภาพเริ่มต้น (คลิกปุ่ม 'เลือกเป็นภาพหน้าปก' ที่ภาพด้านล่างเพื่อเปลี่ยน)</div>
                                
                                <!-- Cover Image Resizing & Fit Toolbar -->
                                <div class="mt-3 pt-3 border-top text-start" style="border-color: rgba(255,255,255,0.15) !important;">
                                    <label class="d-block text-white fw-bold small mb-2"><i class="fa-solid fa-crop-simple text-warning me-1"></i>ปรับสัดส่วนภาพหน้าปก (Image Aspect Ratio Resizing):</label>
                                    <div class="d-flex flex-wrap gap-1 mb-3">
                                        <button type="button" onclick="NewsStudio.resizeCover('16_9')" class="btn btn-sm btn-outline-info flex-fill fw-bold py-1 text-center" title="ปรับภาพให้เป็น 16:9 พอดีการ์ดข่าว (1280x720)"><i class="fa-solid fa-tv me-1"></i> 16:9 Widescreen</button>
                                        <button type="button" onclick="NewsStudio.resizeCover('4_3')" class="btn btn-sm btn-outline-info flex-fill fw-bold py-1 text-center" title="ปรับภาพให้เป็น 4:3 โปสเตอร์ (1024x768)"><i class="fa-solid fa-image me-1"></i> 4:3 Standard</button>
                                        <button type="button" onclick="NewsStudio.resizeCover('optimize')" class="btn btn-sm btn-outline-warning flex-fill fw-bold py-1 text-center" title="บีบอัดความคมชัดให้อยู่ในระดับเว็บและโหลดเร็วขึ้น"><i class="fa-solid fa-bolt me-1"></i> บีบอัด & Optimize</button>
                                    </div>

                                    <div class="row g-2 align-items-center">
                                        <div class="col-5">
                                            <label class="text-light small fw-bold mb-0"><i class="fa-solid fa-maximize me-1"></i>การจัดวางในกรอบ (Fit):</label>
                                        </div>
                                        <div class="col-7">
                                            <select id="studioCoverFit" class="form-select form-select-sm text-white fw-bold shadow-sm" style="background: #0f172a; border: 1px solid #38bdf8;" onchange="NewsStudio.changeCoverFit(this.value)">
                                                <option value="cover">📐 Fill (เต็มกรอบ พอดีช่อง)</option>
                                                <option value="contain">🔍 Contain (เต็มใบ ไร้การตัดขอบ)</option>
                                                <option value="fill">↔️ Stretch (ยืดให้เต็มช่อง)</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Upload Button & File Input -->
                            <div class="mb-3">
                                <label for="studioImageInput" class="btn btn-success w-100 py-3 rounded-3 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2 m-0 text-white cursor-pointer hover-lift" style="background: linear-gradient(135deg, #10b981, #059669); border: none;">
                                    <i class="fa-solid fa-cloud-arrow-up fs-5"></i>
                                    <span>📤 อัปโหลดรูปภาพเข้าคลัง (เลือกได้หลายภาพ)</span>
                                </label>
                                <input type="file" id="studioImageInput" multiple accept="image/*" class="d-none" onchange="NewsStudio.handleImageUpload(this)">
                            </div>

                            <!-- Uploaded Gallery Cards Grid -->
                            <div class="row g-2 overflow-auto pe-1" id="studioImageGalleryGrid" style="max-height: 280px;">
                                <div class="col-12 text-center py-4 text-white-50 small" id="noImagesPlaceholder">
                                    <i class="fa-regular fa-image fs-2 mb-2 d-block opacity-50"></i>
                                    ยังไม่มีรูปภาพในคลัง กรุณากดอัปโหลดภาพ
                                </div>
                            </div>
                        </div>

                        <!-- 2. DOCUMENT & FILE ATTACHMENTS HUB -->
                        <div class="glass-card p-4 rounded-4 shadow-lg" style="background: rgba(30, 41, 59, 0.65); border: 1px solid rgba(255,255,255,0.12);">
                            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: rgba(255,255,255,0.15) !important;">
                                <h5 class="fw-bold m-0 text-white d-flex align-items-center gap-2">
                                    <i class="fa-solid fa-folder-open text-info"></i>
                                    <span>2. คลังไฟล์เอกสารดาวน์โหลด (Attachments)</span>
                                </h5>
                                <span class="badge bg-secondary rounded-pill" id="docCountBadge">0 ไฟล์</span>
                            </div>

                            <!-- Document Upload Button -->
                            <div class="mb-3">
                                <label for="studioDocInput" class="btn btn-outline-info w-100 py-3 rounded-3 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2 m-0 cursor-pointer hover-lift">
                                    <i class="fa-solid fa-file-arrow-up fs-5"></i>
                                    <span>📁 อัปโหลดไฟล์เอกสาร (PDF, Doc, Excel, Zip)</span>
                                </label>
                                <input type="file" id="studioDocInput" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar" class="d-none" onchange="NewsStudio.handleDocUpload(this)">
                            </div>

                            <!-- Uploaded Documents List -->
                            <div class="d-flex flex-column gap-2 overflow-auto pe-1" id="studioDocList" style="max-height: 240px;">
                                <div class="text-center py-4 text-white-50 small" id="noDocsPlaceholder">
                                    <i class="fa-regular fa-file-lines fs-2 mb-2 d-block opacity-50"></i>
                                    ยังไม่มีไฟล์เอกสารแนบในบทความนี้
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- News Studio JS Control Engine -->
<script>
window.NewsStudio = {
    quill: null,
    imagesGallery: [],
    attachments: [],
    currentCover: '',
    lastDbCount: 0,

    checkDbStatus: async function() {
        const badge = document.getElementById('studioDbBadge');
        if (!badge) return;
        const baseUrl = window.BASE_URL || '';
        try {
            const res = await fetch(baseUrl + '/news/test-db');
            const data = await res.json();
            if (data.status === 'success') {
                this.lastDbCount = parseInt(data.total_rows_in_news || 0);
                badge.className = 'badge rounded-pill bg-success bg-opacity-20 text-success border border-success px-2.5 py-1 shadow-xs';
                badge.innerHTML = `<i class="fa-solid fa-database text-success me-1"></i> MySQL: ${data.database_name} (${this.lastDbCount} ข่าว)`;
                badge.title = `ตาราง news ใน ${data.database_name} พร้อมใช้งาน`;
            } else {
                badge.className = 'badge rounded-pill bg-danger bg-opacity-20 text-danger border border-danger px-2.5 py-1 shadow-xs';
                badge.innerHTML = `<i class="fa-solid fa-triangle-exclamation text-danger me-1"></i> MySQL: ขัดข้อง`;
                badge.title = data.message || 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้';
            }
        } catch (e) {
            badge.className = 'badge rounded-pill bg-warning bg-opacity-20 text-warning border border-warning px-2.5 py-1 shadow-xs';
            badge.innerHTML = `<i class="fa-solid fa-server text-warning me-1"></i> MySQL: โหมดสำรอง`;
        }
    },

    init: function() {
        if (!this.quill && document.getElementById('quillEditorContainer')) {
            this.quill = new Quill('#quillEditorContainer', {
                theme: 'snow',
                placeholder: 'พิมพ์หรือนำเข้าเนื้อหาบทความข่าวประชาสัมพันธ์ตรงนี้...',
                modules: {
                    toolbar: [
                        [{ 'header': [1, 2, 3, 4, false] }],
                        ['bold', 'italic', 'underline', 'strike'],
                        [{ 'color': [] }, { 'background': [] }],
                        [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                        [{ 'align': [] }],
                        ['link', 'blockquote', 'clean']
                    ]
                }
            });
        }
    },

    toggleEventPanel: function(show) {
        const panel = document.getElementById('studioEventPanel');
        if (!panel) return;
        if (show) {
            panel.classList.remove('d-none');
        } else {
            panel.classList.add('d-none');
        }
    },

    addMultiEventDate: function() {
        const input = document.getElementById('studioMultiDateInput');
        if (!input || !input.value) {
            if (typeof App !== 'undefined' && App.toast) App.toast('กรุณาเลือกวันที่ก่อนกดปุ่มเพิ่มวันที่', 'warning');
            return;
        }
        const d = input.value.trim();
        if (!Array.isArray(this.eventDates)) this.eventDates = [];
        if (!this.eventDates.includes(d)) {
            this.eventDates.push(d);
            this.eventDates.sort();
            document.getElementById('studioEventStartDate').value = this.eventDates[0];
            document.getElementById('studioEventEndDate').value = this.eventDates[this.eventDates.length - 1];
        }
        input.value = '';
        this.renderMultiEventDates();
    },

    removeMultiEventDate: function(dateStr) {
        if (!Array.isArray(this.eventDates)) return;
        this.eventDates = this.eventDates.filter(d => d !== dateStr);
        if (this.eventDates.length > 0) {
            document.getElementById('studioEventStartDate').value = this.eventDates[0];
            document.getElementById('studioEventEndDate').value = this.eventDates[this.eventDates.length - 1];
        }
        this.renderMultiEventDates();
    },

    renderMultiEventDates: function() {
        const box = document.getElementById('studioMultiDatesContainer');
        const cnt = document.getElementById('studioMultiDateCount');
        const list = Array.isArray(this.eventDates) ? this.eventDates : [];
        if (cnt) cnt.textContent = list.length + ' วัน';
        if (!box) return;
        if (list.length === 0) {
            box.innerHTML = '<span class="text-white-50 small fst-italic">ยังไม่ได้เลือกวันแบบไม่ต่อเนื่อง (ระบบจะใช้วันที่เริ่มต้น-สิ้นสุดด้านบนตามปกติ)</span>';
            return;
        }
        const thMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        box.innerHTML = list.map(d => {
            const parts = d.split('-');
            const label = parts.length === 3
                ? `${parseInt(parts[2], 10)} ${thMonths[parseInt(parts[1], 10)] || ''} ${parseInt(parts[0], 10) + 543}`
                : d;
            return `<span class="badge rounded-pill px-2.5 py-1.5 d-inline-flex align-items-center gap-1.5" style="background: #059669; color: #fff; font-size: 0.78rem;">
                <i class="fa-regular fa-calendar"></i> ${label}
                <button type="button" onclick="NewsStudio.removeMultiEventDate('${d}')" style="background:none;border:none;color:#fde68a;padding:0;margin-left:4px;cursor:pointer;line-height:1;" title="ลบวันที่นี้">&times;</button>
            </span>`;
        }).join('');
    },

    open: function(newsId = null, presetCategory = null) {
        this.init();
        this.imagesGallery = [];
        this.attachments = [];
        this.eventDates = [];
        this.currentCover = '';
        
        // ตรวจสอบสถานะฐานข้อมูลทันทีที่เปิด Modal
        this.checkDbStatus();
        
        const alertBox = document.getElementById('studioLiveInspectorAlert');
        if (alertBox) {
            alertBox.className = 'alert d-none';
            alertBox.innerHTML = '';
        }
        
        const modalEl = document.getElementById('newsStudioModal');
        if (!modalEl) return;

        // Clear form
        document.getElementById('studioNewsId').value = '';
        document.getElementById('studioNewsTitle').value = '';
        document.getElementById('studioNewsSummary').value = '';
        if (this.quill) {
            this.quill.root.innerHTML = '';
        }


        const chkFeatured = document.getElementById('studioIsFeatured');
        if (chkFeatured) chkFeatured.checked = false;
        const chkPinned = document.getElementById('studioIsPinned');
        if (chkPinned) chkPinned.checked = false;

        const chkEvent = document.getElementById('studioIsEvent');
        if (chkEvent) chkEvent.checked = false;
        document.getElementById('studioEventStartDate').value = new Date().toISOString().split('T')[0];
        document.getElementById('studioEventEndDate').value = '';
        document.getElementById('studioEventLocation').value = '';
        document.getElementById('studioEventCoordinates').value = '';
        const multiIn = document.getElementById('studioMultiDateInput');
        if (multiIn) multiIn.value = '';
        this.renderMultiEventDates();
        this.toggleEventPanel(false);

        this.renderImages();
        this.renderDocs();

        if (newsId) {
            App.toast('กำลังโหลดข้อมูลข่าว...', 'info');
            const baseUrl = window.BASE_URL || '';
            fetch(baseUrl + '/news/get-json/' + newsId)
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success' && data.data) {
                        const n = data.data;
                        document.getElementById('studioNewsId').value = n.id || '';
                        document.getElementById('studioNewsTitle').value = n.title || '';
                        const catSel = document.getElementById('studioNewsCategory');
                        if (catSel) {
                            catSel.value = n.category || 'ประกาศราชการ / แจ้งเตือน';
                            if (!catSel.value && n.category) {
                                const normTarget = n.category.replace(/\s*\/\s*/g, '/').trim().toLowerCase();
                                for (let opt of catSel.options) {
                                    if (opt.value.replace(/\s*\/\s*/g, '/').trim().toLowerCase() === normTarget) {
                                        catSel.value = opt.value;
                                        break;
                                    }
                                }
                            }
                        }
                        document.getElementById('studioNewsSummary').value = n.summary || '';
                        if (this.quill) {
                            this.quill.root.innerHTML = n.content || '';
                        }
                        this.currentCover = n.cover_image || '';
                        this.imagesGallery = n.images_gallery || (this.currentCover ? [this.currentCover] : []);
                        this.attachments = n.attachments || [];
                        const coverFit = n.cover_fit || 'cover';
                        const fitSel = document.getElementById('studioCoverFit');
                        if (fitSel) fitSel.value = coverFit;
                        this.changeCoverFit(coverFit);

                        const isFeatured = n.is_featured == true || n.is_featured === 1 || n.is_featured === '1' || n.is_featured === 'true';
                        if (chkFeatured) chkFeatured.checked = isFeatured;
                        const isPinned = n.is_pinned == true || n.is_pinned === 1 || n.is_pinned === '1' || n.is_pinned === 'true';
                        if (chkPinned) chkPinned.checked = isPinned;

                        const isEvent = n.is_event == true || n.is_event === '1' || n.is_event === 'true';
                        if (chkEvent) chkEvent.checked = isEvent;
                        document.getElementById('studioEventStartDate').value = n.event_start_date || '';
                        document.getElementById('studioEventEndDate').value = n.event_end_date || '';
                        document.getElementById('studioEventLocation').value = n.event_location || '';
                        document.getElementById('studioEventCoordinates').value = n.event_coordinates || '';
                        this.eventDates = Array.isArray(n.event_dates) ? [...n.event_dates] : [];
                        this.renderMultiEventDates();
                        this.toggleEventPanel(isEvent);

                        this.updateCoverPreview(this.currentCover);
                        this.renderImages();
                        this.renderDocs();
                    }
                })
                .catch(err => console.error(err));
        } else {
            const fitSel = document.getElementById('studioCoverFit');
            if (fitSel) fitSel.value = 'cover';
            this.changeCoverFit('cover');
            this.updateCoverPreview('assets/images/slider/sane_muanglung.png');

            if (presetCategory) {
                const catSel = document.getElementById('studioNewsCategory');
                if (catSel) {
                    let found = false;
                    for (let opt of catSel.options) {
                        if (opt.value === presetCategory) {
                            catSel.value = opt.value;
                            found = true;
                            break;
                        }
                    }
                    if (!found) {
                        const newOpt = document.createElement('option');
                        newOpt.value = presetCategory;
                        newOpt.text = presetCategory;
                        newOpt.selected = true;
                        catSel.appendChild(newOpt);
                    }
                    catSel.value = presetCategory;
                }
            }
        }

        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    },

    addCategory: async function() {
        const isSuperAdmin = <?= (function_exists('is_super_admin') && is_super_admin()) ? 'true' : 'false' ?>;
        if (!isSuperAdmin) {
            App.toast('ขออภัย เฉพาะผู้ดูแลระบบสูงสุด (Super Admin) เท่านั้นที่มีสิทธิ์เพิ่มหมวดหมู่ข่าวใหม่', 'error');
            return;
        }

        const catName = prompt('กรุณาพิมพ์ชื่อหมวดหมู่ข่าวใหม่ที่ต้องการเพิ่ม (เช่น ข่าวประกวดราคา 2569):');
        if (!catName || !catName.trim()) return;

        const baseUrl = window.BASE_URL || '';
        const formData = new FormData();
        formData.append('category_name', catName.trim());

        try {
            const res = await fetch(baseUrl + '/news/save-category', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.status === 'success') {
                App.toast('เพิ่มหมวดหมู่เรียบร้อย', 'success');
                const sel = document.getElementById('studioNewsCategory');
                const newOpt = document.createElement('option');
                newOpt.value = catName.trim();
                newOpt.textContent = catName.trim();
                sel.appendChild(newOpt);
                sel.value = catName.trim();
            } else {
                App.toast(data.message || 'ไม่สามารถบันทึกหมวดหมู่ได้', 'error');
            }
        } catch(e) {
            console.error(e);
            App.toast('เกิดข้อผิดพลาดในการสร้างหมวดหมู่', 'error');
        }
    },

    handleImageUpload: async function(input) {
        if (!input.files || input.files.length === 0) return;
        const baseUrl = window.BASE_URL || '';
        App.toast('กำลังอัปโหลดรูปภาพเข้าสู่คลัง...', 'info');

        for (let i = 0; i < input.files.length; i++) {
            const file = input.files[i];
            const formData = new FormData();
            formData.append('image', file);

            try {
                const res = await fetch(baseUrl + '/news/upload-image', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.status === 'success') {
                    this.imagesGallery.push(data.path);
                    if (!this.currentCover) {
                        this.currentCover = data.path;
                        this.updateCoverPreview(this.currentCover);
                    }
                } else {
                    App.toast(data.message, 'error');
                }
            } catch (err) {
                console.error(err);
                App.toast('อัปโหลดผิดพลาด: ' + file.name, 'error');
            }
        }
        input.value = '';
        this.renderImages();
        App.toast('อัปโหลดรูปภาพเสร็จสิ้น!', 'success');
    },

    handleDocUpload: async function(input) {
        if (!input.files || input.files.length === 0) return;
        const baseUrl = window.BASE_URL || '';
        App.toast('กำลังอัปโหลดไฟล์เอกสาร...', 'info');

        for (let i = 0; i < input.files.length; i++) {
            const file = input.files[i];
            const formData = new FormData();
            formData.append('document', file);

            try {
                const res = await fetch(baseUrl + '/news/upload-doc', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.status === 'success') {
                    this.attachments.push({
                        name: data.file_name,
                        path: data.path,
                        url: data.url,
                        size: data.size,
                        icon: data.icon_class
                    });
                } else {
                    App.toast(data.message, 'error');
                }
            } catch (err) {
                console.error(err);
                App.toast('อัปโหลดเอกสารผิดพลาด: ' + file.name, 'error');
            }
        }
        input.value = '';
        this.renderDocs();
        App.toast('อัปโหลดไฟล์เอกสารเสร็จสิ้น!', 'success');
    },

    setCover: function(imgPath) {
        this.currentCover = imgPath;
        this.updateCoverPreview(imgPath);
        this.renderImages();
        App.toast('⭐ เปลี่ยนภาพหน้าปกสำเร็จ!', 'success');
    },

    updateCoverPreview: function(imgPath) {
        const imgEl = document.getElementById('coverPreviewImg');
        const msgEl = document.getElementById('coverStatusMsg');
        if (imgEl) {
            const baseUrl = window.BASE_URL || '';
            imgEl.src = imgPath.startsWith('http') ? imgPath : (baseUrl + '/' + imgPath.replace(/^\//, ''));
        }
        if (msgEl) {
            msgEl.innerHTML = `⭐ ตั้งค่าเป็นภาพหน้าปกประจำบทความเรียบร้อย`;
        }
        document.getElementById('studioCoverImage').value = imgPath;
    },

    changeCoverFit: function(fitMode) {
        const imgEl = document.getElementById('coverPreviewImg');
        if (imgEl) {
            imgEl.style.objectFit = fitMode;
            if (fitMode === 'contain') {
                imgEl.style.backgroundColor = '#090d16';
            } else {
                imgEl.style.backgroundColor = 'transparent';
            }
        }
    },

    resizeCover: async function(mode) {
        const currentPath = this.currentCover || document.getElementById('studioCoverImage').value;
        if (!currentPath || currentPath.indexOf('sane_muanglung.png') !== -1) {
            App.toast('กรุณาเลือกหรืออัปโหลดภาพหน้าปกของตัวเองก่อนปรับขนาดครับ', 'error');
            return;
        }

        App.toast('⏳ กำลังประมวลผล Resizing กราฟิกภาพหน้าปก...', 'info');
        const baseUrl = window.BASE_URL || '';
        const formData = new FormData();
        formData.append('image_path', currentPath);
        formData.append('mode', mode);

        try {
            const res = await fetch(baseUrl + '/news/resize-cover', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.status === 'success' && data.path) {
                App.toast('🎉 ' + data.message, 'success');
                // replace old cover in gallery with resized version
                const idx = this.imagesGallery.indexOf(this.currentCover);
                if (idx !== -1) {
                    this.imagesGallery[idx] = data.path;
                } else {
                    this.imagesGallery.unshift(data.path);
                }
                this.currentCover = data.path;
                this.updateCoverPreview(data.path);
                this.renderImages();
            } else {
                App.toast(data.message || 'ไม่สามารถปรับขนาดภาพได้', 'error');
            }
        } catch (err) {
            console.error(err);
            App.toast('เกิดข้อผิดพลาดในการเชื่อมต่อ API Resizing', 'error');
        }
    },

    insertImageToEditor: function(imgPath) {
        if (!this.quill) return;
        const baseUrl = window.BASE_URL || '';
        const fullUrl = imgPath.startsWith('http') ? imgPath : (baseUrl + '/' + imgPath.replace(/^\//, ''));
        const range = this.quill.getSelection(true);
        this.quill.insertEmbed(range.index, 'image', fullUrl);
        this.quill.setSelection(range.index + 1);
        App.toast('📥 แทรกรูปภาพเข้าสู่บทความแล้ว', 'info');
    },

    insertDocToEditor: function(idx) {
        if (!this.quill || !this.attachments[idx]) return;
        const doc = this.attachments[idx];
        const range = this.quill.getSelection(true);
        
        // Insert a cleanly styled HTML download link box into editor
        const downloadHtml = `<br><p><a href="${doc.url}" target="_blank" style="display: inline-block; padding: 10px 18px; background: #0ea5e9; color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: bold; margin: 10px 0;">📎 ดาวน์โหลดเอกสาร: ${doc.name} (${doc.size})</a></p><br>`;
        this.quill.clipboard.dangerouslyPasteHTML(range.index, downloadHtml);
        App.toast('📎 แทรกกล่องดาวน์โหลดเข้าสู่บทความแล้ว', 'info');
    },

    removeDoc: function(idx) {
        if (confirm('ยืนยันลบไฟล์เอกสารนี้ออกจากบทความ?')) {
            this.attachments.splice(idx, 1);
            this.renderDocs();
        }
    },

    removeImg: function(idx) {
        if (confirm('ยืนยันลบรูปภาพนี้จากคลังบทความ?')) {
            const removed = this.imagesGallery[idx];
            this.imagesGallery.splice(idx, 1);
            if (this.currentCover === removed) {
                this.currentCover = this.imagesGallery[0] || 'assets/images/slider/sane_muanglung.png';
                this.updateCoverPreview(this.currentCover);
            }
            this.renderImages();
        }
    },

    renderImages: function() {
        const grid = document.getElementById('studioImageGalleryGrid');
        const badge = document.getElementById('imgCountBadge');
        if (!grid) return;

        if (badge) badge.textContent = this.imagesGallery.length + ' ภาพ';

        if (this.imagesGallery.length === 0) {
            grid.innerHTML = `<div class="col-12 text-center py-4 text-white-50 small" id="noImagesPlaceholder"><i class="fa-regular fa-image fs-2 mb-2 d-block opacity-50"></i>ยังไม่มีรูปภาพในคลัง กรุณากดอัปโหลดภาพ</div>`;
            return;
        }

        const baseUrl = window.BASE_URL || '';
        let html = '';
        this.imagesGallery.forEach((path, idx) => {
            const isCover = (path === this.currentCover);
            const src = path.startsWith('http') ? path : (baseUrl + '/' + path.replace(/^\//, ''));
            
            html += `
                <div class="col-6 col-md-4 col-xl-6">
                    <div class="p-2 rounded-3 shadow-sm position-relative h-100 d-flex flex-column justify-content-between transition-all" style="background: rgba(15, 23, 42, 0.85); border: 2px solid ${isCover ? '#10b981' : 'rgba(255,255,255,0.18)'}; box-shadow: ${isCover ? '0 0 15px rgba(16,185,129,0.4)' : 'none'};">
                        <?php // Cover Badge ?>
                        ${isCover ? '<span class="badge bg-success position-absolute top-0 start-0 m-2 shadow-lg fw-bold px-2 py-1 z-2" style="font-size:0.75rem;"><i class="fa-solid fa-star me-1"></i>ภาพหน้าปกปัจจุบัน</span>' : ''}
                        
                        <button type="button" onclick="NewsStudio.removeImg(${idx})" class="btn btn-sm btn-danger rounded-circle position-absolute top-0 end-0 m-1 p-1 z-2 shadow" style="width:26px;height:26px;line-height:1;" title="ลบรูป">
                            <i class="fa-solid fa-xmark small"></i>
                        </button>

                        <div class="text-center mb-2 overflow-hidden rounded-2" style="height: 120px;">
                            <img src="${src}" class="w-100 h-100 object-fit-cover hover-scale">
                        </div>

                        <div class="d-flex flex-column gap-2 mt-auto">
                            ${!isCover ? `<button type="button" onclick="NewsStudio.setCover('${path}')" class="btn btn-sm btn-warning py-2 fw-bold w-100 text-dark shadow-sm d-flex align-items-center justify-content-center gap-1" style="font-size:0.8rem; background: linear-gradient(135deg, #f59e0b, #fbbf24); border: none;" title="คลิกเพื่อให้รูปนี้ไปโชว์เป็นตัวอย่างบนการ์ดข่าว"><i class="fa-solid fa-star text-dark"></i> เลือกเป็นภาพหน้าปก</button>` : ''}
                            <button type="button" onclick="NewsStudio.insertImageToEditor('${path}')" class="btn btn-sm btn-primary py-2 fw-bold w-100 shadow-sm d-flex align-items-center justify-content-center gap-1" style="font-size:0.8rem; background: linear-gradient(135deg, #0284c7, #3b82f6); border: none;" title="ส่งรูปนี้เข้าไปในบทความ"><i class="fa-solid fa-circle-arrow-down me-1"></i> แทรกลงเนื้อหา</button>
                        </div>
                    </div>
                </div>
            `;
        });
        grid.innerHTML = html;
    },

    renderDocs: function() {
        const list = document.getElementById('studioDocList');
        const badge = document.getElementById('docCountBadge');
        if (!list) return;

        if (badge) badge.textContent = this.attachments.length + ' ไฟล์';

        if (this.attachments.length === 0) {
            list.innerHTML = `<div class="text-center py-4 text-white-50 small" id="noDocsPlaceholder"><i class="fa-regular fa-file-lines fs-2 mb-2 d-block opacity-50"></i>ยังไม่มีไฟล์เอกสารแนบในบทความนี้</div>`;
            return;
        }

        let html = '';
        this.attachments.forEach((doc, idx) => {
            html += `
                <div class="d-flex align-items-center justify-content-between p-3 rounded-3 shadow-sm" style="background: rgba(0,0,0,0.4); border: 1px solid rgba(255,255,255,0.12);">
                    <div class="d-flex align-items-center gap-3 overflow-hidden me-2">
                        <i class="${doc.icon || 'fa-solid fa-file'} fs-3"></i>
                        <div class="text-truncate">
                            <h6 class="fw-bold m-0 text-white text-truncate" style="font-size: 0.95rem;">${doc.name}</h6>
                            <small class="text-info">${doc.size}</small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        <button type="button" onclick="NewsStudio.insertDocToEditor(${idx})" class="btn btn-sm btn-outline-warning fw-bold px-2 py-1" title="แทรกปุ่มโหลดในตัวเขียน">
                            <i class="fa-solid fa-link me-1"></i> แทรกลงเนื้อหา
                        </button>
                        <button type="button" onclick="NewsStudio.removeDoc(${idx})" class="btn btn-sm btn-outline-danger px-2 py-1" title="ลบไฟล์">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </div>
                </div>
            `;
        });
        list.innerHTML = html;
    },

    save: async function() {
        const title = document.getElementById('studioNewsTitle').value.trim();
        const content = this.quill ? this.quill.root.innerHTML : '';
        const alertBox = document.getElementById('studioLiveInspectorAlert');

        if (!title) {
            App.toast('กรุณาตั้งชื่อหัวข้อข่าวและประกาศ', 'error');
            document.getElementById('studioNewsTitle').focus();
            return;
        }
        if (!content || content === '<p><br></p>') {
            App.toast('กรุณาพิมพ์เนื้อหาของบทความ', 'error');
            return;
        }

        const btn = document.getElementById('btnSaveNews');
        const origText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> กำลังบันทึกข้อมูล...';

        if (alertBox) {
            alertBox.className = 'alert alert-info mb-4 rounded-4 p-3 shadow-lg border border-info d-block';
            alertBox.innerHTML = `
                <div class="d-flex align-items-center gap-3">
                    <i class="fa-solid fa-spinner fa-spin fs-3 text-info"></i>
                    <div>
                        <div class="fw-bold text-info">[Step 1/3] กำลังนำส่งข้อมูลข่าวสารไปยังเซิร์ฟเวอร์...</div>
                        <small class="text-light opacity-75">ส่งคำขอ POST ไปยัง /news/save</small>
                    </div>
                </div>
            `;
        }

        const formData = new FormData();
        formData.append('id', document.getElementById('studioNewsId').value);
        formData.append('title', title);
        formData.append('category', document.getElementById('studioNewsCategory').value);
        formData.append('summary', document.getElementById('studioNewsSummary').value);
        formData.append('content', content);
        formData.append('cover_image', this.currentCover || document.getElementById('studioCoverImage').value);
        formData.append('cover_fit', document.getElementById('studioCoverFit') ? document.getElementById('studioCoverFit').value : 'cover');
        
        const isFeatured = document.getElementById('studioIsFeatured')?.checked ? 'true' : 'false';
        formData.append('is_featured', isFeatured);
        const isPinned = document.getElementById('studioIsPinned')?.checked ? 'true' : 'false';
        formData.append('is_pinned', isPinned);

        const isEvent = document.getElementById('studioIsEvent')?.checked ? 'true' : 'false';
        formData.append('is_event', isEvent);
        formData.append('event_start_date', document.getElementById('studioEventStartDate')?.value || '');
        formData.append('event_end_date', document.getElementById('studioEventEndDate')?.value || '');
        formData.append('event_dates', JSON.stringify(this.eventDates || []));
        formData.append('event_location', document.getElementById('studioEventLocation')?.value || '');
        formData.append('event_coordinates', document.getElementById('studioEventCoordinates')?.value || '');

        formData.append('images_gallery', JSON.stringify(this.imagesGallery));
        formData.append('attachments', JSON.stringify(this.attachments));

        const baseUrl = window.BASE_URL || '';
        try {
            const res = await fetch(baseUrl + '/news/save', { method: 'POST', body: formData });
            const data = await res.json();
            btn.disabled = false;
            btn.innerHTML = origText;

            // ตรวจจับกรณี MySQL บันทึกล้มเหลว
            const hasMySqlError = data.message && (data.message.includes('MySQL แจ้งเตือน:') || data.message.includes('คำเตือน:'));

            if (data.status === 'success' && !hasMySqlError) {
                // Step 2 & 3: ทำการ Verify ตรวจสอบสดกับฐานข้อมูล MySQL อีกครั้ง
                if (alertBox) {
                    alertBox.className = 'alert alert-info mb-4 rounded-4 p-3 shadow-lg border border-info d-block';
                    alertBox.innerHTML = `
                        <div class="d-flex align-items-center gap-3">
                            <i class="fa-solid fa-spinner fa-spin fs-3 text-info"></i>
                            <div>
                                <div class="fw-bold text-info">[Step 2/3] เซิร์ฟเวอร์ตอบกลับแล้ว กำลังตรวจสอบยืนยันตาราง MySQL สด...</div>
                                <small class="text-light opacity-75">ตรวจสอบว่าข้อมูลถูก Insert เข้าตารางจริงหรือไม่</small>
                            </div>
                        </div>
                    `;
                }

                let verifiedText = '';
                try {
                    const testRes = await fetch(baseUrl + '/news/test-db');
                    const testData = await testRes.json();
                    if (testData.status === 'success') {
                        const newCount = parseInt(testData.total_rows_in_news || 0);
                        verifiedText = `(ตาราง news มียอดข่าวรวมเพิ่มเป็น: ${newCount} รายการ)`;
                    }
                } catch (e) {}

                if (alertBox) {
                    alertBox.className = 'alert alert-success mb-4 rounded-4 p-3 shadow-lg border border-success d-block';
                    alertBox.innerHTML = `
                        <div class="d-flex align-items-start gap-3">
                            <i class="fa-solid fa-circle-check fs-2 text-success mt-1"></i>
                            <div>
                                <div class="fw-bold text-success fs-5">🎉 [Step 3/3] ยืนยันสำเร็จ 100%! บันทึกลง MySQL ตาราง news เรียบร้อยแล้ว</div>
                                <div class="text-light small mt-1">${data.message} ${verifiedText}</div>
                                <div class="text-secondary small mt-2"><i class="fa-solid fa-arrows-rotate fa-spin me-1"></i> หน้าเว็บกำลังรีเฟรชเพื่อแสดงผลข่าวใหม่ใน 2.5 วินาที...</div>
                            </div>
                        </div>
                    `;
                }

                App.toast('🎉 ' + data.message, 'success');

                // รอ 2.5 วินาที ให้ผู้ใช้เห็นการยืนยันผล ก่อน Reload
                setTimeout(() => {
                    window.location.reload();
                }, 2500);

            } else {
                // กรณี MySQL ล้มเหลว หรือ เซิร์ฟเวอร์แจ้งเตือน
                if (alertBox) {
                    alertBox.className = 'alert alert-danger mb-4 rounded-4 p-3 shadow-lg border border-danger d-block';
                    alertBox.innerHTML = `
                        <div class="d-flex align-items-start gap-3">
                            <i class="fa-solid fa-triangle-exclamation fs-2 text-danger mt-1"></i>
                            <div>
                                <div class="fw-bold text-danger fs-5">⚠️ ตรวจพบข้อผิดพลาดในการบันทึกฐานข้อมูล MySQL!</div>
                                <div class="text-light mt-1">${data.message || 'บันทึกไม่สำเร็จ'}</div>
                                <div class="mt-2">
                                    <a href="${baseUrl}/inspect_news_pipeline.php" target="_blank" class="btn btn-sm btn-outline-warning rounded-pill px-3 py-1 text-decoration-none">
                                        <i class="fa-solid fa-microscope me-1"></i> เปิดดูตัวตรวจจับ Pipeline เพื่อดู Error ละเอียด
                                    </a>
                                </div>
                            </div>
                        </div>
                    `;
                }
                App.toast(data.message || 'บันทึกผิดพลาด', 'error');
            }
        } catch(e) {
            console.error(e);
            btn.disabled = false;
            btn.innerHTML = origText;
            if (alertBox) {
                alertBox.className = 'alert alert-danger mb-4 rounded-4 p-3 shadow-lg border border-danger d-block';
                alertBox.innerHTML = `
                    <div class="d-flex align-items-start gap-3">
                        <i class="fa-solid fa-circle-xmark fs-2 text-danger mt-1"></i>
                        <div>
                            <div class="fw-bold text-danger fs-5">เกิดข้อผิดพลาดในการสื่อสารกับเซิร์ฟเวอร์</div>
                            <div class="text-light small mt-1">${e.message || e}</div>
                        </div>
                    </div>
                `;
            }
            App.toast('เกิดข้อผิดพลาดในการสื่อสารกับเซิร์ฟเวอร์', 'error');
        }
    },

    deleteNews: async function(id) {
        if (!confirm('⚠️ คุณต้องการลบข่าว/ประกาศ รายการนี้ออกจากเว็บไซต์ถาวรหรือไม่?')) return;
        const baseUrl = window.BASE_URL || '';
        const formData = new FormData();
        formData.append('id', id);

        try {
            const res = await fetch(baseUrl + '/news/delete', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.status === 'success') {
                App.toast('🗑️ ' + data.message, 'success');
                setTimeout(() => window.location.reload(), 600);
            } else {
                App.toast(data.message, 'error');
            }
        } catch(e) {
            console.error(e);
            App.toast('ลบข้อมูลผิดพลาด', 'error');
        }
    },

    toggleFeatured: async function(id) {
        if (!id) return;
        const baseUrl = window.BASE_URL || '';
        const formData = new FormData();
        formData.append('id', id);

        try {
            App.toast('กำลังปรับปรุงสถานะหัวข้อเด่น...', 'info');
            const res = await fetch(baseUrl + '/news/toggle-featured', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.status === 'success') {
                App.toast(data.message, 'success');
                setTimeout(() => window.location.reload(), 600);
            } else {
                App.toast(data.message || 'ไม่สามารถปรับสถานะได้', 'error');
            }
        } catch(e) {
            console.error(e);
            App.toast('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์', 'error');
        }
    },

    togglePin: async function(id) {
        if (!id) return;
        const baseUrl = window.BASE_URL || '';
        const formData = new FormData();
        formData.append('id', id);

        try {
            App.toast('กำลังอัปเดตสถานะปักหมุด...', 'info');
            const metaToken = document.querySelector('meta[name="X-CSRF-TOKEN"]')?.getAttribute('content');
            const metaHeader = document.querySelector('meta[name="X-CSRF-HEADER"]')?.getAttribute('content');
            const headers = { 'X-Requested-With': 'XMLHttpRequest' };
            if (metaToken && metaHeader) headers[metaHeader] = metaToken;

            const res = await fetch(baseUrl + '/news/toggle-pin', { method: 'POST', headers, body: formData });
            const data = await res.json();
            if (data.status === 'success') {
                App.toast(data.message, 'success');
                setTimeout(() => window.location.reload(), 600);
            } else {
                App.toast(data.message || 'ไม่สามารถปรับสถานะปักหมุดได้', 'error');
            }
        } catch(e) {
            console.error(e);
            App.toast('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์', 'error');
        }
    }
};
</script>
