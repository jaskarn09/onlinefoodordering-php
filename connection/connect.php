<?php
//main connection file for both admin & front end
$servername = "localhost"; //server
$username = "root"; //username
$password = ""; //password
$dbname = "dbmsoriginal_fos";  //database

// Create connection
$db = mysqli_connect($servername, $username, $password, $dbname); // connecting 
// Check connection
if (!$db) {       //checking connection to DB	
    die("Connection failed: " . mysqli_connect_error());
}

// Helper to return a versioned asset path (appends ?v=<mtime>) for cache-busting
function asset_path($relativePath) {
    // Try several common local locations
    $candidates = [
        $relativePath,
        './' . ltrim($relativePath, './'),
        '../' . ltrim($relativePath, './')
    ];

    foreach ($candidates as $p) {
        if (file_exists($p)) {
            $mtime = @filemtime($p);
            if ($mtime) return $p . '?v=' . $mtime;
            return $p;
        }
    }

    // If not found locally, return original path unchanged
    return $relativePath;
}
?>