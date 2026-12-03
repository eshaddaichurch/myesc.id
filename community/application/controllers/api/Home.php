<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Home extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        header('Content-Type: application/json');
    }

    public function index()
    {
        $iddc = $this->input->get('iddc');

        $counts = $this->db->query("
            SELECT COUNT(CASE WHEN statuskeanggotaan = 'Disciples maker' THEN 1 END) AS dm,
                   COUNT(CASE WHEN statuskeanggotaan = 'Core Team' THEN 1 END) AS core,
                   COUNT(CASE WHEN statuskeanggotaan = 'Anggota' THEN 1 END) AS member_count
            FROM v_dcmember
            WHERE iddc = ? AND statusaktif = 'Aktif'
        ", [$iddc])->row();
        $core = (int) $counts->core;
        $member = (int) $counts->member_count;

        // Ambil data user berdasarkan iddc (DM nya)
        $user = $this->db->query("
        SELECT j.foto, j.namalengkap
        FROM v_dcmember v
        JOIN jemaat j ON j.idjemaat = v.idjemaat
        WHERE v.iddc = ?
        AND v.statuskeanggotaan = 'Disciples maker'
        LIMIT 1
        ", [$iddc])->row();

        echo json_encode([
            'status' => true,
            'data' => [
                'dm' => (int) $counts->dm,
                'core' => $core,
                'member' => $member,
                'total' => $core + $member,
                'foto' => !empty($user->foto) ? 'https://myesc.id/myesc.id/admin/uploads/jemaat/' . $user->foto : null,
            ]
        ]);
    }
}
