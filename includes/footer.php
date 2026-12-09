<?php
/**
 * SmartSales - Shared Footer & Script Includes
 */
?>
        </main>

        <footer class="app-footer no-print">
            <span>&copy; <?= date('Y') ?> <strong>SmartSales</strong> &mdash; Sales Analytics &amp; Decision Support System</span>
            <span>Core PHP &bull; MySQL &bull; Bootstrap 5 &bull; Chart.js</span>
        </footer>
    </div><!-- /.app-main -->
</div><!-- /.app-wrapper -->

<!-- Custom Confirmation Alert Modal -->
<div class="modal fade ss-confirm-modal" id="ssConfirmModal" tabindex="-1" aria-labelledby="ssConfirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-body text-center p-4">
                <div class="ss-confirm-icon" id="ssConfirmIconWrap">
                    <i class="fa-solid fa-trash-can" id="ssConfirmIcon"></i>
                </div>
                <h5 class="fw-bold mb-2" id="ssConfirmTitle">Confirm Action</h5>
                <p class="text-muted small mb-4" id="ssConfirmMessage">Are you sure you want to proceed?</p>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-light border px-3 flex-grow-1" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger px-3 flex-grow-1" id="ssConfirmProceedBtn">Yes, Delete</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Chart.js 4 -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<!-- SmartSales Core JS -->
<script src="<?= e(baseUrl('assets/js/app.js')) ?>"></script>
</body>
</html>
