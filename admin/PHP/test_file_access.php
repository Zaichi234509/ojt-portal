<?php
session_start();
require_once 'DBconfig.php';

echo "<!DOCTYPE html><html><head><title>File Access Test</title>";
echo "<style>
body { font-family: Arial; margin: 20px; }
.success { color: green; font-weight: bold; }
.error { color: red; font-weight: bold; }
.warning { color: orange; font-weight: bold; }
table { border-collapse: collapse; width: 100%; margin: 20px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background: #4CAF50; color: white; }
code { background: #f4f4f4; padding: 2px 6px; }
.test-link { display: inline-block; margin: 5px 0; padding: 5px 10px; background: #007bff; color: white; text-decoration: none; border-radius: 3px; }
.test-link:hover { background: #0056b3; }
</style></head><body>";

echo "<h1>📁 File Access Diagnostic Tool</h1>";
echo "<p>Current time: " . date('Y-m-d H:i:s') . "</p>";
echo "<hr>";

// Test 1: Current directory
echo "<h2>1. Current Working Directory</h2>";
$current_dir = __DIR__;
echo "<p><strong>Current directory:</strong> <code>$current_dir</code></p>";
echo "<p><strong>Current file:</strong> <code>" . __FILE__ . "</code></p>";

// Test 2: Upload directory check
echo "<h2>2. Upload Directory Check</h2>";
$upload_dir = dirname(dirname($current_dir)) . '/uploads/student_documents/';
echo "<p><strong>Upload directory path:</strong> <code>$upload_dir</code></p>";

if (is_dir($upload_dir)) {
    echo "<p class='success'>✅ Directory EXISTS</p>";
    
    if (is_readable($upload_dir)) {
        echo "<p class='success'>✅ Directory is READABLE</p>";
    } else {
        echo "<p class='error'>❌ Directory is NOT readable</p>";
    }
    
    // List files
    $files = scandir($upload_dir);
    $real_files = array_filter($files, function($file) {
        return !in_array($file, ['.', '..', '.htaccess', 'index.php']);
    });
    
    echo "<p><strong>Files found:</strong> " . count($real_files) . "</p>";
    
    if (count($real_files) > 0) {
        echo "<table>";
        echo "<tr><th>Filename</th><th>Size</th><th>Readable?</th><th>Test Link</th></tr>";
        foreach ($real_files as $file) {
            $file_path = $upload_dir . $file;
            $size = filesize($file_path);
            $readable = is_readable($file_path) ? '✅ Yes' : '❌ No';
            $test_url = "../../uploads/student_documents/" . urlencode($file);
            echo "<tr>";
            echo "<td><code>$file</code></td>";
            echo "<td>" . number_format($size) . " bytes</td>";
            echo "<td>$readable</td>";
            echo "<td><a href='$test_url' target='_blank' class='test-link'>Test Open</a></td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='warning'>⚠️ No files found in upload directory</p>";
    }
} else {
    echo "<p class='error'>❌ Directory DOES NOT EXIST</p>";
    echo "<p>Attempting to create directory...</p>";
    if (mkdir($upload_dir, 0777, true)) {
        echo "<p class='success'>✅ Directory created!</p>";
    } else {
        echo "<p class='error'>❌ Failed to create directory</p>";
    }
}

// Test 3: Database records
echo "<hr><h2>3. Database Records Check</h2>";
$query = "SELECT sd.id, sd.student_id, s.student_id as student_number, s.name, sd.document_type, sd.file_path, sd.status, sd.date_submitted 
          FROM student_documents sd
          LEFT JOIN students s ON sd.student_id = s.id
          ORDER BY sd.date_submitted DESC 
          LIMIT 20";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    echo "<p><strong>Recent uploads:</strong> " . $result->num_rows . " records</p>";
    echo "<table>";
    echo "<tr><th>ID</th><th>Student</th><th>Type</th><th>Filename in DB</th><th>File Exists?</th><th>Full Path</th><th>Test Link</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        $file_path = $upload_dir . $row['file_path'];
        $exists = file_exists($file_path);
        $exists_icon = $exists ? '✅' : '❌';
        $exists_color = $exists ? 'success' : 'error';
        
        $test_url = "../../uploads/student_documents/" . urlencode($row['file_path']);
        
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['name']} ({$row['student_number']})</td>";
        echo "<td>{$row['document_type']}</td>";
        echo "<td><code>{$row['file_path']}</code></td>";
        echo "<td class='$exists_color'>$exists_icon</td>";
        echo "<td style='font-size: 0.8em;'><code>$file_path</code></td>";
        echo "<td>";
        if ($exists) {
            echo "<a href='$test_url' target='_blank' class='test-link'>Open File</a>";
        } else {
            echo "<span style='color: red;'>File Missing</span>";
        }
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='warning'>⚠️ No document records found in database</p>";
}

// Test 4: Path resolution
echo "<hr><h2>4. Path Resolution Test</h2>";
echo "<p>Testing different path formats:</p>";
echo "<table>";
echo "<tr><th>Path Type</th><th>Path String</th><th>Resolves To</th></tr>";

$paths = [
    'Relative (../)' => '../uploads/student_documents/',
    'Relative (../../)' => '../../uploads/student_documents/',
    'Absolute' => $upload_dir
];

foreach ($paths as $type => $path) {
    $real = realpath($path);
    echo "<tr>";
    echo "<td><strong>$type</strong></td>";
    echo "<td><code>$path</code></td>";
    echo "<td><code>" . ($real ? $real : "❌ Not found") . "</code></td>";
    echo "</tr>";
}
echo "</table>";

// Test 5: Sample file test
echo "<hr><h2>5. Live File Test</h2>";
$test_query = "SELECT file_path FROM student_documents WHERE file_path IS NOT NULL LIMIT 1";
$test_result = $conn->query($test_query);

if ($test_result && $test_result->num_rows > 0) {
    $test_row = $test_result->fetch_assoc();
    $test_file = $test_row['file_path'];
    
    echo "<p><strong>Testing with file:</strong> <code>$test_file</code></p>";
    
    $paths_to_test = [
        'Method 1 (../../)' => "../../uploads/student_documents/$test_file",
        'Method 2 (../)' => "../uploads/student_documents/$test_file",
        'Method 3 (Absolute)' => "/Codes/uploads/student_documents/$test_file",
        'Method 4 (Full URL)' => "http://localhost/Codes/uploads/student_documents/$test_file"
    ];
    
    echo "<p><strong>Click these links to test:</strong></p>";
    echo "<ul>";
    foreach ($paths_to_test as $method => $url) {
        echo "<li><strong>$method:</strong> <a href='$url' target='_blank' class='test-link'>$url</a></li>";
    }
    echo "</ul>";
    
    echo "<p><strong>Which one works?</strong> That's the correct path!</p>";
} else {
    echo "<p class='warning'>⚠️ No files to test</p>";
}

// Test 6: Coordinator documents.php simulation
echo "<hr><h2>6. Coordinator Documents.php Path Simulation</h2>";
echo "<p>This is what coordinator_documents.php generates:</p>";

$sim_query = "SELECT sd.file_path, s.name, sd.document_type 
              FROM student_documents sd
              JOIN students s ON sd.student_id = s.id
              WHERE sd.file_path IS NOT NULL
              LIMIT 5";
$sim_result = $conn->query($sim_query);

if ($sim_result && $sim_result->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>Student</th><th>Document</th><th>Filename</th><th>Generated HTML</th><th>Test</th></tr>";
    while ($row = $sim_result->fetch_assoc()) {
        $file_path = $row['file_path'];
        $href = "../../uploads/student_documents/" . htmlspecialchars($file_path);
        $html = "&lt;a href=\"$href\" target=\"_blank\"&gt;View&lt;/a&gt;";
        
        echo "<tr>";
        echo "<td>{$row['name']}</td>";
        echo "<td>{$row['document_type']}</td>";
        echo "<td><code>$file_path</code></td>";
        echo "<td><code>$html</code></td>";
        echo "<td><a href='$href' target='_blank' class='test-link'>Test This Link</a></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='warning'>⚠️ No documents to simulate</p>";
}

// Test 7: Recommendations
echo "<hr><h2>7. Troubleshooting Recommendations</h2>";
echo "<ol>";
echo "<li><strong>If files show in database but don't exist:</strong>";
echo "<ul><li>Files were deleted or moved</li>";
echo "<li>Upload process failed partway</li>";
echo "<li>Check student upload process in <code>student/actions/upload_document.php</code></li></ul></li>";

echo "<li><strong>If files exist but links don't work:</strong>";
echo "<ul><li>Path in coordinator_documents.php is wrong</li>";
echo "<li>Should be: <code>../../uploads/student_documents/</code></li>";
echo "<li>Currently at line 550 in coordinator_documents.php</li></ul></li>";

echo "<li><strong>If you get 403 Forbidden:</strong>";
echo "<ul><li>Check .htaccess permissions</li>";
echo "<li>Run: <code>icacls \"$upload_dir\" /grant Everyone:(OI)(CI)F /T</code></li></ul></li>";

echo "<li><strong>If you get 404 Not Found:</strong>";
echo "<ul><li>File doesn't exist in the directory</li>";
echo "<li>Path is incorrect</li>";
echo "<li>Check actual filename vs database filename</li></ul></li>";
echo "</ol>";

$conn->close();
echo "</body></html>";
?>
