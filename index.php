<?php
$conn = mysqli_connect("localhost", "root", "", "keuangan_saku_db");
if (!$conn) {
    die("Gagal koneksi: " . mysqli_connect_eror());
}

$edit = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id         = (int) ($_POST["id"] ?? 0);
    $keterangan = trim($_POST[keterangan] ?? "");
    $tipe       = (@$_POST["tipe"] === "masuk") ? "masuk" : "keluar";
    $nominal    = (int) ($_POST["nominal"] ?? 0);
    $tanggal    = $_POST["tanggal"] ?? date("Y-m-d");

    if ($keterangan !== "" && $nominal > 0) {
        if ($id > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE transaksi_saku SET keterangan=?, tipe=?, nominal=?, tanggal=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "ssisi", $keterangan, $tipe, $nominal, $tanggal, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO transaksi_saku (keterangan, tipe, nominal, tanggal) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssis", $keterangan, $tipe, $nominal, $tanggal);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        header("Locatian: index.php");
        exit;
    }
}

if (isset($_GET["hapus"])) {
    $id = (int) $_GET["hapus"];
    $stmt = mysqli_prepare($conn, "DELETE FROM transaksi_saku WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: index.php");
    exit;
}

if (isset($_GET["edit"])) {
    $id = (int) $_GET["edit"];
    $stmt = mysqli_prepare($conn, "SELECT * FROM transaksi_saku WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

$masuk = 0;
$keluar = 0;
$q_saldo = mysqli_query($conn, "SELECT tipe, SUM(nominal) AS total FROM transaksi_saku GROUP BY tipe");
while ($s = mysqli_fetch_assoc($q_saldo)) {
    if ($s["tipe"] === "masuk") $masuk = (int) $s["total"];
    if ($s["tipe"] === "keluar") $keluar = (int) $s["total"];
}
$saldo = $masuk - $keluar;

$data = mysqli_query($conn, "SELECT * FROM transaksi_saku ORDER BY tanggal DESC, id DESC");

function rp($angka) {
    return "Rp " . number_format((int) $angka, 0, ",", ".");
}
?>

<!DOCTYPE html>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catatan Keuangan Saku</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding:0; }
        body {
            font-family: system-ui, sans-serif;
            background: #0d1417;
            color: #f8fafc;
            padding: 24px 16px
        }
        .box {
            max-width: 720px;
            margin: 0 auto;
        }
        h1 {
            font-size: 24px;
            margin-bottom: 4px;
        }
        .sub {
            color: #94a3b8;
            font-size: 14px;
            margin-bottom: 18px
        }
        .saldo-grid {
            display: grid;
            grid-template-columns: repeat(3,1fr);
            gap: 10px;
            margin-bottom: 18px
        }
        .card {
            background: #151f24;
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 18px;
        }
        .card small { color: #94a3b8; display: block; margin-bottom: 4px; }
        .card strong { font-size: 18px; }
        .hijau { color: #6ee7b7; }
        .merah { color: #fca5a5; }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 10px;
        }
        input, select {
            width: 100%;
            padding: 9px 11px;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.15);
            background: #0d1417;
            color: #fff;
            font-size: 14px;
        }
        button, .btn {
            padding: 9px 14px;
            border-radius: 8px;
            border: none;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-simpan { background: #6ee7b7; color: #090e10; }
        .btn-batal { background: rgba(255,255,255,0.1); color: #fff; margin-left: 6px; }
        .btn-edit { background: rgba(110,231,183,0.15); color: #6ee7b7; padding: 5px 9px; }
        .btn-hapus { background: rgba(252,165,165,0.15); color: #fca5a5; padding: 5px 9px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        th { color: #94a3b8; font-size: 12px; }
        @media (max-width: 600px) {
        .saldo-grid, .form-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="box">
        <h1>Keuangan Saku</h1>
        <p class="sub">Catatan pemasukan dan pengeluaran harian sederhana</p>

        <div class="saldo-grid">
            <div class="card">
                <small>Pemasukan</small>
                <strong class="hijau"><?= rp($masuk) ?></strong>
            </div>

            <div class="card">
                <small>Pengaluaran</small>
                <strong class="merah"><?= rp($keluar) ?></strong>
            </div>

            <div class="card">
                <small>Sisa Saldo</small>
                <strong><?= rp($saldo) ?></strong>
            </div>
        </div>

        <div class="card">
            <form method="POST">
                <input type="hidden" name="id" value="<?= (int) ($edit["id"] ?? 0) ?>">
                <div class="form-row">
                    <input type="text" name="keterangan" placeholder="Keterangan (misal: Makan siang)" value="<?= htmlspecialchars($edit["keterangan"] ?? "") ?>" required>
                    <select name="tipe">
                        <option value="keluar" <?= (($edit["tipe"] ?? "") === "keluar") ? "selected" : "" ?>>Keluar</option>
                        <option value="masuk" <?= (($edit["tipe"] ?? "") === "masuk") ? "selected" : "" ?>>Masuk</option>
                    </select>
                </div>
                <div class="form-row">
                    <input type="number" name="nominal" min="1" placeholder="Nominal (misal: 20000)" value="<?= htmlspecialchars($edit["nominal"] ?? "") ?>" required>
                    <input type="date" name="tanggal" value="<?= htmlspecialchars($edit["tanggal"] ?? date("Y-m-d")) ?>" required>
                </div>
            </form>
        </div>    

        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Nominal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($data) === 0): ?>
                        <tr>
                            <td colspan="4" style="text-align:center; color:#94a3b8;">Belum ada transaksi.</td>
                        </tr>
                    <?php else: ?>
                        <?php while ($row = msqli_fetch_assoc($data)): ?>   
                            <tr>
                                <td><?= htmlspecialchars($row["tanggal"]) ?></td>
                                <td><?= htmlspecialchars($row["keterangan"]) ?></td>
                                <td class="<?= $row["tipe"] === "masuk" ? "hijau" : "merah" ?>">
                                    <?= ($row["tipe"] === "masuk" ? "+ " : "- ") . rp($row["nominal"]) ?>
                                </td>    
                                <td>
                                    <a href="?edit=<?= (int) $row["id"] ?>" class="btn btn-edit">Edit</a>
                                    <a href="?hapus=<?= (int) $row["id"] ?>" class="btn btn-hapus" onclick="return confirm('Hapus data ini?')">Hapus</a>
                                </td>
                            </tr> 
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>                          