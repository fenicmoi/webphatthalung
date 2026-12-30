<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;

class ServiceBannerManager extends BaseController
{
    use ResponseTrait;

    public function __construct()
    {
        helper('settings');
    }

    public function index()
    {
        $data = [
            'title'      => 'จัดการแบนเนอร์ศูนย์บริการประชาชนและลิงก์ระบบ | Phatthalung Admin',
            'activeMenu' => 'services',
            'banners'    => array_values(get_service_banners(false))
        ];

        return view('admin/service_banners', $data);
    }

    public function save()
    {
        $bannersJson = $this->request->getPost('banners_json');
        if (!empty($bannersJson)) {
            $decoded = json_decode($bannersJson, true);
            if (is_array($decoded)) {
                foreach ($decoded as &$b) {
                    if (empty($b['cover_fit'])) {
                        $b['cover_fit'] = 'contain';
                    }
                }
                save_service_banners($decoded);
                return $this->respond([
                    'status'  => 'success',
                    'message' => '🎉 บันทึกการตั้งค่าแบนเนอร์และลิงก์บริการเรียบร้อยแล้ว! (มีผลบนหน้าเว็บทันที)'
                ], 200);
            }
        }

        return $this->respond([
            'status'  => 'error',
            'message' => 'ข้อมูลที่ส่งมาไม่ครบถ้วนหรือไม่ถูกต้อง'
        ], 400);
    }

    public function saveInline()
    {
        $id = trim((string)$this->request->getPost('id'));
        if (empty($id)) {
            $id = 'sb-' . time() . rand(10, 99);
        }

        $banners = get_service_banners(false);
        
        $item = [
            'id'          => $id,
            'title'       => trim((string)$this->request->getPost('title')),
            'desc'        => trim((string)$this->request->getPost('desc')),
            'badge'       => trim((string)$this->request->getPost('badge')) ?: 'บริการประชาชน',
            'badge_color' => trim((string)$this->request->getPost('badge_color')) ?: 'primary',
            'url'         => trim((string)$this->request->getPost('url')) ?: '#',
            'target'      => trim((string)$this->request->getPost('target')) ?: '_blank',
            'image'       => trim((string)$this->request->getPost('image')) ?: 'assets/images/banners/eservice_citizen.png',
            'cover_fit'      => trim((string)$this->request->getPost('cover_fit')) ?: 'contain',
            'show_spotlight' => $this->request->getPost('show_spotlight') !== '0' && $this->request->getPost('show_spotlight') !== 'false',
            'show_badge'     => $this->request->getPost('show_badge') !== '0' && $this->request->getPost('show_badge') !== 'false',
            'show_title'     => $this->request->getPost('show_title') !== '0' && $this->request->getPost('show_title') !== 'false',
            'active'         => $this->request->getPost('active') !== '0' && $this->request->getPost('active') !== 'false',
            'sort_order'     => (int)($this->request->getPost('sort_order') ?: (count($banners) + 1))
        ];

        $found = false;
        foreach ($banners as $index => $exist) {
            if (strval($exist['id']) === strval($id)) {
                $item['sort_order'] = $exist['sort_order']; // preserve sort order if editing unless explicitly changed
                if ($this->request->getPost('sort_order')) {
                    $item['sort_order'] = (int)$this->request->getPost('sort_order');
                }
                $banners[$index] = $item;
                $found = true;
                break;
            }
        }

        if (!$found) {
            $banners[] = $item;
        }

        // re-sort by sort_order
        usort($banners, static function($a, $b) {
            return ($a['sort_order'] ?? 999) - ($b['sort_order'] ?? 999);
        });

        save_service_banners($banners);

        return $this->respond([
            'status'  => 'success',
            'id'      => $id,
            'item'    => $item,
            'message' => '🎉 บันทึกแบนเนอร์และลิงก์บริการ "' . $item['title'] . '" สำเร็จแล้ว!'
        ], 200);
    }

    public function deleteById($id)
    {
        $banners = get_service_banners(false);
        $newBanners = [];
        $deleted = false;

        foreach ($banners as $item) {
            if (strval($item['id']) !== strval($id)) {
                $newBanners[] = $item;
            } else {
                $deleted = true;
            }
        }

        if ($deleted) {
            save_service_banners($newBanners);
            return $this->respond([
                'status'  => 'success',
                'message' => '🗑️ ลบแบนเนอร์บริการเรียบร้อยแล้ว'
            ], 200);
        }

        return $this->respond([
            'status'  => 'error',
            'message' => 'ไม่พบแบนเนอร์ที่ต้องการลบ'
        ], 404);
    }

