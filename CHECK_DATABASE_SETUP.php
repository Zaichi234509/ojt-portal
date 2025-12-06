<?php
// Database Setup Checker
// Visit: http://localhost/Codes/CHECK_DATABASE_SETUP.php

require_once 'admin/PHP/DBconfig.php';

echo "<!DOCTYPE html><html><head><title>Database Setup Checker</title>";
echo "<style>
body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
.container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
h1 { color: #333; border-bottom: 3px solid #4CAF50; padding-bottom: 10px; }
h2 { color: #666; margin-top: 30px; }
.success { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; border-left: 4px solid #28a745; margin: 10px 0; }
.error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; border-left: 4px solid #dc3545; margin: 10px 0; }
.warning { background: #fff3cd; color: #856404; padding: 10px; border-radius: 5px; border-left: 4px solid #ffc107; margin: 10px 0; }
.info { background: #d1ecf1; color: #0c5460; padding: 10px; border-radius: 5px; border-left: 4px solid #17a2b8; margin: 10px 0; }
table { border-collapse: collapse; width: 100%; margin: 15px 0; background: white; }
th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
th { background: #4CAF50; color: white; font-weight: bold; }
tr:nth-child(even) { background: #f9f9f9; }
code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
.sql-box { background: #2d2d2d; color: #f8f8f2; padding: 15px; border-radius: 5px; overflow-x: auto; margin: 10px 0; }
.sql-box code { background: transparent; color: #f8f8f2; }
.btn { display: inline-block; padding: 10px 20px; background: #4CAF50; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
.btn:hover { background: #45a049; }
</style></head><body>";

echo "<div class='container'>";
echo "<h1>🗄️ Database Setup Checker</h1>";
echo "<p><strong>Date:</strong> " . date('Y-m-d H:i:s') . "</p>";

// Test 1: Check database connection
echo "<h2>1. Database Connection</h2>";
if ($conn->connect_error) {
    echo "<div class='error'>❌ Database connection failed: " . $conn->connect_error . "</div>";
    exit;
} else {
    echo "<div class='success'>✅ Database connected successfully</div>";
    echo "<p><strong>Database:</strong> <code>" . $conn->query("SELECT DATABASE()")->fetch_row()[0] . "</code></p>";
}

// Test 2: Check if student_documents table exists
echo "<h2>2. Check student_documents Table</h2>";
$table_check = $conn->query("SHOW TABLES LIKE 'student_documents'");

if ($table_check->num_rows > 0) {
    echo "<div class='success'>✅ Table 'student_documents' EXISTS</div>";
    
    // Show table structure
    echo "<h3>Table Structure:</h3>";
    $structure = $conn->query("DESCRIBE student_documents");
    echo "<table>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $structure->fetch_assoc()) {
        echo "<tr>";
        echo "<td><code>{$row['Field']}</code></td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>" . ($row['Default'] ?? 'NULL') . "</td>";
        echo "<td>{$row['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Count records
    $count_result = $conn->query("SELECT COUNT(*) as total FROM student_documents");
    $count = $count_result->fetch_assoc()['total'];
    
    if ($count > 0) {
        echo "<div class='info'>📊 <strong>{$count}</strong> document records found in database</div>";
    } else {
        echo "<div class='warning'>⚠️ Table exists but no documents uploaded yet</div>";
    }
    
} else {
    echo "<div class='error'>❌ Table 'student_documents' DOES NOT EXIST</div>";
    echo "<div class='info'>";
    echo "<p><strong>Action Required:</strong> Create the table by running this SQL:</p>";
    echo "<div class='sql-box'><code>CREATE TABLE IF NOT EXISTS `student_documents` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `student_id` INT(11) NOT NULL,
  `document_type` VARCHAR(50) NOT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Pending','Approved','Rejected','Missing') DEFAULT 'Pending',
  `date_submitted` DATE DEFAULT NULL,
  `remarks` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_student_id` (`student_id`),
  CONSTRAINT `fk_student_documents_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;</code></div>";
    echo "<p><strong>How to run:</strong></p>";
    echo "<ol>";
    echo "<li>Open phpMyAdmin: <a href='http://localhost/phpmyadmin' target='_blank'>http://localhost/phpmyadmin</a></li>";
    echo "<li>Select database: <strong>ojt</strong></li>";
    echo "<li>Click SQL tab</li>";
    echo "<li>Paste the SQL above</li>";
    echo "<li>Click 'Go'</li>";
    echo "</ol>";
    echo "</div>";
}

// Test 3: Check students table
echo "<h2>3. Check students Table</h2>";
$students_check = $conn->query("SHOW TABLES LIKE 'students'");

if ($students_check->num_rows > 0) {
    echo "<div class='success'>✅ Table 'students' EXISTS</div>";
    
    $student_count = $conn->query("SELECT COUNT(*) as total FROM students")->fetch_assoc()['total'];
    echo "<p><strong>Total students:</strong> {$student_count}</p>";
    
    if ($student_count > 0) {
        echo "<h3>Sample Students (first 5):</h3>";
        $students = $conn->query("SELECT id, student_id, name, email FROM students LIMIT 5");
        echo "<table>";
        echo "<tr><th>ID</th><th>Student ID</th><th>Name</th><th>Email</th></tr>";
        while ($row = $students->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$row['id']}</td>";
            echo "<td>{$row['student_id']}</td>";
            echo "<td>{$row['name']}</td>";
            echo "<td>" . ($row['email'] ?? 'N/A') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} else {
    echo "<div class='error'>❌ Table 'students' DOES NOT EXIST</div>";
}

// Test 4: Check uploaded documents (if table exists)
if ($table_check->num_rows > 0) {
    echo "<h2>4. Document Records</h2>";
    
    $docs = $conn->query("
        SELECT 
            sd.id,
            sd.student_id,
            s.student_id as student_number,
            s.name as student_name,
            sd.document_type,
            sd.file_path,
            sd.status,
            sd.date_submitted
        FROM student_documents sd
        LEFT JOIN students s ON sd.student_id = s.id
        ORDER BY sd.date_submitted DESC
        LIMIT 10
    ");
    
    if ($docs->num_rows > 0) {
        echo "<h3>Recent 10 Documents:</h3>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Student</th><th>Document Type</th><th>Filename</th><th>Status</th><th>Date</th></tr>";
        while ($row = $docs->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$row['id']}</td>";
            echo "<td>{$row['student_name']} ({$row['student_number']})</td>";
            echo "<td>{$row['document_type']}</td>";
            echo "<td><code>{$row['file_path']}</code></td>";
            echo "<td>{$row['status']}</td>";
            echo "<td>{$row['date_submitted']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<div class='warning'>⚠️ No documents uploaded yet</div>";
        echo "<p>Students need to upload documents through the student portal.</p>";
    }
    
    // Statistics
    echo "<h3>Document Statistics:</h3>";
    $stats = $conn->query("
        SELECT 
            document_type,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
        FROM student_documents
        GROUP BY document_type
    ");
    
    if ($stats->num_rows > 0) {
        echo "<table>";
        echo "<tr><th>Document Type</th><th>Total</th><th>Pending</th><th>Approved</th><th>Rejected</th></tr>";
        while ($row = $stats->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$row['document_type']}</td>";
            echo "<td>{$row['total']}</td>";
            echo "<td>{$row['pending']}</td>";
            echo "<td>{$row['approved']}</td>";
            echo "<td>{$row['rejected']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}

// Test 5: Summary and next steps
echo "<h2>5. Summary & Next Steps</h2>";

$all_good = true;
echo "<div class='info'>";
echo "<p><strong>Checklist:</strong></p>";
echo "<ul>";

if ($conn->connect_error) {
    echo "<li>❌ Database connection - FAILED</li>";
    $all_good = false;
} else {
    echo "<li>✅ Database connection - OK</li>";
}

if ($students_check->num_rows > 0) {
    echo "<li>✅ Students table - EXISTS</li>";
} else {
    echo "<li>❌ Students table - MISSING</li>";
    $all_good = false;
}

if ($table_check->num_rows > 0) {
    echo "<li>✅ student_documents table - EXISTS</li>";
} else {
    echo "<li>❌ student_documents table - MISSING</li>";
    $all_good = false;
}

$upload_dir = __DIR__ . '/uploads/student_documents/';
if (is_dir($upload_dir)) {
    echo "<li>✅ Upload directory - EXISTS</li>";
} else {
    echo "<li>❌ Upload directory - MISSING</li>";
    $all_good = false;
}

echo "</ul>";
echo "</div>";

if ($all_good) {
    echo "<div class='success'>";
    echo "<h3>✅ Everything is Set Up Correctly!</h3>";
    echo "<p>You can now:</p>";
    echo "<ul>";
    echo "<li>Students can upload documents</li>";
    echo "<li>Coordinators can view documents</li>";
    echo "<li>System will track document status</li>";
    echo "</ul>";
    echo "</div>";
} else {
    echo "<div class='error'>";
    echo "<h3>⚠️ Setup Incomplete</h3>";
    echo "<p><strong>To fix:</strong></p>";
    echo "<ol>";
    echo "<li>Run <code>CREATE_STUDENT_DOCUMENTS_TABLE.sql</code> in phpMyAdmin</li>";
    echo "<li>Create upload directory: <code>C:\\xampp\\htdocs\\Codes\\uploads\\student_documents\\</code></li>";
    echo "<li>Set permissions on upload directory</li>";
    echo "<li>Refresh this page to verify</li>";
    echo "</ol>";
    echo "</div>";
}

echo "<hr>";
echo "<p><strong>Quick Links:</strong></p>";
echo "<a href='http://localhost/phpmyadmin' target='_blank' class='btn'>Open phpMyAdmin</a>";
echo "<a href='CHECK_DATABASE_SETUP.php' class='btn'>Refresh This Page</a>";
echo "<a href='student/documents.php' class='btn'>Student Portal</a>";
echo "<a href='admin/PHP/coordinator_documents.php' class='btn'>Coordinator Portal</a>";

echo "</div>";
echo "</body></html>";

$conn->close();
?>
