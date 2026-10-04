<?php
// File: sarsip/proses_tools.php

// Matikan display error agar tidak merusak output file PDF
ini_set('display_errors', 0); 
ini_set('memory_limit', '512M');
set_time_limit(300);

session_start();
require 'vendor/autoload.php';

use setasign\Fpdi\Fpdi;

// Fungsi untuk Memperbaiki PDF menggunakan Ghostscript
function repairPDF($file_input, $file_output) {
    // 1. Tentukan Path Ghostscript (Hardcoded sesuai temuan sebelumnya)
    $gs_exe = '/usr/local/bin/gs'; 
    // $gs_exe = '/opt/homebrew/bin/gs'; // Uncomment jika pakai Homebrew M1

    // Deteksi OS
    $is_windows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
    if ($is_windows) $gs_exe = 'gswin64c'; 

    // 2. Tentukan Folder Temp Khusus (SOLUSI ERROR PERMISSION)
    // Kita paksa GS pakai folder aplikasi kita, bukan folder sistem Mac yg terkunci
    $custom_temp_dir = __DIR__ . '/../uploads/temp_merge';
    if (!file_exists($custom_temp_dir)) mkdir($custom_temp_dir, 0777, true);
    
    // Dapatkan absolute path yang aman
    $custom_temp_dir = realpath($custom_temp_dir);

    // 3. Susun Command dengan Environment Variable TMPDIR
    if ($is_windows) {
        // Windows style
        $env_cmd = "set TMP=\"$custom_temp_dir\" && set TEMP=\"$custom_temp_dir\" &&";
    } else {
        // macOS/Linux style
        $env_cmd = "export TMPDIR=\"$custom_temp_dir\" &&";
    }

    $command = "$env_cmd \"$gs_exe\" -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dNOPAUSE -dQUIET -dBATCH -sOutputFile=\"$file_output\" \"$file_input\" 2>&1";
    
    // 4. Eksekusi
    exec($command, $output, $return_var);
    
    // 5. Analisa Hasil
    if ($return_var !== 0) {
        $error_msg = implode(" | ", $output);
        if(empty($error_msg)) $error_msg = "Unknown Error (Exit Code: $return_var). Path: $gs_exe";
        return "ERROR GS: " . $error_msg;
    }
    
    if (!file_exists($file_output) || filesize($file_output) == 0) {
        return "ERROR: File output 0 KB. Cek folder $custom_temp_dir";
    }

    return true; 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : '';

    // ==========================================
    // LOGIC MERGE PDF
    // ==========================================
    if ($aksi === 'merge_ajax') {
        
        $files = $_FILES['files'];
        $count = count($files['name']);
        
        if ($count < 2) {
            http_response_code(400);
            echo "Error: Minimal 2 file.";
            exit;
        }

        $pdf = new Fpdi();
        $temp_files = []; 

        if (!file_exists('uploads/temp_merge')) mkdir('uploads/temp_merge', 0777, true);

        try {
            for ($i = 0; $i < $count; $i++) {
                if ($files['error'][$i] === 0) {
                    
                    $tmp_path = $files['tmp_name'][$i];
                    $file_name = $files['name'][$i];
                    
                    // Coba baca langsung
                    try {
                        $pageCount = $pdf->setSourceFile($tmp_path);
                    } catch (Exception $e) {
                        // JIKA GAGAL -> REPAIR
                        $repaired_path = 'uploads/temp_merge/fixed_' . uniqid() . '.pdf';
                        
                        $repair_result = repairPDF($tmp_path, $repaired_path);

                        if ($repair_result === true) {
                            $tmp_path = $repaired_path;
                            $temp_files[] = $repaired_path; 
                            
                            try {
                                $pageCount = $pdf->setSourceFile($tmp_path);
                            } catch (Exception $ex2) {
                                throw new Exception("File '$file_name' tetap gagal dibaca setelah diperbaiki.");
                            }
                        } else {
                            throw new Exception("Gagal repair '$file_name': " . $repair_result);
                        }
                    }

                    for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                        $templateId = $pdf->importPage($pageNo);
                        $size = $pdf->getTemplateSize($templateId);
                        $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                        $pdf->useTemplate($templateId);
                    }
                }
            }

            $pdf->Output('D', 'Merged_Document.pdf');

        } catch (Exception $e) {
            http_response_code(500);
            echo "Error: " . $e->getMessage();
        }

        foreach ($temp_files as $f) { if (file_exists($f)) unlink($f); }
        exit;
    }

    // ==========================================
    // LOGIC SPLIT PDF
    // ==========================================
    if ($aksi === 'split') {
        
        $file_pdf = $_FILES['file_pdf'];
        $mode = $_POST['mode_output'] ?? 'range'; 
        $range_hal = $_POST['range_hal']; 

        if ($file_pdf['error'] !== 0) die("Error upload file.");

        $pdf = new Fpdi();
        $temp_path = $file_pdf['tmp_name'];
        $repaired_path = null;

        if (!file_exists('uploads/temp_merge')) mkdir('uploads/temp_merge', 0777, true);

        try {
            $pageCount = $pdf->setSourceFile($temp_path);
        } catch (Exception $e) {
             $repaired_path = 'uploads/temp_merge/fixed_split_' . uniqid() . '.pdf';
             $repair_result = repairPDF($temp_path, $repaired_path);
             
             if($repair_result === true){
                 $temp_path = $repaired_path;
                 $pdf->setSourceFile($temp_path);
                 $pageCount = $pdf->setSourceFile($temp_path); 
             } else {
                 die("Gagal membaca file PDF. Detail: " . $repair_result);
             }
        }

        $pagesToKeep = explode(',', $range_hal);

        if($mode == 'range'){
            $newPdf = new Fpdi();
            $newPdf->setSourceFile($temp_path);

            foreach($pagesToKeep as $pNum){
                if($pNum > 0 && $pNum <= $pageCount){
                    $tplIdx = $newPdf->importPage((int)$pNum);
                    $size = $newPdf->getTemplateSize($tplIdx);
                    $newPdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $newPdf->useTemplate($tplIdx);
                }
            }
            $newPdf->Output('I', 'Split_Result.pdf');
        } 
        else {
            $zip = new ZipArchive();
            $zipName = "Split_Result_" . time() . ".zip";
            
            if ($zip->open($zipName, ZipArchive::CREATE) !== TRUE) die("Tidak bisa membuat ZIP");

            foreach($pagesToKeep as $pNum){
                if($pNum > 0 && $pNum <= $pageCount){
                    $singlePdf = new Fpdi();
                    $singlePdf->setSourceFile($temp_path);
                    $tplIdx = $singlePdf->importPage((int)$pNum);
                    $size = $singlePdf->getTemplateSize($tplIdx);
                    $singlePdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $singlePdf->useTemplate($tplIdx);
                    
                    $pdfContent = $singlePdf->Output('S');
                    $zip->addFromString("Halaman_{$pNum}.pdf", $pdfContent);
                }
            }
            $zip->close();
            
            header('Content-Type: application/zip');
            header('Content-disposition: attachment; filename='.$zipName);
            header('Content-Length: ' . filesize($zipName));
            readfile($zipName);
            unlink($zipName);
        }
        
        if($repaired_path && file_exists($repaired_path)) unlink($repaired_path);
        exit;
    }
}
?>