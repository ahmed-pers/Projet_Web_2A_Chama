<?php if ($showAdminShell): ?>
            </main>
        </div>
    </div>
<?php else: ?>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <a class="brand brand-small" href="<?= BASE_URL ?>/index.php">Smart<span>Queue</span></a>
            <p><?= date('Y') ?></p>
        </div>
    </footer>
<?php endif; ?>

<script src="<?= BASE_URL ?>/assets/js/validate.js?v=2"></script>
</body>
</html>
