<?php
require_once '/usr/local/lib/foildata/image-upload.php';
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Allow cross-origin requests
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

// Absolute path to your parawings JSON file
$parawingsFile = 'parawings.json';

// Handle OPTIONS request for CORS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Ensure correct method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit();
}

// Reject malformed names before any file or community-data write.
foreach (['parawing', 'brand'] as $field) {
    if (!isset($_POST[$field]) || !is_string($_POST[$field]) || trim($_POST[$field]) === '' || strlen($_POST[$field]) > 800) {
        http_response_code(400);
        echo json_encode(['error' => 'Please enter a valid name.']);
        exit;
    }
}
foreach (['website', 'instagram', 'youtube'] as $field) {
    if (isset($_POST[$field]) && (!is_string($_POST[$field]) || strlen($_POST[$field]) > 2048)) {
        http_response_code(400);
        echo json_encode(['error' => 'Please enter a valid link.']);
        exit;
    }
}

// Bound array-shaped size fields before count()/numeric conversion.
foreach (['areaSqM','wingSpan','linesLengthCm','aspectRatio','weightKg','doubleSkin','listPriceUSD'] as $field) {
    if (!isset($_POST[$field])) continue;
    if (!is_array($_POST[$field]) || count($_POST[$field]) > 100) {
        http_response_code(400); echo json_encode(['error'=>'Invalid size fields.']); exit;
    }
    foreach ($_POST[$field] as $value) {
        if (!is_string($value) || strlen($value) > 80) {
            http_response_code(400); echo json_encode(['error'=>'Invalid size fields.']); exit;
        }
    }
}

// Read existing parawings
$parawings = [];
if (file_exists($parawingsFile)) {
    $parawings = json_decode(file_get_contents($parawingsFile), true) ?? [];
}

// Prepare parawing data
$newParawing = [
    'name' => $_POST['parawing'] ?? '',
    'brandName' => $_POST['brand'] ?? '',
    'imageFilename' => null,
    'website' => !empty($_POST['website']) ? $_POST['website'] : null,
    'sizes' => [],
    'videos' => [],
    'reviews' => [],
    'freshlyAdded' => true
];

// Validate contents and use a server-generated filename; never overwrite media.
if (isset($_FILES['imageFilename']) && (!is_array($_FILES['imageFilename']) || ($_FILES['imageFilename']['error'] ?? null) !== UPLOAD_ERR_NO_FILE)) {
    try {
        $newParawing['imageFilename'] = foildata_store_image($_FILES['imageFilename'], __DIR__ . '/images/parawings/');
    } catch (RuntimeException $error) {
        http_response_code(400);
        echo json_encode(['error' => $error->getMessage()]);
        exit;
    }
}

// Process sizes
if (isset($_POST['areaSqM'])) {
    for ($i = 0; $i < count($_POST['areaSqM']); $i++) {
        $size = [
            'areaSqM' => floatval($_POST['areaSqM'][$i]),
            'wingSpan' => !empty($_POST['wingSpan'][$i]) ? floatval($_POST['wingSpan'][$i]) : null,
            'linesLengthCm' => !empty($_POST['linesLengthCm'][$i]) ? floatval($_POST['linesLengthCm'][$i]) : null,
            'aspectRatio' => !empty($_POST['aspectRatio'][$i]) ? floatval($_POST['aspectRatio'][$i]) : null,
            'weightKg' => !empty($_POST['weightKg'][$i]) ? floatval($_POST['weightKg'][$i]) : null,
            'doubleSkin' => filter_var($_POST['doubleSkin'][$i] ?? 'false', FILTER_VALIDATE_BOOLEAN),
            'listPriceUSD' => !empty($_POST['listPriceUSD'][$i]) ? floatval($_POST['listPriceUSD'][$i]) : null
        ];
        
        $newParawing['sizes'][] = $size;
    }
}

// Function to merge parawing attributes
function mergeParawingAttributes($existingParawing, $newParawing) {
    // Merge non-null attributes, prioritizing new parawing's data
    return [
        'name' => $existingParawing['name'],
        'brandName' => $newParawing['brandName'],
        'imageFilename' => $newParawing['imageFilename'] ?? $existingParawing['imageFilename'],
        'website' => !empty($newParawing['website']) ? $newParawing['website'] : $existingParawing['website'],
        'sizes' => array_merge($existingParawing['sizes'], $newParawing['sizes']),
        'reviews' => $newParawing['reviews'] ? array_merge($existingParawing['reviews'], $newParawing['reviews']) : $existingParawing['reviews'],
        'videos' => $newParawing['videos'] ? array_merge($existingParawing['videos'], $newParawing['videos']) : $existingParawing['videos'],
        // freshly added should remain true
        'freshlyAdded' => $existingParawing['freshlyAdded'],
    ];
}

// Check if parawing already exists
$parawingExists = false;
for ($i = 0; $i < count($parawings); $i++) {
    if (strtolower($parawings[$i]['name']) === strtolower($newParawing['name']) && 
        strtolower($parawings[$i]['brandName']) === strtolower($newParawing['brandName'])) {
        // Merge the parawings
        $parawings[$i] = mergeParawingAttributes($parawings[$i], $newParawing);
        $parawingExists = true;
        break;
    }
}

// If parawing doesn't exist, add it
if (!$parawingExists) {
    $parawings[] = $newParawing;
}

// Write to JSON file
$jsonContent = json_encode($parawings, JSON_PRETTY_PRINT);
if (file_put_contents($parawingsFile, $jsonContent) === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to save parawing']);
    exit();
}

echo json_encode([
    'success' => true, 
    'message' => $parawingExists ? 'Parawing updated successfully' : 'Parawing added successfully'
]);
exit();
?>
