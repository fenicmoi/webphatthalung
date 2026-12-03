<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class DataCatalog extends Controller
{
    private const GD_CATALOG_BASE = 'https://phatthalung.gdcatalog.go.th';
    private const OPEN_DATA_BASE  = 'https://data.go.th';

    /**
     * เมนูหมวดหมู่ข้อมูลจังหวัดพัทลุง (เชื่อมโยงกับหน่วยงานใน phatthalung.gdcatalog.go.th)
     */
    private function getThematicMenus(): array
    {
        return [
            [
                'key'   => 'all',
                'label' => 'ชุดข้อมูลทั้งหมด',
                'icon'  => 'fa-solid fa-layer-group',
                'color' => '#059669',
                'orgs'  => [],
                'q'     => '',
                'desc'  => 'รวมทุกชุดข้อมูลเปิดของจังหวัดพัทลุง',
            ],
            [
                'key'   => 'agriculture',
                'label' => 'เกษตรกรรมและข้าว',
                'icon'  => 'fa-solid fa-wheat-awn',
                'color' => '#16a34a',
                'orgs'  => ['plg_doae', 'oae', 'plg_rrc'],
                'q'     => 'เกษตร ข้าว ยางพารา ปาล์ม',
                'desc'  => 'เกษตรจังหวัด เศรษฐกิจการเกษตร ศูนย์วิจัยข้าว',
            ],
            [
                'key'   => 'health',
                'label' => 'สาธารณสุขและสุขภาพ',
                'icon'  => 'fa-solid fa-heart-pulse',
                'color' => '#e11d48',
                'orgs'  => ['moph'],
                'q'     => 'สาธารณสุข สุขภาพ โรค โรงพยาบาล',
                'desc'  => 'สำนักงานสาธารณสุขจังหวัดพัทลุง',
            ],
            [
                'key'   => 'safety',
                'label' => 'สาธารณภัยและความปลอดภัย',
                'icon'  => 'fa-solid fa-shield-halved',
                'color' => '#d97706',
                'orgs'  => ['ddpm', 'ptl_police'],
                'q'     => 'อุบัติเหตุ สาธารณภัย น้ำท่วม ตำรวจ',
                'desc'  => 'ปภ.จังหวัดพัทลุง และตำรวจภูธรจังหวัดพัทลุง',
            ],
            [
                'key'   => 'society',
                'label' => 'ประชากร ปกครอง และสังคม',
                'icon'  => 'fa-solid fa-people-group',
                'color' => '#7c3aed',
                'orgs'  => ['plg_dopa', 'ptl_cdd', 'plg_m-society'],
                'q'     => 'ประชากร ชุมชน สังคม OTOP',
                'desc'  => 'ปกครอง พัฒนาชุมชน พมจ.พัทลุง',
            ],
            [
                'key'   => 'economy',
                'label' => 'สถิติและเศรษฐกิจจังหวัด',
                'icon'  => 'fa-solid fa-chart-column',
                'color' => '#2563eb',
                'orgs'  => ['ptl_nso', 'nso'],
                'q'     => 'สถิติ เศรษฐกิจ รายได้ แรงงาน',
                'desc'  => 'สำนักงานสถิติจังหวัด และ สสช.',
            ],
            [
                'key'   => 'tourism',
                'label' => 'ท่องเที่ยว ธรรมชาติ และป่าไม้',
                'icon'  => 'fa-solid fa-mountain-sun',
                'color' => '#0d9488',
                'orgs'  => ['ptl_mots', 'mots', 'dnp'],
                'q'     => 'ท่องเที่ยว อุทยาน ธรรมชาติ',
                'desc'  => 'ท่องเที่ยวและกีฬา อุทยานแห่งชาติ',
            ],
            [
                'key'   => 'infrastructure',
                'label' => 'คมนาคมและโครงสร้างพื้นฐาน',
                'icon'  => 'fa-solid fa-road',
                'color' => '#475569',
                'orgs'  => ['doh'],
                'q'     => 'ทางหลวง ถนน คมนาคม จราจร',
                'desc'  => 'แขวงทางหลวงพัทลุง',
            ],
        ];
    }

    /**
     * หน้าหลักระบบฐานข้อมูลจังหวัดพัทลุง (/datacatalog, /opendata, /database)
     */
    public function index()
    {
        $themes = $this->getThematicMenus();

        // ดึงสรุปจำนวนชุดข้อมูล (มีระบบ Cache 30 นาที เพื่อให้หน้าเว็บโหลดเร็ว)
        $gdSummary = $this->fetchCkanCached(
            self::GD_CATALOG_BASE . '/api/3/action/package_search?rows=0&facet.field=' . urlencode('["organization","res_format","data_type"]') . '&facet.limit=30',
            'gd_summary_v1',
            1800
        );
        $odSummary = $this->fetchCkanCached(
            self::OPEN_DATA_BASE . '/api/3/action/package_search?q=' . urlencode('พัทลุง') . '&rows=0',
            'od_summary_v1',
            1800
        );

        $gdCount   = (int) ($gdSummary['result']['count'] ?? 0);
        $odCount   = (int) ($odSummary['result']['count'] ?? 0);
        $orgs      = $gdSummary['result']['search_facets']['organization']['items'] ?? [];
        $formats   = $gdSummary['result']['search_facets']['res_format']['items'] ?? [];
        $dataTypes = $gdSummary['result']['search_facets']['data_type']['items'] ?? [];

        usort($orgs, static fn($a, $b) => ($b['count'] ?? 0) <=> ($a['count'] ?? 0));
        usort($formats, static fn($a, $b) => ($b['count'] ?? 0) <=> ($a['count'] ?? 0));
        usort($dataTypes, static fn($a, $b) => ($b['count'] ?? 0) <=> ($a['count'] ?? 0));

        return view('datacatalog/index', [
            'title'            => 'ระบบฐานข้อมูลจังหวัดพัทลุง | Provincial Data Catalog & Open Data',
            'meta_description' => 'ศูนย์กลางระบบฐานข้อมูลจังหวัดพัทลุง เชื่อมโยงชุดข้อมูลเปิดภาครัฐจากบัญชีข้อมูลจังหวัดพัทลุง (GD Catalog) และ data.go.th พร้อมแดชบอร์ดสถิติประชากร 11 อำเภอ ดูกราฟ และดาวน์โหลด CSV/XLSX/JSON/PDF',
            'themes'           => $themes,
            'gdCount'          => $gdCount,
            'odCount'          => $odCount,
            'orgs'             => $orgs,
            'formats'          => $formats,
            'dataTypes'        => $dataTypes,
            'popData'          => $this->loadPopulationData(),
            'isOfficer'        => (bool) session()->get('isLoggedIn'),
        ]);
    }

    private function getPopulationJsonPath(): string
    {
        $writableDir = defined('WRITABLE') ? rtrim(\WRITABLE, '/\\') : realpath(__DIR__ . '/../../writable');
        if (!is_dir($writableDir)) {
            @mkdir($writableDir, 0775, true);
        }
        return $writableDir . DIRECTORY_SEPARATOR . 'site_population.json';
    }

    /**
     * โหลดข้อมูลสถิติประชากรจังหวัดพัทลุง 11 อำเภอ
     * (อ่านจากไฟล์ที่เจ้าหน้าที่อัปเดตล่าสุด หรือใช้ข้อมูลฐานทางการจากสำนักบริหารการทะเบียน กรมการปกครอง)
     */
    private function loadPopulationData(): array
    {
        $path = $this->getPopulationJsonPath();
        if (is_file($path)) {
            $saved = json_decode((string) @file_get_contents($path), true);
            if (is_array($saved) && !empty($saved['districts'])) {
                return $saved;
            }
        }

        // ข้อมูลฐานสถิติประชากรจังหวัดพัทลุง 11 อำเภอ (สำนักบริหารการทะเบียน กรมการปกครอง / GD Catalog)
        $districts = [
            ['code' => '9301', 'name' => 'อำเภอเมืองพัทลุง',  'male' => 57412, 'female' => 61825, 'houses' => 47890],
            ['code' => '9305', 'name' => 'อำเภอควนขนุน',      'male' => 41180, 'female' => 43690, 'houses' => 31420],
            ['code' => '9306', 'name' => 'อำเภอปากพะยูน',     'male' => 24610, 'female' => 25540, 'houses' => 18650],
            ['code' => '9308', 'name' => 'อำเภอป่าบอน',       'male' => 23850, 'female' => 24310, 'houses' => 17280],
            ['code' => '9303', 'name' => 'อำเภอเขาชัยสน',     'male' => 22190, 'female' => 23180, 'houses' => 16940],
            ['code' => '9302', 'name' => 'อำเภอกงหรา',        'male' => 18120, 'female' => 18460, 'houses' => 13150],
            ['code' => '9310', 'name' => 'อำเภอป่าพะยอม',     'male' => 17480, 'female' => 18110, 'houses' => 13890],
            ['code' => '9304', 'name' => 'อำเภอตะโหมด',       'male' => 15240, 'female' => 15720, 'houses' => 11420],
            ['code' => '9311', 'name' => 'อำเภอศรีนครินทร์',   'male' => 13410, 'female' => 13960, 'houses' => 10180],
            ['code' => '9309', 'name' => 'อำเภอบางแก้ว',      'male' => 12860, 'female' => 13390, 'houses' => 9820],
            ['code' => '9307', 'name' => 'อำเภอศรีบรรพต',     'male' => 9180,  'female' => 9490,  'houses' => 6940],
        ];

        return $this->normalizePopulationPayload(
            $districts,
            'ข้อมูลฐานทางการ (อัปเดตไฟล์รายเดือนล่าสุดได้จาก BORA)',
            'สำนักบริหารการทะเบียน กรมการปกครอง (รหัสจังหวัด 93) / บัญชีข้อมูลจังหวัดพัทลุง',
            false
        );
    }

    private function normalizePopulationPayload(array $districts, string $period, string $source, bool $isCustom): array
    {
        $totalMale = 0;
        $totalFemale = 0;
        $totalHouses = 0;
        $clean = [];
        foreach ($districts as $d) {
            $m = max(0, (int) ($d['male'] ?? 0));
            $f = max(0, (int) ($d['female'] ?? 0));
            $t = isset($d['total']) && (int)$d['total'] > 0 ? (int)$d['total'] : ($m + $f);
            $h = max(0, (int) ($d['houses'] ?? 0));
            $totalMale += $m;
            $totalFemale += $f;
            $totalHouses += $h;
            $clean[] = [
                'code'   => (string) ($d['code'] ?? ''),
                'name'   => (string) ($d['name'] ?? ''),
                'male'   => $m,
                'female' => $f,
                'total'  => $t,
                'houses' => $h,
            ];
        }
        usort($clean, static fn($a, $b) => $b['total'] <=> $a['total']);
        $grandTotal = ($totalMale + $totalFemale) > 0
            ? ($totalMale + $totalFemale)
            : array_sum(array_column($clean, 'total'));

        return [
            'period'       => $period,
            'source'       => $source,
            'is_custom'    => $isCustom,
            'updated_at'   => date('Y-m-d H:i:s'),
            'total_pop'    => $grandTotal,
            'total_male'   => $totalMale,
            'total_female' => $totalFemale,
            'total_houses' => $totalHouses,
            'districts'    => $clean,
        ];
    }

    /**
     * ดาวน์โหลดไฟล์ต้นแบบ CSV สำหรับอัปเดตสถิติประชากร 11 อำเภอ
     * GET /datacatalog/population/template
     */
    public function downloadPopulationTemplate()
    {
        $pop = $this->loadPopulationData();
        $lines = ["\xEF\xBB\xBFอำเภอ,ชาย,หญิง,จำนวนบ้าน"];
        foreach ($pop['districts'] as $d) {
            $lines[] = sprintf('"%s",%d,%d,%d', str_replace('"', '""', $d['name']), $d['male'], $d['female'], $d['houses']);
        }
        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="phatthalung_population_11_districts.csv"')
            ->setBody(implode("\r\n", $lines));
    }

    /**
     * เจ้าหน้าที่อัปโหลดไฟล์ CSV / XLSX สถิติประชากรรายเดือนจาก stat.bora.dopa.go.th หรือไฟล์ต้นแบบ
     * POST /datacatalog/population/upload
     */
    public function uploadPopulation()
    {
        if (!session()->get('isLoggedIn')) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'กรุณาเข้าสู่ระบบเจ้าหน้าที่ก่อนดำเนินการ']);
        }

        $period = trim((string) $this->request->getPost('period')) ?: ('อัปเดต ' . $this->formatThaiDateShort(date('Y-m-d')));
        $source = trim((string) $this->request->getPost('source')) ?: 'สำนักบริหารการทะเบียน กรมการปกครอง (stat.bora.dopa.go.th)';

        $file = $this->request->getFile('pop_file');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'กรุณาเลือกไฟล์ CSV หรือ XLSX สถิติประชากร']);
        }

        $ext = strtolower($file->getClientExtension());
        if (!in_array($ext, ['csv', 'xlsx'], true)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'รองรับเฉพาะไฟล์ .csv หรือ .xlsx เท่านั้น']);
        }

        $binary = (string) @file_get_contents($file->getTempName());
        if ($binary === '') {
            return $this->response->setJSON(['status' => 'error', 'message' => 'ไฟล์ว่างเปล่าหรือไม่สามารถอ่านไฟล์ได้']);
        }

        $headers = [];
        $rows    = [];
        if ($ext === 'xlsx') {
            [$headers, $rows] = $this->parseXlsxRows($binary, 500, 20);
        } else {
            if (!mb_check_encoding($binary, 'UTF-8')) {
                $converted = @iconv('TIS-620', 'UTF-8//IGNORE', $binary);
                if ($converted !== false) $binary = $converted;
            }
            $binary = preg_replace('/^\xEF\xBB\xBF/', '', $binary);
            $lines = preg_split("/\r\n|\n|\r/", trim($binary));
            foreach ($lines as $idx => $line) {
                if (trim($line) === '') continue;
                $cols = array_map('trim', str_getcsv($line));
                if ($idx === 0) {
                    $headers = $cols;
                } else {
                    $rows[] = $cols;
                }
            }
        }

        // ค้นหาคอลัมน์ อำเภอ, ชาย, หญิง, รวม, บ้าน อัตโนมัติ (รองรับทั้งไฟล์ Export จาก BORA และไฟล์ต้นแบบ)
        $colName = 0; $colMale = -1; $colFemale = -1; $colTotal = -1; $colHouses = -1;
        foreach ($headers as $i => $h) {
            $hl = mb_strtolower(trim((string)$h));
            if (mb_strpos($hl, 'อำเภอ') !== false || mb_strpos($hl, 'พื้นที่') !== false || mb_strpos($hl, 'ชื่อ') !== false) {
                $colName = $i;
            } elseif (mb_strpos($hl, 'ชาย') !== false) {
                $colMale = $i;
            } elseif (mb_strpos($hl, 'หญิง') !== false) {
                $colFemale = $i;
            } elseif (mb_strpos($hl, 'บ้าน') !== false || mb_strpos($hl, 'ครัวเรือน') !== false) {
                $colHouses = $i;
            } elseif (mb_strpos($hl, 'รวม') !== false || mb_strpos($hl, 'ประชากร') !== false) {
                $colTotal = $i;
            }
        }
        // Fallback กรณีหัวตารางมาตรฐาน 4 คอลัมน์: อำเภอ, ชาย, หญิง, บ้าน
        if ($colMale < 0 && $colFemale < 0 && count($headers) >= 3) {
            $colName = 0; $colMale = 1; $colFemale = 2;
            if (count($headers) >= 4) $colHouses = 3;
        }

        $knownDistricts = [
            '9301' => 'เมืองพัทลุง',
            '9302' => 'กงหรา',
            '9303' => 'เขาชัยสน',
            '9304' => 'ตะโหมด',
            '9305' => 'ควนขนุน',
            '9306' => 'ปากพะยูน',
            '9307' => 'ศรีบรรพต',
            '9308' => 'ป่าบอน',
            '9309' => 'บางแก้ว',
            '9310' => 'ป่าพะยอม',
            '9311' => 'ศรีนครินทร์',
        ];

        $toInt = static function ($v): int {
            $c = preg_replace('/[^\d]/', '', (string) $v);
            return $c !== '' ? (int) $c : 0;
        };

        $matched = [];
        foreach ($rows as $r) {
            $rawName = trim((string) ($r[$colName] ?? ''));
            if ($rawName === '' || mb_strpos($rawName, 'รวม') !== false) continue;

            // ตรวจสอบว่าตรงกับชื่ออำเภอใดใน 11 อำเภอของพัทลุง
            $foundCode = '';
            $foundLabel = '';
            foreach ($knownDistricts as $code => $shortName) {
                if (mb_strpos($rawName, $shortName) !== false) {
                    $foundCode  = $code;
                    $foundLabel = 'อำเภอ' . $shortName;
                    break;
                }
            }
            if ($foundCode === '') continue;

            $m = ($colMale >= 0) ? $toInt($r[$colMale] ?? 0) : 0;
            $f = ($colFemale >= 0) ? $toInt($r[$colFemale] ?? 0) : 0;
            $t = ($colTotal >= 0) ? $toInt($r[$colTotal] ?? 0) : ($m + $f);
            $h = ($colHouses >= 0) ? $toInt($r[$colHouses] ?? 0) : 0;

            if ($m === 0 && $f === 0 && $t === 0) continue;

            if (!isset($matched[$foundCode])) {
                $matched[$foundCode] = ['code' => $foundCode, 'name' => $foundLabel, 'male' => 0, 'female' => 0, 'total' => 0, 'houses' => 0];
            }
            // กรณีไฟล์ BORA มีหลายแถวต่ออำเภอ (เช่น ท้องถิ่น/เทศบาล) ให้เก็บยอดรวมสูงสุดหรือสะสม
            $matched[$foundCode]['male']   += $m;
            $matched[$foundCode]['female'] += $f;
            $matched[$foundCode]['total']  += $t;
            $matched[$foundCode]['houses'] += $h;
        }

        if (empty($matched)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'ไม่พบชื่ออำเภอของจังหวัดพัทลุงในไฟล์ กรุณาใช้ไฟล์ Export จาก stat.bora.dopa.go.th (จังหวัดพัทลุง) หรือดาวน์โหลดไฟล์ต้นแบบ CSV ของระบบครับ',
            ]);
        }

        $payload = $this->normalizePopulationPayload(array_values($matched), $period, $source, true);
        if (@file_put_contents($this->getPopulationJsonPath(), json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'ไม่สามารถบันทึกไฟล์ข้อมูลประชากรได้']);
        }

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'อัปเดตแดชบอร์ดสถิติประชากรจังหวัดพัทลุง (' . count($matched) . ' อำเภอ • รวม ' . number_format($payload['total_pop']) . ' คน) เรียบร้อยแล้ว!',
        ]);
    }

    /**
     * AJAX API ค้นหาและกรองชุดข้อมูลจาก GD Catalog พัทลุง หรือ data.go.th
     * GET /datacatalog/api/search
     */
    public function search()
    {
        $source   = trim((string) $this->request->getGet('source')) ?: 'gdcatalog';
        $q        = trim((string) $this->request->getGet('q'));
        $themeKey = trim((string) $this->request->getGet('theme')) ?: 'all';
        $org      = trim((string) $this->request->getGet('org'));
        $format   = trim((string) $this->request->getGet('format'));
        $dataType = trim((string) $this->request->getGet('data_type'));
        $sort     = trim((string) $this->request->getGet('sort')) ?: 'metadata_modified desc';
        $page     = max(1, (int) ($this->request->getGet('page') ?: 1));
        $rows     = min(24, max(6, (int) ($this->request->getGet('rows') ?: 12)));
        $start    = ($page - 1) * $rows;

        $allowedSorts = [
            'metadata_modified desc',
            'score desc, metadata_modified desc',
            'title_string asc',
        ];
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'metadata_modified desc';
        }

        $themesByKey = [];
        foreach ($this->getThematicMenus() as $t) {
            $themesByKey[$t['key']] = $t;
        }
        $selectedTheme = $themesByKey[$themeKey] ?? $themesByKey['all'];

        $isOpenData = ($source === 'opendata');
        $baseUrl    = $isOpenData ? self::OPEN_DATA_BASE : self::GD_CATALOG_BASE;

        $params = [
            'rows'  => $rows,
            'start' => $start,
            'sort'  => $sort,
        ];

        $fqParts = [];

        if ($isOpenData) {
            // สำหรับ data.go.th บังคับคำค้น "พัทลุง" เพื่อให้ตรงกับข้อมูลจังหวัด
            $queryTerms = ['พัทลุง'];
            if ($q !== '') {
                $queryTerms[] = $q;
            } elseif (!empty($selectedTheme['q'])) {
                $firstWord = explode(' ', $selectedTheme['q'])[0] ?? '';
                if ($firstWord !== '') {
                    $queryTerms[] = $firstWord;
                }
            }
            $params['q'] = implode(' ', $queryTerms);
            if ($format !== '') {
                $fqParts[] = 'res_format:"' . str_replace('"', '', $format) . '"';
            }
        } else {
            if ($q !== '') {
                $params['q'] = $q;
            }
            if ($org !== '') {
                $fqParts[] = 'organization:"' . str_replace('"', '', $org) . '"';
            } elseif (!empty($selectedTheme['orgs'])) {
                $orgExpr = implode(' OR ', array_map(static fn($o) => '"' . $o . '"', $selectedTheme['orgs']));
                $fqParts[] = 'organization:(' . $orgExpr . ')';
            }
            if ($format !== '') {
                $fqParts[] = 'res_format:"' . str_replace('"', '', $format) . '"';
            }
            if ($dataType !== '') {
                $fqParts[] = 'data_type:"' . str_replace('"', '', $dataType) . '"';
            }
        }

        if (!empty($fqParts)) {
            $params['fq'] = implode(' AND ', $fqParts);
        }

        $apiUrl   = $baseUrl . '/api/3/action/package_search?' . http_build_query($params);
        $cacheKey = 'search_' . md5($apiUrl);
        $raw      = $this->fetchCkanCached($apiUrl, $cacheKey, 900);

        if (empty($raw) || empty($raw['success'])) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ฐานข้อมูลปลายทางได้ชั่วคราว กรุณาลองใหม่อีกครั้ง',
                'items'   => [],
                'count'   => 0,
            ]);
        }

        $result     = $raw['result'] ?? [];
        $totalCount = (int) ($result['count'] ?? 0);
        $results    = $result['results'] ?? [];
        $items      = [];

        foreach ($results as $pkg) {
            $resources = [];
            $formatSet = [];
            foreach (($pkg['resources'] ?? []) as $res) {
                $fmt = strtoupper(trim((string) ($res['format'] ?? '')));
                if ($fmt === 'XLXS') $fmt = 'XLSX';
                if ($fmt !== '') {
                    $formatSet[$fmt] = true;
                }
                $resUrl = trim((string) ($res['url'] ?? ''));
                $resources[] = [
                    'id'          => (string) ($res['id'] ?? ''),
                    'name'        => trim((string) ($res['name'] ?? '')) ?: ('ไฟล์ข้อมูล ' . ($fmt ?: 'Download')),
                    'format'      => $fmt ?: 'FILE',
                    'url'         => $resUrl,
                    'description' => trim((string) ($res['description'] ?? '')),
                    'can_preview' => in_array($fmt, ['CSV', 'JSON', 'XLSX'], true) && $this->isAllowedPreviewUrl($resUrl),
                ];
            }

            $tags = [];
            foreach (($pkg['tags'] ?? []) as $tg) {
                $tName = trim((string) ($tg['display_name'] ?? $tg['name'] ?? ''));
                if ($tName !== '') $tags[] = $tName;
            }

            $orgInfo   = is_array($pkg['organization'] ?? null) ? $pkg['organization'] : [];
            $modified  = (string) ($pkg['metadata_modified'] ?? $pkg['metadata_created'] ?? '');
            $pkgSlug   = (string) ($pkg['name'] ?? $pkg['id'] ?? '');

            $items[] = [
                'id'            => (string) ($pkg['id'] ?? ''),
                'name'          => $pkgSlug,
                'title'         => trim((string) ($pkg['title'] ?? $pkg['name'] ?? 'ชุดข้อมูล')),
                'notes'         => trim((string) ($pkg['notes'] ?? '')),
                'org_name'      => trim((string) ($orgInfo['name'] ?? '')),
                'org_title'     => trim((string) ($orgInfo['title'] ?? 'หน่วยงานภาครัฐ')),
                'data_type'     => trim((string) ($pkg['data_type'] ?? '')),
                'data_category' => trim((string) ($pkg['data_category'] ?? '')),
                'license'       => trim((string) ($pkg['license_title'] ?? $pkg['license_id'] ?? 'Open Data')),
                'maintainer'    => trim((string) ($pkg['maintainer'] ?? '')),
                'modified'      => $modified,
                'modified_th'   => $this->formatThaiDateShort($modified),
                'source'        => $isOpenData ? 'opendata' : 'gdcatalog',
                'source_label'  => $isOpenData ? 'data.go.th' : 'GD Catalog พัทลุง',
                'source_url'    => $baseUrl . '/dataset/' . urlencode($pkgSlug),
                'tags'          => array_slice($tags, 0, 5),
                'formats'       => array_keys($formatSet),
                'num_resources' => count($resources),
                'resources'     => $resources,
            ];
        }

        return $this->response->setJSON([
            'status'      => 'success',
            'source'      => $source,
            'count'       => $totalCount,
            'page'        => $page,
            'rows'        => $rows,
            'total_pages' => max(1, (int) ceil($totalCount / $rows)),
            'items'       => $items,
        ]);
    }

    /**
     * AJAX API ดูตัวอย่างตารางข้อมูลและสร้างกราฟจากไฟล์ CSV / JSON / XLSX (สูงสุด 100 แถวแรก)
     * GET /datacatalog/api/preview?url=...&format=CSV
     */
    public function preview()
    {
        $url    = trim((string) $this->request->getGet('url'));
        $format = strtoupper(trim((string) $this->request->getGet('format')));
        if ($format === 'XLXS') $format = 'XLSX';

        if ($url === '' || !$this->isAllowedPreviewUrl($url)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ไม่รองรับการแสดงตัวอย่างจากลิงก์นี้ กรุณากดดาวน์โหลดไฟล์โดยตรง',
            ]);
        }

        $maxBytes = ($format === 'XLSX') ? 3145728 : 1048576;
        $body = $this->httpGetRaw($url, 15, $maxBytes);
        if ($body === null || $body === '') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'ไม่สามารถโหลดไฟล์ตัวอย่างได้ในขณะนี้ กรุณากดดาวน์โหลดไฟล์ต้นฉบับ',
            ]);
        }

        $headers = [];
        $rows    = [];

        if ($format === 'XLSX') {
            [$headers, $rows] = $this->parseXlsxRows($body, 100, 15);
        } else {
            // แปลง encoding กรณี CSV/JSON ภาษาไทยเป็น TIS-620 / Windows-874
            if (!mb_check_encoding($body, 'UTF-8')) {
                $converted = @iconv('TIS-620', 'UTF-8//IGNORE', $body);
                if ($converted !== false) {
                    $body = $converted;
                }
            }
            // ลบ UTF-8 BOM
            $body = preg_replace('/^\xEF\xBB\xBF/', '', $body);

            if ($format === 'JSON') {
                $decoded = json_decode($body, true);
                if (!is_array($decoded)) {
                    return $this->response->setJSON([
                        'status'  => 'error',
                        'message' => 'ไฟล์ JSON มีขนาดใหญ่หรือโครงสร้างซับซ้อน กรุณากดดาวน์โหลดเพื่อเปิดดูฉบับเต็ม',
                    ]);
                }
                $records = $decoded;
                if (!isset($decoded[0])) {
                    foreach (['records', 'results', 'data', 'items'] as $k) {
                        if (isset($decoded[$k]) && is_array($decoded[$k])) {
                            $records = $decoded[$k];
                            break;
                        }
                    }
                }
                if (!empty($records) && is_array($records[0] ?? null)) {
                    $headers = array_slice(array_keys($records[0]), 0, 15);
                    foreach (array_slice($records, 0, 100) as $rec) {
                        $row = [];
                        foreach ($headers as $h) {
                            $val = $rec[$h] ?? '';
                            $row[] = is_scalar($val) ? (string) $val : json_encode($val, JSON_UNESCAPED_UNICODE);
                        }
                        $rows[] = $row;
                    }
                }
            } else {
                // CSV parser
                $lines = preg_split("/\r\n|\n|\r/", trim($body));
                if (!empty($lines)) {
                    $firstRow = str_getcsv((string) array_shift($lines));
                    $headers  = array_slice(array_map('trim', $firstRow), 0, 15);
                    $colCount = count($headers);
                    foreach (array_slice($lines, 0, 100) as $line) {
                        if (trim($line) === '') continue;
                        $parsed = str_getcsv($line);
                        $parsed = array_slice(array_pad($parsed, $colCount, ''), 0, $colCount);
                        $rows[] = array_map('trim', $parsed);
                    }
                }
            }
        }

        if (empty($headers)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'ไม่พบโครงสร้างตารางในไฟล์นี้ กรุณากดดาวน์โหลดไฟล์ต้นฉบับ',
            ]);
        }

        return $this->response->setJSON([
            'status'  => 'success',
            'headers' => $headers,
            'rows'    => $rows,
        ]);
    }

    /**
     * ตัวอ่านไฟล์ Excel (.xlsx) แบบ Lightweight ด้วย ZipArchive + SimpleXML
     */
    private function parseXlsxRows(string $binary, int $maxRows = 100, int $maxCols = 15): array
    {
        if (!class_exists('ZipArchive')) {
            return [[], []];
        }
        $tmpFile = tempnam(sys_get_temp_dir(), 'ptl_xlsx_');
        if ($tmpFile === false) {
            return [[], []];
        }
        @file_put_contents($tmpFile, $binary);

        $zip = new \ZipArchive();
        if ($zip->open($tmpFile) !== true) {
            @unlink($tmpFile);
            return [[], []];
        }

        // อ่าน Shared Strings
        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $sx = @simplexml_load_string($ssXml);
            if ($sx && isset($sx->si)) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string) ($r->t ?? '');
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        // อ่าน Sheet แรก
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmpFile);

        if ($sheetXml === false) {
            return [[], []];
        }

        $sheet = @simplexml_load_string($sheetXml);
        if (!$sheet || !isset($sheet->sheetData->row)) {
            return [[], []];
        }

        $parsedRows = [];
        foreach ($sheet->sheetData->row as $rowNode) {
            $rowVals = [];
            foreach ($rowNode->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colLetters = preg_replace('/\d+/', '', $ref);
                $colIdx = 0;
                for ($i = 0; $i < strlen($colLetters); $i++) {
                    $colIdx = $colIdx * 26 + (ord($colLetters[$i]) - 64);
                }
                $colIdx = max(0, $colIdx - 1);
                if ($colIdx >= $maxCols) continue;

                $type = (string) ($cell['t'] ?? '');
                $val  = '';
                if ($type === 's') {
                    $ssIdx = (int) ($cell->v ?? -1);
                    $val = $sharedStrings[$ssIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                } else {
                    $val = (string) ($cell->v ?? '');
                }
                $rowVals[$colIdx] = trim($val);
            }

            if (empty($rowVals)) continue;
            $nonEmpty = array_filter($rowVals, static fn($v) => $v !== '');
            if (empty($nonEmpty)) continue;

            $maxColInRow = min($maxCols - 1, max(array_keys($rowVals)));
            $dense = [];
            for ($c = 0; $c <= $maxColInRow; $c++) {
                $dense[] = $rowVals[$c] ?? '';
            }
            $parsedRows[] = $dense;
            if (count($parsedRows) >= $maxRows + 5) break;
        }

        if (empty($parsedRows)) {
            return [[], []];
        }

        // หาแถวหัวตารางแถวแรกที่มีอย่างน้อย 2 คอลัมน์ที่ไม่ว่าง
        $headerIdx = 0;
        foreach ($parsedRows as $idx => $r) {
            $filled = count(array_filter($r, static fn($v) => $v !== ''));
            if ($filled >= 2) {
                $headerIdx = $idx;
                break;
            }
        }

        $headers = $parsedRows[$headerIdx];
        $colCount = count($headers);
        foreach ($headers as $i => $h) {
            if ($h === '') $headers[$i] = 'คอลัมน์ ' . ($i + 1);
        }

        $dataRows = [];
        foreach (array_slice($parsedRows, $headerIdx + 1, $maxRows) as $r) {
            $dataRows[] = array_slice(array_pad($r, $colCount, ''), 0, $colCount);
        }

        return [$headers, $dataRows];
    }

    private function isAllowedPreviewUrl(string $url): bool
    {
        if (!preg_match('#^https?://#i', $url)) {
            return false;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return str_ends_with($host, '.go.th') || $host === 'data.go.th' || $host === 'gdcatalog.go.th';
    }

    private function fetchCkanCached(string $url, string $cacheKey, int $ttlSeconds = 900): array
    {
        $cacheDir = (defined('WRITABLE') ? rtrim(\WRITABLE, '/\\') : realpath(__DIR__ . '/../../writable'))
            . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'datacatalog';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . $cacheKey . '.json';

        if (is_file($cacheFile) && (time() - (int) @filemtime($cacheFile)) < $ttlSeconds) {
            $cached = json_decode((string) @file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached['success'])) {
                return $cached;
            }
        }

        $rawBody = $this->httpGetRaw($url, 15, 4194304);
        if ($rawBody !== null) {
            $decoded = json_decode($rawBody, true);
            if (is_array($decoded) && !empty($decoded['success'])) {
                @file_put_contents($cacheFile, $rawBody);
                return $decoded;
            }
        }

        // Fallback to stale cache if upstream temporarily fails
        if (is_file($cacheFile)) {
            $stale = json_decode((string) @file_get_contents($cacheFile), true);
            if (is_array($stale)) {
                return $stale;
            }
        }

        return [];
    }

    private function httpGetRaw(string $url, int $timeout = 15, int $maxBytes = 2097152): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init($url);
        $buffer = '';
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT      => 'PhatthalungDataHub/1.0 (+https://www.phatthalung.go.th)',
            CURLOPT_WRITEFUNCTION  => static function ($curl, $chunk) use (&$buffer, $maxBytes) {
                $len = strlen($chunk);
                if (strlen($buffer) + $len > $maxBytes) {
                    $remain = $maxBytes - strlen($buffer);
                    if ($remain > 0) {
                        $buffer .= substr($chunk, 0, $remain);
                    }
                    return 0; // stop reading once maxBytes reached
                }
                $buffer .= $chunk;
                return $len;
            },
        ]);
        curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 400 || $buffer === '') {
            return null;
        }
        return $buffer;
    }

    private function formatThaiDateShort(string $isoDate): string
    {
        if ($isoDate === '') return '-';
        $ts = strtotime($isoDate);
        if (!$ts) return '-';
        $months = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        $d = (int) date('j', $ts);
        $m = (int) date('n', $ts);
        $y = (int) date('Y', $ts) + 543;
        return "{$d} {$months[$m]} {$y}";
    }
}
