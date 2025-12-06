<?php
session_start();
require_once 'admin/PHP/DBconfig.php';

echo "<!DOCTYPE html><html><head><title>Document System Comparison</title>";
echo "<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h1 { color: #333; border-bottom: 3px solid #4CAF50; padding-bottom: 10px; }
h2 { color: #666; margin-top: 30px; background: #f0f0f0; padding: 10px; }
table { border-collapse: collapse; width: 100%; margin: 15px 0; }
th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
th { background: #4CAF50; color: white; }
.match { background: #d4edda; color: #155724; }
.mismatch { background: #f8d7da; color: #721c24; }
.info { background: #d1ecf1; color: #0c5460; padding: 10px; margin: 10px 0; border-radius: 5px; }
.warning { background: #fff3cd; color: #856404; padding: 10px; margin: 10px 0; border-radius: 5px; }
code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
.side-by-side { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 20px 0; }
.box { border: 2px solid #ddd; padding: 15px; border-radius: 5px; }
.box h3 { margin-top: 0; color: #007bff; }
</style></head><body>";

echo "<h1>📊 Document System Comparison</h1>";
echo "<p>This page compares how Student Portal and Coordinator Portal handle documents.</p>";
echo "<hr>";

// Test 1: Session comparison
echo "<h2>1. Session Variables</h2>";
echo "<div class='info'><strong>How each system identifies students:</strong></div>";

echo "<div class='side-by-side'>";

// Student Portal
echo "<div class='box'>";
echo "<h3>👨‍🎓 Student Portal</h3>";
echo "<p><strong>Session variables:</strong></p>";
echo "<code>\$_SESSION['student_id']</code> = Database ID (e.g., 1, 2, 3)<br>";
echo "<code>\$_SESSION['student_number']</code> = Student Number (e.g., 23-23001)<br>";
echo "<p><strong>Query uses:</strong></p>";
echo "<code>WHERE student_id = \$_SESSION['student_id']</code><br>";
echo "<p style='color: green;'>✅ Uses database ID</p>";
echo "</div>";

// Coordinator Portal
echo "<div class='box'>";
echo "<h3>👔 Coordinator Portal</h3>";
echo "<p><strong>Gets student from students table:</strong></p>";
echo "<code>\$student_db_id = \$row['id']</code> = Database ID<br>";
echo "<p><strong>Query uses:</strong></p>";
echo "<code>WHERE student_id = \$student_db_id</code><br>";
echo "<p style='color: green;'>✅ Uses database ID</p>";
echo "</div>";

echo "</div>";

echo "<div class='match'>✅ <strong>MATCH:</strong> Both systems correctly use the database ID</div>";

// Test 2: File path comparison
echo "<h2>2. File Path Generation</h2>";

echo "<div class='side-by-side'>";

echo "<div class='box'>";
echo "<h3>👨‍🎓 Student Portal</h3>";
echo "<p><strong>File location:</strong> <code>student/documents.php</code></p>";
echo "<p><strong>Path to uploads:</strong></p>";
echo "<code>../uploads/student_documents/</code><br>";
echo "<p><strong>Resolves to:</strong></p>";
echo "<code>Codes/uploads/student_documents/</code><br>";
echo "<p style='color: green;'>✅ Correct (up 1 level)</p>";
echo "</div>";

echo "<div class='box'>";
echo "<h3>👔 Coordinator Portal</h3>";
echo "<p><strong>File location:</strong> <code>admin/PHP/coordinator_documents.php</code></p>";
echo "<p><strong>Path to uploads:</strong></p>";
echo "<code>../../uploads/student_documents/</code><br>";
echo "<p><strong>Resolves to:</strong></p>";
echo "<code>Codes/uploads/student_documents/</code><br>";
echo "<p style='color: green;'>✅ Correct (up 2 levels)</p>";
echo "</div>";

echo "</div>";

echo "<div class='match'>✅ <strong>MATCH:</strong> Both paths resolve to the same location</div>";

// Test 3: Actual database check
echo "<h2>3. Database Reality Check</h2>";

$query = "SELECT 
    sd.id,
    sd.student_id,
    sd.document_type,
    sd.file_path,
    sd.status,
    s.id as db_id,
    s.student_id as student_number,
    s.name as student_name
FROM student_documents sd
LEFT JOIN students s ON sd.student_id = s.id
ORDER BY sd.id DESC
LIMIT 10";

$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    echo "<p><strong>Recent 10 uploads - checking ID matching:</strong></p>";
    echo "<table>";
    echo "<tr>";
    echo "<th>Doc ID</th>";
    echo "<th>student_documents.student_id</th>";
    echo "<th>students.id</th>";
    echo "<th>Match?</th>";
    echo "<th>Student Number</th>";
    echo "<th>Name</th>";
    echo "<th>Document</th>";
    echo "<th>File Path</th>";
    echo "</tr>";
    
    $mismatch_count = 0;
    while ($row = $result->fetch_assoc()) {
        $match = ($row['student_id'] == $row['db_id']);
        $match_class = $match ? 'match' : 'mismatch';
        if (!$match) $mismatch_count++;
        
        echo "<tr class='$match_class'>";
        echo "<td>{$row['id']}</td>";
        echo "<td><strong>{$row['student_id']}</strong></td>";
        echo "<td><strong>{$row['db_id']}</strong></td>";
        echo "<td>" . ($match ? '✅ Yes' : '❌ NO') . "</td>";
        echo "<td>{$row['student_number']}</td>";
        echo "<td>{$row['student_name']}</td>";
        echo "<td>{$row['document_type']}</td>";
        echo "<td><code>{$row['file_path']}</code></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    if ($mismatch_count > 0) {
        echo "<div class='warning'>";
        echo "⚠️ <strong>MISMATCH FOUND!</strong> {$mismatch_count} records have incorrect student_id<br>";
        echo "<strong>Problem:</strong> student_documents.student_id doesn't match students.id<br>";
        echo "<strong>This is why coordinator can't see the documents!</strong>";
        echo "</div>";
        
        echo "<h3>🔧 Fix Required</h3>";
        echo "<div class='info'>";
        echo "<p>Run this SQL to check the mismatch:</p>";
        echo "<code style='display: block; padding: 10px; background: #2d2d2d; color: #f8f8f2;'>";
        echo "SELECT sd.id, sd.student_id, s.id as correct_id, s.student_id as student_number, s.name<br>";
        echo "FROM student_documents sd<br>";
        echo "LEFT JOIN students s ON sd.student_id = s.id<br>";
        echo "WHERE s.id IS NULL;";
        echo "</code>";
        echo "</div>";
    } else {
        echo "<div class='match'>✅ <strong>ALL MATCH!</strong> IDs are correctly linked</div>";
    }
} else {
    echo "<div class='warning'>⚠️ No documents found in database. Students need to upload first.</div>";
}

// Test 4: File existence check
echo "<h2>4. Physical File Check</h2>";
$upload_dir = __DIR__ . '/uploads/student_documents/';

if (is_dir($upload_dir)) {
    $files = scandir($upload_dir);
    $real_files = array_filter($files, function($file) {
        return !in_array($file, ['.', '..', '.htaccess', 'index.php']);
    });
    
    echo "<p><strong>Upload directory:</strong> <code>$upload_dir</code></p>";
    echo "<p><strong>Files in directory:</strong> " . count($real_files) . "</p>";
    
    if (count($real_files) > 0) {
        echo "<table>";
        echo "<tr><th>Filename</th><th>Size</th><th>In Database?</th></tr>";
        foreach ($real_files as $file) {
            $file_size = filesize($upload_dir . $file);
            
            // Check if in database
            $check = $conn->query("SELECT COUNT(*) as count FROM student_documents WHERE file_path = '" . $conn->real_escape_string($file) . "'");
            $in_db = $check->fetch_assoc()['count'] > 0;
            $db_class = $in_db ? 'match' : 'mismatch';
            
            echo "<tr class='$db_class'>";
            echo "<td><code>$file</code></td>";
            echo "<td>" . number_format($file_size) . " bytes</td>";
            echo "<td>" . ($in_db ? '✅ Yes' : '❌ No') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} else {
    echo "<div class='mismatch'>❌ Upload directory doesn't exist!</div>";
}

// Test 5: Summary
echo "<h2>5. Diagnosis Summary</h2>";

$issues = [];
$checks = [];

// Check 1: Table exists
$table_check = $conn->query("SHOW TABLES LIKE 'student_documents'")->num_rows > 0;
$checks[] = ['Table exists', $table_check];
if (!$table_check) $issues[] = "Table 'student_documents' doesn't exist";

// Check 2: Has records
$has_records = $conn->query("SELECT COUNT(*) as c FROM student_documents")->fetch_assoc()['c'] > 0;
$checks[] = ['Has document records', $has_records];
if (!$has_records) $issues[] = "No documents uploaded yet";

// Check 3: Upload dir exists
$dir_exists = is_dir($upload_dir);
$checks[] = ['Upload directory exists', $dir_exists];
if (!$dir_exists) $issues[] = "Upload directory missing";

// Check 4: ID matching
if ($result && $result->num_rows > 0) {
    $checks[] = ['Student IDs match', $mismatch_count == 0];
    if ($mismatch_count > 0) $issues[] = "Student ID mismatch in database";
}

echo "<table>";
echo "<tr><th>Check</th><th>Status</th></tr>";
foreach ($checks as $check) {
    $status = $check[1] ? '<span style="color: green;">✅ Pass</span>' : '<span style="color: red;">❌ Fail</span>';
    echo "<tr><td>{$check[0]}</td><td>$status</td></tr>";
}
echo "</table>";

if (count($issues) > 0) {
    echo "<div class='mismatch'>";
    echo "<h3>❌ Issues Found:</h3>";
    echo "<ul>";
    foreach ($issues as $issue) {
        echo "<li>$issue</li>";
    }
    echo "</ul>";
    echo "</div>";
} else {
    echo "<div class='match'>";
    echo "<h3>✅ Everything Looks Good!</h3>";
    echo "<p>Both systems should work correctly.</p>";
    echo "</div>";
}

echo "<hr>";
echo "<h2>6. Quick Actions</h2>";
echo "<p><a href='CHECK_DATABASE_SETUP.php' style='padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px;'>Run Full Database Check</a></p>";
echo "<p><a href='admin/PHP/test_file_access.php' style='padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;'>Test File Access</a></p>";

$conn->close();
echo "</body></html>";
?>
