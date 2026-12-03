<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;

class News extends BaseController
{
    use ResponseTrait;

    private function getNewsPath(): string
    {
        $writableDir = defined('WRITABLE') ? rtrim(\WRITABLE, '/\\') : realpath(__DIR__ . '/../../writable');
        if (!is_dir($writableDir)) {
            @mkdir($writableDir, 0777, true);
        }
        return $writableDir . DIRECTORY_SEPARATOR . 'site_news.json';
    }

    private function getCategoriesPath(): string
    {
        $writableDir = defined('WRITABLE') ? rtrim(\WRITABLE, '/\\') : realpath(__DIR__ . '/../../writable');
        if (!is_dir($writableDir)) {
            @mkdir($writableDir, 0777, true);
        }
        return $writableDir . DIRECTORY_SEPARATOR . 'news_categories.json';
    }

    /**
     * หน้าแสดงรายการข่าวประชาสัมพันธ์ทั้งหมด (Public Grid & Filtering)
     */
    public function index()
    {
        helper('settings');
        $cat = $this->request->getGet('category');
        $categories = get_news_categories();

        $prdCategoryName = 'ข่าวประชาสัมพันธ์ (สปชส.พัทลุง)';
        if (!in_array($prdCategoryName, $categories, true)) {
            $categories[] = $prdCategoryName;
        }

        $matchedCat = null;
        if (!empty($cat) && $cat !== 'featured') {
            $normReq = preg_replace('/\s*([\/\(\)])\s*/u', '$1', trim($cat));
            foreach ($categories as $c) {
                $normC = preg_replace('/\s*([\/\(\)])\s*/u', '$1', trim($c));
                if (strcasecmp($normReq, $normC) === 0) {
                    $matchedCat = $c;
                    break;
                }
            }
        }
        $filterCat = $matchedCat ?: trim($cat);

        $isProcurementCat = !empty($cat) && (mb_stripos($cat, 'จัดซื้อจัดจ้าง') !== false || mb_stripos($cat, 'e-gp') !== false);

        $isPrdCat = !empty($cat) && (mb_stripos($cat, 'สปชส') !== false || mb_stripos($cat, 'สำนักงานประชาสัมพันธ์') !== false || mb_stripos($cat, 'กรมประชาสัมพันธ์') !== false || mb_stripos($cat, 'nnt') !== false || mb_stripos($cat, 'prd') !== false);
        $prdNewsList = \App\Libraries\PrdNewsService::getPhatthalungNews(24);

        $isFinancialCat = !empty($cat) && (mb_stripos($cat, 'การเงิน') !== false || mb_stripos($cat, 'งบทดลอง') !== false || mb_stripos($cat, 'financial') !== false);

        $isFeaturedFilter = ($cat === 'featured' || $this->request->getGet('featured') === '1' || $this->request->getGet('featured') === 'true');

        if ($isPrdCat) {
            $newsList = $prdNewsList;
        } elseif ($isFeaturedFilter) {
            $newsList = get_site_news(null, null, true, true);
        } elseif ($isProcurementCat) {
            $newsList = get_site_news(null, $filterCat, true, false, true);
        } else {
            $newsList = get_site_news(null, $filterCat, true, false, true);
        }

        // สำหรับหน้ารวมข่าวสาร ให้เรียงตามวันที่ล่าสุด (วันที่ใหม่ที่สุดอยู่บนสุด) โดยไม่เรียงตามหัวข้อเด่น
        if (!$isFeaturedFilter && is_array($newsList)) {
            usort($newsList, function($a, $b) {
                $dateA = !empty($a['created_at']) ? $a['created_at'] : (!empty($a['display_date']) ? $a['display_date'] : '');
                $dateB = !empty($b['created_at']) ? $b['created_at'] : (!empty($b['display_date']) ? $b['display_date'] : '');
                $timeA = !empty($dateA) ? strtotime($dateA) : 0;
                $timeB = !empty($dateB) ? strtotime($dateB) : 0;
                if ($timeA === $timeB) {
                    $idA = is_numeric($a['id'] ?? null) ? (int)$a['id'] : 0;
                    $idB = is_numeric($b['id'] ?? null) ? (int)$b['id'] : 0;
                    return $idB <=> $idA;
                }
                return $timeB <=> $timeA;
            });
        }

        return view('news/index', [
            'newsList'           => $newsList,
            'categories'         => $categories,
            'currentCat'         => $filterCat,
            'isFeaturedFilter'   => $isFeaturedFilter,
            'isProcurementCat'   => $isProcurementCat,
            'isPrdCat'           => $isPrdCat,
            'isFinancialCat'     => $isFinancialCat,
            'pageTitle'          => !empty($filterCat) ? esc($filterCat) . ' | ข่าวสารและประกาศ' : 'ข่าวสารและประกาศจากสำนักงาน'
        ]);
    }

