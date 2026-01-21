<?php
/**
 * Shared Footer Component
 * - Displays copyright information with dynamic year
 * - Modern floating pill design for minimalist aesthetics
 * - Includes standard Bootstrap 5 JS bundle
 */
?>
<footer class="footer fixed-bottom pb-3" style="pointer-events: none;">
    <div class="container d-flex justify-content-center">
        <div class="px-3 py-1 rounded-pill shadow-sm border text-center" style="background: var(--card-bg); border-color: var(--border-color) !important; max-width: fit-content; pointer-events: auto; opacity: 0.8;">
            <p class="mb-0 fw-medium" style="font-size: 0.65rem; letter-spacing: 0.5px;">
                &copy; <?php echo date('Y'); ?> LMS
            </p>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>