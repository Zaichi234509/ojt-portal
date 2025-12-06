<?php
session_start();
require_once 'DBconfig.php';

// Set section_id to test (change this to your section ID)
$section_id = isset($_GET['section']) ? intval($_GET['section']) : 4;

echo "<!DOCTYPE html><html><head><title>Student Variables Test</title>";
echo "<style>
body { font-family: Arial; margin: 20px; background: #f5f5f5; }
.container { max-width: 1400px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
h1 { color: #333; border-bottom: 3px solid #4CAF50; padding-bottom: 10px; }
h2 { color: #666; margin-top: 30px; }
.student-card { 
    background: #fff; 
    border: 2px solid #ddd; 
    border-radius: 8px; 
    padding: 20px; 
    margin: 20px 0; 
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
.student-card h3 { 
    margin: 0 0 15px 0; 
    color: #4CAF50; 
    border-bottom: 2px solid #4CAF50; 
    padding-bottom: 10px;
}
table { 
    border-collapse: collapse; 
    width: 100%; 
    margin: 10px 0; 
}
th, td { 
    border: 1px solid #ddd; 
    padding: 12px; 
    text-align: left; 
}
th { 
    background: #4CAF50; 
    color: white; 
    font-weight: bold;
}
tr:nth-child(even) { background: #f9f9f9; }
.success { color: #4CAF50; font-weight: bold; }
.error { color: #dc3545; font-weight: bold; }
.info { background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #2196F3; }
.doc-status { padding: 5px 10px; border-radius: 4px; font-weight: bold; }
.status-approved { background: #d4edda; color: #155724; }
.status-pending { background: #fff3cd; color: #856404; }
.status-rejected { background: #f8d7da; color: #721c24; }
.status-missing { background: #e2e3e5; color: #383d41; }
code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
</style></head><body>";

echo "<div class='container'>";
echo "<h1>🔍 Student Variables & Documents Test</h1>";
echo "<p class='info'><strong>Testing Section ID:</strong> $section_id | <a href='coordinator_documents.php?program=8&section=$section_id'>← Back to Documents</a></p>";

// Query to get students with ALL columns
$sql = "SELECT 
    s.id, 
    s.student_id, 
    s.password_hash,
    s.is_registered,
    s.password_reset_token,
    s.token_expiry,
    s.name, 
    s.email, 
    s.section_id,
    s.department_id,
    s.program_id,
    s.gender, 
    s.company,
    s.hours_completed, 
    s.total_hours,
    s.created_at
FROM students s 
WHERE s.section_id = ? 
ORDER BY s.name";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $section_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<h2>📊 Query Results</h2>";
echo "<p class='success'>✅ Database connected successfully!</p>";
echo "<p><strong>SQL Query:</strong></p>";
echo "<pre style='background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto;'>" . htmlspecialchars($sql) . "</pre>";

$students = [];
while ($row = $result->fetch_assoc()) {
    $student_db_id = $row['id'];
    
    // Get all documents for this student
    $doc_sql = "SELECT 
        id,
        document_type, 
        status, 
        file_path, 
        date_submitted, 
        remarks,
        created_at,
        updated_at
    FROM student_documents 
    WHERE student_id = ?
    ORDER BY document_type";
    
    $doc_stmt = $conn->prepare($doc_sql);
    $doc_stmt->bind_param('i', $student_db_id);
    $doc_stmt->execute();
    $doc_result = $doc_stmt->get_result();
    
    $documents = [];
    while ($doc = $doc_result->fetch_assoc()) {
        $documents[$doc['document_type']] = $doc;
    }
    $doc_stmt->close();
    
    $row['documents'] = $documents;
    $students[] = $row;
}
$stmt->close();

echo "<h2>👥 Students Found: " . count($students) . "</h2>";

if (count($students) == 0) {
    echo "<p class='error'>❌ No students found in section $section_id</p>";
    echo "<p>Try a different section ID: <a href='?section=1'>Section 1</a> | <a href='?section=2'>Section 2</a> | <a href='?section=3'>Section 3</a></p>";
} else {
    
    foreach ($students as $index => $student) {
        echo "<div class='student-card'>";
        echo "<h3>Student #" . ($index + 1) . ": " . htmlspecialchars($student['name']) . "</h3>";
        
        // Display ALL student variables
        echo "<h4>📋 All Student Variables:</h4>";
        echo "<table>";
        echo "<tr><th>Variable Name</th><th>PHP Access</th><th>Value</th><th>Type</th></tr>";
        
        $exclude_fields = ['password_hash', 'password_reset_token']; // Don't display sensitive data
        
        foreach ($student as $key => $value) {
            if ($key === 'documents') continue; // Handle documents separately
            if (in_array($key, $exclude_fields)) {
                $display_value = "***HIDDEN***";
            } else {
                $display_value = $value ?? '<em>NULL</em>';
            }
            
            $type = gettype($value);
            echo "<tr>";
            echo "<td><strong>$key</strong></td>";
            echo "<td><code>\$student['$key']</code></td>";
            echo "<td>" . htmlspecialchars($display_value) . "</td>";
            echo "<td><em>$type</em></td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Display documents
        echo "<h4>📄 Documents (" . count($student['documents']) . " uploaded):</h4>";
        
        if (count($student['documents']) > 0) {
            echo "<table>";
            echo "<tr><th>Document Type</th><th>Status</th><th>File Path</th><th>Date Submitted</th><th>Access</th></tr>";
            
            foreach ($student['documents'] as $doc_type => $doc) {
                $status_class = 'status-' . strtolower($doc['status']);
                echo "<tr>";
                echo "<td><strong>$doc_type</strong></td>";
                echo "<td><span class='doc-status $status_class'>{$doc['status']}</span></td>";
                echo "<td>{$doc['file_path']}</td>";
                echo "<td>" . date('M d, Y', strtotime($doc['date_submitted'])) . "</td>";
                echo "<td><code>\$student['documents']['$doc_type']</code></td>";
                echo "</tr>";
            }
            echo "</table>";
            
            echo "<p><strong>Access document variables:</strong></p>";
            echo "<pre style='background: #f4f4f4; padding: 10px; border-radius: 5px;'>";
            echo "// Get specific document\n";
            echo "\$registration_doc = \$student['documents']['Registration'];\n";
            echo "\$status = \$registration_doc['status']; // 'Pending', 'Approved', etc.\n";
            echo "\$file = \$registration_doc['file_path']; // filename\n";
            echo "\$date = \$registration_doc['date_submitted']; // date\n";
            echo "</pre>";
        } else {
            echo "<p class='error'>❌ No documents uploaded yet</p>";
        }
        
        echo "</div>";
    }
    
    // Show usage examples
    echo "<h2>💻 How to Use These Variables in Your Code</h2>";
    
    echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>Example 1: Display Student Info</h3>";
    echo "<pre style='background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto;'>";
    echo htmlspecialchars('<?php foreach ($students as $student): ?>
    <div class="student-info">
        <h3><?php echo $student[\'name\']; ?></h3>
        <p>Student ID: <?php echo $student[\'student_id\']; ?></p>
        <p>Email: <?php echo $student[\'email\']; ?></p>
        <p>Gender: <?php echo $student[\'gender\']; ?></p>
        <p>Company: <?php echo $student[\'company\']; ?></p>
        <p>Hours: <?php echo $student[\'hours_completed\']; ?> / <?php echo $student[\'total_hours\']; ?></p>
        <p>Enrolled: <?php echo date(\'M d, Y\', strtotime($student[\'created_at\'])); ?></p>
    </div>
<?php endforeach; ?>');
    echo "</pre>";
    echo "</div>";
    
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>Example 2: Check Document Status</h3>";
    echo "<pre style='background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto;'>";
    echo htmlspecialchars('<?php
// Check if student has a specific document
if (isset($student[\'documents\'][\'Registration\'])) {
    $doc = $student[\'documents\'][\'Registration\'];
    echo "Status: " . $doc[\'status\'];
    echo "File: " . $doc[\'file_path\'];
} else {
    echo "Registration form not uploaded";
}

// Loop through all documents
foreach ($student[\'documents\'] as $type => $doc) {
    echo "$type: " . $doc[\'status\'];
}
?>');
    echo "</pre>";
    echo "</div>";
    
    echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>Example 3: Display File Link</h3>";
    echo "<pre style='background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto;'>";
    echo htmlspecialchars('<?php if ($doc && $doc[\'file_path\']): ?>
    <a href="../../uploads/student_documents/<?php echo htmlspecialchars($doc[\'file_path\']); ?>" 
       target="_blank">
        <i class="bi bi-file-earmark-pdf"></i> View Document
    </a>
<?php else: ?>
    <span>No file uploaded</span>
<?php endif; ?>');
    echo "</pre>";
    echo "</div>";
}

echo "<h2>✅ Summary</h2>";
echo "<table>";
echo "<tr><th>Item</th><th>Value</th></tr>";
echo "<tr><td>Students Found</td><td><strong>" . count($students) . "</strong></td></tr>";
echo "<tr><td>Section ID</td><td><strong>$section_id</strong></td></tr>";

$total_docs = 0;
foreach ($students as $s) {
    $total_docs += count($s['documents']);
}
echo "<tr><td>Total Documents</td><td><strong>$total_docs</strong></td></tr>";
echo "</table>";

echo "<p style='margin-top: 30px;'><a href='coordinator_documents.php?program=8&section=$section_id' class='btn'>← Back to Documents Page</a></p>";

echo "</div>";
$conn->close();
echo "</body></html>";
?>
