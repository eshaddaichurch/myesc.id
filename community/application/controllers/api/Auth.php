<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Login_model');
        header('Content-Type: application/json');
    }

    public function login()
    {
        // Ambil raw JSON
        $raw = file_get_contents("php://input");
        $input = json_decode($raw, true);

        $username = trim($input['username'] ?? '');
        $password = trim($input['password'] ?? '');

        if ($username === '' || $password === '') {
            echo json_encode([
                'status' => false,
                'message' => 'Username dan password wajib diisi',
                'data' => null
            ]);
            return;
        }

        // ⚠️ JANGAN lowercase username
        $user = $this->Login_model->cek_login(
            $username,
            md5($password)
        );

        if ($user->num_rows() === 0) {
            echo json_encode([
                'status' => false,
                'message' => 'Username atau password salah',
                'data' => null
            ]);
            return;
        }

        $u = $user->row();
        $token = bin2hex(random_bytes(32));
        $tokenSaved = $this->db->insert('apptoken', [
            'idjemaat' => $u->idjemaat,
            'token' => $token,
            'created_at' => date('Y-m-d H:i:s'),
            'expired_at' => date('Y-m-d H:i:s', strtotime('+30 days')),
        ]);

        if (!$tokenSaved) {
            $this->output->set_status_header(500);
            echo json_encode([
                'status' => false,
                'message' => 'Sesi login gagal dibuat',
                'data' => null
            ]);
            return;
        }

        echo json_encode([
            'status' => true,
            'message' => 'Login berhasil',
            'data' => [
                'idjemaat'    => $u->idjemaat,
                'iddc'        => $u->iddc,
                'namalengkap' => $u->namalengkap,
                'username'    => $u->username,
                'token'       => $token
            ]
        ]);
    }
}
