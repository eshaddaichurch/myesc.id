<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dcmember extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        header('Content-Type: application/json');
        $this->load->model('App'); // untuk getKelasJemaat
    }

    /**
     * LIST MEMBER BY DC
     * /api/dcmember?iddc=DGX01
     */
    public function index()
    {
        $iddc = $this->input->get('iddc');

        if (!$iddc) {
            echo json_encode([
                'status' => false,
                'message' => 'iddc wajib diisi'
            ]);
            return;
        }

        $data = $this->db
            ->where('iddc', $iddc)
            ->order_by('namalengkap', 'ASC')
            ->get('v_dcmember')
            ->result();

        echo json_encode([
            'status' => true,
            'total'  => count($data),
            'data'   => $data
        ]);
    }

    /**
     * DETAIL MEMBER + KELAS
     * /api/dcmember/detail?id=2401170016
     */
    public function detail()
    {
        $idjemaat = $this->input->get('id');

        if (!$idjemaat) {
            echo json_encode([
                'status' => false,
                'message' => 'id jemaat wajib diisi'
            ]);
            return;
        }

        // === DATA MEMBER ===
        $member = $this->db
            ->where('idjemaat', $idjemaat)
            ->get('v_dcmember')
            ->row();

        if (!$member) {
            echo json_encode([
                'status' => false,
                'message' => 'Data tidak ditemukan'
            ]);
            return;
        }

        // === KELAS YANG DIIKUTI ===
        $kelas = [];
        $rsKelas = $this->App->getKelasJemaat($idjemaat);

        if ($rsKelas && $rsKelas->num_rows() > 0) {
            foreach ($rsKelas->result() as $row) {
                $kelas[] = [
                    'namakelas' => $row->namakelas
                ];
            }
        }

        $actorId = $this->_authenticatedIdjemaat();
        $canUpdateStatus = $actorId
            ? $this->_isActiveDmInDc($actorId, $member->iddc)
            : false;

        echo json_encode([
            'status' => true,
            'data'   => $member,
            'kelas'  => $kelas,
            'permissions' => [
                'can_update_status' => $canUpdateStatus
            ]
        ]);
    }

    /**
     * POST /api/dcmember/update_status
     * Header: X-Auth-Token: <token login>
     * JSON: iddcmember, statusaktif, keterangan
     */
    public function update_status()
    {
        $actorId = $this->_authenticatedIdjemaat();
        if (!$actorId) {
            $this->output->set_status_header(401);
            echo json_encode([
                'status' => false,
                'message' => 'Token tidak valid atau sudah kedaluwarsa. Silakan login kembali.'
            ]);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $this->input->post(NULL, true);
        }
        if (!is_array($input)) {
            $input = [];
        }

        $iddcmember = trim((string) ($input['iddcmember'] ?? ''));
        $statusaktif = trim((string) ($input['statusaktif'] ?? ''));
        $keterangan = trim((string) ($input['keterangan'] ?? ''));

        if (
            $iddcmember === '' ||
            !in_array($statusaktif, ['Aktif', 'Tidak Aktif'], true)
        ) {
            $this->output->set_status_header(422);
            echo json_encode([
                'status' => false,
                'message' => 'ID anggota dan status aktif yang valid wajib diisi.'
            ]);
            return;
        }

        if ($statusaktif === 'Tidak Aktif' && $keterangan === '') {
            $this->output->set_status_header(422);
            echo json_encode([
                'status' => false,
                'message' => 'Keterangan wajib diisi untuk status Tidak Aktif.'
            ]);
            return;
        }

        $target = $this->db
            ->select('iddcmember, iddc, idjemaat')
            ->where('iddcmember', $iddcmember)
            ->get('dcmember')
            ->row();

        if (!$target) {
            $this->output->set_status_header(404);
            echo json_encode([
                'status' => false,
                'message' => 'Data anggota DC tidak ditemukan.'
            ]);
            return;
        }

        if (!$this->_isActiveDmInDc($actorId, $target->iddc)) {
            $this->output->set_status_header(403);
            echo json_encode([
                'status' => false,
                'message' => 'Hanya DM aktif dari DC ini yang dapat mengubah status anggota.'
            ]);
            return;
        }

        if ($statusaktif === 'Aktif') {
            $duplikat = $this->db
                ->from('dcmember')
                ->where('idjemaat', $target->idjemaat)
                ->where('statusaktif', 'Aktif')
                ->where('iddcmember !=', $iddcmember)
                ->count_all_results();

            if ($duplikat > 0) {
                $this->output->set_status_header(409);
                echo json_encode([
                    'status' => false,
                    'message' => 'Jemaat ini sudah memiliki keanggotaan DC aktif.'
                ]);
                return;
            }
        }

        $this->db->trans_begin();
        $updated = $this->db
            ->where('iddcmember', $iddcmember)
            ->where('iddc', $target->iddc)
            ->update('dcmember', [
                'statusaktif' => $statusaktif,
                'keterangan' => $keterangan,
                'tanggalupdate' => date('Y-m-d H:i:s')
            ]);

        if (!$updated || $this->db->trans_status() === false) {
            $this->db->trans_rollback();
            $this->output->set_status_header(500);
            echo json_encode([
                'status' => false,
                'message' => 'Status anggota gagal diperbarui.'
            ]);
            return;
        }

        $this->db->trans_commit();
        echo json_encode([
            'status' => true,
            'message' => 'Status anggota berhasil diperbarui.'
        ]);
    }

    private function _authenticatedIdjemaat()
    {
        $token = $this->input->get_request_header('X-Auth-Token', true);
        if (!$token && isset($_SERVER['HTTP_X_AUTH_TOKEN'])) {
            $token = $_SERVER['HTTP_X_AUTH_TOKEN'];
        }
        $token = trim((string) $token);

        if ($token === '') {
            return null;
        }

        $row = $this->db->query(
            'SELECT idjemaat, expired_at FROM apptoken WHERE token = ?',
            [$token]
        )->row();

        if (!$row || strtotime($row->expired_at) <= time()) {
            return null;
        }

        return $row->idjemaat;
    }

    private function _isActiveDmInDc($idjemaat, $iddc)
    {
        $rows = $this->db
            ->select('statuskeanggotaan')
            ->where('idjemaat', $idjemaat)
            ->where('iddc', $iddc)
            ->where('statusaktif', 'Aktif')
            ->get('dcmember')
            ->result();

        foreach ($rows as $row) {
            if (strtolower(trim($row->statuskeanggotaan)) === 'disciples maker') {
                return true;
            }
        }

        return false;
    }
}
