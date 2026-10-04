<?php
// File: sarsip/proses_backup.php
session_start();
include 'config/koneksi.php';

// ATUR LIMIT PHP AGAR TIDAK TIMEOUT
// Penting untuk backup file besar
set_time_limit(0); 
ini_set('memory_limit', '-1');

// Cek Admin
if(!isset($_SESSION['status']) || $_SESSION['role'] != 'admin'){
    header("location:index.php?page=login"); exit;
}

$aksi = isset($_GET['aksi']) ? $_GET['aksi'] : '';

// ==========================================
// 1. PROSES BACKUP DATABASE (.SQL)
// ==========================================
if($aksi == 'backup_db'){
    
    $tables = array();
    $result = mysqli_query($koneksi, 'SHOW TABLES');
    while($row = mysqli_fetch_row($result)){ $tables[] = $row[0]; }

    $return = "SET FOREIGN_KEY_CHECKS=0;\n";
    $return .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
    $return .= "SET time_zone = \"+00:00\";\n\n";

    foreach($tables as $table){
        $result = mysqli_query($koneksi, 'SELECT * FROM '.$table);
        $num_fields = mysqli_num_fields($result);
        
        $return .= "DROP TABLE IF EXISTS ".$table.";";
        $row2 = mysqli_fetch_row(mysqli_query($koneksi, 'SHOW CREATE TABLE '.$table));
        $return .= "\n\n".$row2[1].";\n\n";
        
        for ($i = 0; $i < $num_fields; $i++){
            while($row = mysqli_fetch_row($result)){
                $return .= "INSERT INTO ".$table." VALUES(";
                for($j=0; $j<$num_fields; $j++){
                    $row[$j] = addslashes($row[$j]);
                    $row[$j] = str_replace("\n","\\n",$row[$j]);
                    if (isset($row[$j])) { $return.= '"'.$row[$j].'"' ; } else { $return.= '""'; }
                    if ($j<($num_fields-1)) { $return.= ','; }
                }
                $return .= ");\n";
            }
        }
        $return .="\n\n\n";
    }
    
    $return .= "SET FOREIGN_KEY_CHECKS=1;";

    // Download File
    $nama_file = 'db_sarsip_'.date("Y-m-d_H-i").'.sql';
    header('Content-Type: application/octet-stream');
    header("Content-Transfer-Encoding: Binary"); 
    header("Content-disposition: attachment; filename=\"".$nama_file."\""); 
    echo $return; 
    exit;
}

// ==========================================
// 2. PROSES BACKUP FILE (ZIP)
// ==========================================
elseif($aksi == 'backup_file'){
    
    if (!extension_loaded('zip')) { die("Error: Ekstensi ZIP PHP tidak aktif."); }

    $folder_upload = __DIR__ . '/../uploads'; 
    $folder_temp   = __DIR__ . '/../tmp';     
    
    if (!is_dir($folder_upload)) { die("Error: Folder uploads tidak ditemukan."); }
    if (!is_dir($folder_temp)) { mkdir($folder_temp, 0777, true); }

    $zipname  = 'files_sarsip_'.date("Y-m-d_H-i").'.zip';
    $tmp_file = tempnam($folder_temp, 'zip'); 
    if (!$tmp_file) { $tmp_file = $folder_temp . '/temp_' . time() . '.zip'; }

    $zip = new ZipArchive();
    if ($zip->open($tmp_file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
        die("Gagal membuat file ZIP.");
    }

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($folder_upload),
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    $count_files = 0;
    foreach ($files as $name => $file) {
        if (!$file->isDir()) {
            $filePath = $file->getRealPath();
            $relativePath = 'uploads/' . substr($filePath, strlen($folder_upload) + 1);
            if($zip->addFile($filePath, $relativePath)){ $count_files++; }
        }
    }
    $zip->close();

    if($count_files > 0 && file_exists($tmp_file)) {
        if (ob_get_length()) ob_end_clean(); // Bersihkan buffer
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="'.$zipname.'"');
        header('Content-Length: ' . filesize($tmp_file));
        readfile($tmp_file);
        unlink($tmp_file); // Hapus temp
        exit;
    } else {
        die("Folder uploads kosong atau ZIP gagal dibuat.");
    }
}

// ==========================================
// 3. PROSES RESTORE DATABASE & FILE
// ==========================================
elseif(isset($_POST['restore'])){
    
    $sukses = false;
    
    // RESTORE SQL
    if (!empty($_FILES['file_sql']['tmp_name'])) {
        $file = $_FILES['file_sql']['tmp_name'];
        $sql_contents = file_get_contents($file);
        
        mysqli_query($koneksi, "SET FOREIGN_KEY_CHECKS=0");
        if(mysqli_multi_query($koneksi, $sql_contents)) {
            while (mysqli_more_results($koneksi) && mysqli_next_result($koneksi)) {;}
        }
        mysqli_query($koneksi, "SET FOREIGN_KEY_CHECKS=1");
        $sukses = true;
    }
    
    // RESTORE ZIP (Files)
    if (!empty($_FILES['file_zip']['tmp_name'])) {
        $file_zip = $_FILES['file_zip']['tmp_name'];
        $zip = new ZipArchive;
        if ($zip->open($file_zip) === TRUE) {
            // Ekstrak ke root direktori sarsip
            $zip->extractTo(__DIR__ . '/../');
            $zip->close();
            $sukses = true;
        }
    }

    if($sukses) {
        header("location:index.php?page=backup_restore&pesan=sukses_restore");
    } else {
        header("location:index.php?page=backup_restore&pesan=gagal_upload");
    }
    exit;
}

else {
    header("location:index.php?page=backup_restore");
}
?>