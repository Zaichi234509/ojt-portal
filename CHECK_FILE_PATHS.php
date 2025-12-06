<?php
// File Path Checker Tool
// Visit: http://localhost/Codes/CHECK_FILE_PATHS.php

session_start();
require_once 'admin/PHP/DBconfig.php';

echo "<h1>File Path Checker</h1>";
echo "<p>This tool helps diagnose file path issues.</p><hr>";

// Check upload directory
$upload_dir = __DIR__ . '/uploads/student_documents/';
echo "<h2>1. Upload Directory Check</h2>";
echo "<p><strong>Path:</strong> <code>$upload_dir</code></p>";

if (is_dir($upload_dir)) {
    echo "<p style='color: green;'>✅ Directory EXISTS</p>";
    
    if (is_writable($upload_dir)) {
        echo "<p style='color: green;'>✅ Directory is WRITABLE</p>";
    } else {
        echo "<p style='color: red;'>❌ Directory is NOT writable</p>";
        echo "<p><strong>Fix:</strong> Run in command prompt as administrator:</p>";
        echo "<code>icacls \"$upload_dir\" /grant Everyone:(OI)(CI)F /T</code>";
    }
    
    // List files
    echo "<h3>Files in directory:</h3>";
    $files = scandir($upload_dir);
    $file_count = 0;
    echo "<ul>";
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && $file !== '.htaccess' && $file !== 'index.php') {
            $file_path = $upload_dir . $file;
            $file_size = filesize($file_path);
            $readable = is_readable($file_path) ? '✅ Readable' : '❌ Not readable';
            echo "<li><strong>$file</strong> (" . number_format($file_size) . " bytes) - $readable</li>";
            $file_count++;
        }
    }
    echo "</ul>";
    echo "<p><strong>Total files:</strong> $file_count</p>";
    
} else {
    echo "<p style='color: red;'>❌ Directory DOES NOT EXIST</p>";
    echo "<p><strong>Creating directory...</strong></p>";
    if (mkdir($upload_dir, 0777, true)) {
        echo "<p style='color: green;'>✅ Directory created successfully</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to create directory</p>";
    }
}

echo "<hr>";

// Check database records
echo "<h2>2. Database Records Check</h2>";
$query = "SELECT id, student_id, document_type, file_path, status, date_submitted 
          FROM student_documents 
          ORDER BY date_submitted DESC 
          LIMIT 10";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    echo "<p><strong>Recent 10 uploads:</strong></p>";
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr style='background: #ddd;'>";
    echo "<th>ID</th><th>Student ID</th><th>Type</th><th>Filename</th><th>File Exists?</th><th>Status</th><th>Date</th>";
    echo "</tr>";
    
    while ($row = $result->fetch_assoc()) {
        $file_exists = file_exists($upload_dir . $row['file_path']);
        $exists_icon = $file_exists ? '✅' : '❌';
        $exists_color = $file_exists ? 'green' : 'red';
        
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['student_id']}</td>";
        echo "<td>{$row['document_type']}</td>";
        echo "<td><code>{$row['file_path']}</code></td>";
        echo "<td style='color: $exists_color;'>$exists_icon</td>";
        echo "<td>{$row['status']}</td>";
        echo "<td>{$row['date_submitted']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: orange;'>⚠️ No documents found in database</p>";
}

echo "<hr>";

// Path tests
echo "<h2>3. URL Path Tests</h2>";
echo "<p>Test these URLs to verify file access:</p>";

$result = $conn->query("SELECT file_path FROM student_documents WHERE file_path IS NOT NULL LIMIT 1");
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $test_file = $row['file_path'];
    
    echo "<h3>From Student Portal:</h3>";
    echo "<p><a href='/Codes/uploads/student_documents/$test_file' target='_blank'>";
    echo "http://localhost/Codes/uploads/student_documents/$test_file</a></p>";
    
    echo "<h3>Relative from student/documents.php:</h3>";
    echo "<p><code>../uploads/student_documents/$test_file</code></p>";
    
    echo "<h3>Relative from admin/PHP/coordinator_documents.php:</h3>";
    echo "<p><code>../uploads/student_documents/$test_file</code></p>";
    
} else {
    echo "<p style='color: orange;'>⚠️ No files to test</p>";
}

echo "<hr>";

// Recommendations
echo "<h2>4. Configuration Summary</h2>";
echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
echo "<tr><th>Item</th><th>Value</th></tr>";
echo "<tr><td>Upload Directory</td><td><code>" . realpath($upload_dir) . "</code></td></tr>";
echo "<tr><td>PHP Upload Max</td><td>" . ini_get('upload_max_filesize') . "</td></tr>";
echo "<tr><td>PHP Post Max</td><td>" . ini_get('post_max_size') . "</td></tr>";
echo "<tr><td>PHP Memory Limit</td><td>" . ini_get('memory_limit') . "</td></tr>";
echo "</table>";

echo "<hr>";
echo "<h2>5. Quick Fixes</h2>";
echo "<ul>";
echo "<li><strong>Student view path:</strong> <code>../uploads/student_documents/[filename]</code></li>";
echo "<li><strong>Coordinator view path:</strong> <code>../uploads/student_documents/[filename]</code></li>";
echo "<li><strong>Upload path:</strong> <code>../../uploads/student_documents/</code> (from student/actions/)</li>";
echo "</ul>";

$conn->close();
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    h1 { color: #333; }
    h2 { color: #666; margin-top: 20px; }
    code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; }
    table { width: 100%; margin-top: 10px; }
    th { background: #ddd; text-align: left; padding: 8px; }
    td { padding: 8px; }
</style>
