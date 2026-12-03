<?php
defined('BASEPATH') or exit('No direct script access allowed');

class AbsendcModel extends CI_Model
{
    public function get_all($iddc = null)
    {
        if ($iddc === null) {
            $iddc = $this->session->userdata('iddc');
        }

        return $this->db
            ->select(
                'idabsen, iddc, idpengguna, tglabsen, foto, keterangan, jenis_pertemuan, totalpeserta'
            )
            ->where('iddc', $iddc)
            ->order_by('tglabsen', 'DESC')
            ->get('dcabsen');
    }

    public function get_by_id($idabsen)
    {
        return $this->db
            ->where('idabsen', $idabsen)
            ->get('dcabsen');
    }

    public function get_detail_absensi($idabsen)
    {
        return $this->db
            ->select(
                'idabsen, iddc, idpengguna, tglabsen, keterangan, jenis_pertemuan, totalpeserta, foto'
            )
            ->where('idabsen', $idabsen)
            ->get('dcabsen');
    }

    public function get_peserta_absensi($idabsen)
    {
        return $this->db
            ->select('b.idjemaat, j.namalengkap, j.foto')
            ->from('dcabsen_detail b')
            ->join('jemaat j', 'b.idjemaat = j.idjemaat', 'left')
            ->where('b.idabsen', $idabsen)
            ->order_by('j.namalengkap', 'ASC')
            ->get();
    }

    public function simpan($dataHeader, $dataJemaat)
    {
        if (!is_array($dataJemaat) || empty($dataJemaat)) {
            return false;
        }

        $dataJemaat = array_values(array_unique($dataJemaat));
        $dataHeader['totalpeserta'] = count($dataJemaat);

        try {
            $this->db->trans_begin();

            $this->db->insert('dcabsen', $dataHeader);
            $idabsen = $this->db->insert_id();

            if (!$idabsen) {
                $this->db->trans_rollback();
                return false;
            }

            $absenHadir = [];
            foreach ($dataJemaat as $idjemaat) {
                $absenHadir[] = [
                    'idabsen' => $idabsen,
                    'idjemaat' => $idjemaat,
                ];
            }

            $this->db->insert_batch('dcabsen_detail', $absenHadir);

            if ($this->db->trans_status() === false) {
                $this->db->trans_rollback();
                return false;
            }

            $this->db->trans_commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->trans_rollback();
            log_message('error', 'Gagal menyimpan absensi: ' . $e->getMessage());
            return false;
        }
    }

    public function get_member_dc($iddc)
    {
        return $this->db
            ->select('idjemaat, namalengkap, statuskeanggotaan')
            ->from('jemaat')
            ->where('iddc', $iddc)
            ->order_by('namalengkap', 'ASC')
            ->get();
    }
}