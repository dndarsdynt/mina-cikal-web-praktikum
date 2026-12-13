(function (globalWindow, $) {
  'use strict';

  $(function () {
    const init = globalWindow.__ADMIN_PRODUCTS__;
    if (!init) return;

    const format = globalWindow.MinaCikal.format;
    const esc = format.esc;

    let products = init.products || [];
    const lowThreshold = Number(init.lowThreshold || 1000);
    let editingProductId = null;
    let quickStockTarget = null;
    let activeFilter = 'all';
    let searchQuery = '';

    const $tbody = $('#rows');
    const productDialog = document.getElementById('dlg');
    const $productForm = $('#form');
    const $statusMsg = $('#msg');
    const quickStockDialog = document.getElementById('dlg-quick-stock');
    const $quickStockInput = $('#quick-stock-val');
    const $quickStockTitle = $('#quick-stock-title');
    const $dlgPhotoPreview = $('#dlg-photo-preview');
    const $dlgPhotoEmpty = $('#dlg-photo-empty');
    const $photoUrlInput = $('#photoUrl');
    const $photoFileInput = $('#photo');
    const $certFileInput = $('#certificatePhoto');

    function updateSidebarLowBadge(count) {
      const $badge = $('#sidebar-badge-low-stock');
      if (!$badge.length) return;
      if (count > 0) {
        $badge.text(String(count)).prop('hidden', false);
      } else {
        $badge.text('0').prop('hidden', true);
      }
    }

    function showFeedbackMessage(text, typeClass, durationMs) {
      const cls = typeClass || 'notice';
      const dur = durationMs === undefined ? 4000 : durationMs;
      $statusMsg.text(text).attr('class', 'status-msg ' + cls);
      if (dur > 0) {
        setTimeout(function () {
          $statusMsg.text('').attr('class', 'status-msg');
        }, dur);
      }
    }

    function getFilteredProducts() {
      return products.filter(function (product) {
        if (activeFilter === 'mutiara' && product.type !== 'mutiara') return false;
        if (activeFilter === 'masamo' && product.type !== 'masamo') return false;
        if (activeFilter === 'low' && (product.stockCount > lowThreshold || !product.active)) {
          return false;
        }
        if (searchQuery) {
          const jenisStr = format.jenis(product.type).toLowerCase();
          const bakStr = ('bak ' + product.bakNumber).toLowerCase();
          const sizeStr = format.size(product).toLowerCase();
          if (
            jenisStr.indexOf(searchQuery) === -1 &&
            bakStr.indexOf(searchQuery) === -1 &&
            sizeStr.indexOf(searchQuery) === -1
          ) {
            return false;
          }
        }
        return true;
      });
    }

    function buildRowHtml(product) {
      const photoSrc = product.photo || init.defaultThumb;
      const badgeHtml =
        '<span class="badge ' +
        esc(product.statusBadgeClass) +
        '">' +
        esc(product.statusBadgeLabel) +
        '</span>';

      return (
        '<tr>' +
        '<td>' +
        '<div class="table-product-cell">' +
        '<img src="' +
        esc(photoSrc) +
        '" alt="Bak ' +
        esc(product.bakNumber) +
        '" class="table-thumb" />' +
        '<div>' +
        '<strong class="stock-item-name pay-label-block">' +
        esc(format.jenis(product.type)) +
        '</strong>' +
        '<span class="muted small">Kolam Bak ' +
        esc(product.bakNumber) +
        '</span>' +
        '</div>' +
        '</div>' +
        '</td>' +
        '<td><span>' +
        esc(format.size(product)) +
        '</span></td>' +
        '<td><strong>' +
        format.rupiah(product.pricePerFish) +
        '</strong></td>' +
        '<td>' +
        '<div class="flex-row">' +
        '<strong>' +
        format.num(product.stockCount) +
        ' ekor</strong>' +
        '<button type="button" class="btn btn--outline btn--xs" data-quick="' +
        esc(product.id) +
        '" title="Sesuaikan stok cepat">Ubah Stok</button>' +
        '</div>' +
        '</td>' +
        '<td>' +
        badgeHtml +
        '</td>' +
        '<td class="text-right">' +
        '<div class="table-actions">' +
        '<button type="button" class="btn btn--outline btn--sm" data-edit="' +
        esc(product.id) +
        '">Edit</button>' +
        '<button type="button" class="btn btn--outline btn--sm" data-toggle="' +
        esc(product.id) +
        '">' +
        (product.active ? 'Sembunyikan' : 'Aktifkan') +
        '</button>' +
        '<button type="button" class="btn btn--danger-outline btn--sm" data-delete="' +
        esc(product.id) +
        '" title="Hapus variasi bibit">Hapus</button>' +
        '</div>' +
        '</td>' +
        '</tr>'
      );
    }

    function render() {
      const list = getFilteredProducts().slice().sort(function (a, b) {
        return a.bakNumber - b.bakNumber;
      });

      if (!list.length) {
        const resetBtn =
          searchQuery || activeFilter !== 'all'
            ? '<button type="button" class="btn btn--outline btn--sm" id="btn-reset-filter">Reset Filter</button>'
            : '';
        $tbody.html(
          '<tr><td colspan="6" class="table-empty-cell">' +
            '<p class="muted pay-sim-desc">Tidak ada variasi bibit yang sesuai.</p>' +
            resetBtn +
            '</td></tr>'
        );
        return;
      }

      $tbody.html(list.map(buildRowHtml).join(''));
    }

    function updateCertVisibility() {
      $('#cert').prop('hidden', $('#type').val() !== 'masamo');
    }

    function setPhotoPreview(src) {
      if (src) {
        $dlgPhotoPreview.attr('src', src).prop('hidden', false);
        $dlgPhotoEmpty.prop('hidden', true);
      } else {
        $dlgPhotoPreview.attr('src', '').prop('hidden', true);
        $dlgPhotoEmpty.prop('hidden', false);
      }
    }

    function openProductModal(product) {
      editingProductId = product ? product.id : null;
      $productForm[0].reset();
      $productForm.find('[data-err]').text('');

      $('#dlg-title').text(
        product ? 'Edit Variasi Bibit (Bak ' + product.bakNumber + ')' : 'Tambah Variasi Bibit Baru'
      );

      if (product) {
        $('#type').val(product.type);
        $('#bakNumber').val(product.bakNumber);
        $('#sizeMinCm').val(product.sizeMinCm);
        $('#sizeMaxCm').val(product.sizeMaxCm);
        $('#pricePerFish').val(product.pricePerFish);
        $('#stockCount').val(product.stockCount);
        $('#description').val(product.description || '');
        $('#certificateNumber').val(product.certificateNumber || '');
        $('#advantages').val(
          Array.isArray(product.advantages) ? product.advantages.join('\n') : product.advantages || ''
        );
        $productForm.find('[name="active"]').prop('checked', Boolean(product.active));
        $photoUrlInput.val(product.photo || '');
        setPhotoPreview(product.photo || '');
      } else {
        const usedBaks = products.map(function (p) {
          return p.bakNumber;
        });
        let nextBak = 1;
        while (usedBaks.indexOf(nextBak) !== -1 && nextBak <= 10) nextBak++;
        if (nextBak <= 10) $('#bakNumber').val(nextBak);
        $productForm.find('[name="active"]').prop('checked', true);
        $photoUrlInput.val('');
        setPhotoPreview('');
      }

      $photoFileInput.val('');
      $certFileInput.val('');
      updateCertVisibility();
      if (productDialog) productDialog.showModal();
    }

    $('#add').on('click', function () {
      openProductModal(null);
    });

    $('#cancel').on('click', function () {
      if (productDialog) productDialog.close();
    });

    $('#type').on('change', updateCertVisibility);

    $photoUrlInput.on('input', function () {
      setPhotoPreview(String($photoUrlInput.val() || '').trim());
    });

    $photoFileInput.on('change', function () {
      const file = this.files && this.files[0];
      if (!file) return;
      if (!file.type.startsWith('image/')) {
        alert('File harus berupa gambar.');
        $(this).val('');
        return;
      }
      const reader = new FileReader();
      reader.onload = function (ev) {
        setPhotoPreview(ev.target.result);
      };
      reader.readAsDataURL(file);
    });

    $productForm.on('submit', function (e) {
      e.preventDefault();
      $productForm.find('[data-err]').text('');

      const formData = new FormData();
      formData.append('type', $('#type').val());
      formData.append('bakNumber', $('#bakNumber').val());
      formData.append('sizeMinCm', $('#sizeMinCm').val());
      formData.append('sizeMaxCm', $('#sizeMaxCm').val());
      formData.append('pricePerFish', $('#pricePerFish').val());
      formData.append('stockCount', $('#stockCount').val());
      formData.append('description', $('#description').val());
      formData.append('advantages', $('#advantages').val());
      formData.append('photoUrl', $photoUrlInput.val());
      formData.append('certificateNumber', $('#certificateNumber').val());
      formData.append('active', $productForm.find('[name="active"]').prop('checked') ? '1' : '0');

      if ($photoFileInput[0].files && $photoFileInput[0].files[0]) {
        formData.append('photo', $photoFileInput[0].files[0]);
      }
      if ($certFileInput[0].files && $certFileInput[0].files[0]) {
        formData.append('certificatePhoto', $certFileInput[0].files[0]);
      }

      let url = init.routes.store;
      if (editingProductId) {
        url = init.routes.base + '/' + encodeURIComponent(editingProductId);
        formData.append('_method', 'PUT');
      }

      $.ajax({
        url: url,
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false
      })
        .done(function (res) {
          if (res && res.ok && res.product) {
            if (editingProductId) {
              products = products.map(function (p) {
                return p.id === res.product.id ? res.product : p;
              });
            } else {
              products.push(res.product);
            }
            if (productDialog) productDialog.close();
            showFeedbackMessage(res.message || 'Data variasi bibit berhasil disimpan!', 'notice notice--ok');
            updateSidebarLowBadge(res.lowStockCount);
            render();
          }
        })
        .fail(function (xhr) {
          const resp = xhr.responseJSON || {};
          if (resp.errors) {
            Object.keys(resp.errors).forEach(function (key) {
              $productForm.find('[data-err="' + key + '"]').text(resp.errors[key]);
            });
          } else {
            showFeedbackMessage(resp.message || 'Gagal menyimpan produk.', 'error', 0);
          }
        });
    });

    // Quick stock modal
    $('[data-quick-add]').on('click', function () {
      const increment = Number($(this).attr('data-quick-add')) || 0;
      $quickStockInput.val(Math.max(0, (Number($quickStockInput.val()) || 0) + increment));
    });

    $('#btn-save-quick-stock').on('click', function () {
      if (!quickStockTarget) return;
      const newStockCount = Math.max(0, Number($quickStockInput.val()) || 0);

      $.ajax({
        url: init.routes.base + '/' + encodeURIComponent(quickStockTarget.id) + '/stok',
        type: 'PATCH',
        data: { stockCount: newStockCount }
      }).done(function (res) {
        if (res && res.ok && res.product) {
          products = products.map(function (p) {
            return p.id === res.product.id ? res.product : p;
          });
          if (quickStockDialog) quickStockDialog.close();
          showFeedbackMessage(res.message, 'notice notice--ok');
          updateSidebarLowBadge(res.lowStockCount);
          render();
        }
      });
    });

    $('#btn-cancel-quick-stock').on('click', function () {
      if (quickStockDialog) quickStockDialog.close();
    });

    // Filter chips & search
    $('#product-tabs').on('click', '.chip', function () {
      activeFilter = $(this).attr('data-type');
      $('#product-tabs .chip').removeClass('active');
      $(this).addClass('active');
      render();
    });

    $('#product-search').on('input', function () {
      searchQuery = String($(this).val() || '').trim().toLowerCase();
      render();
    });

    $(document).on('click', '#btn-reset-filter', function () {
      activeFilter = 'all';
      searchQuery = '';
      $('#product-tabs .chip').each(function () {
        $(this).toggleClass('active', $(this).attr('data-type') === 'all');
      });
      $('#product-search').val('');
      render();
    });

    // Row actions
    $tbody.on('click', 'button', function () {
      const $btn = $(this);
      const quickId = $btn.attr('data-quick');
      const editId = $btn.attr('data-edit');
      const toggleId = $btn.attr('data-toggle');
      const deleteId = $btn.attr('data-delete');

      if (quickId) {
        const product = products.find(function (p) {
          return String(p.id) === String(quickId);
        });
        if (!product) return;
        quickStockTarget = product;
        $quickStockTitle.text(format.jenis(product.type) + ' · Kolam Bak ' + product.bakNumber);
        $quickStockInput.val(product.stockCount);
        if (quickStockDialog) quickStockDialog.showModal();
        return;
      }

      if (editId) {
        const product = products.find(function (p) {
          return String(p.id) === String(editId);
        });
        if (product) openProductModal(product);
        return;
      }

      if (toggleId) {
        $.ajax({
          url: init.routes.base + '/' + encodeURIComponent(toggleId) + '/toggle',
          type: 'PATCH'
        }).done(function (res) {
          if (res && res.ok && res.product) {
            products = products.map(function (p) {
              return p.id === res.product.id ? res.product : p;
            });
            showFeedbackMessage(res.message);
            updateSidebarLowBadge(res.lowStockCount);
            render();
          }
        });
        return;
      }

      if (deleteId) {
        const product = products.find(function (p) {
          return String(p.id) === String(deleteId);
        });
        if (!product) return;

        const confirmText =
          'Yakin ingin menghapus variasi ' +
          format.jenis(product.type) +
          ' Bak ' +
          product.bakNumber +
          '? Tindakan ini akan mengosongkan nomor bak tersebut.';
        if (!confirm(confirmText)) return;

        $.ajax({
          url: init.routes.base + '/' + encodeURIComponent(deleteId),
          type: 'DELETE'
        }).done(function (res) {
          if (res && res.ok) {
            products = products.filter(function (p) {
              return String(p.id) !== String(deleteId);
            });
            showFeedbackMessage(res.message);
            updateSidebarLowBadge(res.lowStockCount);
            render();
          }
        });
      }
    });

    $('#btn-clear-catalog').on('click', function () {
      const confirmText =
        'Yakin ingin mengosongkan seluruh produk di katalog? Semua variasi bibit bawaan akan dihapus agar Anda dapat mengisi katalog secara manual.';
      if (!confirm(confirmText)) return;

      $.ajax({
        url: init.routes.clear,
        type: 'DELETE'
      }).done(function (res) {
        if (res && res.ok) {
          products = [];
          showFeedbackMessage(res.message, 'notice notice--ok', 5000);
          updateSidebarLowBadge(0);
          render();
        }
      });
    });

    render();
  });
})(window, jQuery);
