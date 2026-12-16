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
    'id_detail' => '',
    'id_setoran' => '',
    'kode_sampah' => '',
    'berat_kg' => '1.00',
];
$message = '';
$edit = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = trim((string)($_POST['id_detail'] ?? ''));

    try {
        if ($id === '' || strlen($id) > 4) {
            throw new RuntimeException('ID detail tidak valid (maksimal 4 karakter).');
        }

        if ($aksi === 'delete') {
            $stmt = $koneksi->prepare('DELETE FROM tbl_detail_setoran WHERE id_detail=?');
            $stmt->bind_param('s', $id);
            $stmt->execute();
            header('Location: detail_setoran.php?success=3');
            exit;
        }

        if (!in_array($aksi, ['create', 'update'], true)) {
            throw new RuntimeException('Aksi tidak valid.');
        }

        $edit = $aksi === 'update';
        foreach ($input as $k => $v) {
            $input[$k] = trim((string)($_POST[$k] ?? ''));
        }

        $setoranId = $input['id_setoran'];
        $kodeSampah = $input['kode_sampah'];
        $berat = filter_var($input['berat_kg'], FILTER_VALIDATE_FLOAT);

        if (
            $setoranId === '' ||
            $kodeSampah === '' ||
            $berat === false ||
            $berat <= 0 ||
            $berat > 99999999.99
        ) {
            throw new RuntimeException('Lengkapi data dengan benar.');
        }

        // Validasi manual karena tabel tidak menggunakan Foreign Key
        $stmt = $koneksi->prepare('SELECT id_setoran FROM tbl_setoran_1020 WHERE id_setoran=?');
        $stmt->bind_param('s', $setoranId);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) {
            throw new RuntimeException('Setoran tidak ditemukan.');
        }

        $stmt = $koneksi->prepare('SELECT poin_per_kg FROM tbl_jenis_sampah_1020 WHERE kode_sampah=?');
        $stmt->bind_param('s', $kodeSampah);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) {
            throw new RuntimeException('Jenis sampah tidak ditemukan.');
        }

        if ($edit) {
            $stmt = $koneksi->prepare('SELECT id_detail FROM tbl_detail_setoran WHERE id_detail=?');
            $stmt->bind_param('s', $id);
            $stmt->execute();
            if (!$stmt->get_result()->fetch_assoc()) {
                throw new RuntimeException('Detail tidak ditemukan.');
            }

            $stmt = $koneksi->prepare(
                'UPDATE tbl_detail_setoran SET id_setoran=?, kode_sampah=?, berat_kg=? WHERE id_detail=?'
            );
            $stmt->bind_param('ssds', $setoranId, $kodeSampah, $berat, $id);
        } else {
            $stmt = $koneksi->prepare(
                'INSERT INTO tbl_detail_setoran (id_detail, id_setoran, kode_sampah, berat_kg) VALUES (?, ?, ?, ?)'
            );
            $stmt->bind_param('sssd', $id, $setoranId, $kodeSampah, $berat);
        }

        $stmt->execute();
        header('Location: detail_setoran.php?success=' . ($edit ? '2' : '1'));
        exit;
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        $message = match ($e->getCode()) {
            1062 => 'ID detail sudah terdaftar.',
            1452 => 'Setoran atau jenis sampah tidak ditemukan.',
            1451 => 'Data masih digunakan.',
            default => 'Operasi database gagal.',
        };
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $stmt = $koneksi->prepare('SELECT * FROM tbl_detail_setoran WHERE id_detail=?');
    $id = (string)$_GET['edit'];
    $stmt->bind_param('s', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();

    if ($data) {
        $input = $data;
        $edit = true;
    } else {
        $message = 'Detail tidak ditemukan.';
    }
}

$setoran = $koneksi->query(
    "SELECT s.id_setoran,
            CONCAT(COALESCE(n.nama_nasabah, 'Tanpa Nasabah'), ' (', DATE_FORMAT(s.tgl_setoran, '%d/%m/%Y'), ')') AS keterangan
     FROM tbl_setoran_1020 s
     LEFT JOIN tbl_nasabah_1020 n ON n.id_nasabah = s.id_nasabah
     ORDER BY s.id_setoran"
)->fetch_all(MYSQLI_ASSOC);

$sampah = $koneksi->query(
    'SELECT kode_sampah, nama_sampah, poin_per_kg FROM tbl_jenis_sampah_1020 ORDER BY nama_sampah'
)->fetch_all(MYSQLI_ASSOC);

