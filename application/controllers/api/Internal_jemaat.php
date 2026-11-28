<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Endpoint INTERNAL untuk Marketplace ESC (server-to-server).
 * Wajib mengirim header X-Internal-Key yang sama dengan config internal_api_key.
 * Hanya mengembalikan data minimal. Password, username, dan hash tidak pernah dikirim.
 *
 * Route (application/config/routes.php, letakkan SEBELUM route lain):
 *   $route['api/internal/jemaat/cari'] = 'api/internal_jemaat/cari';
 *   $route['api/internal/jemaat/(:any)'] = 'api/internal_jemaat/detail/$1';
 */
class Internal_jemaat extends CI_Controller
{
    private const FIELD = 'idjemaat, noaj, namalengkap, email, nohp, statusjemaat, foto, statusverifikasiwa, statusverifikasiemail';

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->_cekKunci();
    }

    // GET /api/internal/jemaat/cari?q=  (minimal 3 karakter, maksimal 20 hasil)
    public function cari()
    {
        $q = trim((string) $this->input->get('q', true));

        if (strlen($q) < 3) {
            return $this->_kirim(array('success' => false, 'msg' => 'Kata kunci minimal 3 karakter.'), 400);
        }

        $this->db->select(self::FIELD)->from('v_jemaat');
        $this->db->group_start()
            ->like('namalengkap', $q)
            ->or_like('email', $q)
            ->or_like('nohp', $q)
            ->or_like('idjemaat', $q)
        ->group_end();
        $this->db->order_by('namalengkap', 'ASC')->limit(20);

        $rows = array();
        foreach ($this->db->get()->result_array() as $row) {
            $rows[] = $this->_format($row);
        }

        return $this->_kirim(array('success' => true, 'data' => $rows));
    }

    // GET /api/internal/jemaat/{idjemaat}
    public function detail($idjemaat = '')
    {
        $row = $this->db->select(self::FIELD)->from('v_jemaat')
            ->where('idjemaat', (string) $idjemaat)
            ->get()->row_array();

        if (!$row) {
            return $this->_kirim(array('success' => false, 'msg' => 'Data jemaat tidak ditemukan.'), 404);
        }

        return $this->_kirim(array('success' => true, 'data' => $this->_format($row)));
    }

    private function _cekKunci()
    {
        $kirim = $this->input->get_request_header('X-Internal-Key', true);
        $kunci = (string) config_item('internal_api_key');

        if ($kunci === '' || !is_string($kirim) || !hash_equals($kunci, $kirim)) {
            $this->_kirim(array('success' => false, 'msg' => 'Unauthorized'), 401);
            exit;
        }
    }

    private function _format(array $row)
    {
        return array(
            'idjemaat' => $row['idjemaat'],
            'noaj' => $row['noaj'],
            'namalengkap' => $row['namalengkap'],
            'email' => $row['email'],
            'nohp' => $row['nohp'],
            'statusjemaat' => $row['statusjemaat'],
            'foto' => !empty($row['foto']) ? base_url('myesc.id/admin/uploads/jemaat/' . $row['foto']) : null,
            'statusverifikasiwa' => (string) $row['statusverifikasiwa'] === '1',
            'statusverifikasiemail' => (string) $row['statusverifikasiemail'] === '1',
        );
    }

    private function _kirim($data, $status = 200)
    {
        $this->output
            ->set_content_type('application/json')
            ->set_status_header($status)
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE));
    }
}

/* End of file Internal_jemaat.php */
/* Location: ./application/controllers/api/Internal_jemaat.php */
