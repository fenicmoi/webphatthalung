<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;

class EventCalendar extends BaseController
{
    use ResponseTrait;

    public function index()
    {
        helper('settings');
        $events = get_site_events(true);

        return view('calendar_portal', [
            'events' => $events,
            'pageTitle' => 'ปฏิทินกิจกรรมและตารางปฏิบัติงานจังหวัดพัทลุง'
        ]);
    }

    public function getJson()
    {
        helper('settings');
        $events = get_site_events(true);
        return $this->respond([
            'status' => 'success',
            'data' => $events
        ]);
    }

    public function incrementView($id = null)
    {
        $id = trim((string) $id);
        if ($id === '') {
            return $this->respond(['status' => 'error', 'message' => 'Missing ID'], 400);
        }

        $newViews = null;

        // 1. อัปเดตยอดวิวใน MySQL (Single Source of Truth)
        try {
            $db = \Config\Database::connect();
            if ($db->tableExists('news')) {
                $builder = $db->table('news');
                if (is_numeric($id)) {
                    $builder->where('id', (int)$id);
                } else {
                    $builder->where('id', $id)->orWhere('slug', $id);
                }
                $builder->set('views_count', 'views_count + 1', false)->update();

                $rowBuilder = $db->table('news')->select('views_count');
                if (is_numeric($id)) {
                    $rowBuilder->where('id', (int)$id);
                } else {
                    $rowBuilder->where('id', $id)->orWhere('slug', $id);
                }
                $row = $rowBuilder->get()->getRowArray();
                if ($row && isset($row['views_count'])) {
                    $newViews = (int) $row['views_count'];
                }
            }
        } catch (\Throwable $t) {
            log_message('error', 'EventCalendar::incrementView MySQL error: ' . $t->getMessage());
        }

        // 2. อัปเดตใน site_news.json สำรองให้ตรงกัน
        $writableDir = defined('WRITABLE') ? rtrim(\WRITABLE, '/\\') : realpath(__DIR__ . '/../../writable');
        $jsonPath = $writableDir . DIRECTORY_SEPARATOR . 'site_news.json';
        if (is_file($jsonPath)) {
            $all = json_decode((string) @file_get_contents($jsonPath), true);
            if (is_array($all)) {
                $changed = false;
                foreach ($all as &$item) {
                    if (strval($item['id'] ?? '') === strval($id) || strval($item['slug'] ?? '') === strval($id)) {
                        $item['views'] = $newViews !== null ? $newViews : ((int)($item['views'] ?? 0) + 1);
                        if ($newViews === null) {
                            $newViews = (int) $item['views'];
                        }
                        $changed = true;
                        break;
                    }
                }
                if ($changed) {
                    @file_put_contents($jsonPath, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                }
            }
        }

        return $this->respond([
            'status' => 'success',
            'views'  => $newViews ?? 1,
        ]);
    }
}