    /**
     * API DataTables Server-Side Processing สำหรับหน้ารวมข่าวทั้งหมด (/news/datatables)
     */
    public function datatables()
    {
        helper('settings');

        $draw   = (int) ($this->request->getGet('draw') ?? 1);
        $start  = max(0, (int) ($this->request->getGet('start') ?? 0));
        $length = (int) ($this->request->getGet('length') ?? 15);
        if ($length <= 0 || $length > 100) {
            $length = 15;
        }

        $searchArr = $this->request->getGet('search');
        $searchVal = trim((string) (is_array($searchArr) ? ($searchArr['value'] ?? '') : ($this->request->getGet('q') ?? '')));

        $cat = trim((string) ($this->request->getGet('category') ?? ''));
        $isFeaturedFilter = ($cat === 'featured' || $this->request->getGet('featured') === '1');
        $isPrdCat = !empty($cat) && (
            mb_stripos($cat, 'สปชส') !== false ||
            mb_stripos($cat, 'สำนักงานประชาสัมพันธ์') !== false ||
            mb_stripos($cat, 'กรมประชาสัมพันธ์') !== false ||
            mb_stripos($cat, 'nnt') !== false ||
            mb_stripos($cat, 'prd') !== false
        );

        $orderArr = $this->request->getGet('order');
        $orderColIdx = (int) (is_array($orderArr) && isset($orderArr[0]['column']) ? $orderArr[0]['column'] : 0);
        $orderDir    = (is_array($orderArr) && isset($orderArr[0]['dir']) && strtolower($orderArr[0]['dir']) === 'asc') ? 'ASC' : 'DESC';

        // 1. กรณีหมวดข่าว สปชส.พัทลุง (PRD Live Feed)
        if ($isPrdCat) {
            $prdAll = \App\Libraries\PrdNewsService::getPhatthalungNews(50);
            $recordsTotal = count($prdAll);
            $filtered = $prdAll;
            if ($searchVal !== '') {
                $qLower = mb_strtolower($searchVal);
                $filtered = array_values(array_filter($prdAll, function ($item) use ($qLower) {
                    return mb_stripos((string)($item['title'] ?? ''), $qLower) !== false
                        || mb_stripos((string)($item['summary'] ?? ''), $qLower) !== false;
                }));
            }
            $recordsFiltered = count($filtered);
            $slice = array_slice($filtered, $start, $length);
            $rows = array_map(function ($item) {
                return [
                    'id'           => (string) ($item['id'] ?? ''),
                    'title'        => (string) ($item['title'] ?? ''),
                    'summary'      => (string) ($item['summary'] ?? ''),
                    'category'     => 'ข่าวประชาสัมพันธ์ (สปชส.พัทลุง)',
                    'date_label'   => !empty($item['created_at']) ? date('d/m/Y', strtotime($item['created_at'])) : ($item['display_date'] ?? date('d/m/Y')),
                    'views'        => (int) ($item['views'] ?? 1),
                    'attach_count' => 0,
                    'is_featured'  => false,
                    'is_prd'       => true,
                    'cover_image'  => (string) ($item['cover_image'] ?? ''),
                    'detail_url'   => base_url('news/detail/' . urlencode((string) ($item['id'] ?? ''))),
                ];
            }, $slice);

            return $this->response->setJSON([
                'draw'            => $draw,
                'recordsTotal'    => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data'            => $rows,
            ]);
        }

        // 2. คิวรีตรงจาก MySQL ตาราง news แบบ Server-Side แท้ๆ (เร็วแม้มีข่าวหลักหมื่น)
        try {
            $db = \Config\Database::connect();
            if ($db->tableExists('news')) {
                $baseWhere = function ($builder) use ($cat, $isFeaturedFilter) {
                    $builder->where('status', 'published');
                    if ($isFeaturedFilter) {
                        $builder->where('is_featured', 1);
                    } elseif ($cat !== '') {
                        $builder->where('category', $cat);
                    }
                };

                // นับทั้งหมดในหมวด
                $totalBuilder = $db->table('news');
                $baseWhere($totalBuilder);
                $recordsTotal = (int) $totalBuilder->countAllResults();

                // นับหลังกรองคำค้นหา
                $filterBuilder = $db->table('news');
                $baseWhere($filterBuilder);
                if ($searchVal !== '') {
                    $filterBuilder->groupStart()
                        ->like('title', $searchVal)
                        ->orLike('category', $searchVal)
                        ->orLike('content', $searchVal)
                        ->groupEnd();
                }
                $recordsFiltered = (int) $filterBuilder->countAllResults();

                // ตรวจสอบให้แน่ใจว่ามีคอลัมน์ is_pinned
                if (!$db->fieldExists('is_pinned', 'news')) {
                    try {
                        $db->query("ALTER TABLE `news` ADD COLUMN `is_pinned` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_featured`");
                    } catch (\Throwable $colErr) {}
                }

                // ดึงเฉพาะหน้าปัจจุบัน (LIMIT / OFFSET) โดยบทความที่ปักหมุดอยู่บนสุดเสมอ
                $dataBuilder = $db->table('news')
                    ->select('id, title, category, content, thumbnail, is_featured, is_pinned, views_count, attachments, created_at');
                $baseWhere($dataBuilder);
                if ($searchVal !== '') {
                    $dataBuilder->groupStart()
                        ->like('title', $searchVal)
                        ->orLike('category', $searchVal)
                        ->orLike('content', $searchVal)
                        ->groupEnd();
                }

                $orderCols = [
                    0 => 'created_at',
                    1 => 'title',
                    2 => 'views_count',
                ];
                $orderField = $orderCols[$orderColIdx] ?? 'created_at';
                $dataBuilder->orderBy('is_pinned', 'DESC')->orderBy($orderField, $orderDir)->orderBy('id', 'DESC');
                $dbRows = $dataBuilder->limit($length, $start)->get()->getResultArray();

                $rows = [];
                foreach ($dbRows as $r) {
                    $attachArr = [];
                    if (!empty($r['attachments'])) {
                        $dec = json_decode((string)$r['attachments'], true);
                        if (is_array($dec)) $attachArr = $dec;
                    }
                    $thumb = trim((string)($r['thumbnail'] ?? ''));
                    $coverUrl = '';
                    if ($thumb !== '' && strpos($thumb, 'sane_muanglung.png') === false) {
                        $coverUrl = preg_match('#^https?://#i', $thumb) ? $thumb : base_url(ltrim($thumb, '/'));
                    }
                    $summary = trim(mb_substr(strip_tags((string)($r['content'] ?? '')), 0, 140, 'UTF-8'));
                    if (mb_strlen($summary, 'UTF-8') >= 138) {
                        $summary .= '...';
                    }

                    $rows[] = [
                        'id'           => (string) $r['id'],
                        'title'        => (string) $r['title'],
                        'summary'      => $summary,
                        'category'     => (string) ($r['category'] ?: 'ข่าวประชาสัมพันธ์'),
                        'date_label'   => !empty($r['created_at']) ? date('d/m/Y', strtotime($r['created_at'])) : '-',
                        'views'        => (int) ($r['views_count'] ?? 0),
                        'attach_count' => count($attachArr),
                        'is_featured'  => !empty($r['is_featured']),
                        'is_pinned'    => !empty($r['is_pinned']),
                        'is_prd'       => false,
                        'cover_image'  => $coverUrl,
                        'detail_url'   => base_url('news/detail/' . $r['id']),
                    ];
                }

                return $this->response->setJSON([
                    'draw'            => $draw,
                    'recordsTotal'    => $recordsTotal,
                    'recordsFiltered' => $recordsFiltered,
                    'data'            => $rows,
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'News::datatables DB error: ' . $e->getMessage());
        }

        // 3. Fallback JSON กรณีไม่มี MySQL
        $all = get_site_news(null, ($isFeaturedFilter || $cat === '') ? null : $cat, true, $isFeaturedFilter, true);
        $recordsTotal = count($all);
        if ($searchVal !== '') {
            $qLower = mb_strtolower($searchVal);
            $all = array_values(array_filter($all, function ($item) use ($qLower) {
                return mb_stripos((string)($item['title'] ?? ''), $qLower) !== false
                    || mb_stripos((string)($item['category'] ?? ''), $qLower) !== false
                    || mb_stripos((string)($item['summary'] ?? ''), $qLower) !== false;
            }));
        }
        $recordsFiltered = count($all);
        $slice = array_slice($all, $start, $length);
        $rows = array_map(function ($item) {
            return [
                'id'           => (string) ($item['id'] ?? ''),
                'title'        => (string) ($item['title'] ?? ''),
                'summary'      => (string) ($item['summary'] ?? ''),
                'category'     => (string) ($item['category'] ?? 'ข่าวประชาสัมพันธ์'),
                'date_label'   => !empty($item['created_at']) ? date('d/m/Y', strtotime($item['created_at'])) : '-',
                'views'        => (int) ($item['views'] ?? 0),
                'attach_count' => is_array($item['attachments'] ?? null) ? count($item['attachments']) : 0,
                'is_featured'  => !empty($item['is_featured']),
                'is_prd'       => false,
                'cover_image'  => '',
                'detail_url'   => base_url('news/detail/' . urlencode((string)($item['id'] ?? ''))),
            ];
        }, $slice);

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $rows,
        ]);
    }

