<?php

require_once "../config.php";
require_once "../helpers/response.php";

$method = $_SERVER['REQUEST_METHOD'];
$q_dasar = "SELECT m.id, m.nama, m.nim, j.nama_jurusan AS jurusan FROM mahasiswa m LEFT JOIN jurusan j ON m.jurusan_id = j.id";

switch ($method) {
    case 'GET':
        // get by id
        if(isset($_GET['id'])) {
            $id = (int) $_GET['id'];
            $stmt = mysqli_prepare($koneksi, "$q_dasar WHERE m.id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if(!$data) {
                sendResponse(false, "mahasiswa tidak ditemukan", null, 404);
            }
            sendResponse(true, "berhasil", $data, 200);
        }

        // get by search
        if(isset($_GET['search'])) {
            $search = "%" . $_GET['search'] . "%";
            $stmt = mysqli_prepare($koneksi, "$q_dasar WHERE m.nama LIKE ? OR m.nim LIKE ? ORDER BY m.id DESC");
            mysqli_stmt_bind_param($stmt, 'ss', $search, $search);
            mysqli_stmt_execute($stmt);
            $data = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
            sendResponse(true, "berhasil", $data, 200);
        }

        // get all
        $r = mysqli_query($koneksi, "$q_dasar ORDER BY m.id DESC");
        if(!$r) {
            sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
        }
        sendResponse(true, "berhasil", mysqli_fetch_all($r, MYSQLI_ASSOC), 200);
        break;

    case 'POST':
        
        $input = json_decode(file_get_contents("php://input"), true);

        if(!$input || !isset($input['nama']) || !isset($input['nim']) || !isset($input['jurusan_id'])) {
            sendResponse(false, "field nama, nim, jurusan_id tidak boleh kosong", null, 400);
        }

        $nama = $input['nama'];
        $nim = $input['nim'];
        $jurusan_id = $input['jurusan_id'];

        // cek jurusan
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $jurusan_id);
        mysqli_stmt_execute($stmt);
        if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "jurusan id tidak ditemukan", null, 404);
        }

        // cek nim
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE nim = ?");
        mysqli_stmt_bind_param($stmt, "s", $nim);
        mysqli_stmt_execute($stmt);
        $r_nim = mysqli_stmt_get_result($stmt);

        if(mysqli_num_rows($r_nim) > 0) {
            sendResponse(false, "nim sudah terdaftar", null, 409);
        }

        // simpan
        $q = "INSERT INTO mahasiswa (nama, nim, jurusan_id, created_at) VALUES (?, ?, ?, CURDATE())";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, "ssi", $nama, $nim, $jurusan_id);

        // jika berhasil
        if(mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data tersimpan", ['id' => mysqli_insert_id($koneksi)], 201);
        } else {
            sendResponse(false, "query gagal: ". mysqli_error($koneksi), null, 500);
        }
        break;

    case 'PUT':
        case 'PUT':
        // cek id
        if(!isset($_GET['id'])) {
            sendResponse(false, "id wajib di isi di url", null, 400);
        }

        // validasi input
        $input = json_decode(file_get_contents("php://input"), true);
        // validasi input
        if(!$input || !isset($input['nama']) || !isset($input['nim']) || !isset($input['jurusan_id'])) {
            sendResponse(false, "field nama, nim, jurusan_id tidak boleh kosong", null, 400);
        }

        $id = (int) ($_GET['id'] ?? 0);
        $nama = $input['nama'];
        $nim = $input['nim'];
        $jurusan_id = (int) $input['jurusan_id'];

        // cek nim by id
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "mahasiswa tidak ditemukan", null, 404);
        }

        // cek jurusan
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $jurusan_id);
        mysqli_stmt_execute($stmt);
        $r_jurusan = mysqli_stmt_get_result($stmt);

        if(mysqli_num_rows($r_jurusan) == 0) {
            sendResponse(false, "jurusan id tidak ditemukan", null, 404);
        }

        // cek nim no unique kecuali id yg akan di ubah
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE nim = ? AND id != ?");
        mysqli_stmt_bind_param($stmt, "si", $nim, $id);
        mysqli_stmt_execute($stmt);
        $r_nim = mysqli_stmt_get_result($stmt);

        if(mysqli_num_rows($r_nim) > 0) {
            sendResponse(false, "nim sudah terdaftar", null, 409);
        }

        // update
        $q = "UPDATE mahasiswa SET nama = ?, nim = ?, jurusan_id = ? WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, "ssii", $nama, $nim, $jurusan_id, $id);

        if(mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data berhasil di perbarui", ["id" => $id], 200);
        } else {
            sendResponse(false, "query gagal: ". mysqli_error($koneksi), null, 500);
        }

        break;

    case 'PUT':
        // cek id
        if(!isset($_GET['id'])) {
            sendResponse(false, "id wajib di isi di url", null, 400);
        }

        // validasi input
        $input = json_decode(file_get_contents("php://input"), true);
        // validasi input
        if(!$input || !isset($input['nama']) || !isset($input['nim']) || !isset($input['jurusan_id'])) {
            sendResponse(false, "field nama, nim, jurusan_id tidak boleh kosong", null, 400);
        }

        $id = (int) ($_GET['id'] ?? 0);
        $nama = $input['nama'];
        $nim = $input['nim'];
        $jurusan_id = (int) $input['jurusan_id'];

        // cek nim by id
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "mahasiswa tidak ditemukan", null, 404);
        }

        // cek jurusan
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $jurusan_id);
        mysqli_stmt_execute($stmt);
        $r_jurusan = mysqli_stmt_get_result($stmt);

        if(mysqli_num_rows($r_jurusan) == 0) {
            sendResponse(false, "jurusan id tidak ditemukan", null, 404);
        }

        // cek nim no unique kecuali id yg akan di ubah
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE nim = ? AND id != ?");
        mysqli_stmt_bind_param($stmt, "si", $nim, $id);
        mysqli_stmt_execute($stmt);
        $r_nim = mysqli_stmt_get_result($stmt);

        if(mysqli_num_rows($r_nim) > 0) {
            sendResponse(false, "nim sudah terdaftar", null, 409);
        }

        // update
        $q = "UPDATE mahasiswa SET nama = ?, nim = ?, jurusan_id = ? WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, "ssii", $nama, $nim, $jurusan_id, $id);

        if(mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data berhasil di perbarui", ["id" => $id], 200);
        } else {
            sendResponse(false, "query gagal: ". mysqli_error($koneksi), null, 500);
        }

        break;

    case "DELETE":
        // cek id
        if(!isset($_GET['id'])) {
            sendResponse(false, "id wajib di isi di url", null, 400);
        }
        $id = (int) ($_GET['id'] ?? 0);

        // cek nim by id
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "mahasiswa tidak ditemukan", null, 404);
        }

        // hapus
        $q = "DELETE FROM mahasiswa WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, "i", $id);
        if(mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data berhasil dihapus", ["id" => $id], 200);
        } else {
            sendResponse(false, "query gagal: ". mysqli_error($koneksi), null, 500);
        }

        break;
    default:
        sendResponse(false, "method not allowed", null, 405);
}