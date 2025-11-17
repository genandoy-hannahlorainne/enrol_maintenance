<?php
// header.php
$config = require __DIR__ . '/config.php';
$title = $title ?? 'Enrollment Maintenance';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($config['app']['title'] . ' - ' . $title); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand"><?php echo htmlspecialchars($config['app']['title']); ?></div>
            <div class="top-actions">
                <a href="index.php" class="action-btn">
                    <i class="fas fa-home"></i> Home
                </a>
            </div>
        </div>
    </header>
    <div class="layout">
        <main class="content">
