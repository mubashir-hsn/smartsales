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

<!-- Bootstrap 5.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Chart.js 4 -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<!-- SmartSales Core JS -->
<script src="<?= e(baseUrl('assets/js/app.js')) ?>"></script>
</body>
</html>
