<?php

namespace App\Controllers;

class Document extends BaseController
{
    public function __construct()
    {
        helper('settings');
    }

    public function index($category = null)
    {
        $categories = get_document_categories();
        $selectedCat = $category ? urldecode((string)$category) : 'all';
        $documents = get_site_documents(null, $selectedCat === 'all' ? null : $selectedCat, true);

        $allDocuments = get_site_documents(null, null, true);

        $data = [
            'title'        => 'ศูนย์รวมไฟล์ดาวน์โหลดและคลังเอกสารดิจิทัล (Smart Document Archive) | จังหวัดพัทลุง',
            'categories'   => $categories,
            'selectedCat'  => $selectedCat,
            'documents'    => $documents,
            'allDocuments' => $allDocuments,
            'isOfficer'    => session()->get('isLoggedIn')
        ];

        return view('document_portal', $data);
    }

    /**
     * Server-Side DataTables JSON API สำหรับหน้าคลังเอกสาร (/documents/datatables)
     */
    public function datatables()
    {
        $draw     = (int) ($this->request->getGet('draw') ?? 1);
        $start    = max(0, (int) ($this->request->getGet('start') ?? 0));
        $length   = (int) ($this->request->getGet('length') ?? 10);
        if ($length <= 0) $length = 10;
        if ($length > 100) $length = 100;

        $searchArr = $this->request->getGet('search');
        $searchVal = is_array($searchArr) ? trim((string) ($searchArr['value'] ?? '')) : trim((string) ($this->request->getGet('q') ?? ''));
        $category  = trim((string) ($this->request->getGet('category') ?? 'all'));

        $allInCat = get_site_documents(null, ($category === '' || $category === 'all') ? null : $category, true);
        $recordsTotal = count($allInCat);

        if ($searchVal !== '') {
            $filtered = array_values(array_filter($allInCat, static function ($doc) use ($searchVal) {
                $haystack = ($doc['title'] ?? '') . ' ' . ($doc['sub_tag'] ?? '') . ' ' . ($doc['category'] ?? '');
                return mb_stripos($haystack, $searchVal) !== false;
            }));
        } else {
            $filtered = $allInCat;
        }

        $recordsFiltered = count($filtered);
        $pageRows = array_slice($filtered, $start, $length);

        $data = [];
        foreach ($pageRows as $doc) {
            $rawUrl = trim((string) ($doc['file_url'] ?? ''));
            $docUrl = ($rawUrl !== '' && $rawUrl !== '#')
                ? (preg_match('#^https?://#i', $rawUrl) ? $rawUrl : base_url(ltrim($rawUrl, '/')))
                : '#';

            $data[] = [
                'id'        => (string) ($doc['id'] ?? ''),
                'title'     => (string) ($doc['title'] ?? ''),
                'file_type' => strtolower((string) ($doc['file_type'] ?? 'pdf')),
                'file_url'  => $docUrl,
                'category'  => (string) ($doc['category'] ?? ''),
                'sub_tag'   => (string) ($doc['sub_tag'] ?? ''),
            ];
        }

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    /**
     * รองรับ URL จากระบบเดิม (Legacy 2022) เช่น news_form/showList?cid=7
     */
    public function legacyNewsForm()
    {
        $cid = $this->request->getGet('cid');
        if ((string)$cid === '7') {
            return redirect()->to(base_url('documents/category/' . urlencode('การบริหารความเสี่ยง')));
        }
        if ((string)$cid === '11') {
            return redirect()->to(base_url('documents/category/' . urlencode('ธรรมาภิบาล ความโปร่งใส และ ITA')));
        }
        if ((string)$cid === '5') {
            return redirect()->to(base_url('documents/category/' . urlencode('กฎหมาย ระเบียบ และหนังสือราชการ')));
        }
        if (in_array((string)$cid, ['6', '8', '10'])) {
            return redirect()->to(base_url('documents/category/' . urlencode('ยุทธศาสตร์ แผนงาน และรายงานผล')));
        }
        return redirect()->to(base_url('documents'));
    }

    /**
     * นับยอดดาวน์โหลดไฟล์เมื่อประชาชนคลิก
     */
    public function countDownload($id = null)
    {
        if (!$id) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Missing ID']);
        }
        $docs = get_site_documents(null, null, false);
        $newCount = 1;
        foreach ($docs as &$d) {
            if ((string)$d['id'] === (string)$id) {
                $d['downloads'] = ($d['downloads'] ?? 0) + 1;
                $newCount = $d['downloads'];
                break;
            }
        }
        save_site_documents($docs);
        return $this->response->setJSON(['status' => 'success', 'downloads' => $newCount]);
    }
}
