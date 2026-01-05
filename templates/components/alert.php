<?php
$message = Template::get('message');
$type = Template::get('type', 'info');

// Determine title and icon based on message content
$title = 'Info';
$icon = 'info-cicle';

if ($type === 'success') {
    if (stripos($message, 'created') !== false) {
        $title = 'Record Created';
    } elseif (stripos($message, 'updated') !== false) {
        $title = 'Record Updated';
    } elseif (stripos($message, 'deleted') !== false) {
        $title = 'Record Deleted';
    } elseif (stripos($message, 'restored') !== false) {
        $title = 'Record Restored';
    } else {
        $title = 'Success';
    }
    $icon = 'check-circle';
} elseif ($type === 'error') {
    $title = 'Error';
    $icon = 'exclamation-triangle';
}
?>

<?php if ($type === 'success'): ?>
    <div class="modal-overlay" id="successModal" style="display: flex !important;">
        <div class="modal-popup modal-success">
            <div class="modal-icon">
                <?php echo iconSvg($icon, 'icon'); ?>
            </div>
            <h3 class="modal-title"><?php echo h($title); ?></h3>
            <p class="modal-message"><?php echo h($message); ?></p>
            <button class="btn primary" onclick="closeSuccessModal()">OK</button>
        </div>
    </div>
    
    <script>
        function closeSuccessModal() {
            const modal = document.getElementById('successModal');
            if (modal) {
                modal.style.display = 'none';
            }
            // Redirect after closing
            setTimeout(function() {
                window.location.reload();
            }, 300);
        }
        
        // Auto-close and redirect after 3 seconds
        setTimeout(function() {
            closeSuccessModal();
        }, 3000);
    </script>
<?php elseif ($type === 'error'): ?>
    <div class="modal-overlay" id="errorModal" style="display: flex !important;">
        <div class="modal-popup modal-error">
            <div class="modal-icon">
                <?php echo iconSvg($icon, 'icon'); ?>
            </div>
            <h3 class="modal-title"><?php echo h($title); ?></h3>
            <p class="modal-message"><?php echo h($message); ?></p>
            <button class="btn danger" onclick="closeErrorModal()">OK</button>
        </div>
    </div>
    
    <script>
        function closeErrorModal() {
            const modal = document.getElementById('errorModal');
            if (modal) {
                modal.style.display = 'none';
            }
            // Redirect after closing
            setTimeout(function() {
                window.location.reload();
            }, 300);
        }
    </script>
<?php endif; ?>