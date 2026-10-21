<!-- Modal Konfirmasi Universal -->
<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-danger d-flex align-items-center" id="confirmDeleteModalLabel">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-4"></i> Konfirmasi Tindakan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body py-3">
                <p id="confirmDeleteMessage" class="mb-0 text-muted">
                    Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.
                </p>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Batal</button>
                <form id="confirmDeleteForm" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger px-4" id="confirmDeleteSubmitBtn">
                        <i class="bi bi-trash-fill me-1"></i> Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function openConfirmDelete(actionUrl, message = 'Apakah Anda yakin ingin menghapus data ini?') {
        const form = document.getElementById('confirmDeleteForm');
        const msg = document.getElementById('confirmDeleteMessage');
        form.action = actionUrl;
        if (message) {
            msg.textContent = message;
        }
        const modal = new bootstrap.Modal(document.getElementById('confirmDeleteModal'));
        modal.show();
    }
</script>
