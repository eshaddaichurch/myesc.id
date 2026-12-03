<?php
defined('BASEPATH') or exit('No direct script access allowed');

class AbsendcApi extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();

        error_reporting(0);
        ini_set('display_errors', 0);

        header('Content-Type: application/json');

        $this->load->model('AbsendcModel');
        $this->load->helper('mdata_helper');
    }

    /*
     * ===============================
     * HELPER RESPONSE
     * ===============================
     */
    private function response($status, $data = [], $message = '')
    {
        echo json_encode([
            'status' => $status,
            'message' => $message,
            'data' => $data
        ]);
        exit;
    }

    /*
     * ===============================
     * VALIDASI HEADER IDDC
     * ===============================
     */
    private function validateIddcHeader()
    {
        $headers = $this->input->request_headers();

        // debug kalau perlu
        // file_put_contents('headers.log', json_encode($headers));

        $iddc = null;

        if (isset($headers['iddc'])) {
            $iddc = $headers['iddc'];
        } elseif (isset($headers['IDDC'])) {
            $iddc = $headers['IDDC'];
        } elseif (isset($headers['Http-Iddc'])) {
            $iddc = $headers['Http-Iddc'];
        } elseif (isset($_SERVER['HTTP_IDDC'])) {
            $iddc = $_SERVER['HTTP_IDDC'];
        }

        if (!$iddc) {
            $this->response(false, [], 'Header iddc wajib');
        }

        return $iddc;
    }

    /*
     * ===============================
     * 📌 MEMBER DC
     * ===============================
     */
    public function member()
    {
        $iddc = $this->validateIddcHeader();

        $data = $this
            ->db
            ->where('iddc', $iddc)
            ->order_by('namalengkap', 'ASC')
            ->get('v_dcmember')
            ->result();

        $this->response(true, [
            'total' => count($data),
            'data' => $data
        ]);
    }

    // Tambahkan ke dalam class AbsendcApi.
    private function validateJenisPertemuan($raw)
    {
        $jenis = $raw['jenis_pertemuan'] ?? '';

        if (!in_array($jenis, ['dc_reguler', 'one_on_one'], true)) {
            $this->response(
                false,
                [],
                'Jenis pertemuan wajib dipilih dan tidak valid'
            );
        }

        return $jenis;
    }

    /*
     * ===============================
     * 📌 LIST ABSENSI
     * ===============================
     */
    // Ganti method list() dengan ini.
    public function list()
    {
        $iddc = $this->validateIddcHeader();

        // get_all() harus menyertakan kolom jenis_pertemuan.
        $rs = $this->AbsendcModel->get_all($iddc);

        $data = [];
        foreach ($rs->result() as $row) {
            $data[] = [
                'idabsen' => $row->idabsen,
                'tglabsen' => $row->tglabsen,
                'totalpeserta' => (int) $row->totalpeserta,
                'keterangan' => $row->keterangan,
                'jenis_pertemuan' => $row->jenis_pertemuan ?? null,
                'formatted_date' => formatHariTanggalJam($row->tglabsen),
                'foto' => $row->foto
            ];
        }

        $this->response(true, $data);
    }

    /*
     * ===============================
     * 📌 DETAIL ABSENSI
     * ===============================
     */
    public function detail($idabsen)
    {
        $iddc = $this->validateIddcHeader();

        $rs = $this->AbsendcModel->get_detail_absensi($idabsen);
        if ($rs->num_rows() === 0) {
            $this->response(false, [], 'Data absensi tidak ditemukan');
        }

        $row = $rs->row();

        // Proteksi DC
        // if ($row->iddc !== $iddc) {
        //     $this->response(false, [], 'Akses ditolak');
        // }

        if ((string) $row->iddc !== (string) $iddc) {
            $this->response(false, [], 'Akses ditolak');
        }
        

        $peserta = $this->AbsendcModel->get_peserta_absensi($idabsen);

        $this->response(true, [
            'absensi' => [
                'idabsen' => $row->idabsen,
                'tglabsen' => $row->tglabsen,
                'keterangan' => $row->keterangan,
                'totalpeserta' => (int) $row->totalpeserta,
                'formatted_date' => formatHariTanggalJam($row->tglabsen),
                'jenis_pertemuan' => $row->jenis_pertemuan ?? null,
                'foto' => $row->foto
            ],
            'peserta' => $peserta->result_array()
        ]);
    }

    /*
     * ===============================
     * 📌 SIMPAN ABSENSI
     * ===============================
     */
    // public function simpan()
    // {
    //     try {
    //         $raw = json_decode($this->input->raw_input_stream, true);

    //         if (!$raw) {
    //             $this->response(false, [], 'Payload JSON kosong');
    //             return;
    //         }

    //         if (empty($raw['iddc'])) {
    //             $this->response(false, [], 'iddc wajib');
    //             return;
    //         }

    //         if (empty($raw['idpengguna'])) {
    //             $this->response(false, [], 'idpengguna wajib');
    //             return;
    //         }

    //         if (!isset($raw['idjemaat']) || !is_array($raw['idjemaat'])) {
    //             $this->response(false, [], 'Data idjemaat tidak valid');
    //             return;
    //         }

    //         $data = [
    //             'iddc'         => $raw['iddc'],
    //             'idpengguna'   => $raw['idpengguna'],
    //             'keterangan'   => $raw['keterangan'] ?? '',
    //             'totalpeserta' => count($raw['idjemaat']),
    //             'tglabsen'     => date('Y-m-d H:i:s'),
    //         ];

    //         $this->db->trans_begin();
    //         $this->db->insert('dcabsen', $data);

    //         if ($this->db->trans_status() === FALSE) {
    //             $error = $this->db->error();
    //             $this->db->trans_rollback();

    //             $this->response(false, [
    //                 'db_error' => $error,
    //                 'payload'  => $data
    //             ], 'Gagal menyimpan absensi');
    //             return;
    //         }

    //         $this->db->trans_commit();

    //         $this->response(true, [], 'Absensi berhasil disimpan');
    //         return;

    //     } catch (Throwable $e) {
    //         $this->response(false, [
    //             'exception' => $e->getMessage()
    //         ], 'Exception server');
    //         return;
    //     }
    // }

    public function simpan()
    {
        try {
            $raw = json_decode($this->input->raw_input_stream, true);

            if (!$raw) {
                $this->response(false, [], 'Payload JSON kosong');
            }

            if (empty($raw['iddc'])) {
                $this->response(false, [], 'iddc wajib');
            }

            if (empty($raw['idpengguna'])) {
                $this->response(false, [], 'idpengguna wajib');
            }

            if (!isset($raw['idjemaat']) || !is_array($raw['idjemaat'])) {
                $this->response(false, [], 'Data idjemaat tidak valid');
            }

            $jenisPertemuan = $this->validateJenisPertemuan($raw);

            /*
             * ===============================
             * 🔥 HANDLE FOTO BASE64
             * ===============================
             */
            $nama_file = null;

            if (!empty($raw['foto'])) {
                // bersihkan prefix base64
                $base64 = preg_replace('#^image/\w+;base64,#i', '', $raw['foto']);
                $binary = base64_decode($base64);

                if ($binary === false) {
                    $this->response(false, [], 'Format foto tidak valid');
                }

                $folder = FCPATH . 'uploads/absensi/';
                if (!is_dir($folder)) {
                    mkdir($folder, 0755, true);
                }

                $nama_file = 'absen_' . date('Ymd_His') . '_' . uniqid() . '.jpg';
                file_put_contents($folder . $nama_file, $binary);
            }

            /*
             * ===============================
             * 🔥 INSERT DATABASE
             * ===============================
             */
            $this->db->trans_begin();

            $this->db->insert('dcabsen', [
                'iddc' => $raw['iddc'],
                'idpengguna' => $raw['idpengguna'],
                'keterangan' => $raw['keterangan'] ?? '',
                'totalpeserta' => count($raw['idjemaat']),
                'tglabsen' => !empty($raw['tglabsen']) ? $raw['tglabsen'] : date('Y-m-d H:i:s'),
                'jenis_pertemuan' => $jenisPertemuan,
                'foto' => $nama_file,  // ✅ BUKAN BASE64
            ]);

            $idabsen = $this->db->insert_id();

            foreach ($raw['idjemaat'] as $idjemaat) {
                $this->db->insert('dcabsen_detail', [
                    'idabsen' => $idabsen,
                    'idjemaat' => $idjemaat
                ]);
            }

            if ($this->db->trans_status() === FALSE) {
                $this->db->trans_rollback();
                $this->response(false, [], 'Gagal menyimpan absensi');
            }

            $this->db->trans_commit();

            $this->response(true, [
                'idabsen' => $idabsen
            ], 'Absensi berhasil disimpan');
        } catch (Throwable $e) {
            $this->response(false, [
                'exception' => $e->getMessage()
            ], 'Exception server');
        }
    }

    public function update()
    {
        $newPhotoPath = null;
        $transactionStarted = false;
        $folder = FCPATH . 'uploads/absensi/';

        try {
            $iddc = $this->validateIddcHeader();
            $raw = json_decode($this->input->raw_input_stream, true);

            if (!is_array($raw)) {
                $this->response(false, [], 'Payload JSON tidak valid');
            }

            $jenisPertemuan = $this->validateJenisPertemuan($raw);

            $idabsen = (int) ($raw['idabsen'] ?? 0);
            if ($idabsen <= 0) {
                $this->response(false, [], 'idabsen wajib');
            }

            if (!isset($raw['idjemaat']) || !is_array($raw['idjemaat'])) {
                $this->response(false, [], 'Data peserta tidak valid');
            }

            // Pastikan absensi ini milik DC dari header, bukan iddc dari body.
            $absensi = $this->db
                ->where('idabsen', $idabsen)
                ->where('iddc', $iddc)
                ->get('dcabsen')
                ->row();

            if (!$absensi) {
                $this->response(false, [], 'Absensi tidak ditemukan atau akses ditolak');
            }

            $pesertaIds = [];
            foreach ($raw['idjemaat'] as $idjemaat) {
                $idjemaat = (int) $idjemaat;
                if ($idjemaat > 0) {
                    $pesertaIds[$idjemaat] = $idjemaat;
                }
            }
            $pesertaIds = array_values($pesertaIds);

            if (count($pesertaIds) === 0) {
                $this->response(false, [], 'Pilih minimal satu peserta');
            }

            $tglabsen = trim($raw['tglabsen'] ?? '');
            $parsedDate = DateTime::createFromFormat('Y-m-d H:i:s', $tglabsen);

            if (!$parsedDate || $parsedDate->format('Y-m-d H:i:s') !== $tglabsen) {
                $this->response(false, [], 'Format tanggal absensi tidak valid');
            }

            $dataHeader = [
                'keterangan'   => $raw['keterangan'] ?? '',
                'totalpeserta' => count($pesertaIds),
                'jenis_pertemuan' => $jenisPertemuan,
                'tglabsen'     => $tglabsen,
            ];

            // Foto lama tetap dipakai jika body tidak mengirim foto baru.
            if (!empty($raw['foto'])) {
                $base64 = preg_replace('#^image/\w+;base64,#i', '', $raw['foto']);
                $binary = base64_decode($base64, true);

                if ($binary === false) {
                    $this->response(false, [], 'Format foto tidak valid');
                }

                if (!is_dir($folder) && !@mkdir($folder, 0755, true)) {
                    $this->response(false, [], 'Folder foto tidak dapat dibuat');
                }

                $namaFile = 'absen_' . date('Ymd_His') . '_' . uniqid() . '.jpg';
                $newPhotoPath = $folder . $namaFile;

                if (@file_put_contents($newPhotoPath, $binary) === false) {
                    $newPhotoPath = null;
                    $this->response(false, [], 'Foto gagal disimpan');
                }

                $dataHeader['foto'] = $namaFile;
            }

            $this->db->trans_begin();
            $transactionStarted = true;

            $this->db
                ->where('idabsen', $idabsen)
                ->where('iddc', $iddc)
                ->update('dcabsen', $dataHeader);

            $this->db
                ->where('idabsen', $idabsen)
                ->delete('dcabsen_detail');

            foreach ($pesertaIds as $idjemaat) {
                $this->db->insert('dcabsen_detail', [
                    'idabsen' => $idabsen,
                    'idjemaat' => $idjemaat,
                ]);
            }

            if ($this->db->trans_status() === false) {
                $this->db->trans_rollback();
                $transactionStarted = false;

                if ($newPhotoPath && is_file($newPhotoPath)) {
                    @unlink($newPhotoPath);
                }

                $this->response(false, [], 'Gagal memperbarui absensi');
            }

            $this->db->trans_commit();
            $transactionStarted = false;

            // Hapus foto lama hanya setelah perubahan database berhasil.
            if ($newPhotoPath && !empty($absensi->foto)) {
                $oldPhotoPath = $folder . basename($absensi->foto);
                if (is_file($oldPhotoPath)) {
                    @unlink($oldPhotoPath);
                }
            }

            $this->response(
                true,
                ['idabsen' => $idabsen],
                'Absensi berhasil diperbarui'
            );
        } catch (Throwable $e) {
            if ($transactionStarted) {
                $this->db->trans_rollback();
            }

            if ($newPhotoPath && is_file($newPhotoPath)) {
                @unlink($newPhotoPath);
            }

            log_message('error', 'Gagal update absensi: ' . $e->getMessage());
            $this->response(false, [], 'Gagal memperbarui absensi');
        }
    }
}
