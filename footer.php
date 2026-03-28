    </main>
    <!-- Footer -->
    <footer class="bg-white text-center py-4 mt-auto border-top shadow-sm">
        <div class="container text-muted">
            <p class="mb-0 fw-medium">&copy; <?= date('Y') ?> Taskify. All rights reserved.</p>
            <small>Manage your tasks efficiently.</small>
        </div>
    </footer>
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-close alerts after 4 seconds
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                let alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
                alerts.forEach(function(alert) {
                    let bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 4000);
        });
    </script>
</body>
</html>
