<?php

namespace App\Controllers;

use App\Libraries\ReportTemplate;
use CodeIgniter\Exceptions\PageNotFoundException;

class TemplateController extends BaseController
{
    private const FILES = ['header_logo' => ['header', 'logo'], 'header_image' => ['header', 'image'],
        'footer_logo' => ['footer', 'logo'], 'footer_image' => ['footer', 'image']];

    public function index()
    {
        return view('templates/index', ['page' => paginate(db_connect()->table('report_templates')->orderBy('name'))]);
    }

    private function find(int $id): array
    {
        return db_connect()->table('report_templates')->where('id', $id)->get()->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
    }

    public function form(int $id = 0)
    {
        $t = $id ? $this->find($id) : ['id' => 0, 'name' => '', 'config' => json_encode(ReportTemplate::defaults())];

        return view('templates/form', ['tpl' => $t, 'config' => ReportTemplate::clean(json_decode($t['config'], true))]);
    }

    public function save()
    {
        $id   = (int) $this->request->getPost('id');
        $name = mb_substr(trim((string) $this->request->getPost('name')), 0, 100);
        $in   = (array) $this->request->getPost('config');
        if ($name === '') {
            return redirect()->back()->withInput()->with('error', 'Nama template wajib diisi.');
        }
        $old = $id ? json_decode($this->find($id)['config'], true) : [];
        foreach (self::FILES as $field => [$part, $key]) {
            // Berkas lama dipertahankan kecuali diganti atau dihapus
            $in[$part][$key] = $this->request->getPost("remove_{$field}") ? '' : ($old[$part][$key] ?? '');
            $file            = $this->request->getFile($field);
            if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $info = $file->isValid() ? @getimagesize($file->getTempName()) : false;
            $ext  = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
            if (! $ext || $file->getSize() > 4 * 1024 * 1024) {
                return redirect()->back()->withInput()->with('error', 'Gambar harus PNG, JPG, atau WEBP, maksimal 4 MB.');
            }
            $new = bin2hex(random_bytes(16)) . '.' . $ext;
            $file->move(WRITEPATH . 'uploads/templates', $new);
            $in[$part][$key] = $new;
        }
        $row = ['name' => $name, 'config' => json_encode(ReportTemplate::clean($in))];
        $t   = db_connect()->table('report_templates');
        if ($id) {
            $t->where('id', $id)->update($row);
        } else {
            $t->insert($row);
            $id = db_connect()->insertID();
        }

        return redirect()->to(site_url("templates/{$id}/edit"))->with('success', 'Template disimpan.');
    }

    public function setDefault(int $id)
    {
        $this->find($id);
        db_connect()->table('report_templates')->set('is_default', 0)->where('id >', 0)->update();
        db_connect()->table('report_templates')->where('id', $id)->update(['is_default' => 1]);

        return redirect()->back()->with('success', 'Template utama diganti.');
    }

    public function delete(int $id)
    {
        if ($this->find($id)['is_default']) {
            return redirect()->back()->with('error', 'Template utama tidak bisa dihapus.');
        }
        db_connect()->table('report_templates')->where('id', $id)->delete();

        return redirect()->back()->with('success', 'Template dihapus.');
    }

    public function media(string $name)
    {
        $path = WRITEPATH . 'uploads/templates/' . $name;
        if (! preg_match('/^[a-f0-9]{32}\.(png|jpg|webp)$/', $name) || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $ext = pathinfo($name, PATHINFO_EXTENSION);

        return $this->response->setHeader('X-Content-Type-Options', 'nosniff')
            ->setContentType($ext === 'jpg' ? 'image/jpeg' : "image/{$ext}", '')->setBody(file_get_contents($path));
    }
}
