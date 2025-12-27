<?php
$currentPage = Template::get('currentPage', 1);
$totalPages = Template::get('totalPages', 1);
$baseUrl = Template::get('baseUrl', '');

// Determine the correct separator (? or &) based on baseUrl
$separator = (strpos($baseUrl, '?') !== false) ? '&' : '?';
?>

<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php if ($currentPage > 1): ?>
        <a href="<?php echo h($baseUrl . $separator . 'page=' . ($currentPage - 1)); ?>" class="btn">
            <?php echo iconSvg('chevron-left', 'icon'); ?> Previous
        </a>
    <?php endif; ?>
    
    <?php
    $startPage = max(1, $currentPage - 2);
    $endPage = min($totalPages, $currentPage + 2);
    ?>
    
    <?php if ($startPage > 1): ?>
        <a href="<?php echo h($baseUrl . $separator . 'page=1'); ?>" class="btn">1</a>
        <?php if ($startPage > 2): ?>
            <span class="pagination-dots">...</span>
        <?php endif; ?>
    <?php endif; ?>
    
    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
        <?php $activeClass = ($i === $currentPage) ? ' active' : ''; ?>
        <a href="<?php echo h($baseUrl . $separator . 'page=' . $i); ?>" class="btn<?php echo $activeClass; ?>">
            <?php echo $i; ?>
        </a>
    <?php endfor; ?>
    
    <?php if ($endPage < $totalPages): ?>
        <?php if ($endPage < $totalPages - 1): ?>
            <span class="pagination-dots">...</span>
        <?php endif; ?>
        <a href="<?php echo h($baseUrl . $separator . 'page=' . $totalPages); ?>" class="btn"><?php echo $totalPages; ?></a>
    <?php endif; ?>
    
    <?php if ($currentPage < $totalPages): ?>
        <a href="<?php echo h($baseUrl . $separator . 'page=' . ($currentPage + 1)); ?>" class="btn">
            Next <?php echo iconSvg('chevron-right', 'icon'); ?>
        </a>
    <?php endif; ?>
</div>
<?php endif; ?>