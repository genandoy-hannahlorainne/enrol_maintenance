<?php
$config = config();
$pageTitle = Template::get('pageTitle', 'Dashboard');
$showSidebar = Template::get('showSidebar', true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo h($config['app']['title']); ?> - <?php echo h($pageTitle); ?></title>
    
    <!-- Google Fonts - Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- No external icon dependencies -->
    
    <!-- Custom Styles -->
    <link rel="stylesheet" href="<?php echo baseUrl(); ?>assets/css/styles.css?v=<?php echo time(); ?>">
</head>
<body>
    <!-- Top Navigation Bar -->
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">
                <?php echo h($config['app']['title']); ?>
            </div>
            <div class="top-actions">
                <?php if (function_exists('getCurrentUser') && getCurrentUser()): ?>
                    <?php $user = getCurrentUser(); ?>
                    <div class="user-menu">
                        <div class="user-info">
                            <span class="user-name"><?php echo h($user['first_name'] . ' ' . $user['last_name']); ?></span>
                            <span class="user-role"><?php echo h(ucwords(str_replace('_', ' ', $user['role_name']))); ?></span>
                        </div>
                        <div class="user-actions">
                            <a href="<?php echo baseUrl(); ?>profile.php" class="btn secondary sm">
                                <?php echo iconSvg('user', 'icon'); ?>
                                Profile
                            </a>
                            <a href="<?php echo baseUrl(); ?>logout.php" class="btn danger sm">
                                <?php echo iconSvg('logout', 'icon'); ?>
                                Logout
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <?php if ($showSidebar): ?>
    <!-- Main Layout with Sidebar -->
    <div class="layout">
        <?php renderSidebar(); ?>
        <main class="content" id="mainContent">
    <?php else: ?>
    <!-- Main Layout without Sidebar -->
    <div class="main-layout">
        <main class="main-content">
    <?php endif; ?>