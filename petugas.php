<?php
require_once "koneksi.php";
$pesan = "";
$pesan_error = false;

if (isset($_GET["hapus"])) {
    $id = trim($_GET["hapus"]);

    // Cek relasi manual karena tabel tidak menggunakan Foreign Key
    $cek = mysqli_prepare(
        $conn,
        "SELECT 1 FROM tbl_setoran_1020 WHERE id_petugas = ?
         UNION ALL
         SELECT 1 FROM tbl_penukaran_1020 WHERE id_petugas = ?
         LIMIT 1"
    );
    mysqli_stmt_bind_param($cek, "ss", $id, $id);
    mysqli_stmt_execute($cek);
    if (mysqli_fetch_row(mysqli_stmt_get_result($cek))) {
        $pesan = "Data petugas masih digunakan di setoran atau penukaran.";
        $pesan_error = true;
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM tbl_petugas_1020 WHERE id_petuas = ?");
        mysqli_stmt_bind_param($stmt, "s", $id);
        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Data petugas berhasil dihapus.";
        } else {
            $pesan = "Gagal menghapus data.";
            $pesan_error = true;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["simpan"])) {
    $id_petuas    = trim($_POST["id_petuas"]);
    $nama_petugas = trim($_POST["nama_petugas"]);
    $no_hp        = trim($_POST["no_hp"]);
    $mode_edit    = $_POST["mode_edit"] ?? "0";

    if (
        $id_petuas === "" || strlen($id_petuas) > 4 ||
        $nama_petugas === "" || mb_strlen($nama_petugas) > 30 ||
        $no_hp === "" || strlen($no_hp) > 12
    ) {
        $pesan = "Lengkapi data dengan benar (perhatikan batas panjang karakter).";
        $pesan_error = true;
    } elseif ($mode_edit === "1") {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE tbl_petugas_1020 SET nama_petugas=?, no_hp=? WHERE id_petuas=?"
        );
        mysqli_stmt_bind_param($stmt, "sss", $nama_petugas, $no_hp, $id_petuas);
        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Data petugas berhasil diupdate.";
        } else {
            $pesan = "Gagal mengupdate data.";
            $pesan_error = true;
        }
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO tbl_petugas_1020 (id_petuas, nama_petugas, no_hp) VALUES (?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "sss", $id_petuas, $nama_petugas, $no_hp);
        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Data petugas berhasil ditambahkan.";
        } else {
            $pesan = "Gagal menambah data.";
            $pesan_error = true;
        }
    }
}

$edit_row = null;
if (isset($_GET["edit"])) {
    $id = $_GET["edit"];
    $stmt = mysqli_prepare($conn, "SELECT * FROM tbl_petugas_1020 WHERE id_petuas = ?");
    mysqli_stmt_bind_param($stmt, "s", $id);
    mysqli_stmt_execute($stmt);
    $edit_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$rows = mysqli_fetch_all(
    mysqli_query($conn, "SELECT * FROM tbl_petugas_1020 ORDER BY id_petuas ASC"),
    MYSQLI_ASSOC
);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Data Petugas - Bank Sampah Sejahtera</title>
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
          <li><a href="petugas.php" class="active">Data Petugas</a></li>
          <li><a href="hadiah.php">Data Hadiah</a></li>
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
      <a href="petugas.php" class="active">🧑‍💼 Data Petugas</a>
      <a href="hadiah.php">🎁 Data Hadiah</a>
      <a href="jenis_sampah.php">🗑️ Data Jenis Sampah</a>
      <a href="setoran.php">📥 Data Setoran</a>
      <a href="penukaran.php">🔄 Data Penukaran</a>
      <a href="detail_setoran.php">📝 Detail Setoran</a>
    </aside>

    <main class="content-area">
      <div class="container">
        <h2>🧑‍💼 Data Petugas</h2>

        <?php if ($pesan): ?>
          <div class="alert<?= $pesan_error ? " error" : "" ?>"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <form method="POST">
          <h3><?= $edit_row ? "✏️ Edit Petugas" : "➕ Tambah Petugas" ?></h3>
          <input type="hidden" name="mode_edit" value="<?= $edit_row ? "1" : "0" ?>">

          <label for="id_petuas">ID Petugas (max 4)</label>
          <input id="id_petuas" type="text" name="id_petuas" maxlength="4" placeholder="P001" required value="<?= htmlspecialchars($edit_row["id_petuas"] ?? "") ?>" <?= $edit_row ? "readonly" : "" ?>>

          <label for="nama_petugas">Nama Petugas (max 30)</label>
          <input id="nama_petugas" type="text" name="nama_petugas" maxlength="30" required value="<?= htmlspecialchars($edit_row["nama_petugas"] ?? "") ?>">

          <label for="no_hp">No. HP (max 12)</label>
          <input id="no_hp" type="text" name="no_hp" maxlength="12" required value="<?= htmlspecialchars($edit_row["no_hp"] ?? "") ?>">

          <div class="form-actions">
            <button type="submit" name="simpan"><?= $edit_row ? "💾 Update Data" : "✅ Tambah Data" ?></button>
            <?php if ($edit_row): ?><a href="petugas.php" class="btn-cancel">Batal</a><?php endif; ?>
          </div>
        </form>

        <h3>📋 Daftar Petugas</h3>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID Petugas</th>
                <th>Nama Petugas</th>
                <th>No. HP</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="4" style="text-align:center">Belum ada data petugas.</td></tr>
              <?php endif; ?>
              <?php foreach ($rows as $r): ?>
              <tr>
                <td><?= htmlspecialchars($r["id_petuas"]) ?></td>
                <td><?= htmlspecialchars($r["nama_petugas"]) ?></td>
                <td><?= htmlspecialchars($r["no_hp"]) ?></td>
                <td>
                  <a href="petugas.php?edit=<?= urlencode($r["id_petuas"]) ?>" class="btn-edit">Edit</a>
                  <a href="petugas.php?hapus=<?= urlencode($r["id_petuas"]) ?>" class="btn-delete" onclick="return confirm('Hapus data ini?')">Hapus</a>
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