<?php
require_once "koneksi.php";
$pesan = "";
$pesan_error = false;
$status_opsi = ["Berhasil", "Gagal"];

if (isset($_GET["hapus"])) {
    $id = trim($_GET["hapus"]);

    // Cek relasi manual karena tabel tidak menggunakan Foreign Key
    $cek = mysqli_prepare($conn, "SELECT 1 FROM tbl_detail_setoran WHERE kode_sampah = ? LIMIT 1");
    mysqli_stmt_bind_param($cek, "s", $id);
    mysqli_stmt_execute($cek);
    if (mysqli_fetch_row(mysqli_stmt_get_result($cek))) {
        $pesan = "Jenis sampah masih digunakan di detail setoran.";
        $pesan_error = true;
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM tbl_jenis_sampah_1020 WHERE kode_sampah = ?");
        mysqli_stmt_bind_param($stmt, "s", $id);
        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Data jenis sampah berhasil dihapus.";
        } else {
            $pesan = "Gagal menghapus data.";
            $pesan_error = true;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["simpan"])) {
    $kode_sampah = trim($_POST["kode_sampah"]);
    $nama_sampah = trim($_POST["nama_sampah"]);
    $sataun      = trim($_POST["sataun"]);
    $poin_per_kg = (float) $_POST["poin_per_kg"];
    $status      = $_POST["status"] ?? "";
    $mode_edit   = $_POST["mode_edit"] ?? "0";

    if (
        $kode_sampah === "" || strlen($kode_sampah) > 4 ||
        $nama_sampah === "" || mb_strlen($nama_sampah) > 30 ||
        $sataun === "" || mb_strlen($sataun) > 11 ||
        $poin_per_kg < 0 ||
        !in_array($status, $status_opsi, true)
    ) {
        $pesan = "Lengkapi data dengan benar (perhatikan batas panjang karakter).";
        $pesan_error = true;
    } elseif ($mode_edit === "1") {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE tbl_jenis_sampah_1020 SET nama_sampah=?, sataun=?, poin_per_kg=?, status=? WHERE kode_sampah=?"
        );
        mysqli_stmt_bind_param($stmt, "ssdss", $nama_sampah, $sataun, $poin_per_kg, $status, $kode_sampah);
        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Data jenis sampah berhasil diupdate.";
        } else {
            $pesan = "Gagal mengupdate data.";
            $pesan_error = true;
        }
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO tbl_jenis_sampah_1020 (kode_sampah, nama_sampah, sataun, poin_per_kg, status) VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "sssds", $kode_sampah, $nama_sampah, $sataun, $poin_per_kg, $status);
        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Data jenis sampah berhasil ditambahkan.";
        } else {
            $pesan = "Gagal menambah data.";
            $pesan_error = true;
        }
    }
}

$edit_row = null;
if (isset($_GET["edit"])) {
    $id = $_GET["edit"];
    $stmt = mysqli_prepare($conn, "SELECT * FROM tbl_jenis_sampah_1020 WHERE kode_sampah = ?");
    mysqli_stmt_bind_param($stmt, "s", $id);
    mysqli_stmt_execute($stmt);
    $edit_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$rows = mysqli_fetch_all(
    mysqli_query($conn, "SELECT * FROM tbl_jenis_sampah_1020 ORDER BY kode_sampah ASC"),
    MYSQLI_ASSOC
);
$cur_status = $edit_row["status"] ?? "Berhasil";
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Data Jenis Sampah - Bank Sampah Sejahtera</title>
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
          <li><a href="jenis_sampah.php" class="active">Data Jenis Sampah</a></li>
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
      <a href="hadiah.php">🎁 Data Hadiah</a>
      <a href="jenis_sampah.php" class="active">🗑️ Data Jenis Sampah</a>
      <a href="setoran.php">📥 Data Setoran</a>
      <a href="penukaran.php">🔄 Data Penukaran</a>
      <a href="detail_setoran.php">📝 Detail Setoran</a>
    </aside>

    <main class="content-area">
      <div class="container">
        <h2>🗑️ Data Jenis Sampah</h2>

        <?php if ($pesan): ?>
          <div class="alert<?= $pesan_error ? " error" : "" ?>"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <form method="POST">
          <h3><?= $edit_row ? "✏️ Edit Jenis Sampah" : "➕ Tambah Jenis Sampah" ?></h3>
          <input type="hidden" name="mode_edit" value="<?= $edit_row ? "1" : "0" ?>">

          <label for="kode_sampah">Kode Sampah (max 4)</label>
          <input id="kode_sampah" type="text" name="kode_sampah" maxlength="4" placeholder="S001" required value="<?= htmlspecialchars($edit_row["kode_sampah"] ?? "") ?>" <?= $edit_row ? "readonly" : "" ?>>

          <label for="nama_sampah">Nama Sampah (max 30)</label>
          <input id="nama_sampah" type="text" name="nama_sampah" maxlength="30" required value="<?= htmlspecialchars($edit_row["nama_sampah"] ?? "") ?>">

          <label for="sataun">Satuan (max 11)</label>
          <input id="sataun" type="text" name="sataun" maxlength="11" placeholder="Kg" required value="<?= htmlspecialchars($edit_row["sataun"] ?? "Kg") ?>">

          <label for="poin_per_kg">Poin per Kg</label>
          <input id="poin_per_kg" type="number" step="0.01" min="0" name="poin_per_kg" required value="<?= htmlspecialchars($edit_row["poin_per_kg"] ?? "0.00") ?>">

          <label for="status">Status</label>
          <select id="status" name="status" required>
            <option value="Berhasil" <?= $cur_status === "Berhasil" ? "selected" : "" ?>>Berhasil</option>
            <option value="Gagal" <?= $cur_status === "Gagal" ? "selected" : "" ?>>Gagal</option>
          </select>

          <div class="form-actions">
            <button type="submit" name="simpan"><?= $edit_row ? "💾 Update Data" : "✅ Tambah Data" ?></button>
            <?php if ($edit_row): ?><a href="jenis_sampah.php" class="btn-cancel">Batal</a><?php endif; ?>
          </div>
        </form>

        <h3>📋 Daftar Jenis Sampah</h3>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Kode Sampah</th>
                <th>Nama Sampah</th>
                <th>Satuan</th>
                <th>Poin / Kg</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="6" style="text-align:center">Belum ada data jenis sampah.</td></tr>
              <?php endif; ?>
              <?php foreach ($rows as $r): ?>
              <tr>
                <td><?= htmlspecialchars($r["kode_sampah"]) ?></td>
                <td><?= htmlspecialchars($r["nama_sampah"]) ?></td>
                <td><?= htmlspecialchars($r["sataun"]) ?></td>
                <td><?= htmlspecialchars(number_format((float)$r["poin_per_kg"], 2, ",", ".")) ?></td>
                <td><?= htmlspecialchars($r["status"]) ?></td>
                <td>
                  <a href="jenis_sampah.php?edit=<?= urlencode($r["kode_sampah"]) ?>" class="btn-edit">Edit</a>
                  <a href="jenis_sampah.php?hapus=<?= urlencode($r["kode_sampah"]) ?>" class="btn-delete" onclick="return confirm('Hapus data ini?')">Hapus</a>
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