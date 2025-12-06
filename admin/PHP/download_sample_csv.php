<?php
session_start();

// Check authentication
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'coordinator') {
    die('Unauthorized access');
}

// Generate CSV content
$csv_data = [];

// Header row
$csv_data[] = ['Student_id', 'Email', 'Student_name'];

// Sample data
$csv_data[] = ['23-23001', '2323001@student.edu', 'Juan Dela Cruz'];
$csv_data[] = ['23-23002', '2323002@student.edu', 'Maria Santos'];
$csv_data[] = ['23-23003', '2323003@student.edu', 'Pedro Reyes'];
$csv_data[] = ['23-23004', '2323004@student.edu', 'Ana Garcia'];
$csv_data[] = ['23-23005', '2323005@student.edu', 'Jose Mendoza'];

// Empty row
$csv_data[] = [];

// Instructions
$csv_data[] = ['INSTRUCTIONS:'];
$csv_data[] = ['1. Keep the header row (Student_id, Email, Student_name) unchanged.'];
$csv_data[] = ['2. Delete the sample data rows (rows 2-6) before adding your students.'];
$csv_data[] = ['3. Student_id format: XX-XXXXX (e.g., 23-23001)'];
$csv_data[] = ['4. Email: Use institutional email or format: studentid@student.edu'];
$csv_data[] = ['5. Student_name: Full name of the student'];
$csv_data[] = ['6. Do not leave empty rows between student records.'];
$csv_data[] = ['7. Save the file and upload it in the section management page.'];

// Generate filename
$filename = 'Student_Import_Template_' . date('Y-m-d_His') . '.csv';

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// Open output stream
$output = fopen('php://output', 'w');

// Add UTF-8 BOM for proper Excel handling
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Write data to CSV
foreach ($csv_data as $row) {
    fputcsv($output, $row);
}

// Close output stream
fclose($output);
exit;
