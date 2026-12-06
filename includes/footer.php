    </main>
</div>

<div class="modal-backdrop" id="confirmModal" role="dialog" aria-modal="true" aria-labelledby="confirmModalTitle" aria-describedby="confirmModalMessage" hidden>
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 id="confirmModalTitle">Confirm action</h3>
            <button type="button" class="modal-close" id="confirmModalClose" aria-label="Close dialog">&times;</button>
        </div>
        <p class="modal-body" id="confirmModalMessage"></p>
        <div class="modal-actions">
            <button type="button" class="btn-secondary" id="confirmModalCancel">Cancel</button>
            <button type="button" class="btn-danger" id="confirmModalAccept">Confirm</button>
        </div>
    </div>
</div>

<script src="<?= htmlspecialchars($asset_path ?? 'assets/', ENT_QUOTES, 'UTF-8') ?>js/script.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/script.js') ?>"></script>

</body>
</html>