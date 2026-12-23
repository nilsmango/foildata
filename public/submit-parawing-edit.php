<?php
require_once '/usr/local/lib/foildata/image-upload.php';
// Prevent direct access
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied');
}

// Get the raw POST data
$json = file_get_contents('php://input');
$editData = json_decode($json, true);

// Validate required fields
if (!isset($editData['originalParawingName']) || !isset($editData['originalBrandName']) || 
    !isset($editData['parawingName']) || !isset($editData['brandName']) || !isset($editData['sizes'])) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Missing required fields']);
    exit;
}

foreach (['originalParawingName','originalBrandName','parawingName','brandName'] as $field) {
    if (!is_string($editData[$field]) || trim($editData[$field]) === '' || strlen($editData[$field]) > 800) {
        http_response_code(400); echo json_encode(['error'=>'Invalid names.']); exit;
    }
}
if (!is_array($editData['sizes']) || count($editData['sizes']) > 100 ||
    (isset($editData['newImage']) && (!is_string($editData['newImage']) || strlen($editData['newImage']) > 255 || basename($editData['newImage']) !== $editData['newImage']))) {
    http_response_code(400); echo json_encode(['error'=>'Invalid size or image fields.']); exit;
}

// Validate contents and use a server-generated filename; never overwrite media.
if (isset($_FILES['imageFilename']) && (!is_array($_FILES['imageFilename']) || ($_FILES['imageFilename']['error'] ?? null) !== UPLOAD_ERR_NO_FILE)) {
    try {
        $editData['newImage'] = foildata_store_image($_FILES['imageFilename'], __DIR__ . '/images/parawings/');
    } catch (RuntimeException $error) {
        http_response_code(400);
        echo json_encode(['error' => $error->getMessage()]);
        exit;
    }
}

// Read existing edits file or create a new one
$editsFile = 'parawing-edits.json';
$edits = [];

if (file_exists($editsFile)) {
    $editsContent = file_get_contents($editsFile);
    $edits = json_decode($editsContent, true) ?: [];
}

// Add the new edit
$editData['id'] = uniqid();
$editData['timestamp'] = date('Y-m-d H:i:s');
$editData['status'] = 'pending'; // Status can be 'pending', 'approved', or 'rejected'
$edits[] = $editData;

// Save to file
if (file_put_contents($editsFile, json_encode($edits, JSON_PRETTY_PRINT))) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Edit submitted successfully']);
} else {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => 'Failed to save edit']);
}
?>
