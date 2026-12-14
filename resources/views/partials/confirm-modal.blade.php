<!-- Modal Konfirmasi Universal -->
<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-danger d-flex align-items-center gap-2" id="confirmDeleteModalLabel">
                    <i class="bi bi-exclamation-triangle-fill" id="confirmDeleteModalIcon"></i>
                    <span id="confirmDeleteModalTitleText">Konfirmasi Penghapusan</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div id="confirmDeleteTargetBox" class="d-none mb-2 p-2 rounded border bg-light">
                    <div class="small text-muted">Data yang dipilih:</div>
                    <div id="confirmDeleteTargetName" class="fw-bold text-dark"></div>
                </div>
                <p id="confirmDeleteMessage" class="mb-0 text-body small" style="line-height: 1.55;">
                    Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.
                </p>
                <div id="confirmDeleteReasonBox" class="d-none mt-2 p-2 rounded border border-warning-subtle bg-warning-subtle small text-dark">
                    <strong>Alasan tidak dapat dihapus permanen:</strong>
                    <span id="confirmDeleteReasonText"></span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-azka-secondary btn-sm px-3" id="confirmDeleteCancelBtn" data-bs-dismiss="modal">Batal</button>
                <form id="confirmDeleteForm" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="intent" id="confirmDeleteIntent" value="">
                    <div id="confirmDeleteQueryContainer"></div>
                    <button type="submit" class="btn btn-azka-danger btn-sm px-3" id="confirmDeleteSubmitBtn">
                        <i class="bi bi-trash"></i>
                        <span>Ya, Hapus</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        let isSubmittingDelete = false;
        let currentSubmitHtml = '<i class="bi bi-trash"></i> <span>Ya, Hapus</span>';
        const defaultMessage = 'Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.';

        function getModalElements() {
            return {
                modalEl: document.getElementById('confirmDeleteModal'),
                titleEl: document.getElementById('confirmDeleteModalLabel'),
                iconEl: document.getElementById('confirmDeleteModalIcon'),
                titleTextEl: document.getElementById('confirmDeleteModalTitleText'),
                targetBox: document.getElementById('confirmDeleteTargetBox'),
                targetName: document.getElementById('confirmDeleteTargetName'),
                msgEl: document.getElementById('confirmDeleteMessage'),
                reasonBox: document.getElementById('confirmDeleteReasonBox'),
                reasonText: document.getElementById('confirmDeleteReasonText'),
                cancelBtn: document.getElementById('confirmDeleteCancelBtn'),
                form: document.getElementById('confirmDeleteForm'),
                intentInput: document.getElementById('confirmDeleteIntent'),
                queryContainer: document.getElementById('confirmDeleteQueryContainer'),
                submitBtn: document.getElementById('confirmDeleteSubmitBtn'),
            };
        }

        function resetDeleteSubmitState() {
            isSubmittingDelete = false;
            const { submitBtn } = getModalElements();
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = currentSubmitHtml;
            }
        }

        function configureStandardDeleteMode() {
            const { titleEl, iconEl, titleTextEl, reasonBox, reasonText, cancelBtn, intentInput, queryContainer, submitBtn } = getModalElements();
            if (titleEl) {
                titleEl.className = 'modal-title text-danger d-flex align-items-center gap-2';
            }
            if (iconEl) {
                iconEl.className = 'bi bi-exclamation-triangle-fill';
            }
            if (titleTextEl) {
                titleTextEl.textContent = 'Konfirmasi Penghapusan';
            }
            if (reasonBox && reasonText) {
                reasonText.textContent = '';
                reasonBox.classList.add('d-none');
            }
            if (cancelBtn) {
                cancelBtn.textContent = 'Batal';
            }
            if (intentInput) {
                intentInput.value = '';
            }
            if (queryContainer) {
                queryContainer.innerHTML = '';
            }
            currentSubmitHtml = '<i class="bi bi-trash"></i> <span>Ya, Hapus</span>';
            if (submitBtn) {
                submitBtn.className = 'btn btn-azka-danger btn-sm px-3';
                submitBtn.classList.remove('d-none');
                submitBtn.innerHTML = currentSubmitHtml;
            }
        }

        function showModalOrConfirm(finalMessage) {
            const { modalEl, form, submitBtn } = getModalElements();
            if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                modal.show();
                return;
            }

            if (submitBtn && !submitBtn.classList.contains('d-none')) {
                if (window.confirm(finalMessage)) {
                    isSubmittingDelete = true;
                    form.submit();
                }
            } else {
                window.alert(finalMessage);
            }
        }

        window.openConfirmDelete = function (actionUrl, message = defaultMessage, itemName = null) {
            const { form, targetBox, targetName, msgEl } = getModalElements();
            if (!form || !actionUrl) {
                return;
            }

            configureStandardDeleteMode();
            resetDeleteSubmitState();
            form.setAttribute('action', actionUrl);

            if (targetBox && targetName) {
                if (itemName && String(itemName).trim() !== '') {
                    targetName.textContent = String(itemName).trim();
                    targetBox.classList.remove('d-none');
                } else {
                    targetName.textContent = '';
                    targetBox.classList.add('d-none');
                }
            }

            const finalMessage = message || defaultMessage;
            if (msgEl) {
                msgEl.textContent = finalMessage;
            }

            showModalOrConfirm(finalMessage);
        };

        function populateFilterQueryInputs(queryContainer) {
            if (!queryContainer) {
                return;
            }
            queryContainer.innerHTML = '';
            const params = new URLSearchParams(window.location.search);
            ['search', 'golongan_obat', 'status_stok', 'is_active'].forEach(function (key) {
                if (params.has(key) && params.get(key) !== '') {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = key;
                    input.value = params.get(key);
                    queryContainer.appendChild(input);
                }
            });
        }

        document.addEventListener('click', function (event) {
            const btn = event.target.closest('.js-obat-delete-btn');
            if (!btn) {
                return;
            }

            const els = getModalElements();
            if (!els.form) {
                return;
            }

            const actionUrl = btn.dataset.deleteUrl || '';
            const nama = btn.dataset.deleteName || 'obat ini';
            const kode = btn.dataset.deleteKode || '';
            const isActive = btn.dataset.deleteActive === '1';
            const canDelete = btn.dataset.canDelete === '1';
            const reasons = (btn.dataset.reasons || '').trim();

            if (!actionUrl) {
                return;
            }

            configureStandardDeleteMode();
            els.form.setAttribute('action', actionUrl);
            populateFilterQueryInputs(els.queryContainer);

            if (els.targetBox && els.targetName) {
                els.targetName.textContent = kode ? `${nama} (${kode})` : nama;
                els.targetBox.classList.remove('d-none');
            }

            let finalMessage = '';

            if (canDelete) {
                // Kondisi A: aman dihapus permanen
                if (els.titleTextEl) {
                    els.titleTextEl.textContent = 'Konfirmasi Penghapusan Obat';
                }
                finalMessage = 'Apakah Anda yakin ingin menghapus obat ini secara permanen?';
                if (els.msgEl) {
                    els.msgEl.textContent = finalMessage;
                }
                if (els.intentInput) {
                    els.intentInput.value = 'delete';
                }
                currentSubmitHtml = '<i class="bi bi-trash"></i> <span>Ya, Hapus</span>';
                if (els.submitBtn) {
                    els.submitBtn.className = 'btn btn-azka-danger btn-sm px-3';
                    els.submitBtn.innerHTML = currentSubmitHtml;
                }
            } else if (isActive) {
                // Kondisi B1: masih memiliki stok atau riwayat, obat masih Aktif -> tawarkan Nonaktifkan Obat
                if (els.titleEl) {
                    els.titleEl.className = 'modal-title d-flex align-items-center gap-2';
                    els.titleEl.style.color = 'var(--warning-text)';
                }
                if (els.iconEl) {
                    els.iconEl.className = 'bi bi-slash-circle-fill';
                }
                if (els.titleTextEl) {
                    els.titleTextEl.textContent = 'Nonaktifkan Obat';
                }
                finalMessage = 'Obat ini memiliki stok atau riwayat transaksi sehingga tidak dapat dihapus permanen. Anda dapat menonaktifkannya agar tidak muncul dalam katalog aktif.';
                if (els.msgEl) {
                    els.msgEl.textContent = finalMessage;
                }
                if (els.reasonBox && els.reasonText && reasons) {
                    els.reasonText.textContent = reasons + '.';
                    els.reasonBox.classList.remove('d-none');
                }
                if (els.intentInput) {
                    els.intentInput.value = 'deactivate';
                }
                currentSubmitHtml = '<i class="bi bi-slash-circle"></i> <span>Nonaktifkan Obat</span>';
                if (els.submitBtn) {
                    els.submitBtn.className = 'btn btn-warning text-dark fw-semibold btn-sm px-3';
                    els.submitBtn.innerHTML = currentSubmitHtml;
                }
            } else {
                // Kondisi B2: sudah Nonaktif & memiliki stok atau riwayat -> hanya informasi, tanpa tombol Ya, Hapus
                if (els.titleEl) {
                    els.titleEl.className = 'modal-title text-secondary d-flex align-items-center gap-2';
                }
                if (els.iconEl) {
                    els.iconEl.className = 'bi bi-info-circle-fill';
                }
                if (els.titleTextEl) {
                    els.titleTextEl.textContent = 'Status Obat Nonaktif';
                }
                finalMessage = 'Obat ini memiliki stok atau riwayat transaksi sehingga tidak dapat dihapus permanen. Status obat sudah dinonaktifkan dan tidak lagi muncul dalam katalog aktif.';
                if (els.msgEl) {
                    els.msgEl.textContent = finalMessage;
                }
                if (els.reasonBox && els.reasonText && reasons) {
                    els.reasonText.textContent = reasons + '.';
                    els.reasonBox.classList.remove('d-none');
                }
                if (els.cancelBtn) {
                    els.cancelBtn.textContent = 'Tutup';
                }
                if (els.submitBtn) {
                    els.submitBtn.classList.add('d-none');
                }
            }

            resetDeleteSubmitState();
            showModalOrConfirm(finalMessage);
        });

        document.addEventListener('DOMContentLoaded', function () {
            const { form, submitBtn, modalEl } = getModalElements();

            if (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.getAttribute('action') || isSubmittingDelete || (submitBtn && submitBtn.classList.contains('d-none'))) {
                        event.preventDefault();
                        return;
                    }

                    isSubmittingDelete = true;
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Memproses...</span>';
                    }
                });
            }

            if (modalEl) {
                modalEl.addEventListener('hidden.bs.modal', resetDeleteSubmitState);
            }
        });

        window.addEventListener('pageshow', resetDeleteSubmitState);
    })();
</script>
