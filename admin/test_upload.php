<?php
// test_upload.php
$upload_dir = '/Applications/XAMPP/xamppfiles/htdocs/meup/assets/images/';

echo "<h2>Upload Path Test</h2>";
echo "Upload path: " . $upload_dir . "<br>";
echo "Path exists: " . (file_exists($upload_dir) ? '✅ YES' : '❌ NO') . "<br>";
echo "Path writable: " . (is_writable($upload_dir) ? '✅ YES' : '❌ NO') . "<br>";

// Check if we can create a file
$test_file = $upload_dir . 'test.txt';
if (file_put_contents($test_file, 'Test')) {
    echo "✅ Can write to folder<br>";
    unlink($test_file);
} else {
    echo "❌ Cannot write to folder. Check permissions.<br>";
}

echo "<br>Current directory: " . __DIR__ . "<br>";
echo "Document root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";

// Check PHP settings
echo "<br>upload_max_filesize: " . ini_get('upload_max_filesize') . "<br>";
echo "post_max_size: " . ini_get('post_max_size') . "<br>";
?>