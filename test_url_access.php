<?php
// Test the actual URL that would be generated
$imagePath = 'uploads/movies/harry_potter_and_the_prisoner_of_azkaban_1758960196_1.jpg';
$adminPath = '../../uploads/movies/harry_potter_and_the_prisoner_of_azkaban_1758960196_1.jpg';
$publicPath = '../uploads/movies/harry_potter_and_the_prisoner_of_azkaban_1758960196_1.jpg';

echo "Testing image paths:\n";
echo "1. Direct path: $imagePath\n";
echo "2. Admin path: $adminPath\n";
echo "3. Public path: $publicPath\n\n";

// Check if files exist at these paths
echo "File existence check:\n";
echo "Direct: " . (file_exists($imagePath) ? 'EXISTS' : 'NOT FOUND') . "\n";
echo "Admin: " . (file_exists('public/admin/' . $adminPath) ? 'EXISTS' : 'NOT FOUND') . "\n";
echo "Public: " . (file_exists('public/' . $publicPath) ? 'EXISTS' : 'NOT FOUND') . "\n\n";

// Test the actual resolved paths
$resolvedAdminPath = realpath('public/admin/' . $adminPath);
$resolvedPublicPath = realpath('public/' . $publicPath);

echo "Resolved paths:\n";
echo "Admin resolved: $resolvedAdminPath\n";
echo "Public resolved: $resolvedPublicPath\n\n";

// Test if we can access the image via HTTP
echo "Testing HTTP access:\n";
$baseUrl = 'http://localhost/Movies%20booking%20system/';
echo "Admin URL: " . $baseUrl . 'public/admin/' . $adminPath . "\n";
echo "Public URL: " . $baseUrl . 'public/' . $publicPath . "\n";
?>

