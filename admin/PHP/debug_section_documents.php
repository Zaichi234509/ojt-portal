<?php
session_start();
require_once 'DBconfig.php';

// Get parameters
$section_id = isset($_GET['section']) ? intval($_GET['section']) : 4;
$program_id = isset($_GET['program']) ? intval($_GET['program']) : 8;

echo "<!DOCTYPE html><html><head><title>Section Documents Debug</title>";
echo "<style>
body { font-family: Arial; margin: 20px; }
table { border-collapse: collapse; width: 100%; margin: 20px 0; }
th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
th { background: #4CAF50; color: white; }
.error { color: red; }
.success { color: green; }
pre { background: #f4f4f4; padding: 10px; overflow-x: auto; }
</style></head><body>";

echo "<h1>🔍 Debug: Section $section_id Documents</h1>";
echo "<p><a href='coordinator_documents.php?program=$program_id&section=$section_id'>← Back to Documents</a></p>";
echo "<hr>";

// Step 1: Check section info
echo "<h2>Step 1: Section Information</h2>";
$section_query = "SELECT 
    s.id, 
    s.name as section_name, 
    s.program_id,
    p.name as program_name,
    p.department_id,
    d.name as department_name
FROM sections s
JOIN programs p ON s.program_id = p.id
JOIN departments d ON p.department_id = d.id
WHERE s.id = ?";

$stmt = $conn->prepare($section_query);
$stmt->bind_param('i', $section_id);
$stmt->execute();
$section_info = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($section_info) {
    echo "<table>";
    echo "<tr><th>Field</th><th>Value</th></tr>";
    foreach ($section_info as $key => $value) {
        echo "<tr><td><strong>$key</strong></td><td>$value</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ Section not found!</p>";
    exit;
}

echo "<hr>";

// Step 2: Students in this section
echo "<h2>Step 2: Students in Section</h2>";
$students_query = "SELECT 
    id, 
    student_id, 
    name, 
    email, 
    gender, 
    section_id
FROM students 
WHERE section_id = ?
ORDER BY name";

$stmt = $conn->prepare($students_query);
$stmt->bind_param('i', $section_id);
$stmt->execute();
$students_result = $stmt->get_result();

$students = [];
while ($s = $students_result->fetch_assoc()) {
    $students[] = $s;
}
$stmt->close();

echo "<p><strong>Total students found:</strong> " . count($students) . "</p>";

if (count($students) > 0) {
    echo "<table>";
    echo "<tr><th>DB ID</th><th>Student Number</th><th>Name</th><th>Email</th><th>Section ID</th></tr>";
    foreach ($students as $s) {
        echo "<tr>";
        echo "<td>{$s['id']}</td>";
        echo "<td>{$s['student_id']}</td>";
        echo "<td>{$s['name']}</td>";
        echo "<td>{$s['email']}</td>";
        echo "<td>{$s['section_id']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ No students found in this section!</p>";
}

echo "<hr>";

// Step 3: Documents for each student
echo "<h2>Step 3: Documents for Each Student</h2>";

foreach ($students as $student) {
    $student_db_id = $student['id'];
    $student_number = $student['student_id'];
    $student_name = $student['name'];
    
    echo "<h3>📄 {$student_name} ({$student_number}) - DB ID: {$student_db_id}</h3>";
    
    // Query documents
    $doc_query = "SELECT 
        id,
        document_type, 
        status, 
        file_path, 
        date_submitted,
        student_id
    FROM student_documents 
    WHERE student_id = ?
    ORDER BY document_type";
    
    $doc_stmt = $conn->prepare($doc_query);
    $doc_stmt->bind_param('i', $student_db_id);
    $doc_stmt->execute();
    $doc_result = $doc_stmt->get_result();
    
    $docs = [];
    while ($d = $doc_result->fetch_assoc()) {
        $docs[] = $d;
    }
    $doc_stmt->close();
    
    echo "<p><strong>Documents found:</strong> " . count($docs) . "</p>";
    
    if (count($docs) > 0) {
        echo "<table>";
        echo "<tr><th>Doc ID</th><th>student_id</th><th>Type</th><th>Status</th><th>File Path</th><th>Date</th></tr>";
        foreach ($docs as $d) {
            $id_match = ($d['student_id'] == $student_db_id) ? "✅" : "❌";
            echo "<tr>";
            echo "<td>{$d['id']}</td>";
            echo "<td>{$d['student_id']} $id_match</td>";
            echo "<td>{$d['document_type']}</td>";
            echo "<td>{$d['status']}</td>";
            echo "<td>{$d['file_path']}</td>";
            echo "<td>{$d['date_submitted']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='error'>❌ No documents found for this student!</p>";
        
        // Check if documents exist for any student_id value
        echo "<p><strong>Checking if documents exist with different student_id values...</strong></p>";
        $check_query = "SELECT student_id, COUNT(*) as count FROM student_documents GROUP BY student_id";
        $check_result = $conn->query($check_query);
        
        echo "<table>";
        echo "<tr><th>student_id in table</th><th>Count</th><th>Matches?</th></tr>";
        while ($c = $check_result->fetch_assoc()) {
            $matches = ($c['student_id'] == $student_db_id) ? "✅ YES" : "❌ NO";
            echo "<tr>";
            echo "<td>{$c['student_id']}</td>";
            echo "<td>{$c['count']}</td>";
            echo "<td>$matches</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<hr>";
}

echo "<h2>Step 4: Required Documents Array</h2>";
$required_docs = [
    'Registration' => 'Registration Form',
    'Monitoring' => 'Monitoring Sheet',
    'Recommendation' => 'Recommendation Letter',
    'Acceptance' => 'Acceptance Letter',
    'Training Plan' => 'Training Plan',
    'Viewer' => 'Document Viewer',
    'MCA' => 'MCA Form'
];

echo "<table>";
echo "<tr><th>Key (document_type)</th><th>Display Name</th></tr>";
foreach ($required_docs as $key => $name) {
    echo "<tr><td><code>$key</code></td><td>$name</td></tr>";
}
echo "</table>";

echo "<hr>";

echo "<h2>Step 5: Diagnosis</h2>";
$total_students = count($students);
$students_with_docs = 0;
$total_docs = 0;

foreach ($students as $student) {
    $doc_count_query = "SELECT COUNT(*) as count FROM student_documents WHERE student_id = ?";
    $stmt = $conn->prepare($doc_count_query);
    $stmt->bind_param('i', $student['id']);
    $stmt->execute();
    $count = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();
    
    $total_docs += $count;
    if ($count > 0) $students_with_docs++;
}

echo "<table>";
echo "<tr><th>Metric</th><th>Value</th></tr>";
echo "<tr><td>Students in section</td><td>$total_students</td></tr>";
echo "<tr><td>Students with documents</td><td>$students_with_docs</td></tr>";
echo "<tr><td>Total documents</td><td>$total_docs</td></tr>";
echo "</table>";

if ($total_docs == 0) {
    echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h3>⚠️ Issue Found: NO DOCUMENTS FOR THESE STUDENTS</h3>";
    echo "<p><strong>The students in this section haven't uploaded any documents yet.</strong></p>";
    echo "<p><strong>Solution:</strong></p>";
    echo "<ol>";
    echo "<li>Students need to login to the student portal</li>";
    echo "<li>Navigate to the Documents page</li>";
    echo "<li>Upload their required documents</li>";
    echo "</ol>";
    echo "<p><a href='http://localhost/Codes/student/index.php' target='_blank' class='btn'>Open Student Portal</a></p>";
    echo "</div>";
} else {
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h3>✅ Documents Found!</h3>";
    echo "<p>If they're still showing as 'Missing' in coordinator view, there might be a query issue.</p>";
    echo "</div>";
}

$conn->close();
echo "</body></html>";
?>
