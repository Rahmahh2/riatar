<?php
// actions/backup_db.php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    die("Akses ditolak! Hanya Super Admin yang dapat melakukan backup database.");
}

// Catat aktivitas backup ke audit log
$stmtAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)");
$stmtAudit->execute([$_SESSION['user_id'], "Mengunduh backup database (.sql)", "Backup manual melalui menu Pengaturan"]);

// Ambil semua nama tabel dari database db_riatar
$tables = [];
$stmtTables = $pdo->query("SHOW TABLES");
while ($row = $stmtTables->fetch(PDO::FETCH_NUM)) {
    $tables[] = $row[0];
}

$sql_dump  = "-- ==========================================================\n";
$sql_dump .= "-- BACKUP DATABASE: db_riatar (Playground Riatar Palembang)\n";
$sql_dump .= "-- Tanggal Export: " . date('d M Y H:i:s') . "\n";
$sql_dump .= "-- ==========================================================\n\n";
$sql_dump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

foreach ($tables as $table) {
    // Struktur CREATE TABLE
    $stmtCreate = $pdo->query("SHOW CREATE TABLE `{$table}`");
    $createRow  = $stmtCreate->fetch(PDO::FETCH_NUM);
    $sql_dump  .= "DROP TABLE IF EXISTS `{$table}`;\n";
    $sql_dump  .= $createRow[1] . ";\n\n";

    // Isi Data INSERT INTO
    $stmtRows = $pdo->query("SELECT * FROM `{$table}`");
    $rows     = $stmtRows->fetchAll(PDO::FETCH_ASSOC);

    if (count($rows) > 0) {
        foreach ($rows as $r) {
            $cols = array_map(function($c) { return "`{$c}`"; }, array_keys($r));
            $vals = array_map(function($v) use ($pdo) {
                return ($v === null) ? "NULL" : $pdo->quote($v);
            }, array_values($r));

            $sql_dump .= "INSERT INTO `{$table}` (" . implode(", ", $cols) . ") VALUES (" . implode(", ", $vals) . ");\n";
        }
        $sql_dump .= "\n";
    }
}

$sql_dump .= "SET FOREIGN_KEY_CHECKS=1;\n";

$filename = "riatar_" . date('Ymd_His') . ".sql";
header("Content-Type: application/sql");
header("Content-Disposition: attachment; filename=\"{$filename}\"");
header("Content-Length: " . strlen($sql_dump));
echo $sql_dump;
exit;
?>