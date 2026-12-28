<?php require __DIR__ . '/confirm_modal.php'; ?>
<footer class="sc-footer">
    <div>Smart City &mdash; Back Office <strong>Smart Sport</strong></div>
    <div>Module autonome prêt pour intégration USER</div>
</footer>
<?php if (!empty($useLeaflet)): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="public/js/stadium-locator.js"></script>
<?php endif; ?>
<script src="public/js/validation.js"></script>
<script src="public/js/sport-ui.js"></script>
</body>
</html>
