<?php
session_start();
require_once 'koneksi.php';
$koneksi = $koneksi ?? $conn;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$koneksi->set_charset('utf8mb4');

function aman($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function angka($v)
{
    return number_format((float)$v, 2, ',', '.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$input = [
    'id_setoran' => '',
    'id_nasabah' => '',
    'id_petugas' => '',
    'tgl_setoran' => date('Y-m-d\TH:i'),
];
$message = '';
$edit = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = trim((string)($_POST['id_setoran'] ?? ''));

    try {
        if ($id === '' || strlen($id) > 4) {
            throw new RuntimeException('ID setoran tidak valid (maksimal 4 karakter).');
        }

        if ($aksi === 'delete') {
            // Cek relasi manual karena tabel tidak menggunakan Foreign Key
            $cek = $koneksi->prepare('SELECT 1 FROM tbl_detail_setoran WHERE id_setoran=? LIMIT 1');
            $cek->bind_param('s', $id);
            $cek->execute();
            if ($cek->get_result()->fetch_row()) {
                throw new RuntimeException('Data setoran masih digunakan di detail setoran.');
            }

            $stmt = $koneksi->prepare('DELETE FROM tbl_setoran_1020 WHERE id_setoran=?');
            $stmt->bind_param('s', $id);
            $stmt->execute();
            header('Location: setoran.php?success=3');
            exit;
        }

        if (!in_array($aksi, ['create', 'update'], true)) {
            throw new RuntimeException('Aksi tidak valid.');
        }

        $edit = $aksi === 'update';
        foreach ($input as $k => $v) {
            $input[$k] = trim((string)($_POST[$k] ?? ''));
        }

        $idNasabah = $input['id_nasabah'];
        $idPetugas = $input['id_petugas'];
        $tglRaw    = $input['tgl_setoran'];

        $d = DateTime::createFromFormat('Y-m-d\TH:i', $tglRaw)
            ?: DateTime::createFromFormat('Y-m-d H:i:s', $tglRaw);

        if ($idNasabah === '' || $idPetugas === '' || !$d) {
            throw new RuntimeException('Lengkapi data dengan benar.');
        }

        $tglSetoran = $d->format('Y-m-d H:i:s');

        // Validasi manual karena tabel tidak menggunakan Foreign Key
        $stmt = $koneksi->prepare('SELECT id_nasabah FROM tbl_nasabah_1020 WHERE id_nasabah=?');
        $stmt->bind_param('s', $idNasabah);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) {
            throw new RuntimeException('Nasabah tidak ditemukan.');
        }

        $stmt = $koneksi->prepare('SELECT id_petuas FROM tbl_petugas_1020 WHERE id_petuas=?');
        $stmt->bind_param('s', $idPetugas);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) {
            throw new RuntimeException('Petugas tidak ditemukan.');
        }

        if ($edit) {
            $stmt = $koneksi->prepare('SELECT id_setoran FROM tbl_setoran_1020 WHERE id_setoran=?');
            $stmt->bind_param('s', $id);
            $stmt->execute();
            if (!$stmt->get_result()->fetch_assoc()) {
                throw new RuntimeException('Data setoran tidak ditemukan.');
            }

            $stmt = $koneksi->prepare(
                'UPDATE tbl_setoran_1020 SET id_nasabah=?, id_petugas=?, tgl_setoran=? WHERE id_setoran=?'
            );
            $stmt->bind_param('ssss', $idNasabah, $idPetugas, $tglSetoran, $id);
        } else {
            $stmt = $koneksi->prepare(
                'INSERT INTO tbl_setoran_1020 (id_setoran, id_nasabah, id_petugas, tgl_setoran) VALUES (?, ?, ?, ?)'
            );
            $stmt->bind_param('ssss', $id, $idNasabah, $idPetugas, $tglSetoran);
        }

        $stmt->execute();
        header('Location: setoran.php?success=' . ($edit ? '2' : '1'));
        exit;
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        $message = match ($e->getCode()) {
            1062 => 'ID setoran sudah terdaftar.',
            1452 => 'Nasabah atau petugas tidak ditemukan.',
            1451 => 'Data masih digunakan.',
            default => 'Operasi database gagal.',
        };
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $stmt = $koneksi->prepare('SELECT * FROM tbl_setoran_1020 WHERE id_setoran=?');
    $id = (string)$_GET['edit'];
    $stmt->bind_param('s', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();

    if ($data) {
        $data['tgl_setoran'] = date('Y-m-d\TH:i', strtotime($data['tgl_setoran']));
        $input = $data;
        $edit = true;
    } else {
        $message = 'Data setoran tidak ditemukan.';
    }
}

$nasabah = $koneksi->query(
    'SELECT id_nasabah, nama_nasabah FROM tbl_nasabah_1020 ORDER BY nama_nasabah'
)->fetch_all(MYSQLI_ASSOC);

$petugas = $koneksi->query(
    'SELECT id_petuas, nama_petugas FROM tbl_petugas_1020 ORDER BY nama_petugas'
)->fetch_all(MYSQLI_ASSOC);

$result = $koneksi->query(
    'SELECT s.id_setoran, s.id_nasabah, n.nama_nasabah, s.id_petugas, p.nama_petugas, s.tgl_setoran,
            COALESCE(SUM(d.berat_kg), 0) AS total_berat,
            COALESCE(SUM(d.berat_kg * COALESCE(j.poin_per_kg, 0)), 0) AS total_poin
     FROM tbl_setoran_1020 s
     LEFT JOIN tbl_nasabah_1020 n ON n.id_nasabah = s.id_nasabah
     LEFT JOIN tbl_petugas_1020 p ON p.id_petuas = s.id_petugas
     LEFT JOIN tbl_detail_setoran d ON d.id_setoran = s.id_setoran
     LEFT JOIN tbl_jenis_sampah_1020 j ON j.kode_sampah = d.kode_sampah
     GROUP BY s.id_setoran, s.id_nasabah, n.nama_nasabah, s.id_petugas, p.nama_petugas, s.tgl_setoran
     ORDER BY s.id_setoran'
);

$success = $_GET['success'] ?? '';
$pesan_sukses = [
    '1' => 'Data berhasil ditambahkan!',
    '2' => 'Data berhasil diperbarui!',
    '3' => 'Data berhasil dihapus!',
];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Data Setoran - Bank Sampah Sejahtera</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="site-header">
    <div class="header-inner">
      <h1 class="brand">Bank Sampah Sejahtera</h1>
      <nav>
        <ul class="nav-list">
          <li><a href="index.php">Home</a></li>
          <li><a href="nasabah.php">Data Nasabah</a></li>
          <li><a href="petugas.php">Data Petugas</a></li>
          <li><a href="hadiah.php">Data Hadiah</a></li>
          <li><a href="jenis_sampah.php">Data Jenis Sampah</a></li>
          <li><a href="setoran.php" class="active">Data Setoran</a></li>
          <li><a href="penukaran.php">Data Penukaran</a></li>
          <li><a href="detail_setoran.php">Detail Setoran</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <div class="page-wrapper">
    <aside class="sidebar">
      <h2>♻️ BANK SAMPAH</h2>
      <a href="index.php">🏠 Dashboard</a>
      <a href="nasabah.php">👤 Data Nasabah</a>
      <a href="petugas.php">🧑‍💼 Data Petugas</a>
      <a href="hadiah.php">🎁 Data Hadiah</a>
      <a href="jenis_sampah.php">🗑️ Data Jenis Sampah</a>
      <a href="setoran.php" class="active">📥 Data Setoran</a>
      <a href="penukaran.php">🔄 Data Penukaran</a>
      <a href="detail_setoran.php">📝 Detail Setoran</a>
    </aside>

    <main class="content-area">
      <div class="container">
        <h2>📥 Data Setoran</h2>
        <?php if ($message !== ''): ?>
          <div class="alert error"><?= aman($message) ?></div>
        <?php endif; ?>
        <?php if (isset($pesan_sukses[$success])): ?>
          <div class="alert"><?= aman($pesan_sukses[$success]) ?></div>
        <?php endif; ?>
        <?php if (!$nasabah || !$petugas): ?>
          <div class="alert error">Isi data nasabah dan petugas terlebih dahulu.</div>
        <?php endif; ?>

        <form method="POST" action="setoran.php">
          <h3><?= $edit ? '✏️ Edit Setoran' : '➕ Tambah Setoran' ?></h3>
          <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
          <input type="hidden" name="aksi" value="<?= $edit ? 'update' : 'create' ?>">

          <label for="id_setoran">ID Setoran (max 4):</label>
          <input id="id_setoran" name="id_setoran" type="text" maxlength="4" placeholder="T001" value="<?= aman($input['id_setoran']) ?>" <?= $edit ? 'readonly' : '' ?> required>

          <label for="id_nasabah">Nasabah:</label>
          <select id="id_nasabah" name="id_nasabah" required>
            <option value="">-- Pilih Nasabah --</option>
            <?php foreach ($nasabah as $r): ?>
              <option value="<?= aman($r['id_nasabah']) ?>" <?= $input['id_nasabah'] === $r['id_nasabah'] ? 'selected' : '' ?>>
                <?= aman($r['id_nasabah'] . ' - ' . $r['nama_nasabah']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <label for="id_petugas">Petugas:</label>
          <select id="id_petugas" name="id_petugas" required>
            <option value="">-- Pilih Petugas --</option>
            <?php foreach ($petugas as $r): ?>
              <option value="<?= aman($r['id_petuas']) ?>" <?= $input['id_petugas'] === $r['id_petuas'] ? 'selected' : '' ?>>
                <?= aman($r['id_petuas'] . ' - ' . $r['nama_petugas']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <label for="tgl_setoran">Tanggal Setoran:</label>
          <input id="tgl_setoran" type="datetime-local" name="tgl_setoran" value="<?= aman($input['tgl_setoran']) ?>" required>

          <div class="form-actions">
            <button type="submit" <?= (!$nasabah || !$petugas) ? 'disabled' : '' ?>>
              <?= $edit ? '💾 Update' : '✅ Tambah' ?>
            </button>
            <?php if ($edit): ?>
              <a href="setoran.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
          </div>
        </form>

        <h3>📋 Daftar Setoran</h3>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID Setoran</th>
                <th>Nasabah</th>
                <th>Petugas</th>
                <th>Tanggal Setoran</th>
                <th>Total Berat</th>
                <th>Total Poin</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$result->num_rows): ?>
                <tr>
                  <td colspan="7" style="text-align:center">Belum ada data setoran.</td>
                </tr>
              <?php endif; ?>

              <?php while ($r = $result->fetch_assoc()): ?>
                <tr>
                  <?php foreach ([
                      $r['id_setoran'],
                      $r['id_nasabah'] . ' - ' . ($r['nama_nasabah'] ?? '-'),
                      $r['id_petugas'] . ' - ' . ($r['nama_petugas'] ?? '-'),
                      date('d/m/Y H:i', strtotime($r['tgl_setoran'])),
                      angka($r['total_berat']) . ' kg',
                      angka($r['total_poin']) . ' Poin',
                  ] as $v): ?>
                    <td><?= aman($v) ?></td>
                  <?php endforeach; ?>
                  <td>
                    <a class="btn-edit" href="setoran.php?edit=<?= urlencode($r['id_setoran']) ?>">Edit</a>
                    <form
                      method="POST"
                      action="setoran.php"
                      style="display:inline"
                      onsubmit="return confirm('Yakin menghapus data setoran?');"
                    >
                      <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="aksi" value="delete">
                      <input type="hidden" name="id_setoran" value="<?= aman($r['id_setoran']) ?>">
                      <button class="btn-delete" type="submit">Hapus</button>
                    </form>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>

        <div class="form-actions">
          <a class="btn-back" href="index.php">⬅️ Kembali ke Dashboard</a>
        </div>
      </div>
    </main>
  </div>

  <footer class="site-footer">
    <p>&copy; 2026 Bank Sampah Sejahtera. All rights reserved.</p>
    <p>
      <a href="https://www.instagram.com/alann30_?dmpr=ZHgyYzVqZTBzcngw" target="_blank" rel="noopener">Instagram</a>
      <a href="#" target="_blank" rel="noopener">TikTok</a>
      <a href="#" target="_blank" rel="noopener">YouTube</a>
    </p>
    <p>Contact: <a href="mailto:2559201020@umko.ac.id">2559201020@umko.ac.id</a></p>
  </footer>
</body>
</html>