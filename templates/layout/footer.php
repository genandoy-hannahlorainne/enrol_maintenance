        </main>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <small>&copy; <?php echo date('Y'); ?> <?php echo h(config()['app']['title']); ?></small>
        </div>
    </footer>

    <!-- Delete Confirmation Modal -->
    <div id="deleteConfirmModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Confirm Delete</h3>
                <button class="modal-close" onclick="closeDeleteModal()">
                    <?php echo iconSvg('close', 'icon'); ?>
                </button>
            </div>
            <div class="modal-body">
                <p id="deleteMessage">Are you sure you want to delete this record?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn secondary" onclick="closeDeleteModal()">Cancel</button>
                <button type="button" class="btn danger" onclick="confirmDelete()">Delete</button>
            </div>
        </div>
    </div>

    <!-- Loading Indicator -->
    <div id="loading-indicator" style="display: none;">
        <div class="loading-content">
            <?php echo iconSvg('spinner', 'icon'); ?>
            <span>Loading...</span>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="<?php echo baseUrl(); ?>assets/js/app.js?v=<?php echo time(); ?>"></script>
    
    <!-- Page-specific JavaScript -->
    <?php if (Template::get('pageScript')): ?>
    <script src="<?php echo baseUrl(); ?>assets/js/<?php echo Template::get('pageScript'); ?>?v=<?php echo time(); ?>"></script>
    <?php endif; ?>

    <script>
        // Initialize CSRF token for AJAX requests
        window.csrfToken = '<?php echo Template::get('csrfToken', ''); ?>';
        
        // Initialize sidebar toggle
        document.addEventListener('DOMContentLoaded', function() {
            initializeSidebar();
            initializeModals();
        });
    </script>
</body>
</html>