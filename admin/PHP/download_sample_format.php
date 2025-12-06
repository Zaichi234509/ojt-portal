<?php
session_start();

// Check authentication
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'coordinator') {
    die('Unauthorized access');
}

require_once __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

// Create new Spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set document properties
$spreadsheet->getProperties()
    ->setCreator("OJT Management System")
    ->setTitle("Student Import Template")
    ->setSubject("Student Master List Template")
    ->setDescription("Template for importing student data");

// Set column widths
$sheet->getColumnDimension('A')->setWidth(15);
$sheet->getColumnDimension('B')->setWidth(30);
$sheet->getColumnDimension('C')->setWidth(25);

// Header row styling
$headerStyle = [
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF'],
        'size' => 12
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '4472C4']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => '000000']
        ]
    ]
];

// Set headers
$sheet->setCellValue('A1', 'Student_id');
$sheet->setCellValue('B1', 'Email');
$sheet->setCellValue('C1', 'Student_name');

// Apply header style
$sheet->getStyle('A1:C1')->applyFromArray($headerStyle);

// Set row height for header
$sheet->getRowDimension(1)->setRowHeight(25);

// Sample data styling
$sampleStyle = [
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'E7E6E6']
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'CCCCCC']
        ]
    ]
];

// Add sample data
$sampleData = [
    ['23-23001', '2323001@student.edu', 'Juan Dela Cruz'],
    ['23-23002', '2323002@student.edu', 'Maria Santos'],
    ['23-23003', '2323003@student.edu', 'Pedro Reyes'],
    ['23-23004', '2323004@student.edu', 'Ana Garcia'],
    ['23-23005', '2323005@student.edu', 'Jose Mendoza']
];

$row = 2;
foreach ($sampleData as $data) {
    $sheet->setCellValue('A' . $row, $data[0]);
    $sheet->setCellValue('B' . $row, $data[1]);
    $sheet->setCellValue('C' . $row, $data[2]);
    $row++;
}

// Apply sample data style
$sheet->getStyle('A2:C6')->applyFromArray($sampleStyle);

// Add instructions below
$row = 8;
$sheet->setCellValue('A' . $row, 'INSTRUCTIONS:');
$sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(11);
$sheet->mergeCells('A' . $row . ':C' . $row);

$instructions = [
    '1. Keep the header row (Student_id, Email, Student_name) unchanged.',
    '2. Delete the sample data rows (rows 2-6) before adding your students.',
    '3. Student_id format: XX-XXXXX (e.g., 23-23001)',
    '4. Email: Use institutional email or format: studentid@student.edu',
    '5. Student_name: Full name of the student',
    '6. Do not leave empty rows between student records.',
    '7. Save the file and upload it in the section management page.',
    '8. Maximum 500 students per upload recommended.'
];

$row++;
foreach ($instructions as $instruction) {
    $sheet->setCellValue('A' . $row, $instruction);
    $sheet->mergeCells('A' . $row . ':C' . $row);
    $sheet->getStyle('A' . $row)->getAlignment()->setWrapText(true);
    $row++;
}

// Add notes section
$row += 2;
$sheet->setCellValue('A' . $row, 'NOTES:');
$sheet->getStyle('A' . $row)->getFont()->setBold(true)->setColor(new Color('FF0000'));
$sheet->mergeCells('A' . $row . ':C' . $row);

$notes = [
    '• Make sure student IDs are unique and do not already exist in the system.',
    '• Gender will default to "Male" if not specified (can be updated later).',
    '• All students will be added to the section you specify during upload.',
    '• Verify all data before uploading to avoid errors.'
];

$row++;
foreach ($notes as $note) {
    $sheet->setCellValue('A' . $row, $note);
    $sheet->mergeCells('A' . $row . ':C' . $row);
    $sheet->getStyle('A' . $row)->getAlignment()->setWrapText(true);
    $sheet->getStyle('A' . $row)->getFont()->setItalic(true);
    $row++;
}

// Set all row heights for instructions
for ($i = 8; $i <= $row; $i++) {
    $sheet->getRowDimension($i)->setRowHeight(20);
}

// Freeze header row
$sheet->freezePane('A2');

// Set print area
$sheet->getPageSetup()->setPrintArea('A1:C' . $row);
$sheet->getPageSetup()->setFitToWidth(1);
$sheet->getPageSetup()->setFitToHeight(0);

// Generate filename with timestamp
$filename = 'Student_Import_Template_' . date('Y-m-d_His') . '.xlsx';

// Set headers for download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Cache-Control: max-age=1');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
header('Cache-Control: cache, must-revalidate');
header('Pragma: public');

// Write file to output
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');

exit;