    public function getAllJson()
    {
        return $this->respond([
            'status'  => 'success',
            'banners' => get_service_banners(false)
        ], 200);
    }

    public function upload()
    {
        $file = $this->request->getFile('image') ?: $this->request->getFile('slide_image') ?: $this->request->getFile('file');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return $this->respond(['status' => 'error', 'message' => 'การอัปโหลดไฟล์ภาพล้มเหลว กรุณาตรวจสอบไฟล์'], 400);
        }

        $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'service_banners';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        $newName = 'banner_' . time() . '_' . rand(100, 999) . '.' . $file->getExtension();
        $file->move($uploadDir, $newName);
        $relativePath = 'uploads/service_banners/' . $newName;

        return $this->respond([
            'status' => 'success',
            'path'   => $relativePath,
            'url'    => base_url($relativePath),
            'message' => 'อัปโหลดรูปภาพแบนเนอร์สำเร็จ!'
        ], 200);
    }

    public function reset()
    {
        $writableDir = defined('WRITABLE') ? rtrim(\WRITABLE, '/\\') : realpath(__DIR__ . '/../../../writable');
        $jsonPath = $writableDir . DIRECTORY_SEPARATOR . 'service_banners.json';
        if (is_file($jsonPath)) {
            @unlink($jsonPath);
        }

        return $this->respond([
            'status'  => 'success',
            'message' => '🔄 คืนค่าแบนเนอร์บริการและลิงก์เป็นข้อมูลเริ่มต้นสำเร็จ'
        ], 200);
    }

    /**
     * บันทึกการแก้ไขแบนเนอร์ 4 ช่องหน้าแรก (โครงการพระราชดำริ / อพ.สธ. / จิตอาสา / ศูนย์ดำรงธรรม) ลง MySQL
     * POST /admin/royal-banners/save
     */
    public function saveRoyalBanner()
    {
        if (!session()->get('isLoggedIn')) {
            return $this->respond(['status' => 'error', 'message' => 'กรุณาเข้าสู่ระบบเจ้าหน้าที่ก่อนดำเนินการ'], 401);
        }

        helper('settings');
        $slotNo  = (int) $this->request->getPost('slot_no');
        $title   = trim((string) $this->request->getPost('title'));
        $linkUrl = trim((string) $this->request->getPost('link_url'));
        $target  = trim((string) $this->request->getPost('target')) === '_blank' ? '_blank' : '_self';

        if ($slotNo < 1 || $slotNo > 4) {
            return $this->respond(['status' => 'error', 'message' => 'หมายเลขช่องแบนเนอร์ไม่ถูกต้อง'], 400);
        }
        if ($title === '') {
            return $this->respond(['status' => 'error', 'message' => 'กรุณาระบุชื่อป้ายแบนเนอร์'], 400);
        }

        // ดึงข้อมูลเดิมเพื่อคงภาพเดิมไว้หากไม่ได้อัปโหลดภาพใหม่
        $currentList = get_royal_initiative_banners();
        $imagePath = '';
        foreach ($currentList as $item) {
            if ((int)($item['slot_no'] ?? 0) === $slotNo) {
                $imagePath = (string) ($item['image_path'] ?? '');
                break;
            }
        }

        // อัปโหลดภาพใหม่ (ถ้ามี)
        $imgFile = $this->request->getFile('image_file');
        if ($imgFile && $imgFile->isValid() && !$imgFile->hasMoved()) {
            $ext = strtolower($imgFile->getClientExtension());
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return $this->respond(['status' => 'error', 'message' => 'รองรับเฉพาะไฟล์ภาพ .jpg, .png, .webp เท่านั้น'], 400);
            }
            $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'royal_banners';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0775, true);
            }
            $newName = 'royal_slot' . $slotNo . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            $imgFile->move($uploadDir, $newName);
            $imagePath = 'uploads/royal_banners/' . $newName;
        }

        $ok = save_royal_initiative_banner($slotNo, [
            'title'      => $title,
            'link_url'   => $linkUrl !== '' ? $linkUrl : '#',
            'target'     => $target,
            'image_path' => $imagePath,
        ]);

        if (!$ok) {
            return $this->respond(['status' => 'error', 'message' => 'ไม่สามารถบันทึกข้อมูลลงฐานข้อมูลได้'], 500);
        }

        return $this->respond([
            'status'  => 'success',
            'message' => 'บันทึกแบนเนอร์ช่องที่ ' . $slotNo . ' ("' . $title . '") เรียบร้อยแล้ว!',
        ], 200);
    }
}
