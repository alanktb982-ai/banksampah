<?php
require_once "koneksi.php";
$pesan = "";
$pesan_error = false;
$status_opsi = ["Berhasil Ditukar", "Gagal Ditukar"];

if (isset($_GET["hapus"])) {
    $id = trim($_GET["hapus"]);

    // Cek relasi manual karena tabel tidak menggunakan Foreign Key
    $cek = mysqli_prepare($conn, "SELECT 1 FROM tbl_penukaran_1020 WHERE kode_hadiah = ? LIMIT 1");
    mysqli_stmt_bind_param($cek, "s", $id);
    mysqli_stmt_execute($cek);
    if (mysqli_fetch_row(mysqli_stmt_get_result($cek))) {
        $pesan = "Data hadiah masih digunakan di data penukaran.";
        $pesan_error = true;
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM tbl_hadiah_1020 WHERE kode_hadiah = ?");
        mysqli_stmt_bind_param($stmt, "s", $id);
        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Data hadiah berhasil dihapus.";
        } else {
            $pesan = "Gagal menghapus data.";
            $pesan_error = true;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["simpan"])) {
    $kode_hadiah = trim($_POST["kode_hadiah"]);
    $nama_hadiah = trim($_POST["nama_hadiah"]);
    $stok        = trim($_POST["stok"]);
    $poin_tukar  = (float) $_POST["poin_tukar"];
    $status      = $_POST["status"] ?? "";
    $mode_edit   = $_POST["mode_edit"] ?? "0";

    if (
        $kode_hadiah === "" || strlen($kode_hadiah) > 4 ||
        $nama_hadiah === "" || mb_strlen($nama_hadiah) > 30 ||
        $stok === "" || mb_strlen($stok) > 10 ||
        $poin_tukar < 0 ||
        !in_array($status, $status_opsi, true)
    ) {
        $pesan = "Lengkapi data dengan benar (perhatikan batas panjang karakter).";
        $pesan_error = true;
    } elseif ($mode_edit === "1") {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE tbl_hadiah_1020 SET nama_hadiah=?, stok=?, poin_tukar=?, status=? WHERE kode_hadiah=?"
        );
        mysqli_stmt_bind_param($stmt, "ssdss", $nama_hadiah, $stok, $poin_tukar, $status, $kode_hadiah);
        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Data hadiah berhasil diupdate.";
        } else {
            $pesan = "Gagal mengupdate data.";
            $pesan_error = true;
        }
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO tbl_hadiah_1020 (kode_hadiah, nama_hadiah, stok, poin_tukar, status) VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "sssds", $kode_hadiah, $nama_hadiah, $stok, $poin_tukar, $status);
        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Data hadiah berhasil ditambahkan.";
        } else {
            $pesan = "Gagal menambah data.";
            $pesan_error = true;
        }
    }
}

$edit_row = null;
if (isset($_GET["edit"])) {
    $id = $_GET["edit"];
    $stmt = mysqli_prepare($conn, "SELECT * FROM tbl_hadiah_1020 WHERE kode_hadiah = ?");
    mysqli_stmt_bind_param($stmt, "s", $id);
    mysqli_stmt_execute($stmt);
    $edit_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$rows = mysqli_fetch_all(
    mysqli_query($conn, "SELECT * FROM tbl_hadiah_1020 ORDER BY kode_hadiah ASC"),
    MYSQLI_ASSOC
);
$cur_status = $edit_row["status"] ?? "Berhasil Ditukar";
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Data Hadiah - Bank Sampah Sejahtera</title>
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
          <li><a href="hadiah.php" class="active">Data Hadiah</a></li>
          <li><a href="jenis_sampah.php">Data Jenis Sampah</a></li>
          <li><a href="setoran.php">Data Setoran</a></li>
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
      <a href="hadiah.php" class="active">🎁 Data Hadiah</a>
      <a href="jenis_sampah.php">🗑️ Data Jenis Sampah</a>
      <a href="setoran.php">📥 Data Setoran</a>
      <a href="penukaran.php">🔄 Data Penukaran</a>
      <a href="detail_setoran.php">📝 Detail Setoran</a>
    </aside>

    <main class="content-area">
      <div class="container">
        <h2>🎁 Data Hadiah</h2>

        <?php if ($pesan): ?>
          <div class="alert<?= $pesan_error ? " error" : "" ?>"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <form method="POST">
          <h3><?= $edit_row ? "✏️ Edit Hadiah" : "➕ Tambah Hadiah" ?></h3>
          <input type="hidden" name="mode_edit" value="<?= $edit_row ? "1" : "0" ?>">

          <label for="kode_hadiah">Kode Hadiah (max 4)</label>
          <input id="kode_hadiah" type="text" name="kode_hadiah" maxlength="4" placeholder="H001" required value="<?= htmlspecialchars($edit_row["kode_hadiah"] ?? "") ?>" <?= $edit_row ? "readonly" : "" ?>>

          <label for="nama_hadiah">Nama Hadiah (max 30)</label>
          <input id="nama_hadiah" type="text" name="nama_hadiah" maxlength="30" required value="<?= htmlspecialchars($edit_row["nama_hadiah"] ?? "") ?>">

          <label for="stok">Stok (max 10)</label>
          <input id="stok" type="text" name="stok" maxlength="10" required value="<?= htmlspecialchars($edit_row["stok"] ?? "") ?>">

          <label for="poin_tukar">Poin Tukar</label>
          <input id="poin_tukar" type="number" step="0.01" min="0" name="poin_tukar" required value="<?= htmlspecialchars($edit_row["poin_tukar"] ?? "0.00") ?>">

          <label for="status">Status</label>
          <select id="status" name="status" required>
            <option value="Berhasil Ditukar" <?= $cur_status === "Berhasil Ditukar" ? "selected" : "" ?>>Berhasil Ditukar</option>
            <option value="Gagal Ditukar" <?= $cur_status === "Gagal Ditukar" ? "selected" : "" ?>>Gagal Ditukar</option>
          </select>

          <div class="form-actions">
            <button type="submit" name="simpan"><?= $edit_row ? "💾 Update Data" : "✅ Tambah Data" ?></button>
            <?php if ($edit_row): ?><a href="hadiah.php" class="btn-cancel">Batal</a><?php endif; ?>
          </div>
        </form>

        <h3>📋 Daftar Hadiah</h3>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Kode Hadiah</th>
                <th>Nama Hadiah</th>
                <th>Stok</th>
                <th>Poin Tukar</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="6" style="text-align:center">Belum ada data hadiah.</td></tr>
              <?php endif; ?>
              <?php foreach ($rows as $r): ?>
              <tr>
                <td><?= htmlspecialchars($r["kode_hadiah"]) ?></td>
                <td><?= htmlspecialchars($r["nama_hadiah"]) ?></td>
                <td><?= htmlspecialchars($r["stok"]) ?></td>
                <td><?= htmlspecialchars(number_format((float)$r["poin_tukar"], 2, ",", ".")) ?></td>
                <td><?= htmlspecialchars($r["status"]) ?></td>
                <td>
                  <a href="hadiah.php?edit=<?= urlencode($r["kode_hadiah"]) ?>" class="btn-edit">Edit</a>
                  <a href="hadiah.php?hapus=<?= urlencode($r["kode_hadiah"]) ?>" class="btn-delete" onclick="return confirm('Hapus data ini?')">Hapus</a>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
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