$result = $koneksi->query(
    'SELECT d.id_detail, d.id_setoran, n.nama_nasabah, p.nama_petugas, s.tgl_setoran,
            d.kode_sampah, j.nama_sampah, d.berat_kg, j.poin_per_kg,
            (d.berat_kg * COALESCE(j.poin_per_kg, 0)) AS total_poin
     FROM tbl_detail_setoran d
     LEFT JOIN tbl_setoran_1020 s ON s.id_setoran = d.id_setoran
     LEFT JOIN tbl_nasabah_1020 n ON n.id_nasabah = s.id_nasabah
     LEFT JOIN tbl_petugas_1020 p ON p.id_petuas = s.id_petugas
     LEFT JOIN tbl_jenis_sampah_1020 j ON j.kode_sampah = d.kode_sampah
     ORDER BY d.id_detail'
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
  <title>Detail Setoran - Bank Sampah Sejahtera</title>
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
          <li><a href="setoran.php">Data Setoran</a></li>
          <li><a href="penukaran.php">Data Penukaran</a></li>
          <li><a href="detail_setoran.php" class="active">Detail Setoran</a></li>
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
      <a href="setoran.php">📥 Data Setoran</a>
      <a href="penukaran.php">🔄 Data Penukaran</a>
      <a href="detail_setoran.php" class="active">📝 Detail Setoran</a>
    </aside>

    <main class="content-area">
      <div class="container">
        <h2>📝 Detail Setoran</h2>
        <?php if ($message !== ''): ?>
          <div class="alert error"><?= aman($message) ?></div>
        <?php endif; ?>
        <?php if (isset($pesan_sukses[$success])): ?>
          <div class="alert"><?= aman($pesan_sukses[$success]) ?></div>
        <?php endif; ?>
        <?php if (!$setoran || !$sampah): ?>
          <div class="alert error">Isi data setoran dan jenis sampah terlebih dahulu.</div>
        <?php endif; ?>

        <form method="POST" action="detail_setoran.php">
          <h3><?= $edit ? '✏️ Edit Detail Setoran' : '➕ Tambah Detail Setoran' ?></h3>
          <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
          <input type="hidden" name="aksi" value="<?= $edit ? 'update' : 'create' ?>">

          <label for="id_detail">ID Detail:</label>
          <input id="id_detail" name="id_detail" type="text" maxlength="4" placeholder="D001" value="<?= aman($input['id_detail']) ?>" <?= $edit ? 'readonly' : '' ?> required>

          <label for="id_setoran">Setoran (Nasabah):</label>
          <select id="id_setoran" name="id_setoran" required>
            <option value="">-- Pilih Setoran --</option>
            <?php foreach ($setoran as $r): ?>
              <option value="<?= aman($r['id_setoran']) ?>" <?= $input['id_setoran'] === $r['id_setoran'] ? 'selected' : '' ?>>
                <?= aman($r['id_setoran'] . ' - ' . $r['keterangan']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <label for="kode_sampah">Jenis Sampah:</label>
          <select id="kode_sampah" name="kode_sampah" required>
            <option value="">-- Pilih Jenis Sampah --</option>
            <?php foreach ($sampah as $r): ?>
              <option
                value="<?= aman($r['kode_sampah']) ?>"
                data-poin="<?= aman($r['poin_per_kg']) ?>"
                <?= $input['kode_sampah'] === $r['kode_sampah'] ? 'selected' : '' ?>
              >
                <?= aman($r['kode_sampah'] . ' - ' . $r['nama_sampah']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <label for="berat_kg">Berat (kg):</label>
          <input type="number" id="berat_kg" name="berat_kg" step="0.01" min="0.01" max="99999999.99" value="<?= aman($input['berat_kg']) ?>" required>

          <label for="poin_per_kg">Poin per Kg:</label>
          <input type="text" id="poin_per_kg" readonly>

          <label for="total_poin">Total Poin:</label>
          <input type="text" id="total_poin" readonly>

          <div class="form-actions">
            <button type="submit" <?= (!$setoran || !$sampah) ? 'disabled' : '' ?>>
              <?= $edit ? '💾 Update' : '✅ Tambah' ?>
            </button>
            <?php if ($edit): ?>
              <a href="detail_setoran.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
          </div>
        </form>

        <h3>📋 Daftar Detail Setoran</h3>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID Detail</th>
                <th>Setoran / Nasabah</th>
                <th>Petugas</th>
                <th>Tanggal</th>
                <th>Jenis Sampah</th>
                <th>Berat (kg)</th>
                <th>Poin / Kg</th>
                <th>Total Poin</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$result->num_rows): ?>
                <tr>
                  <td colspan="9" style="text-align:center">Belum ada detail setoran.</td>
                </tr>
              <?php endif; ?>

              <?php while ($r = $result->fetch_assoc()): ?>
                <tr>
                  <?php foreach ([
                      $r['id_detail'],
                      $r['id_setoran'] . ' - ' . ($r['nama_nasabah'] ?? '-'),
                      $r['nama_petugas'] ?? '-',
                      $r['tgl_setoran'] ? date('d/m/Y H:i', strtotime($r['tgl_setoran'])) : '-',
                      $r['kode_sampah'] . ' - ' . ($r['nama_sampah'] ?? '-'),
                      angka($r['berat_kg']) . ' kg',
                      angka($r['poin_per_kg'] ?? 0),
                      angka($r['total_poin']) . ' Poin',
                  ] as $v): ?>
                    <td><?= aman($v) ?></td>
                  <?php endforeach; ?>
                  <td>
                    <a class="btn-edit" href="detail_setoran.php?edit=<?= urlencode($r['id_detail']) ?>">Edit</a>
                    <form
                      method="POST"
                      action="detail_setoran.php"
                      style="display:inline"
                      onsubmit="return confirm('Yakin menghapus detail setoran?');"
                    >
                      <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="aksi" value="delete">
                      <input type="hidden" name="id_detail" value="<?= aman($r['id_detail']) ?>">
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

  <script>
    const sampah = document.getElementById('kode_sampah');
    const berat = document.getElementById('berat_kg');

    function hitung() {
      const pilihan = sampah.selectedOptions[0];
      const poin = pilihan?.dataset.poin;
      const nilaiBerat = Number(berat.value);

      document.getElementById('poin_per_kg').value = (poin == null || poin === '')
        ? ''
        : Number(poin).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

      document.getElementById('total_poin').value = (poin == null || poin === '' || isNaN(nilaiBerat))
        ? ''
        : (Number(poin) * nilaiBerat).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    sampah.addEventListener('change', hitung);
    berat.addEventListener('input', hitung);
    hitung();
  </script>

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