    /**
     * หน้าอ่านบทความฉบับเต็ม (Article Detail & Reading Room)
     */
    public function detail($id = null)
    {
        helper('settings');
        if (empty($id)) {
            return redirect()->to(base_url('news'));
        }

        // Check if this is a PRD News item (from NNT or สปชส.พัทลุง)
        if (strpos((string)$id, 'prd-') === 0 || strpos((string)$id, 'ptl-prd-') === 0 || strpos((string)$id, 'ptl-') === 0) {
            $prdNewsList = \App\Libraries\PrdNewsService::getPhatthalungNews(50);
            $foundPrd = null;
            foreach ($prdNewsList as $item) {
                if (
                    $item['id'] === $id 
                    || strval($item['prd_news_id'] ?? '') === str_replace(['ptl-prd-', 'prd-', 'ptl-'], '', $id)
                    || strval($item['id'] ?? '') === 'ptl-prd-' . $id
                    || strval($item['id'] ?? '') === 'prd-' . $id
                ) {
                    $foundPrd = $item;
                    break;
                }
            }
            if ($foundPrd) {
                $recentNews = array_slice($prdNewsList, 0, 4);
                return view('news/detail', [
                    'news'       => $foundPrd,
                    'recentNews' => $recentNews,
                    'pageTitle'  => $foundPrd['title']
                ]);
            }
        }

        // Increment view count in MySQL database and fallback JSON
        $this->incrementViews($id);

        $news = get_news_by_id($id);
        if (!$news) {
            return redirect()->to(base_url('news'))->with('error', 'ไม่พบข่าวสารที่ท่านค้นหา หรือถูกยกเลิกการเผยแพร่ออกไปแล้ว');
        }

        $recentNews = get_site_news(4, null, true);

        return view('news/detail', [
            'news'       => $news,
            'recentNews' => $recentNews,
            'pageTitle'  => $news['title']
        ]);
    }

