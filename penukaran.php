<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once 'koneksi.php';
$koneksi = $koneksi ?? $conn;
$koneksi->set_charset('utf8mb4');

function aman($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function angka($v)
{
    return number_format((float)$v, 2, ',', '.');
}

function satu($db, $sql, $id)
{
    $s = $db->prepare($sql);
    $s->bind_param('s', $id);
    $s->execute();
    $r = $s->get_result()->fetch_assoc();
    $s->close();
    return $r;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$edit = false;
$input = [
    'id_tukar' => '',
    'id_nasabah' => '',
    'id_petugas' => '',
    'tgl_tukar' => date('Y-m-d\TH:i'),
    'kode_hadiah' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = trim((string)($_POST['id_tukar'] ?? ''));
    $tx = false;

    try {
        if (!in_array($aksi, ['create', 'update', 'delete'], true) || $id === '' || strlen($id) > 4) {
            throw new RuntimeException('ID tukar (max 4 karakter) atau aksi tidak valid.');
        }

        $edit = $aksi === 'update';

        if ($aksi !== 'delete') {
            foreach ($input as $key => $v) {
                $input[$key] = trim((string)($_POST[$key] ?? ''));
            }
            $ns = $input['id_nasabah'];
            $pt = $input['id_petugas'];
            $kh = $input['kode_hadiah'];
            $dt = DateTime::createFromFormat('!Y-m-d\TH:i', $input['tgl_tukar']);

            if (
                !$dt ||
                $dt->format('Y-m-d\TH:i') !== $input['tgl_tukar'] ||
                $ns === '' || strlen($ns) > 4 ||
                $pt === '' || strlen($pt) > 4 ||
                $kh === '' || strlen($kh) > 4
            ) {
                throw new RuntimeException('Lengkapi data penukaran dengan benar.');
            }
            $tanggal = $dt->format('Y-m-d H:i:s');
        }

        $koneksi->begin_transaction();
        $tx = true;

        $lama = satu($koneksi, 'SELECT * FROM tbl_penukaran_1020 WHERE id_tukar=? FOR UPDATE', $id);
        if ($aksi !== 'create' && !$lama) {
            throw new RuntimeException('Data penukaran tidak ditemukan.');
        }

        if ($aksi === 'delete') {
            $s = $koneksi->prepare('DELETE FROM tbl_penukaran_1020 WHERE id_tukar=?');
            $s->bind_param('s', $id);
        } else {
            // Validasi manual karena tabel tidak menggunakan Foreign Key
            $cekNasabah = satu($koneksi, 'SELECT id_nasabah FROM tbl_nasabah_1020 WHERE id_nasabah=? FOR UPDATE', $ns);
            if (!$cekNasabah) {
                throw new RuntimeException('Nasabah tidak ditemukan.');
            }

            $cekPetugas = satu($koneksi, 'SELECT id_petuas FROM tbl_petugas_1020 WHERE id_petuas=?', $pt);
            if (!$cekPetugas) {
                throw new RuntimeException('Petugas tidak ditemukan.');
            }

            $hadiahRow = satu($koneksi, 'SELECT kode_hadiah, poin_tukar, status FROM tbl_hadiah_1020 WHERE kode_hadiah=? FOR UPDATE', $kh);
            if (!$hadiahRow) {
                throw new RuntimeException('Hadiah tidak ditemukan.');
            }

            $masukRow = satu(
                $koneksi,
                'SELECT COALESCE(SUM(d.berat_kg * COALESCE(j.poin_per_kg, 0)), 0) AS poin_masuk
                 FROM tbl_setoran_1020 s
                 JOIN tbl_detail_setoran d ON d.id_setoran = s.id_setoran
                 JOIN tbl_jenis_sampah_1020 j ON j.kode_sampah = d.kode_sampah
                 WHERE s.id_nasabah = ?',
                $ns
            );

            $pakaiRow = satu(
                $koneksi,
                'SELECT COALESCE(SUM(COALESCE(h.poin_tukar, 0)), 0) AS poin_pakai
                 FROM tbl_penukaran_1020 t
                 LEFT JOIN tbl_hadiah_1020 h ON h.kode_hadiah = t.kode_hadiah
                 WHERE t.id_nasabah = ?',
                $ns
            );

            $poinLama = 0.0;
            if ($edit && $lama['id_nasabah'] === $ns) {
                $hadiahLama = satu($koneksi, 'SELECT poin_tukar FROM tbl_hadiah_1020 WHERE kode_hadiah=?', $lama['kode_hadiah']);
                $poinLama = (float)($hadiahLama['poin_tukar'] ?? 0);
            }

            $sisaPoin = (float)$masukRow['poin_masuk'] - (float)$pakaiRow['poin_pakai'] + $poinLama;
            $poinTukar = (float)$hadiahRow['poin_tukar'];

            if ($poinTukar > $sisaPoin) {
                throw new RuntimeException('Poin nasabah tidak mencukupi. Sisa poin: ' . angka(max(0, $sisaPoin)));
            }

            if ($aksi === 'create') {
                $s = $koneksi->prepare(
                    'INSERT INTO tbl_penukaran_1020 (id_tukar, id_nasabah, id_petugas, tgl_tukar, kode_hadiah) VALUES (?, ?, ?, ?, ?)'
                );
                $s->bind_param('sssss', $id, $ns, $pt, $tanggal, $kh);
            } else {
                $s = $koneksi->prepare(
                    'UPDATE tbl_penukaran_1020 SET id_nasabah=?, id_petugas=?, tgl_tukar=?, kode_hadiah=? WHERE id_tukar=?'
                );
                $s->bind_param('sssss', $ns, $pt, $tanggal, $kh, $id);
            }
        }

        $s->execute();
        $s->close();
        $koneksi->commit();
        $tx = false;

        header('Location: penukaran.php?success=' . ($aksi === 'delete' ? '3' : ($edit ? '2' : '1')));
        exit;
    } catch (Throwable $e) {
        if ($tx) {
            $koneksi->rollback();
        }
        if ($e instanceof mysqli_sql_exception) {
            error_log($e->getMessage());
            $message = $e->getCode() == 1062
                ? 'ID penukaran sudah terdaftar!'
                : 'Operasi database gagal.';
        } else {
            $message = $e instanceof RuntimeException ? $e->getMessage() : 'Operasi gagal.';
        }
    }
}

if (isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $data = satu($koneksi, 'SELECT * FROM tbl_penukaran_1020 WHERE id_tukar=?', (string)$_GET['edit']);
    if ($data) {
        $input = $data;
        $input['tgl_tukar'] = date('Y-m-d\TH:i', strtotime($data['tgl_tukar']));
        $edit = true;
    } else {
        $message = 'Data tidak ditemukan.';
    }
}

$asal = $edit ? satu($koneksi, 'SELECT * FROM tbl_penukaran_1020 WHERE id_tukar=?', $input['id_tukar']) : null;
$poinAsal = 0.0;
if ($asal) {
    $hAsal = satu($koneksi, 'SELECT poin_tukar FROM tbl_hadiah_1020 WHERE kode_hadiah=?', $asal['kode_hadiah']);
    $poinAsal = (float)($hAsal['poin_tukar'] ?? 0);
}

$nasabah = $koneksi->query(
    'SELECT n.id_nasabah, n.nama_nasabah,
            COALESCE((
                SELECT SUM(d.berat_kg * COALESCE(j.poin_per_kg, 0))
                FROM tbl_setoran_1020 s
                JOIN tbl_detail_setoran d ON d.id_setoran = s.id_setoran
                JOIN tbl_jenis_sampah_1020 j ON j.kode_sampah = d.kode_sampah
                WHERE s.id_nasabah = n.id_nasabah
            ), 0) AS poin_masuk,
            COALESCE((
                SELECT SUM(COALESCE(h.poin_tukar, 0))
                FROM tbl_penukaran_1020 t
                LEFT JOIN tbl_hadiah_1020 h ON h.kode_hadiah = t.kode_hadiah
                WHERE t.id_nasabah = n.id_nasabah
            ), 0) AS poin_pakai
     FROM tbl_nasabah_1020 n
     ORDER BY n.nama_nasabah'
)->fetch_all(MYSQLI_ASSOC);

$petugas = $koneksi->query(
    'SELECT id_petuas, nama_petugas FROM tbl_petugas_1020 ORDER BY nama_petugas'
)->fetch_all(MYSQLI_ASSOC);

$hadiah = $koneksi->query(
    'SELECT kode_hadiah, nama_hadiah, stok, poin_tukar, status FROM tbl_hadiah_1020 ORDER BY nama_hadiah'
)->fetch_all(MYSQLI_ASSOC);

$result = $koneksi->query(
    'SELECT t.id_tukar, t.id_nasabah, n.nama_nasabah, t.id_petugas, p.nama_petugas,
            t.tgl_tukar, t.kode_hadiah, h.nama_hadiah, h.stok, h.poin_tukar, h.status,
            COALESCE((
                SELECT SUM(d.berat_kg * COALESCE(j.poin_per_kg, 0))
                FROM tbl_setoran_1020 s
                JOIN tbl_detail_setoran d ON d.id_setoran = s.id_setoran
                JOIN tbl_jenis_sampah_1020 j ON j.kode_sampah = d.kode_sampah
                WHERE s.id_nasabah = t.id_nasabah
            ), 0) AS poin_masuk,
            COALESCE((
                SELECT SUM(COALESCE(h2.poin_tukar, 0))
                FROM tbl_penukaran_1020 t2
                LEFT JOIN tbl_hadiah_1020 h2 ON h2.kode_hadiah = t2.kode_hadiah
                WHERE t2.id_nasabah = t.id_nasabah
            ), 0) AS poin_pakai
     FROM tbl_penukaran_1020 t
     LEFT JOIN tbl_nasabah_1020 n ON n.id_nasabah = t.id_nasabah
     LEFT JOIN tbl_petugas_1020 p ON p.id_petuas = t.id_petugas
     LEFT JOIN tbl_hadiah_1020 h ON h.kode_hadiah = t.kode_hadiah
     ORDER BY t.tgl_tukar DESC, t.id_tukar'
);

$pesan_sukses = [
    '1' => 'Penukaran berhasil ditambahkan!',
    '2' => 'Penukaran berhasil diperbarui!',
    '3' => 'Penukaran berhasil dihapus!',
];
$success = (string)($_GET['success'] ?? '');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Data Penukaran - Bank Sampah Sejahtera</title>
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
          <li><a href="penukaran.php" class="active">Data Penukaran</a></li>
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
      <a href="setoran.php">📥 Data Setoran</a>
      <a href="penukaran.php" class="active">🔄 Data Penukaran</a>
      <a href="detail_setoran.php">📝 Detail Setoran</a>
    </aside>

    <main class="content-area">
      <div class="container">
        <h2>🔄 Data Penukaran Hadiah</h2>
        <?php if ($message !== ''): ?>
          <div class="alert error"><?= aman($message) ?></div>
        <?php endif; ?>
        <?php if (isset($pesan_sukses[$success])): ?>
          <div class="alert"><?= aman($pesan_sukses[$success]) ?></div>
        <?php endif; ?>
        <?php if (!$nasabah || !$petugas || !$hadiah): ?>
          <div class="alert error">Isi data nasabah, petugas, dan hadiah terlebih dahulu.</div>
        <?php endif; ?>

        <form method="POST" action="penukaran.php">
          <h3><?= $edit ? '✏️ Edit Penukaran' : '➕ Tambah Penukaran' ?></h3>
          <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
          <input type="hidden" name="aksi" value="<?= $edit ? 'update' : 'create' ?>">

          <label for="id_tukar">ID Tukar (max 4):</label>
          <input id="id_tukar" name="id_tukar" type="text" maxlength="4" placeholder="NT01" value="<?= aman($input['id_tukar']) ?>" <?= $edit ? 'readonly' : '' ?> required>

          <label for="id_nasabah">Nasabah:</label>
          <select id="id_nasabah" name="id_nasabah" required>
            <option value="">-- Pilih Nasabah --</option>
            <?php foreach ($nasabah as $n): ?>
              <option
                value="<?= aman($n['id_nasabah']) ?>"
                data-masuk="<?= aman($n['poin_masuk']) ?>"
                data-pakai="<?= aman($n['poin_pakai']) ?>"
                <?= $input['id_nasabah'] === $n['id_nasabah'] ? 'selected' : '' ?>
              >
                <?= aman($n['id_nasabah'] . ' - ' . $n['nama_nasabah']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <label>Total Poin Setoran:</label>
          <input id="masuk" type="text" readonly>

          <label>Poin Terpakai Sebelumnya:</label>
          <input id="terpakai" type="text" readonly>

          <label>Sisa Poin Nasabah:</label>
          <input id="sisa" type="text" readonly>

          <label for="kode_hadiah">Hadiah:</label>
          <select id="kode_hadiah" name="kode_hadiah" required>
            <option value="">-- Pilih Hadiah --</option>
            <?php foreach ($hadiah as $h): ?>
              <option
                value="<?= aman($h['kode_hadiah']) ?>"
                data-poin="<?= aman($h['poin_tukar']) ?>"
                data-stok="<?= aman($h['stok']) ?>"
                <?= $input['kode_hadiah'] === $h['kode_hadiah'] ? 'selected' : '' ?>
              >
                <?= aman($h['kode_hadiah'] . ' - ' . $h['nama_hadiah'] . ' (' . angka($h['poin_tukar']) . ' Poin)') ?>
              </option>
            <?php endforeach; ?>
          </select>

          <label>Poin Tukar Hadiah:</label>
          <input id="poin_hadiah" type="text" readonly>

          <label>Stok Hadiah:</label>
          <input id="stok_hadiah" type="text" readonly>

          <label>Sisa Poin Setelah Penukaran:</label>
          <input id="setelah" type="text" readonly>

          <label for="id_petugas">Petugas:</label>
          <select id="id_petugas" name="id_petugas" required>
            <option value="">-- Pilih Petugas --</option>
            <?php foreach ($petugas as $p): ?>
              <option value="<?= aman($p['id_petuas']) ?>" <?= $input['id_petugas'] === $p['id_petuas'] ? 'selected' : '' ?>>
                <?= aman($p['id_petuas'] . ' - ' . $p['nama_petugas']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <label for="tgl_tukar">Tanggal Tukar:</label>
          <input type="datetime-local" id="tgl_tukar" name="tgl_tukar" value="<?= aman($input['tgl_tukar']) ?>" required>

          <div class="form-actions">
            <button type="submit" <?= (!$nasabah || !$petugas || !$hadiah) ? 'disabled' : '' ?>>
              <?= $edit ? '💾 Update' : '✅ Tambah' ?>
            </button>
            <?php if ($edit): ?>
              <a class="btn-cancel" href="penukaran.php">Batal</a>
            <?php endif; ?>
          </div>
        </form>

        <h3>📋 Daftar Penukaran</h3>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID Tukar</th>
                <th>Nasabah</th>
                <th>Petugas</th>
                <th>Tanggal Tukar</th>
                <th>Hadiah</th>
                <th>Stok</th>
                <th>Poin Tukar</th>
                <th>Total Poin Setoran</th>
                <th>Total Poin Terpakai</th>
                <th>Sisa Poin</th>
                <th>Status Hadiah</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$result->num_rows): ?>
                <tr>
                  <td colspan="12" style="text-align:center">Belum ada data penukaran.</td>
                </tr>
              <?php endif; ?>

              <?php while ($r = $result->fetch_assoc()): ?>
                <?php $sisaBaris = (float)$r['poin_masuk'] - (float)$r['poin_pakai']; ?>
                <tr>
                  <td><?= aman($r['id_tukar']) ?></td>
                  <td><?= aman($r['id_nasabah'] . ' - ' . ($r['nama_nasabah'] ?? '-')) ?></td>
                  <td><?= aman($r['id_petugas'] . ' - ' . ($r['nama_petugas'] ?? '-')) ?></td>
                  <td><?= aman(date('d/m/Y H:i', strtotime($r['tgl_tukar']))) ?></td>
                  <td><?= aman($r['kode_hadiah'] . ' - ' . ($r['nama_hadiah'] ?? '-')) ?></td>
                  <td><?= aman($r['stok'] ?? '-') ?></td>
                  <td><?= aman(angka($r['poin_tukar'] ?? 0) . ' Poin') ?></td>
                  <td><?= aman(angka($r['poin_masuk']) . ' Poin') ?></td>
                  <td><?= aman(angka($r['poin_pakai']) . ' Poin') ?></td>
                  <td><?= aman(angka($sisaBaris) . ' Poin') ?></td>
                  <td><?= aman($r['status'] ?? '-') ?></td>
                  <td>
                    <a class="btn-edit" href="penukaran.php?edit=<?= urlencode($r['id_tukar']) ?>">Edit</a>
                    <form
                      method="POST"
                      action="penukaran.php"
                      style="display:inline"
                      onsubmit="return confirm('Hapus penukaran ini? Saldo poin nasabah akan berubah.');"
                    >
                      <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="aksi" value="delete">
                      <input type="hidden" name="id_tukar" value="<?= aman($r['id_tukar']) ?>">
                      <button type="submit" class="btn-delete">Hapus</button>
                    </form>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>

        <div class="form-actions">
          <a href="index.php" class="btn-back">⬅️ Kembali ke Dashboard</a>
        </div>
      </div>
    </main>
  </div>

  <script>
    const ns = document.getElementById('id_nasabah');
    const kh = document.getElementById('kode_hadiah');
    const nasabahAsal = <?= json_encode($asal['id_nasabah'] ?? '') ?>;
    const poinAsal = <?= json_encode((float)$poinAsal) ?>;
    const fmt = n => Number(n).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' Poin';

    function hitung() {
      const dn = ns.selectedOptions[0]?.dataset || {};
      const dh = kh.selectedOptions[0]?.dataset || {};

      const masuk = Number(dn.masuk || 0);
      const koreksi = (nasabahAsal && ns.value === nasabahAsal) ? poinAsal : 0;
      const terpakai = Math.max(0, Number(dn.pakai || 0) - koreksi);
      const sisa = Math.max(0, masuk - terpakai);
      const poinHadiah = Number(dh.poin || 0);

      document.getElementById('masuk').value = ns.value ? fmt(masuk) : '';
      document.getElementById('terpakai').value = ns.value ? fmt(terpakai) : '';
      document.getElementById('sisa').value = ns.value ? fmt(sisa) : '';
      document.getElementById('poin_hadiah').value = kh.value ? fmt(poinHadiah) : '';
      document.getElementById('stok_hadiah').value = kh.value ? (dh.stok || '-') : '';
      document.getElementById('setelah').value = (ns.value && kh.value)
        ? (sisa - poinHadiah < 0 ? 'Poin kurang (' + fmt(sisa - poinHadiah) + ')' : fmt(sisa - poinHadiah))
        : '';
    }

    ns.addEventListener('change', hitung);
    kh.addEventListener('change', hitung);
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