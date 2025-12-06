<?php
session_start();
require_once '../admin/PHP/DBconfig.php';

// Fake login for testing
if (!isset($_SESSION['student_id'])) {
    $_SESSION['student_id'] = 1; // Fake student ID for testing
    echo "<p style='background: yellow; padding: 10px;'>⚠️ Using test student_id = 1</p>";
}

echo "<!DOCTYPE html><html><head><title>Student Upload Test</title></head><body>";
echo "<h1>Student Upload Path Test</h1>";
echo "<hr>";

echo "<h2>1. Test Upload</h2>";
echo "<form method='POST' enctype='multipart/form-data' action='actions/upload_document.php'>";
echo "<input type='hidden' name='document_type' value='Registration'>";
echo "<p><label>Upload a test file:</label></p>";
echo "<input type='file' name='document' required>";
echo "<br><br>";
echo "<button type='submit'>Upload Test File</button>";
echo "</form>";

echo "<hr>";

echo "<h2>2. Current Uploads</h2>";
$student_id = $_SESSION['student_id'];
$query = "SELECT * FROM student_documents WHERE student_id = ? ORDER BY date_submitted DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Type</th><th>Filename</th><th>Status</th><th>Date</th><th>Test View</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $view_url = "../uploads/student_documents/" . $row['file_path'];
        echo "<tr>";
        echo "<td>{$row['document_type']}</td>";
        echo "<td><code>{$row['file_path']}</code></td>";
        echo "<td>{$row['status']}</td>";
        echo "<td>{$row['date_submitted']}</td>";
        echo "<td><a href='$view_url' target='_blank'>View File</a></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No uploads yet. Try uploading a file above.</p>";
}

echo "<hr>";
echo "<h2>3. Upload Directory Info</h2>";
$upload_dir = '../uploads/student_documents/';
$real_path = realpath($upload_dir);
echo "<p><strong>Relative path:</strong> <code>$upload_dir</code></p>";
echo "<p><strong>Real path:</strong> <code>$real_path</code></p>";
echo "<p><strong>Directory exists:</strong> " . (is_dir($upload_dir) ? '✅ Yes' : '❌ No') . "</p>";
echo "<p><strong>Directory writable:</strong> " . (is_writable($upload_dir) ? '✅ Yes' : '❌ No') . "</p>";

echo "</body></html>";
$conn->close();
?>