    private function incrementViews($id)
    {
        // 1. อัปเดตในฐานข้อมูล MySQL ทันที (Single Source of Truth)
        try {
            $db = \Config\Database::connect();
            if ($db->tableExists('news')) {
                $builder = $db->table('news');
                if (is_numeric($id)) {
                    $builder->where('id', (int)$id);
                } else {
                    $builder->where('id', $id)->orWhere('slug', (string)$id);
                }
                $builder->set('views_count', 'views_count + 1', false)->update();
            }
        } catch (\Throwable $t) {
            log_message('error', 'incrementViews MySQL error: ' . $t->getMessage());
        }

        // 2. อัปเดตในไฟล์ site_news.json เพื่อความสอดคล้องกับระบบสำรอง
        $path = $this->getNewsPath();
        if (is_file($path)) {
            $all = json_decode(@file_get_contents($path), true);
            if (is_array($all)) {
                $changed = false;
                foreach ($all as &$item) {
                    if (strval($item['id'] ?? '') === strval($id) || strval($item['slug'] ?? '') === strval($id)) {
                        $item['views'] = isset($item['views']) ? ((int)$item['views'] + 1) : 1;
                        $changed = true;
                        break;
                    }
                }
                if ($changed) {
                    @file_put_contents($path, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                }
            }
        }
    }

    /**
     * ดึงข้อมูลข่าวสาร 1 รายการเป็น JSON เพื่อใช้เปิดหน้าต่างแก้ข่าวบนหน้าบ้าน
     */
    public function getJson($id = null)
    {
        helper('settings');
        $news = get_news_by_id($id);
        if ($news) {
            return $this->respond(['status' => 'success', 'data' => $news]);
        }
        return $this->respond(['status' => 'error', 'message' => 'ไม่พบข้อมูลบทความ']);
    }

    /**
     * บันทึกหรือสร้างข่าวสารใหม่จาก On-Page News Studio (Officer/Admin only)
     */
    public function save()
    {
        if (!session()->get('isLoggedIn')) {
            return $this->respond(['status' => 'error', 'message' => 'กรุณาสู่ระบบเจ้าหน้าที่ก่อนจัดการข้อมูล'], 401);
        }

        $id = $this->request->getPost('id');
        if (empty($id)) {
            $id = 'news-' . time() . '-' . mt_rand(100, 999);
        }

        $title = trim((string)$this->request->getPost('title'));
        $category = trim((string)$this->request->getPost('category'));
        $summary = trim((string)$this->request->getPost('summary'));
        $content = trim((string)$this->request->getPost('content'));
        $coverImage = trim((string)$this->request->getPost('cover_image'));
        
        $isFeatured = !empty($this->request->getPost('is_featured')) && $this->request->getPost('is_featured') !== '0' && $this->request->getPost('is_featured') !== 'false';
        $isPinned = !empty($this->request->getPost('is_pinned')) && $this->request->getPost('is_pinned') !== '0' && $this->request->getPost('is_pinned') !== 'false';
        $isEvent = !empty($this->request->getPost('is_event')) && $this->request->getPost('is_event') !== '0' && $this->request->getPost('is_event') !== 'false';
        $eventStartDate = trim((string)$this->request->getPost('event_start_date'));
        $eventEndDate = trim((string)$this->request->getPost('event_end_date'));
        $eventLocation = trim((string)$this->request->getPost('event_location'));
        $eventCoordinates = trim((string)$this->request->getPost('event_coordinates'));

        // รองรับวันที่จัดกิจกรรมหลายวันแบบไม่ต่อเนื่อง (Multi-Date JSON array)
        $eventDatesRaw = $this->request->getPost('event_dates');
        $eventDates = [];
        if ($isEvent && !empty($eventDatesRaw)) {
            $decodedDates = is_array($eventDatesRaw) ? $eventDatesRaw : json_decode((string)$eventDatesRaw, true);
            if (is_array($decodedDates)) {
                foreach ($decodedDates as $d) {
                    $d = trim((string)$d);
                    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                        $eventDates[] = $d;
                    }
                }
                $eventDates = array_values(array_unique($eventDates));
                sort($eventDates);
            }
        }
        if ($isEvent && !empty($eventDates)) {
            $eventStartDate = $eventDates[0];
            $eventEndDate = $eventDates[count($eventDates) - 1];
        }
        
        $imagesGalleryRaw = $this->request->getPost('images_gallery');
        $imagesGallery = [];
        if (!empty($imagesGalleryRaw)) {
            $imagesGallery = is_array($imagesGalleryRaw) ? $imagesGalleryRaw : json_decode($imagesGalleryRaw, true);
            if (!is_array($imagesGallery)) {
                $imagesGallery = [$imagesGalleryRaw];
            }
        }

        $attachmentsRaw = $this->request->getPost('attachments');
        $attachments = [];
        if (!empty($attachmentsRaw)) {
            $attachments = is_array($attachmentsRaw) ? $attachmentsRaw : json_decode($attachmentsRaw, true);
            if (!is_array($attachments)) {
                $attachments = [];
            }
        }

        if (empty($title) || empty($content)) {
            return $this->respond(['status' => 'error', 'message' => 'กรุณากรอกหัวข้อข่าวและเนื้อหาให้ครบถ้วน']);
        }

        helper('settings');
        $allNews = get_site_news(null, null, false);
        
        $foundIndex = -1;
        foreach ($allNews as $idx => $item) {
            if (strval($item['id']) === strval($id)) {
                $foundIndex = $idx;
                break;
            }
        }

        $now = date('Y-m-d H:i:s');
        $newEntry = [
            'id' => $id,
            'title' => $title,
            'category' => !empty($category) ? $category : 'ประกาศราชการ / แจ้งเตือน',
            'summary' => !empty($summary) ? $summary : mb_substr(strip_tags($content), 0, 160, 'UTF-8') . '...',
            'content' => $content,
            'cover_image' => !empty($coverImage) ? $coverImage : (!empty($imagesGallery[0]) ? $imagesGallery[0] : 'assets/images/slider/sane_muanglung.png'),
            'cover_fit' => trim((string)$this->request->getPost('cover_fit')) ?: 'cover',
            'is_featured' => $isFeatured,
            'is_pinned' => $isPinned,
            'is_event' => $isEvent,
            'event_start_date' => $isEvent ? ($eventStartDate ?: date('Y-m-d')) : '',
            'event_end_date' => $isEvent ? ($eventEndDate ?: ($eventStartDate ?: date('Y-m-d'))) : '',
            'event_dates' => $isEvent ? $eventDates : [],
            'event_location' => $isEvent ? $eventLocation : '',
            'event_coordinates' => $isEvent ? $eventCoordinates : '',
            'images_gallery' => $imagesGallery,
            'attachments' => $attachments,
            'views' => ($foundIndex >= 0 && isset($allNews[$foundIndex]['views'])) ? (int)$allNews[$foundIndex]['views'] : 1,
            'created_at' => ($foundIndex >= 0 && isset($allNews[$foundIndex]['created_at'])) ? $allNews[$foundIndex]['created_at'] : $now,
            'updated_at' => $now,
            'active' => true
        ];

        if ($foundIndex >= 0) {
            $allNews[$foundIndex] = $newEntry;
        } else {
            array_unshift($allNews, $newEntry);
        }

        $path = $this->getNewsPath();
        $writableDir = dirname($path);

        // 1. สำรองข้อมูล backup เสมอก่อนบันทึก เพื่อป้องกันไฟล์สูญหาย
        if (file_exists($path)) {
            $backupPath = $writableDir . DIRECTORY_SEPARATOR . 'site_news.backup.json';
            @copy($path, $backupPath);
        }

        // 2. บันทึกลง MySQL Database ตาราง news เป็นหลัก (Primary Source of Truth)
        $dbError = null;
        $insertedDbId = null;
        try {
            $db = \Config\Database::connect();
            
            // ตรวจสอบและสร้างตาราง news อัตโนมัติหากบนโฮสต์ยังไม่ได้สร้าง
            if (!$db->tableExists('news')) {
                $db->query("CREATE TABLE IF NOT EXISTS `news` (
                  `id` int unsigned NOT NULL AUTO_INCREMENT,
                  `title` varchar(255) NOT NULL,
                  `slug` varchar(255) NOT NULL,
                  `category` varchar(100) NOT NULL DEFAULT 'ข่าวประชาสัมพันธ์',
                  `content` longtext NOT NULL,
                  `thumbnail` varchar(255) DEFAULT NULL,
                  `cover_fit` varchar(50) DEFAULT 'cover',
                  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
                  `is_event` tinyint(1) NOT NULL DEFAULT '0',
                  `event_start_date` varchar(50) DEFAULT NULL,
                  `event_end_date` varchar(50) DEFAULT NULL,
                  `event_location` varchar(255) DEFAULT NULL,
                  `event_coordinates` varchar(255) DEFAULT NULL,
                  `images_gallery` longtext,
                  `attachments` longtext,
                  `status` enum('draft','published','archived') NOT NULL DEFAULT 'published',
                  `views_count` int NOT NULL DEFAULT '0',
                  `author_id` int unsigned DEFAULT NULL,
                  `created_at` datetime DEFAULT NULL,
                  `updated_at` datetime DEFAULT NULL,
                  PRIMARY KEY (`id`),
                  KEY `idx_slug` (`slug`),
                  KEY `idx_category` (`category`),
                  KEY `idx_featured` (`is_featured`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
            }

            if ($db->tableExists('news')) {
                // ตรวจสอบและเพิ่มคอลัมน์ is_featured และ is_pinned อัตโนมัติหากยังไม่มี
                if (!$db->fieldExists('is_featured', 'news')) {
                    try {
                        $db->query("ALTER TABLE `news` ADD COLUMN `is_featured` TINYINT(1) NOT NULL DEFAULT 0 AFTER `cover_fit`");
                    } catch (\Throwable $colErr) {}
                }
                if (!$db->fieldExists('is_pinned', 'news')) {
                    try {
                        $db->query("ALTER TABLE `news` ADD COLUMN `is_pinned` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_featured`");
                    } catch (\Throwable $colErr) {}
                }
                // ตรวจสอบและเพิ่มคอลัมน์ event_dates (รองรับกิจกรรมหลายวันไม่ต่อเนื่อง) อัตโนมัติหากยังไม่มี
                if (!$db->fieldExists('event_dates', 'news')) {
                    try {
                        $db->query("ALTER TABLE `news` ADD COLUMN `event_dates` TEXT NULL AFTER `event_end_date`");
                    } catch (\Throwable $colErr) {}
                }

                // ตรวจสอบรายการเดิมด้วย ID (ถ้าเป็นตัวเลข) หรือค้นหาจากชื่อหัวข้อ
                $existingDb = null;
                if (is_numeric($id)) {
                    $existingDb = $db->table('news')->where('id', (int)$id)->get()->getRowArray();
                }
                if (!$existingDb) {
                    $existingDb = $db->table('news')->where('title', $title)->get()->getRowArray();
                }

                // สร้าง slug ที่ปลอดภัยและไม่ซ้ำ
                $baseSlug = function_exists('url_title') ? url_title($title, '-', true) : '';
                if (empty($baseSlug) || mb_strlen($baseSlug) < 2) {
                    $baseSlug = 'news-' . time();
                }
                $baseSlug = mb_substr($baseSlug, 0, 240);
                $slug = $baseSlug;

                $slugQuery = $db->table('news')->where('slug', $slug);
                if ($existingDb) {
                    $slugQuery->where('id !=', $existingDb['id']);
                }
                if ($slugQuery->countAllResults() > 0) {
                    $slug = $baseSlug . '-' . mt_rand(100, 999);
                }

                $authorId = session()->get('user_id') ?? session()->get('id') ?? null;
                $dbData = [
                    'title'             => mb_substr($title, 0, 255),
                    'slug'              => mb_substr($slug, 0, 255),
                    'category'          => mb_substr(!empty($category) ? $category : 'ข่าวประชาสัมพันธ์', 0, 100),
                    'content'           => $content,
                    'thumbnail'         => mb_substr(!empty($coverImage) ? $coverImage : 'assets/images/slider/sane_muanglung.png', 0, 255),
                    'cover_fit'         => trim((string)$this->request->getPost('cover_fit')) ?: 'cover',
                    'is_featured'       => $isFeatured ? 1 : 0,
                    'is_pinned'         => $isPinned ? 1 : 0,
                    'is_event'          => $isEvent ? 1 : 0,
                    'event_start_date'  => $isEvent ? ($eventStartDate ?: date('Y-m-d')) : null,
                    'event_end_date'    => $isEvent ? ($eventEndDate ?: null) : null,
                    'event_dates'       => ($isEvent && !empty($eventDates)) ? json_encode($eventDates, JSON_UNESCAPED_UNICODE) : null,
                    'event_location'    => $isEvent ? $eventLocation : null,
                    'event_coordinates' => $isEvent ? $eventCoordinates : null,
                    'images_gallery'    => !empty($imagesGallery) ? json_encode($imagesGallery, JSON_UNESCAPED_UNICODE) : null,
                    'attachments'       => !empty($attachments) ? json_encode($attachments, JSON_UNESCAPED_UNICODE) : null,
                    'status'            => 'published',
                    'views_count'       => $existingDb ? (int)($existingDb['views_count'] ?? 1) : (($foundIndex >= 0 && isset($allNews[$foundIndex]['views'])) ? (int)$allNews[$foundIndex]['views'] : 1),
                    'author_id'         => is_numeric($authorId) ? (int)$authorId : null,
                    'updated_at'        => $now,
                ];

                if ($existingDb) {
                    $db->table('news')->where('id', $existingDb['id'])->update($dbData);
                    $insertedDbId = $existingDb['id'];
                } else {
                    $dbData['created_at'] = $now;
                    $db->table('news')->insert($dbData);
                    $insertedDbId = $db->insertID();
                }

                if ($insertedDbId) {
                    $newEntry['id'] = $insertedDbId;
                    if ($foundIndex >= 0) {
                        $allNews[$foundIndex]['id'] = $insertedDbId;
                    } else {
                        $allNews[0]['id'] = $insertedDbId;
                    }
                }
            }
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
            log_message('error', 'Dual-sync news to DB error: ' . $e->getMessage());
        }

        // 3. บันทึกลง JSON เป็นแคชสำรอง
        @file_put_contents($path, json_encode(array_values($allNews), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $msg = 'บันทึกข่าวสารประชาสัมพันธ์เรียบร้อยแล้ว';
        if ($insertedDbId) {
            $msg .= " (บันทึกลงฐานข้อมูล MySQL ตาราง news [ID: {$insertedDbId}] เรียบร้อย)";
        }
        if ($dbError) {
            $msg .= " (หมายเหตุ: บันทึกไฟล์สำเร็จ แต่ฐานข้อมูล MySQL แจ้งเตือน: {$dbError})";
        }

        return $this->respond([
            'status'  => 'success',
            'message' => $msg,
            'data'    => $newEntry
        ]);
    }

    /**
     * ลบข่าวสาร (Officer/Admin only)
     */
    public function delete($id = null)
    {
        if (!session()->get('isLoggedIn')) {
            return $this->respond(['status' => 'error', 'message' => 'ไม่มีสิทธิ์เข้าถึง'], 401);
        }

        if (empty($id)) {
            $id = $this->request->getPost('id');
        }

        helper('settings');
        $allNews = get_site_news(null, null, false);
        $newNews = [];
        $deleted = false;
        $deletedTitle = '';

        foreach ($allNews as $item) {
            if (strval($item['id']) !== strval($id)) {
                $newNews[] = $item;
            } else {
                $deleted = true;
                $deletedTitle = $item['title'] ?? '';
            }
        }

        if ($deleted || is_numeric($id)) {
            $path = $this->getNewsPath();
            @file_put_contents($path, json_encode(array_values($newNews), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            // ลบจาก DB
            try {
                $db = \Config\Database::connect();
                if ($db->tableExists('news')) {
                    if (is_numeric($id)) {
                        $db->table('news')->where('id', (int)$id)->delete();
                    } elseif (!empty($deletedTitle)) {
                        $db->table('news')->where('title', $deletedTitle)->delete();
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'Delete news from DB error: ' . $e->getMessage());
            }

            return $this->respond(['status' => 'success', 'message' => 'ลบรายการข่าวเรียบร้อยแล้ว']);
        }

        return $this->respond(['status' => 'error', 'message' => 'ไม่พบรายการที่ต้องการลบ']);
    }

    /**
     * สลับสถานะหัวข้อเด่นหน้าหลัก (Toggle Featured Topic on Homepage) (Officer/Admin only)
     */
    public function toggleFeatured($id = null)
    {
        if (!session()->get('isLoggedIn')) {
            return $this->respond(['status' => 'error', 'message' => 'ไม่มีสิทธิ์เข้าถึง กรุณาเข้าสู่ระบบก่อน'], 401);
        }

        if (empty($id)) {
            $id = $this->request->getPost('id');
        }

        if (empty($id)) {
            return $this->respond(['status' => 'error', 'message' => 'ไม่ระบุรหัสข่าว']);
        }

        helper('settings');
        $allNews = get_site_news(null, null, false);
        $found = false;
        $newFeaturedState = false;
        $newsTitle = '';

        foreach ($allNews as &$item) {
            if (strval($item['id']) === strval($id) || (!empty($item['slug']) && $item['slug'] === strval($id))) {
                $item['is_featured'] = empty($item['is_featured']);
                $newFeaturedState = (bool)$item['is_featured'];
                $newsTitle = $item['title'] ?? '';
                $found = true;
                break;
            }
        }
        unset($item);

        if (!$found) {
            return $this->respond(['status' => 'error', 'message' => 'ไม่พบข้อมูลข่าวที่ระบุ']);
        }

        // Save to JSON
        $path = $this->getNewsPath();
        @file_put_contents($path, json_encode(array_values($allNews), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // Update in MySQL
        try {
            $db = \Config\Database::connect();
            if ($db->tableExists('news')) {
                if (!$db->fieldExists('is_featured', 'news')) {
                    try {
                        $db->query("ALTER TABLE `news` ADD COLUMN `is_featured` TINYINT(1) NOT NULL DEFAULT 0 AFTER `cover_fit`");
                    } catch (\Throwable $colErr) {}
                }
                $updateVal = $newFeaturedState ? 1 : 0;
                if (is_numeric($id)) {
                    $db->table('news')->where('id', (int)$id)->update(['is_featured' => $updateVal]);
                } else {
                    $db->table('news')->where('slug', $id)->orWhere('title', $newsTitle)->update(['is_featured' => $updateVal]);
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'toggleFeatured DB error: ' . $e->getMessage());
        }

        $msg = $newFeaturedState 
            ? "ตั้งค่าเป็น 'หัวข้อเด่นหน้าหลัก' สำเร็จ ⭐" 
            : "ยกเลิกการเป็นหัวข้อเด่นหน้าหลักแล้ว";

        return $this->respond([
            'status'      => 'success',
            'is_featured' => $newFeaturedState,
            'message'     => $msg
        ]);
    }

    /**
     * สลับสถานะ "ปักหมุดบทความ" (Pinned — อยู่บนสุดเสมอ ไม่ตกหน้า)
     * POST /news/toggle-pin หรือ /news/toggle-pin/(:any)
     */
    public function togglePin($id = null)
    {
        if (!session()->get('isLoggedIn')) {
            return $this->respond(['status' => 'error', 'message' => 'กรุณาเข้าสู่ระบบเจ้าหน้าที่ก่อนดำเนินการ'], 401);
        }

        $id = $id ?: trim((string) $this->request->getPost('id'));
        if ($id === '') {
            return $this->respond(['status' => 'error', 'message' => 'ไม่พบรหัสบทความ'], 400);
        }

        $newPinnedState = false;
        try {
            $db = \Config\Database::connect();
            if ($db->tableExists('news')) {
                if (!$db->fieldExists('is_pinned', 'news')) {
                    try {
                        $db->query("ALTER TABLE `news` ADD COLUMN `is_pinned` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_featured`");
                    } catch (\Throwable $colErr) {}
                }
                $row = is_numeric($id)
                    ? $db->table('news')->where('id', (int)$id)->get()->getRowArray()
                    : $db->table('news')->where('slug', $id)->get()->getRowArray();

                if (!$row) {
                    return $this->respond(['status' => 'error', 'message' => 'ไม่พบบทความในระบบ'], 404);
                }
                $newPinnedState = empty($row['is_pinned']);
                $db->table('news')->where('id', (int)$row['id'])->update(['is_pinned' => $newPinnedState ? 1 : 0]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'togglePin DB error: ' . $e->getMessage());
            return $this->respond(['status' => 'error', 'message' => 'ไม่สามารถอัปเดตสถานะปักหมุดได้'], 500);
        }

        $msg = $newPinnedState
            ? '📌 ปักหมุดบทความไว้ด้านบนสุดเรียบร้อยแล้ว (จะไม่ตกไปด้านล่าง)'
            : 'ยกเลิกการปักหมุดบทความเรียบร้อยแล้ว';

        return $this->respond([
            'status'    => 'success',
            'is_pinned' => $newPinnedState,
            'message'   => $msg
        ]);
    }

    /**
     * API สำหรับอัปโหลดภาพ (Image Upload to public/uploads/news/)
     */
    public function uploadImage()
    {
        if (!session()->get('isLoggedIn')) {
            return $this->respond(['status' => 'error', 'message' => 'กรุณาสู่ระบบก่อนอัปโหลด'], 401);
        }

        $file = $this->request->getFile('image');
        if (!$file || !$file->isValid()) {
            return $this->respond(['status' => 'error', 'message' => 'ไฟล์รูปภาพไม่ถูกต้อง หรือขนาดใหญ่เกินไป']);
        }

        // Validate extensions
        $ext = strtolower($file->getExtension());
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($ext, $allowed)) {
            return $this->respond(['status' => 'error', 'message' => 'อนุญาตเฉพาะไฟล์ภาพนามสกุล jpg, png, webp, gif เท่านั้น']);
        }

        $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'news';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        $newName = 'news_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
        if ($file->move($uploadDir, $newName)) {
            $relPath = 'uploads/news/' . $newName;
            $fullUrl = base_url($relPath);
            return $this->respond([
                'status' => 'success',
                'message' => 'อัปโหลดภาพเสร็จสิ้น',
                'path' => $relPath,
                'url' => $fullUrl
            ]);
        }

        return $this->respond(['status' => 'error', 'message' => 'ไม่สามารถบันทึกภาพในเซิร์ฟเวอร์ได้']);
    }

    /**
     * API สำหรับอัปโหลดไฟล์เอกสาร (Document Upload to public/uploads/docs/)
     */
    public function uploadDoc()
    {
        if (!session()->get('isLoggedIn')) {
            return $this->respond(['status' => 'error', 'message' => 'กรุณาสู่ระบบก่อนอัปโหลด'], 401);
        }

        $file = $this->request->getFile('document');
        if (!$file || !$file->isValid()) {
            return $this->respond(['status' => 'error', 'message' => 'ไฟล์เอกสารไม่ถูกต้อง หรือขนาดเกินจำกัด']);
        }

        $ext = strtolower($file->getExtension());
        $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', 'txt'];
        if (!in_array($ext, $allowed)) {
            return $this->respond(['status' => 'error', 'message' => 'อนุญาตเฉพาะไฟล์ PDF, Word, Excel, PowerPoint และ Zip เท่านั้น']);
        }

        $sizeKB = round($file->getSizeByUnit('kb'), 1);
        $sizeStr = $sizeKB > 1024 ? round($sizeKB / 1024, 2) . ' MB' : $sizeKB . ' KB';
        $originalName = $file->getClientName();

        $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'docs';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        $newName = 'doc_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
        if ($file->move($uploadDir, $newName)) {
            $relPath = 'uploads/docs/' . $newName;
            $fullUrl = base_url($relPath);
            
            // Map icon by extension
            $icon = 'fa-solid fa-file';
            if ($ext === 'pdf') $icon = 'fa-solid fa-file-pdf text-danger';
            elseif (in_array($ext, ['doc', 'docx'])) $icon = 'fa-solid fa-file-word text-primary';
            elseif (in_array($ext, ['xls', 'xlsx'])) $icon = 'fa-solid fa-file-excel text-success';
            elseif (in_array($ext, ['zip', 'rar'])) $icon = 'fa-solid fa-file-zipper text-warning';

            return $this->respond([
                'status' => 'success',
                'message' => 'อัปโหลดไฟล์เอกสารเสร็จสิ้น',
                'file_name' => $originalName,
                'path' => $relPath,
                'url' => $fullUrl,
                'size' => $sizeStr,
                'ext' => strtoupper($ext),
                'icon_class' => $icon
            ]);
        }

        return $this->respond(['status' => 'error', 'message' => 'ไม่สามารถบันทึกเอกสารในเซิร์ฟเวอร์ได้']);
    }

    /**
     * บันทึกหรือเพิ่มหมวดหมู่ข่าวใหม่
     */
    public function saveCategory()
    {
        if (!session()->get('isLoggedIn')) {
            return $this->respond(['status' => 'error', 'message' => 'กรุณาเข้าสู่ระบบก่อนดำเนินการ'], 401);
        }

        helper('settings');
        if (!function_exists('is_super_admin') || !is_super_admin()) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'ขออภัย เฉพาะผู้ดูแลระบบสูงสุด (Super Admin) เท่านั้นที่มีสิทธิ์เพิ่มหมวดหมู่ใหม่'
            ], 403);
        }

        $newCategory = trim((string)$this->request->getPost('category_name'));
        if (empty($newCategory)) {
            return $this->respond(['status' => 'error', 'message' => 'กรุณาระบุชื่อหมวดหมู่ที่ต้องการสร้าง'], 400);
        }

        $cats = get_news_categories();

        if (!in_array($newCategory, $cats, true)) {
            $cats[] = $newCategory;
            @file_put_contents($this->getCategoriesPath(), json_encode(array_values($cats), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        return $this->respond([
            'status'     => 'success',
            'message'    => 'เพิ่มหมวดหมู่ใหม่เรียบร้อยแล้ว',
            'category'   => $newCategory,
            'categories' => $cats
        ]);
    }

    /**
     * ปรับสัดส่วนขนาดภาพหน้าปก (Cover Image Resizer & Fit Optimizer via GD)
     */
    public function resizeCover()
    {
        if (!session()->get('isLoggedIn')) {
            return $this->respond(['status' => 'error', 'message' => 'กรุณาสู่ระบบก่อนจัดการภาพ'], 401);
        }

        $imagePath = trim((string)$this->request->getPost('image_path'));
        $mode = trim((string)$this->request->getPost('mode')) ?: '16_9';

        if (empty($imagePath)) {
            return $this->respond(['status' => 'error', 'message' => 'ไม่พบข้อมูลเส้นทางรูปภาพ']);
        }

        // Clean base_url if present to find local file
        $baseUrl = rtrim(base_url(), '/') . '/';
        $relPath = (strpos($imagePath, $baseUrl) === 0) ? substr($imagePath, strlen($baseUrl)) : $imagePath;
        $relPath = ltrim($relPath, '/');

        if ((strpos($relPath, 'http://') === 0) || (strpos($relPath, 'https://') === 0)) {
            return $this->respond(['status' => 'error', 'message' => 'ไม่สามารถปรับขนาดภาพจากเซิร์ฟเวอร์ภายนอกได้ กรุณาอัปโหลดภาพเข้าสู่ระบบก่อน']);
        }

        $fullPath = FCPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relPath);
        if (!file_exists($fullPath)) {
            return $this->respond(['status' => 'error', 'message' => 'ไม่พบไฟล์รูปภาพในระบบ: ' . esc($relPath)]);
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            return $this->respond(['status' => 'error', 'message' => 'รองรับเฉพาะไฟล์รูปภาพ (jpg, png, webp)']);
        }

        $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'news';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        $newName = 'cover_fit_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
        $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $newName;

        try {
            $image = \Config\Services::image();
            $handler = $image->withFile($fullPath);

            if ($mode === '16_9') {
                $handler->fit(1280, 720, 'center');
            } elseif ($mode === '4_3') {
                $handler->fit(1024, 768, 'center');
            } elseif ($mode === '1_1') {
                $handler->fit(800, 800, 'center');
            } elseif ($mode === 'optimize') {
                $handler->resize(1280, 1280, true, 'auto');
            } else {
                $handler->fit(1280, 720, 'center');
            }

            $handler->save($targetPath);
            $newRelPath = 'uploads/news/' . $newName;

            return $this->respond([
                'status' => 'success',
                'message' => 'ปรับมิติสัดส่วนภาพหน้าปกเรียบร้อยแล้ว!',
                'path' => $newRelPath,
                'url' => base_url($newRelPath),
                'mode' => $mode
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => 'error', 'message' => 'ไม่สามารถประมวลผลกราฟิกได้: ' . $e->getMessage()]);
        }
    }

    /**
     * ทดสอบสถานะการเชื่อมต่อฐานข้อมูลตาราง news (Diagnostic endpoint)
     * เข้าดูได้ที่: URL_เว็บ/news/test-db หรือ /news/testDb
     */
    public function testDb()
    {
        if (!session()->get('isLoggedIn')) {
            return $this->respond(['status' => 'error', 'message' => 'ต้องเข้าสู่ระบบเจ้าหน้าที่ก่อนดำเนินการ (Unauthorized)'], 401);
        }

        try {
            $db = \Config\Database::connect();
            $dbName = $db->getDatabase();
            $hasTable = $db->tableExists('news');
            $count = $hasTable ? $db->table('news')->countAllResults() : 0;
            $sample = $hasTable ? $db->table('news')->limit(5)->get()->getResultArray() : [];

            return $this->respond([
                'status'             => 'success',
                'database_name'      => $dbName,
                'table_news_exists'  => $hasTable,
                'total_rows_in_news' => $count,
                'sample_news'        => $sample,
                'server_host'        => $_SERVER['HTTP_HOST'] ?? '',
                'php_version'        => PHP_VERSION,
            ]);
        } catch (\Throwable $e) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'DB Connection Failed: ' . $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine()
            ], 500);
        }
    }

    /**
     * ปุ่มนำเข้า/ซิงค์ข่าวสารจากไฟล์ JSON เข้าสู่ตาราง news ใน MySQL 100%
     * เข้าเรียกใช้งานได้ที่: URL_เว็บ/news/sync-db หรือ /news/syncDb
     */
    public function syncDb()
    {
        if (!session()->get('isLoggedIn')) {
            return $this->respond(['status' => 'error', 'message' => 'ต้องเข้าสู่ระบบเจ้าหน้าที่ก่อนดำเนินการ (Unauthorized)'], 401);
        }

        try {
            $db = \Config\Database::connect();
            if (!$db->tableExists('news')) {
                $db->query("CREATE TABLE IF NOT EXISTS `news` (
                  `id` int unsigned NOT NULL AUTO_INCREMENT,
                  `title` varchar(255) NOT NULL,
                  `slug` varchar(255) NOT NULL,
                  `category` varchar(100) NOT NULL DEFAULT 'ข่าวประชาสัมพันธ์',
                  `content` longtext NOT NULL,
                  `thumbnail` varchar(255) DEFAULT NULL,
                  `status` enum('draft','published','archived') NOT NULL DEFAULT 'published',
                  `views_count` int NOT NULL DEFAULT '0',
                  `author_id` int unsigned DEFAULT NULL,
                  `created_at` datetime DEFAULT NULL,
                  `updated_at` datetime DEFAULT NULL,
                  PRIMARY KEY (`id`),
                  KEY `idx_slug` (`slug`),
                  KEY `idx_category` (`category`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
            }

            $path = $this->getNewsPath();
            $items = file_exists($path) ? json_decode(file_get_contents($path), true) : [];
            if (!is_array($items) || empty($items)) {
                return $this->respond(['status' => 'info', 'message' => 'ไม่พบข้อมูลข่าวสารใน site_news.json สำหรับนำเข้า']);
            }

            $inserted = 0;
            $updated = 0;
            $errors = [];

            foreach ($items as $item) {
                if (empty($item['title'])) continue;
                try {
                    $existing = $db->table('news')->where('title', $item['title'])->get()->getRowArray();
                    $slug = function_exists('url_title') ? url_title($item['title'], '-', true) : '';
                    if (empty($slug) || mb_strlen($slug) < 2) {
                        $slug = 'news-' . time() . '-' . mt_rand(10, 99);
                    }
                    $slug = mb_substr($slug, 0, 240);

                    $data = [
                        'title'             => mb_substr($item['title'], 0, 255),
                        'slug'              => $slug,
                        'category'          => mb_substr(!empty($item['category']) ? $item['category'] : 'ข่าวประชาสัมพันธ์', 0, 100),
                        'content'           => $item['content'] ?? '',
                        'thumbnail'         => mb_substr(!empty($item['cover_image']) ? $item['cover_image'] : 'assets/images/slider/sane_muanglung.png', 0, 255),
                        'cover_fit'         => $item['cover_fit'] ?? 'cover',
                        'is_event'          => !empty($item['is_event']) ? 1 : 0,
                        'event_start_date'  => !empty($item['event_start_date']) ? $item['event_start_date'] : null,
                        'event_end_date'    => !empty($item['event_end_date']) ? $item['event_end_date'] : null,
                        'event_location'    => !empty($item['event_location']) ? $item['event_location'] : null,
                        'event_coordinates' => !empty($item['event_coordinates']) ? $item['event_coordinates'] : null,
                        'images_gallery'    => !empty($item['images_gallery']) ? json_encode($item['images_gallery'], JSON_UNESCAPED_UNICODE) : null,
                        'attachments'       => !empty($item['attachments']) ? json_encode($item['attachments'], JSON_UNESCAPED_UNICODE) : null,
                        'status'            => 'published',
                        'views_count'       => (int)($item['views'] ?? 0),
                        'updated_at'        => $item['updated_at'] ?? date('Y-m-d H:i:s'),
                    ];

                    if ($existing) {
                        $db->table('news')->where('id', $existing['id'])->update($data);
                        $updated++;
                    } else {
                        $data['created_at'] = $item['created_at'] ?? date('Y-m-d H:i:s');
                        $db->table('news')->insert($data);
                        $inserted++;
                    }
                } catch (\Throwable $e) {
                    $errors[] = $item['title'] . ': ' . $e->getMessage();
                }
            }

            $totalInDb = $db->table('news')->countAllResults();

            return $this->respond([
                'status'      => 'success',
                'message'     => "นำเข้าข่าวสารเข้าตาราง news ใน MySQL สำเร็จ! (เพิ่มใหม่: {$inserted}, อัปเดต: {$updated}, รวมทั้งสิ้น: {$totalInDb} รายการ)",
                'inserted'    => $inserted,
                'updated'     => $updated,
                'total_in_db' => $totalInDb,
                'errors'      => $errors
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => 'error', 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()], 500);
        }
    }
}
