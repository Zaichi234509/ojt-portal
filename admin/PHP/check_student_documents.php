<?php
session_start();
require_once 'DBconfig.php';

echo "<!DOCTYPE html><html><head><title>Student Documents Checker</title>";
echo "<style>
body { font-family: Arial; margin: 20px; }
table { border-collapse: collapse; width: 100%; margin: 20px 0; }
th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
th { background: #4CAF50; color: white; }
.error { color: red; font-weight: bold; }
.success { color: green; font-weight: bold; }
.warning { color: orange; font-weight: bold; }
</style></head><body>";

echo "<h1>🔍 Student Documents Database Checker</h1>";
echo "<hr>";

// Check 1: Count students
echo "<h2>1. Students in Database</h2>";
$result = $conn->query("SELECT COUNT(*) as count FROM students");
$student_count = $result->fetch_assoc()['count'];
echo "<p><strong>Total students:</strong> $student_count</p>";

if ($student_count > 0) {
    echo "<h3>Sample Students:</h3>";
    $students = $conn->query("SELECT id, student_id, name, section_id FROM students LIMIT 10");
    echo "<table><tr><th>DB ID</th><th>Student Number</th><th>Name</th><th>Section ID</th></tr>";
    while ($s = $students->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$s['id']}</td>";
        echo "<td>{$s['student_id']}</td>";
        echo "<td>{$s['name']}</td>";
        echo "<td>{$s['section_id']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<hr>";

// Check 2: Count documents
echo "<h2>2. Documents in student_documents Table</h2>";
$doc_result = $conn->query("SELECT COUNT(*) as count FROM student_documents");
if ($doc_result) {
    $doc_count = $doc_result->fetch_assoc()['count'];
    echo "<p><strong>Total documents:</strong> $doc_count</p>";
    
    if ($doc_count > 0) {
        echo "<h3>Recent 10 Documents:</h3>";
        $docs = $conn->query("SELECT 
            sd.id,
            sd.student_id,
            s.student_id as student_number,
            s.name,
            sd.document_type,
            sd.status,
            sd.file_path,
            sd.date_submitted
        FROM student_documents sd
        LEFT JOIN students s ON sd.student_id = s.id
        ORDER BY sd.id DESC
        LIMIT 10");
        
        echo "<table>";
        echo "<tr><th>Doc ID</th><th>Student DB ID</th><th>Student Number</th><th>Student Name</th><th>Doc Type</th><th>Status</th><th>File</th><th>Date</th></tr>";
        while ($d = $docs->fetch_assoc()) {
            $student_found = $d['name'] ? "✅" : "❌";
            echo "<tr>";
            echo "<td>{$d['id']}</td>";
            echo "<td>{$d['student_id']} $student_found</td>";
            echo "<td>{$d['student_number']}</td>";
            echo "<td>{$d['name']}</td>";
            echo "<td>{$d['document_type']}</td>";
            echo "<td>{$d['status']}</td>";
            echo "<td>{$d['file_path']}</td>";
            echo "<td>{$d['date_submitted']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='warning'>⚠️ NO DOCUMENTS FOUND! Students haven't uploaded any documents yet.</p>";
        echo "<p><strong>Solution:</strong> Students need to login and upload documents through the student portal.</p>";
    }
} else {
    echo "<p class='error'>❌ ERROR: student_documents table doesn't exist!</p>";
}

echo "<hr>";

// Check 3: Document types in database
echo "<h2>3. Document Types in Database</h2>";
$types_result = $conn->query("SELECT DISTINCT document_type, COUNT(*) as count FROM student_documents GROUP BY document_type");
if ($types_result && $types_result->num_rows > 0) {
    echo "<table><tr><th>Document Type</th><th>Count</th></tr>";
    while ($t = $types_result->fetch_assoc()) {
        echo "<tr><td>{$t['document_type']}</td><td>{$t['count']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p class='warning'>No document types found (table is empty)</p>";
}

echo "<hr>";

// Check 4: Required document types
echo "<h2>4. Expected Document Types</h2>";
$required_docs = [
    'Registration' => 'Registration Form',
    'Monitoring' => 'Monitoring Sheet',
    'Recommendation' => 'Recommendation Letter',
    'Acceptance' => 'Acceptance Letter',
    'Training Plan' => 'Training Plan',
    'Viewer' => 'Document Viewer',
    'MCA' => 'MCA Form'
];

echo "<table><tr><th>Key</th><th>Display Name</th></tr>";
foreach ($required_docs as $key => $name) {
    echo "<tr><td><code>$key</code></td><td>$name</td></tr>";
}
echo "</table>";

echo "<hr>";

// Check 5: Join test
echo "<h2>5. Student-Document Join Test</h2>";
$join_test = $conn->query("
    SELECT 
        s.id as student_db_id,
        s.student_id as student_number,
        s.name,
        COUNT(sd.id) as doc_count
    FROM students s
    LEFT JOIN student_documents sd ON s.id = sd.student_id
    GROUP BY s.id
    LIMIT 10
");

echo "<table>";
echo "<tr><th>Student DB ID</th><th>Student Number</th><th>Name</th><th>Documents Count</th></tr>";
while ($j = $join_test->fetch_assoc()) {
    $doc_status = $j['doc_count'] > 0 ? "<span class='success'>✅ {$j['doc_count']}</span>" : "<span class='error'>❌ 0</span>";
    echo "<tr>";
    echo "<td>{$j['student_db_id']}</td>";
    echo "<td>{$j['student_number']}</td>";
    echo "<td>{$j['name']}</td>";
    echo "<td>$doc_status</td>";
    echo "</tr>";
}
echo "</table>";

echo "<hr>";

// Check 6: Diagnosis
echo "<h2>6. 🎯 Diagnosis</h2>";

if ($student_count == 0) {
    echo "<p class='error'>❌ No students in database</p>";
    echo "<p><strong>Solution:</strong> Import students via Manage Section</p>";
} elseif ($doc_count == 0) {
    echo "<p class='warning'>⚠️ Students exist but NO documents uploaded</p>";
    echo "<p><strong>Reason:</strong> Students haven't logged in and uploaded documents yet</p>";
    echo "<p><strong>Solution:</strong></p>";
    echo "<ol>";
    echo "<li>Students need to login to: <a href='http://localhost/Codes/student/index.php'>Student Portal</a></li>";
    echo "<li>Go to Documents page</li>";
    echo "<li>Upload their required documents</li>";
    echo "</ol>";
} else {
    echo "<p class='success'>✅ Both students and documents exist in database</p>";
    echo "<p><strong>If still showing 'Missing':</strong></p>";
    echo "<ul>";
    echo "<li>Check if document types match exactly (case-sensitive)</li>";
    echo "<li>Check if student_id in student_documents matches students.id</li>";
    echo "<li>Verify section_id matches</li>";
    echo "</ul>";
}

echo "<hr>";
echo "<h2>Quick Links</h2>";
echo "<a href='coordinator_documents.php'>← Back to Documents</a> | ";
echo "<a href='http://localhost/Codes/student/index.php' target='_blank'>Student Portal</a> | ";
echo "<a href='http://localhost/Codes/CHECK_DATABASE_SETUP.php' target='_blank'>Database Setup Check</a>";

$conn->close();
echo "</body></html>";
?>
