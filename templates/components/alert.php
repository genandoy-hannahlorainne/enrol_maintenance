<?php
$message = Template::get('message');
$type = Template::get('type', 'info');
?>

<div class="alert alert-<?php echo h($type); ?>">
    <?php if ($type === 'success'): ?>
        <?php echo iconSvg('check-circle', 'icon icon-success'); ?>
    <?php elseif ($type === 'error'): ?>
        <?php echo iconSvg('exclamation-triangle', 'icon icon-danger'); ?>
    <?php elseif ($type === 'warning'): ?>
        <?php echo iconSvg('exclamation-circle', 'icon icon-warning'); ?>
    <?php else: ?>
        <?php echo iconSvg('info-cicle', 'icon icon-info'); ?>
    <?php endif; ?>
    
    <span><?php echo h($message); ?></span>
</div>