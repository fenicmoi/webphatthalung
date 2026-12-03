<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
helper('settings');
$isOfficer = session()->get('isLoggedIn');
$categories = $categories ?? get_document_categories();
$selectedCat = $selectedCat ?? 'all';
$documents = $documents ?? [];
?>

<style>
/* --- Premium Modern Smart Document Archive Styling --- */
.doc-hero {
    background: linear-gradient(135deg, #0f172a 0%, #064e3b 50%, #047857 100%);
    border-radius: 1.5rem;
    position: relative;
    overflow: hidden;
    box-shadow: 0 15px 35px rgba(4, 120, 87, 0.25);
}
.doc-hero::after {
    content: '';
    position: absolute;
    top: -60px;
    right: -40px;
    width: 360px;
    height: 360px;
    background: radial-gradient(circle, rgba(52, 211, 153, 0.22) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}
.pillar-card {
    border: 1px solid var(--glass-border);
    border-radius: 1.25rem;
    background: var(--card-bg, #ffffff);
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
    height: 100%;
    cursor: pointer;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.pillar-card:hover, .pillar-card.active-pillar {
    transform: translateY(-6px);
    box-shadow: 0 16px 32px rgba(16, 185, 129, 0.2);
    border-color: #10b981 !important;
}
.pillar-card.active-pillar {
    background: linear-gradient(135deg, #064e3b, #047857);
    color: #ffffff !important;
}
.pillar-card.active-pillar .text-muted {
    color: rgba(255, 255, 255, 0.8) !important;
}
.pillar-card.active-pillar .pillar-title {
    color: #ffffff !important;
}
.pillar-icon-box {
    width: 54px;
    height: 54px;
    border-radius: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: #ffffff;
    box-shadow: 0 6px 15px rgba(0,0,0,0.15);
}
.doc-row-card {
    border: 1px solid var(--glass-border);
    border-radius: 1rem;
    background: var(--card-bg, #ffffff);
    transition: all 0.25s ease;
    padding: 1.25rem;
}
.doc-row-card:hover {
    transform: translateX(6px);
    border-color: #10b981;
    box-shadow: 0 6px 20px rgba(0,0,0,0.07);
}
.file-badge-icon {
    width: 52px;
    height: 52px;
    border-radius: 0.85rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.6rem;
    flex-shrink: 0;
}
.file-pdf { background: #fee2e2; color: #dc2626; }
.file-doc, .file-docx { background: #dbeafe; color: #2563eb; }
.file-xls, .file-xlsx, .file-csv { background: #dcfce7; color: #16a34a; }
.file-zip, .file-rar { background: #fef3c7; color: #d97706; }
.file-link { background: #f3e8ff; color: #9333ea; }
.search-input-box {
    border-radius: 50rem !important;
    padding-left: 3rem;
    border: 2px solid rgba(16, 185, 129, 0.3);
    background: var(--card-bg, #ffffff);
    color: var(--text-primary);
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    height: 54px;
}
.search-input-box:focus {
    border-color: #10b981;
    box-shadow: 0 0 0 0.25rem rgba(16, 185, 129, 0.25);
}
.doc-title-link {
    color: var(--text-primary, #0f172a);
    text-decoration: none;
    transition: color 0.18s ease;
    cursor: pointer;
}
.doc-title-link:hover {
    color: #059669;
    text-decoration: underline;
    text-underline-offset: 3px;
}
.doc-dl-btn {
    background: linear-gradient(135deg, #059669 0%, #047857 100%);
    color: #ffffff !important;
    border: none;
    font-size: 0.78rem;
    padding: 0.36rem 0.9rem;
    border-radius: 999px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    box-shadow: 0 3px 10px rgba(5, 150, 105, 0.22);
    transition: all 0.2s ease;
    text-decoration: none;
}
.doc-dl-btn:hover {
    background: linear-gradient(135deg, #047857 0%, #065f46 100%);
    transform: translateY(-1px);
    box-shadow: 0 6px 14px rgba(5, 150, 105, 0.32);
    color: #ffffff !important;
}
/* DataTables Clean Card-Row Styling */
#documentsDataTable {
    border-collapse: separate !important;
    border-spacing: 0 8px !important;
    width: 100% !important;
}
#documentsDataTable thead {
    display: none;
}
#documentsDataTable tbody td {
    padding: 0 !important;
    border: none !important;
    background: transparent !important;
}
.dataTables_wrapper .dataTables_paginate .pagination {
    gap: 4px;
    margin-bottom: 0;
}
.dataTables_wrapper .dataTables_paginate .page-link {
    border-radius: 999px !important;
    border: 1px solid #d1e7dd;
    color: #047857;
    font-weight: 600;
    font-size: 0.84rem;
    padding: 0.35rem 0.78rem;
}
.dataTables_wrapper .dataTables_paginate .page-item.active .page-link {
    background: #059669 !important;
    border-color: #059669 !important;
    color: #ffffff !important;
}
.dataTables_wrapper .dataTables_info {
    font-size: 0.84rem;
    color: #64748b;
    padding-top: 0.45rem !important;
}
</style>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">

<div class="container py-4">
    <!-- Compact Slim Hero Header Bar -->
    <div class="doc-hero py-3 px-4 mb-4 text-white" style="border-radius: 18px;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 position-relative z-1">
            <h1 class="h4 fw-bold mb-0 text-white d-flex align-items-center gap-2.5">
                <i class="fa-solid fa-cloud-arrow-down text-warning fs-5"></i>
                <span>ศูนย์รวมไฟล์ดาวน์โหลดและคลังเอกสารดิจิทัล</span>
            </h1>
            <?php if ($isOfficer): ?>
                <button type="button" onclick="DocumentStudio.open()" class="btn btn-warning btn-sm rounded-pill px-3 py-1.5 fw-bold text-dark shadow-sm d-inline-flex align-items-center gap-1.5" style="font-size: 0.82rem;">
                    <i class="fa-solid fa-file-circle-plus text-success"></i>
                    <span>นำเข้าไฟล์</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- 5 Smart Pillars Folders (Mega-Category Navigation) -->
    <div class="mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h5 class="fw-bold m-0 fs-6" style="color: var(--text-primary);">
                <i class="fa-solid fa-layer-group text-success me-2"></i>เลือกหมวดหมู่เอกสาร
            </h5>
            <?php if ($selectedCat !== 'all'): ?>
                <a href="<?= base_url('documents') ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-bold">
                    <i class="fa-solid fa-rotate-left me-1"></i> แสดงเอกสารทุกหมวดหมู่
                </a>
            <?php endif; ?>
        </div>
        <div class="row g-3">
            <?php 
            $docPool = !empty($allDocuments) ? $allDocuments : $documents;
            foreach ($categories as $catKey => $catInfo): 
                $isActive = ($selectedCat === $catInfo['name']);
                // นับจำนวนไฟล์ในกลุ่มนี้
                $countDocs = 0;
                foreach ($docPool as $dItem) {
                    if (strcasecmp(trim($dItem['category'] ?? ''), trim($catInfo['name'])) === 0) $countDocs++;
                }
            ?>
                <div class="col-12 col-md-6 col-xl">
                    <a href="<?= base_url('documents/category/' . urlencode((string)$catInfo['name'])) ?>" class="text-decoration-none">
                        <div class="pillar-card p-3 <?= $isActive ? 'active-pillar' : '' ?>">
                            <div class="d-flex align-items-center mb-2.5">
                                <div class="pillar-icon-box" style="background: <?= $catInfo['gradient'] ?>; width: 42px; height: 42px; font-size: 1.1rem;">
                                    <i class="<?= $catInfo['icon'] ?>"></i>
                                </div>
                            </div>
                            <h6 class="fw-bold mb-0 pillar-title" style="color: var(--text-primary); font-size: 0.92rem; line-height: 1.4;">
                                <?= esc($catInfo['name']) ?>
                            </h6>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Search & Page Length Bar (Server-Side DataTables Controls) -->
    <div class="row align-items-center mb-3 g-2.5">
        <div class="col-12 col-md-7 col-lg-8">
            <div class="position-relative">
                <i class="fa-solid fa-magnifying-glass position-absolute top-50 translate-middle-y text-success fs-6 ms-3"></i>
                <input type="text" id="liveDocSearch" class="form-control search-input-box" style="height: 46px;" placeholder="ค้นหา">
            </div>
        </div>
        <div class="col-12 col-md-5 col-lg-4 d-flex align-items-center justify-content-md-end gap-2">
            <label for="docPageLength" class="text-muted small mb-0 text-nowrap">แสดงต่อหน้า:</label>
            <select id="docPageLength" class="form-select form-select-sm rounded-pill fw-semibold border-success border-opacity-25 shadow-xs" style="width: auto; min-width: 96px;">
                <option value="10" selected>10 รายการ</option>
                <option value="25">25 รายการ</option>
                <option value="50">50 รายการ</option>
                <option value="100">100 รายการ</option>
            </select>
        </div>
    </div>

    <!-- Server-Side DataTables Container -->
    <div class="mb-5">
        <table id="documentsDataTable" class="table w-100">
            <thead>
                <tr><th>รายการเอกสาร</th></tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<?php if ($isOfficer): ?>
<!-- =====================================================================
     OFFICER ON-PAGE DOCUMENT STUDIO MODAL
     ===================================================================== -->
<div class="modal fade" id="docStudioModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content glass-card border-0 rounded-4 shadow-lg p-3" style="background: var(--card-bg, #ffffff);">
            <div class="modal-header border-bottom pb-3">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                    <i class="fa-solid fa-file-circle-plus text-success fs-3 animate-pulse"></i>
                    <span id="docStudioTitle">นำเข้าไฟล์และเอกสารใหม่</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="docStudioForm" onsubmit="DocumentStudio.save(event)" enctype="multipart/form-data">
                <div class="modal-body py-4">
                    <input type="hidden" id="d_id" name="id">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">ชื่อเอกสาร / ประกาศคำสั่ง / รายงาน <span class="text-danger">*</span></label>
                        <input type="text" class="form-control fw-bold fs-6" id="d_title" name="title" placeholder="ระบุชื่อเอกสารที่ถูกต้องตามกฎหมายหรือคำสั่ง" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">หมวดหมู่หลัก 5 เสาหลัก <span class="text-danger">*</span></label>
                            <select class="form-select" id="d_category" name="category" required>
                                <option value="กฎหมาย ระเบียบ และหนังสือราชการ">1. กฎหมาย ระเบียบ และหนังสือราชการ</option>
                                <option value="ยุทธศาสตร์ แผนงาน และรายงานผล">2. ยุทธศาสตร์ แผนงาน และรายงานผล</option>
                                <option value="ธรรมาภิบาล ความโปร่งใส และ ITA">3. ธรรมาภิบาล ความโปร่งใส และ ITA (OIT)</option>
                                <option value="คลังความรู้ สถิติ และงานวิจัย">4. คลังความรู้ สถิติ และงานวิจัย (GIS)</option>
                                <option value="คู่มือ นโยบายดิจิทัล และ ICT">5. คู่มือ นโยบายดิจิทัล และ ICT</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">ป้ายกำกับย่อย (Tag) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="d_sub_tag" name="sub_tag" placeholder="เช่น หนังสือเวียน, ประกาศ OIT, รายงานการเงิน">
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-7">
                            <label class="form-label fw-bold text-dark">อัปโหลดไฟล์จริงจากตัวเครื่อง (PDF/Word/Excel/ZIP)</label>
                            <input type="file" class="form-control" id="d_doc_file" name="doc_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar">
                            <div class="form-text small text-muted">ระบบจะคำนวณนามสกุลและขนาดไฟล์ให้โดยอัตโนมัติ</div>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-bold text-dark">หรือระบุเป็นลิงก์ดาวน์โหลด (URL / Google Drive)</label>
                            <input type="text" class="form-control" id="d_file_url" name="file_url" placeholder="https://...">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">วันที่ออกประกาศ / วันที่อัปเดต</label>
                        <input type="date" class="form-control w-50" id="d_date" name="date" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <div class="modal-footer border-top pt-3 d-flex justify-content-between">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-success rounded-pill px-5 fw-bold text-white shadow-sm d-flex align-items-center gap-2" id="btnSaveDocStudio">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <span>บันทึกและเผยแพร่สู่สาธารณะ</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let docStudioModalInstance;

const DocumentStudio = {
    open: function() {
        var modalEl = document.getElementById('docStudioModal');
        if (!docStudioModalInstance) {
            docStudioModalInstance = new bootstrap.Modal(modalEl);
        }
        document.getElementById('docStudioForm').reset();
        document.getElementById('d_id').value = '';
        document.getElementById('d_date').value = '<?= date('Y-m-d') ?>';
        document.getElementById('docStudioTitle').textContent = 'นำเข้าไฟล์และเอกสารใหม่';
        docStudioModalInstance.show();
    },
    edit: async function(id) {
        var modalEl = document.getElementById('docStudioModal');
        if (!docStudioModalInstance) {
            docStudioModalInstance = new bootstrap.Modal(modalEl);
        }
        try {
            const res = await App.fetch('<?= base_url("admin/documents/get-item") ?>/' + id);
            if (res && res.status === 'success') {
                var d = res.data;
                document.getElementById('d_id').value = d.id || '';
                document.getElementById('d_title').value = d.title || '';
                document.getElementById('d_category').value = d.category || 'กฎหมาย ระเบียบ และหนังสือราชการ';
                document.getElementById('d_sub_tag').value = d.sub_tag || '';
                document.getElementById('d_file_url').value = d.file_url || '';
                if (d.date) document.getElementById('d_date').value = d.date;
                document.getElementById('docStudioTitle').textContent = 'แก้ไขข้อมูลไฟล์เอกสาร: ' + (d.title || '');
                docStudioModalInstance.show();
            } else {
                App.toast(res ? res.message : 'ไม่สามารถโหลดข้อมูลได้', 'error');
            }
        } catch (err) {
            App.toast('เกิดข้อผิดพลาดในการโหลดข้อมูลเอกสาร', 'error');
        }
    },
    save: async function(e) {
        e.preventDefault();
        var form = document.getElementById('docStudioForm');
        
        var title = document.getElementById('d_title').value.trim();
        var category = document.getElementById('d_category').value.trim();
        var subTag = document.getElementById('d_sub_tag').value.trim();
        var fileUrl = document.getElementById('d_file_url').value.trim();
        var date = document.getElementById('d_date').value.trim();
        var id = document.getElementById('d_id').value.trim();
        var fileInput = document.getElementById('d_doc_file');

        if (!title) {
            App.toast('กรุณาระบุชื่อเอกสาร / ประกาศคำสั่ง', 'warning');
            document.getElementById('d_title').focus();
            return;
        }

        if (!category) {
            App.toast('กรุณาเลือกหมวดหมู่หลัก', 'warning');
            document.getElementById('d_category').focus();
            return;
        }

        var fd = new FormData(form);
        // รับประกันว่าคีย์ข้อมูลถูกส่งแนบไปอย่างแน่นอน
        fd.set('id', id);
        fd.set('title', title);
        fd.set('category', category);
        fd.set('sub_tag', subTag);
        fd.set('file_url', fileUrl);
        fd.set('date', date);

        var btn = document.getElementById('btnSaveDocStudio');
        var origText = btn.innerHTML;

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> กำลังอัปโหลดและบันทึก...';
        App.toast('กำลังอัปโหลดไฟล์และบันทึกข้อมูล...', 'info');

        try {
            const res = await App.fetch('<?= base_url("admin/documents/save-item") ?>', {
                method: 'POST',
                body: fd
            });

            if (res && res.status === 'success') {
                App.toast(res.message, 'success');
                if (docStudioModalInstance) {
                    docStudioModalInstance.hide();
                } else {
                    bootstrap.Modal.getInstance(document.getElementById('docStudioModal'))?.hide();
                }
                setTimeout(() => {
                    location.reload();
                }, 800);
            } else {
                App.toast(res ? res.message : 'เกิดข้อผิดพลาดในการบันทึกเอกสาร', 'error');
                btn.disabled = false;
                btn.innerHTML = origText;
            }
        } catch (err) {
            console.error('Doc save error:', err);
            App.toast('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ หรือไฟล์อาจมีขนาดใหญ่เกินไป', 'error');
            btn.disabled = false;
            btn.innerHTML = origText;
        }
    },
    delete: async function(id, title) {
        if (confirm(`คุณแน่ใจหรือไม่ที่จะลบเอกสาร "${title}" ออกจากคลังเอกสาร?`)) {
            try {
                const res = await App.fetch('<?= base_url("admin/documents/delete-item") ?>/' + id, { 
                    method: 'POST' 
                });
                if (res && res.status === 'success') {
                    App.toast(res.message, 'success');
                    setTimeout(() => {
                        location.reload();
                    }, 800);
                } else {
                    App.toast(res ? res.message : 'ไม่สามารถลบรายการได้', 'error');
                }
            } catch (err) {
                App.toast('เกิดข้อผิดพลาดในการลบเอกสาร', 'error');
            }
        }
    }
};
</script>
<?php endif; ?>

<script>
// Instant Live Search for Documents without Page Reloads!
function filterDocuments() {
    var input = document.getElementById("liveDocSearch").value.toLowerCase().trim();
    var rows = document.querySelectorAll(".doc-item-row");
    var visible = 0;
    
    rows.forEach(function(row) {
        var title = row.getAttribute("data-title") || "";
        if (title.indexOf(input) > -1 || input === "") {
            row.classList.remove("d-none");
            row.classList.add("d-flex");
            visible++;
        } else {
            row.classList.remove("d-flex");
            row.classList.add("d-none");
        }
    });
    
    var countLabel = document.getElementById("visibleCount");
    if (countLabel) countLabel.textContent = visible;
}

// Ajax Download Counter
function trackDownload(id) {
    fetch('<?= base_url("documents/count-download") ?>/' + id, { method: 'POST' })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success' && res.downloads) {
            var el = document.getElementById("dl_count_" + id);
            if (el) el.textContent = new Intl.NumberFormat().format(res.downloads);
        }
    });
}

// Document Instant Preview Modal
var docPreviewModalInst = null;
function openDocPreview(el) {
    var docId    = el.getAttribute('data-doc-id') || '';
    var docTitle = el.getAttribute('data-doc-title') || 'ตัวอย่างเอกสาร';
    var docUrl   = el.getAttribute('data-doc-url') || '';
    var docType  = (el.getAttribute('data-doc-type') || '').toLowerCase();

    if (!docUrl || docUrl === '#') return false;
    if (docId) trackDownload(docId);

    var isPdf = (docType === 'pdf' || /\.pdf(\?.*)?$/i.test(docUrl));
    var isImg = /\.(jpg|jpeg|png|webp|gif)(\?.*)?$/i.test(docUrl);
    var isOffice = (['doc','docx','xls','xlsx','ppt','pptx'].indexOf(docType) !== -1) || /\.(docx?|xlsx?|pptx?)(\?.*)?$/i.test(docUrl);

    if (!isPdf && !isImg && !isOffice) {
        window.open(docUrl, '_blank', 'noopener');
        return false;
    }

    var titleEl = document.getElementById('docPreviewModalTitle');
    var bodyEl  = document.getElementById('docPreviewModalBody');
    var dlBtn   = document.getElementById('docPreviewDlBtn');
    var ebookBtn = document.getElementById('docPreviewEbookBtn');

    if (titleEl) titleEl.textContent = docTitle;
    if (dlBtn) dlBtn.href = docUrl;
    if (ebookBtn) {
        if (isPdf) {
            ebookBtn.href = '<?= base_url("ebook/view") ?>?file=' + encodeURIComponent(docUrl) + '&title=' + encodeURIComponent(docTitle) + '&back=' + encodeURIComponent(window.location.href);
            ebookBtn.classList.remove('d-none');
        } else {
            ebookBtn.classList.add('d-none');
        }
    }

    if (isImg) {
        bodyEl.innerHTML = '<div class="text-center p-3 bg-light"><img src="' + docUrl.replace(/"/g, '&quot;') + '" alt="" class="img-fluid rounded-3 shadow-sm" style="max-height:74vh;"></div>';
    } else if (isPdf) {
        bodyEl.innerHTML = '<iframe src="' + docUrl.replace(/"/g, '&quot;') + '#toolbar=1" style="width:100%;height:76vh;border:none;" title="PDF Preview"></iframe>';
    } else {
        var gview = 'https://docs.google.com/gview?embedded=true&url=' + encodeURIComponent(docUrl);
        bodyEl.innerHTML = '<iframe src="' + gview + '" style="width:100%;height:76vh;border:none;" title="Document Preview"></iframe>';
    }

    var modalEl = document.getElementById('docPreviewModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        if (!docPreviewModalInst) docPreviewModalInst = bootstrap.Modal.getOrCreateInstance(modalEl);
        docPreviewModalInst.show();
    } else {
        window.open(docUrl, '_blank', 'noopener');
    }
    return false;
}
</script>

<!-- ==================== INSTANT DOCUMENT PREVIEW MODAL ==================== -->
<div class="modal fade" id="docPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
            <div class="modal-header border-0 py-2.5 px-4" style="background: linear-gradient(135deg, #0b2922 0%, #0f4c3a 100%); color: #fff;">
                <h6 class="modal-title fw-bold mb-0 text-truncate pe-3" id="docPreviewModalTitle">ตัวอย่างเอกสาร</h6>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <a href="#" id="docPreviewEbookBtn" target="_blank" rel="noopener" class="btn btn-sm btn-warning rounded-pill px-3 fw-bold text-dark d-none" style="font-size: 0.78rem;">
                        <i class="fa-solid fa-book-open me-1"></i>อ่านแบบ E-Book 3D
                    </a>
                    <a href="#" id="docPreviewDlBtn" target="_blank" rel="noopener" class="btn btn-sm btn-light rounded-pill px-3 fw-bold text-success" style="font-size: 0.78rem;">
                        <i class="fa-solid fa-download me-1"></i>ดาวน์โหลด
                    </a>
                    <button type="button" class="btn-close btn-close-white ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body p-0 bg-white" id="docPreviewModalBody"></div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script>
const DOC_IS_OFFICER = <?= $isOfficer ? 'true' : 'false' ?>;
const DOC_SELECTED_CAT = <?= json_encode($selectedCat ?? 'all', JSON_UNESCAPED_UNICODE) ?>;
const DOC_DATATABLE_API = <?= json_encode(base_url('documents/datatables')) ?>;

function escDocHtml(str) {
    return String(str || '').replace(/[&<>"']/g, s => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[s]));
}

function getDocIconClass(fType) {
    const t = String(fType || 'pdf').toLowerCase();
    if (t === 'doc' || t === 'docx') return 'fa-solid fa-file-word';
    if (t === 'xls' || t === 'xlsx' || t === 'csv') return 'fa-solid fa-file-excel';
    if (t === 'zip' || t === 'rar') return 'fa-solid fa-file-zipper';
    if (t === 'link') return 'fa-solid fa-link';
    return 'fa-solid fa-file-pdf';
}

document.addEventListener('DOMContentLoaded', function() {
    if (typeof jQuery === 'undefined' || !jQuery.fn.DataTable) return;

    const dt = jQuery('#documentsDataTable').DataTable({
        processing: true,
        serverSide: true,
        searching: true,
        ordering: false,
        lengthChange: false,
        pageLength: 10,
        dom: 'rt<"d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3"ip>',
        ajax: {
            url: DOC_DATATABLE_API,
            type: 'GET',
            data: function(d) {
                d.category = DOC_SELECTED_CAT;
            }
        },
        language: {
            processing: '<div class="py-3 text-success fw-semibold small"><span class="spinner-border spinner-border-sm me-2"></span>กำลังโหลดรายการเอกสาร...</div>',
            zeroRecords: '<div class="text-center py-5 text-muted"><i class="fa-solid fa-file-circle-exclamation fs-2 mb-2 d-block opacity-50"></i>ไม่พบรายการเอกสารที่ตรงกับคำค้นหา</div>',
            emptyTable: '<div class="text-center py-5 text-muted"><i class="fa-solid fa-folder-open fs-2 mb-2 d-block opacity-50"></i>ยังไม่มีไฟล์เอกสารในหมวดหมู่นี้</div>',
            info: 'แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ',
            infoEmpty: 'แสดง 0 รายการ',
            infoFiltered: '(กรองจากทั้งหมด _MAX_ รายการ)',
            paginate: { first: 'หน้าแรก', last: 'หน้าสุดท้าย', next: 'ถัดไป', previous: 'ก่อนหน้า' }
        },
        columns: [
            {
                data: null,
                render: function(row) {
                    const id = escDocHtml(row.id);
                    const title = escDocHtml(row.title);
                    const safeJsTitle = String(row.title || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
                    const url = escDocHtml(row.file_url || '#');
                    const fType = escDocHtml((row.file_type || 'pdf').toLowerCase());
                    const iconCls = getDocIconClass(fType);

                    const officerBtns = DOC_IS_OFFICER
                        ? `<button type="button" onclick="DocumentStudio.edit('${id}')" class="btn btn-sm btn-light text-primary rounded-circle p-0 d-inline-flex align-items-center justify-content-center" style="width: 30px; height: 30px;" title="แก้ไข"><i class="fa-solid fa-pen" style="font-size: 0.72rem;"></i></button>
                           <button type="button" onclick="DocumentStudio.delete('${id}', '${safeJsTitle}')" class="btn btn-sm btn-light text-danger rounded-circle p-0 d-inline-flex align-items-center justify-content-center me-1" style="width: 30px; height: 30px;" title="ลบ"><i class="fa-solid fa-trash" style="font-size: 0.72rem;"></i></button>`
                        : '';

                    return `
                        <div class="doc-row-card py-2.5 px-3 shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2.5">
                            <div class="d-flex align-items-center gap-3 min-w-0 flex-grow-1">
                                <div class="file-badge-icon file-${fType} flex-shrink-0" style="width: 40px; height: 40px; font-size: 1.1rem;">
                                    <i class="${iconCls}"></i>
                                </div>
                                <div class="min-w-0">
                                    <h6 class="fw-bold mb-0" style="font-size: 0.98rem; line-height: 1.45;">
                                        <a href="${url}"
                                           class="doc-title-link"
                                           data-doc-id="${id}"
                                           data-doc-title="${title}"
                                           data-doc-url="${url}"
                                           data-doc-type="${fType}"
                                           onclick="return openDocPreview(this);"
                                           title="คลิกเพื่อเปิดดูตัวอย่างเอกสาร">
                                            ${title}
                                        </a>
                                    </h6>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-1.5 flex-shrink-0 align-self-end align-self-md-center">
                                ${officerBtns}
                                <a href="${url}" target="_blank" rel="noopener" onclick="trackDownload('${id}')" class="doc-dl-btn">
                                    <i class="fa-solid fa-download"></i>
                                    <span>ดาวน์โหลด</span>
                                </a>
                            </div>
                        </div>
                    `;
                }
            }
        ]
    });

    // Debounced custom search box
    let searchTimer = null;
    const searchInp = document.getElementById('liveDocSearch');
    if (searchInp) {
        searchInp.addEventListener('input', function() {
            clearTimeout(searchTimer);
            const val = this.value;
            searchTimer = setTimeout(() => dt.search(val).draw(), 300);
        });
    }

    // Page length selector
    const lenSel = document.getElementById('docPageLength');
    if (lenSel) {
        lenSel.addEventListener('change', function() {
            dt.page.len(parseInt(this.value, 10) || 10).draw();
        });
    }
});
</script>

<?= $this->endSection() ?>
