<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class PanduanDc extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        header('Content-Type: application/json');
    }

    public function index()
    {
        $data = $this
            ->db
            ->where('jenisshared', 'DC DM/CT')
            ->where('status', 'Publish')
            ->order_by('idshared', 'DESC')
            ->limit(20)
            ->get('sharedfiles')
            ->result();

        $result = [];

        foreach ($data as $row) {
            $result[] = [
                'id' => $row->idshared,
                'judul' => $row->title,
                'kategori' => $row->kategori ?: 'Panduan DC',
                'deskripsi' => $row->deskripsisingkat,
                'tanggal' => $row->tglpublish,
                'url' => 'https://myesc.id/myesc.id/admin/uploads/sharedfiles/resumedc/' . rawurlencode($row->fileshared),
            ];
        }

        echo json_encode([
            'status' => true,
            'total' => count($result),
            'data' => $result
        ]);
    }

    /** Daftar folder/kategori dokumen DC yang sudah dipublikasikan. */
    public function kategori()
    {
        $data = $this->db
            ->select("kategori, COUNT(*) AS total, MAX(tglpublish) AS tanggalterbaru", false)
            ->from('sharedfiles')
            ->where('jenisshared', 'DC DM/CT')
            ->where('status', 'Publish')
            ->group_by('kategori')
            ->order_by('kategori', 'ASC')
            ->get()
            ->result();

        $result = [];
        foreach ($data as $row) {
            $result[] = [
                'kategori' => $row->kategori ?: 'Panduan DC',
                'total' => (int) $row->total,
                'tanggalterbaru' => $row->tanggalterbaru,
            ];
        }

        echo json_encode([
            'status' => true,
            'total' => count($result),
            'data' => $result,
        ]);
    }

    /** Daftar file publish di dalam satu folder DC. */
    public function files()
    {
        $kategori = trim((string) $this->input->get('kategori', true));
        if ($kategori === '') {
            echo json_encode([
                'status' => false,
                'message' => 'kategori wajib diisi',
                'data' => [],
            ]);
            return;
        }

        $data = $this->db
            ->where('jenisshared', 'DC DM/CT')
            ->where('status', 'Publish')
            ->where('kategori', $kategori)
            ->order_by('tglpublish', 'DESC')
            ->get('sharedfiles')
            ->result();

        $result = [];
        foreach ($data as $row) {
            $result[] = [
                'id' => $row->idshared,
                'judul' => $row->title,
                'kategori' => $row->kategori ?: 'Panduan DC',
                'deskripsi' => $row->deskripsisingkat,
                'tanggal' => $row->tglpublish,
                'url' => 'https://myesc.id/myesc.id/admin/uploads/sharedfiles/resumedc/' . rawurlencode($row->fileshared),
            ];
        }

        echo json_encode([
            'status' => true,
            'total' => count($result),
            'data' => $result,
        ]);
    }
}
