<?php
// TEST FILE - Remove after testing
// This file helps diagnose PDF upload issues

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>PHP File Upload Configuration Test</h2>";

// Check PHP settings
echo "<h3>PHP Upload Settings:</h3>";
echo "<ul>";
echo "<li><strong>upload_max_filesize:</strong> " . ini_get('upload_max_filesize') . "</li>";
echo "<li><strong>post_max_size:</strong> " . ini_get('post_max_size') . "</li>";
echo "<li><strong>max_execution_time:</strong> " . ini_get('max_execution_time') . " seconds</li>";
echo "<li><strong>max_input_time:</strong> " . ini_get('max_input_time') . " seconds</li>";
echo "<li><strong>memory_limit:</strong> " . ini_get('memory_limit') . "</li>";
echo "<li><strong>file_uploads:</strong> " . (ini_get('file_uploads') ? 'Enabled' : 'Disabled') . "</li>";
echo "<li><strong>upload_tmp_dir:</strong> " . (ini_get('upload_tmp_dir') ?: 'Default') . "</li>";
echo "</ul>";

// Check upload directory
$upload_dir = '../uploads/student_documents/';
echo "<h3>Upload Directory Check:</h3>";
echo "<ul>";
echo "<li><strong>Path:</strong> " . realpath($upload_dir) . "</li>";
echo "<li><strong>Exists:</strong> " . (is_dir($upload_dir) ? 'Yes' : 'No') . "</li>";
echo "<li><strong>Writable:</strong> " . (is_writable($upload_dir) ? 'Yes' : 'No') . "</li>";
echo "<li><strong>Permissions:</strong> " . (file_exists($upload_dir) ? substr(sprintf('%o', fileperms($upload_dir)), -4) : 'N/A') . "</li>";
echo "</ul>";

// If directory doesn't exist, try to create it
if (!is_dir($upload_dir)) {
    echo "<p style='color: orange;'>Upload directory doesn't exist. Attempting to create...</p>";
    if (mkdir($upload_dir, 0777, true)) {
        echo "<p style='color: green;'>✓ Upload directory created successfully!</p>";
    } else {
        echo "<p style='color: red;'>✗ Failed to create upload directory!</p>";
    }
}

// Test form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['test_file'])) {
    echo "<h3>Upload Test Results:</h3>";
    echo "<pre>";
    print_r($_FILES['test_file']);
    echo "</pre>";
    
    $file = $_FILES['test_file'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $test_filename = 'test_' . time() . '.' . $extension;
        $test_path = $upload_dir . $test_filename;
        
        if (move_uploaded_file($file['tmp_name'], $test_path)) {
            echo "<p style='color: green; font-weight: bold;'>✓ File uploaded successfully!</p>";
            echo "<p><strong>File saved as:</strong> " . $test_filename . "</p>";
            echo "<p><strong>File size:</strong> " . filesize($test_path) . " bytes</p>";
            echo "<p><strong>MIME type detected:</strong> " . $file['type'] . "</p>";
            echo "<p><strong>File extension:</strong> " . $extension . "</p>";
        } else {
            echo "<p style='color: red;'>✗ Failed to move uploaded file!</p>";
        }
    } else {
        echo "<p style='color: red;'>Upload error code: " . $file['error'] . "</p>";
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
                echo "<p>File exceeds upload_max_filesize in php.ini</p>";
                break;
            case UPLOAD_ERR_FORM_SIZE:
                echo "<p>File exceeds MAX_FILE_SIZE in HTML form</p>";
                break;
            case UPLOAD_ERR_PARTIAL:
                echo "<p>File was only partially uploaded</p>";
                break;
            case UPLOAD_ERR_NO_FILE:
                echo "<p>No file was uploaded</p>";
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                echo "<p>Missing temporary folder</p>";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                echo "<p>Failed to write file to disk</p>";
                break;
        }
    }
}
?>

<hr>
<h3>Test PDF Upload:</h3>
<form method="POST" enctype="multipart/form-data">
    <input type="file" name="test_file" accept=".pdf,.doc,.docx,.jpg,.png" required>
    <button type="submit">Test Upload</button>
</form>

<hr>
<p><strong>Instructions:</strong></p>
<ol>
    <li>Select a PDF file (any PDF)</li>
    <li>Click "Test Upload"</li>
    <li>Check the results above</li>
    <li>If successful, your PDF uploads should work</li>
</ol>

<p style="color: red;"><strong>Important:</strong> Delete this file after testing for security!</p>

<hr>
<p><a href="documents.php">← Back to Documents</a></p>
