<?php if ($showAdminShell): ?>
            </main>
        </div>
    </div>
<?php else: ?>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <a class="brand brand-small" href="../services.php">
                <img class="brand-logo" src="../assets/img/mybledi.png" alt="MyBledi" style="width:28px;height:28px">
                MyBledi
            </a>
            <p><?= date('Y') ?></p>
        </div>
    </footer>
<?php endif; ?>

<script>
window.SQ_I18N = <?= json_encode(js_translations(), JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="<?= BASE_URL ?>/assets/js/validate.js?v=4"></script>
<script src="<?= BASE_URL ?>/assets/js/theme.js?v=1"></script>
</body>
</html>
