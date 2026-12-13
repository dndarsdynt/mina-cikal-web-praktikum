(function (globalWindow, $) {
  'use strict';

  $(function () {
    const state = globalWindow.__ACCOUNT_DATA__;
    if (!state) return;

    const format = globalWindow.MinaCikal.format;
    const esc = format.esc;

    let user = state.user;
    let addresses = state.addresses || [];

    const addressModalEl = document.getElementById('address-modal');
    const profileModalEl = document.getElementById('profile-modal');
    const addressModal = addressModalEl ? new globalWindow.bootstrap.Modal(addressModalEl) : null;
    const profileModal = profileModalEl ? new globalWindow.bootstrap.Modal(profileModalEl) : null;

    function switchTab(tabKey) {
      $('[data-tab-target]').each(function () {
        $(this).toggleClass('active', $(this).attr('data-tab-target') === tabKey);
      });
      ['profil', 'alamat', 'password'].forEach(function (key) {
        $('#panel-' + key).prop('hidden', key !== tabKey);
      });
    }

    function formatAddressLine(addr) {
      return [
        addr.street,
        addr.village ? 'Desa ' + addr.village : '',
        addr.district ? 'Kec. ' + addr.district : '',
        addr.regency
      ]
        .filter(Boolean)
        .join(', ');
    }

    function refreshProfileUI() {
      const firstName = (user.name || 'Pelanggan').split(' ')[0];
      $('#page-user-greeting').text('Halo, ' + firstName + '.');
      $('#sidebar-user-name').text(user.name || 'Pelanggan');
      $('#sidebar-user-email').text(user.email || '-');
      $('#profile-name').text(user.name || '-');
      $('#profile-email').text(user.email || '-');
      $('#profile-phone').text(user.phone || 'Belum diisi');
    }

    function updateMainProfileAddress() {
      const defaultAddr =
        addresses.find(function (a) {
          return a.isDefault;
        }) || addresses[0];
      const $profileAddress = $('#profile-address');
      const $notice = $('#profile-address-notice');

      if (defaultAddr && defaultAddr.street) {
        $profileAddress.text(formatAddressLine(defaultAddr));
        $notice.prop('hidden', true);
      } else {
        $profileAddress.html(
          '<span class="badge badge--warn badge--inline-sm">Belum dilengkapi</span>' +
            '<a href="#alamat" id="link-fill-address" class="link-inline-action">+ Lengkapi Buku Alamat</a>'
        );
        $notice.prop('hidden', false);
      }
    }

    function renderAddressList() {
      const $container = $('#address-list-container');
      if (!addresses.length) {
        $container.html(
          '<div class="address-empty-box">' +
            '<p class="muted address-empty-text">Belum ada alamat pengiriman tersimpan.</p>' +
            '<button type="button" class="btn btn--outline btn--sm" id="btn-add-address-empty">+ Tambah Alamat Sekarang</button>' +
            '</div>'
        );
        return;
      }

      const cardsHtml = addresses
        .map(function (addr) {
          const defaultBadge = addr.isDefault
            ? '<span class="badge badge--ok badge--inline-sm">Utama</span>'
            : '';
          return (
            '<div class="address-card ' +
            (addr.isDefault ? 'is-default' : '') +
            '">' +
            '<div>' +
            '<div class="address-card-header">' +
            '<span class="address-card-label">' +
            esc(addr.label || 'Alamat') +
            '</span>' +
            defaultBadge +
            '</div>' +
            '<div class="address-card-body">' +
            '<strong class="address-card-recipient">' +
            esc(addr.recipientName) +
            '</strong>' +
            '<span class="muted address-card-phone">' +
            esc(addr.phone) +
            '</span>' +
            '<p class="address-card-line">' +
            esc(addr.street) +
            '</p>' +
            '<p class="muted address-card-region">Desa ' +
            esc(addr.village) +
            ', Kec. ' +
            esc(addr.district) +
            ', ' +
            esc(addr.regency) +
            '</p>' +
            '</div>' +
            '</div>' +
            '<div class="address-card-actions">' +
            '<button type="button" class="btn btn--outline btn--sm" data-edit-addr="' +
            esc(addr.id) +
            '">Ubah</button>' +
            '<button type="button" class="btn btn--danger btn--sm" data-del-addr="' +
            esc(addr.id) +
            '" title="Hapus Alamat">Hapus</button>' +
            '</div>' +
            '</div>'
          );
        })
        .join('');

      $container.html('<div class="address-grid">' + cardsHtml + '</div>');
    }

    function openAddAddressModal() {
      $('#modal-address-title').text('Tambah Alamat Pengiriman');
      $('#form-address-id').val('');
      $('#form-address-label').val('Rumah');
      $('#form-address-recipient').val(user.name || '');
      $('#form-address-phone').val(user.phone || '');
      $('#form-address-street').val('');
      $('#form-address-village').val('');
      $('#form-address-district').val('');
      $('#form-address-regency').val((state.supportedRegencies || [])[0] || 'Kabupaten Kuningan');
      $('#form-address-default').prop('checked', addresses.length === 0);
      if (addressModal) addressModal.show();
    }

    function openEditAddressModal(addrId) {
      const addr = addresses.find(function (a) {
        return String(a.id) === String(addrId);
      });
      if (!addr) return;

      $('#modal-address-title').text('Ubah Alamat Pengiriman');
      $('#form-address-id').val(addr.id);
      $('#form-address-label').val(addr.label || 'Rumah');
      $('#form-address-recipient').val(addr.recipientName || '');
      $('#form-address-phone').val(addr.phone || '');
      $('#form-address-street').val(addr.street || '');
      $('#form-address-village').val(addr.village || '');
      $('#form-address-district').val(addr.district || '');
      $('#form-address-regency').val(addr.regency || 'Kabupaten Kuningan');
      $('#form-address-default').prop('checked', Boolean(addr.isDefault));
      if (addressModal) addressModal.show();
    }

    function normalizeAddresses(serverList) {
      return (serverList || []).map(function (a) {
        return {
          id: a.id,
          label: a.label,
          recipientName: a.recipient_name !== undefined ? a.recipient_name : a.recipientName,
          phone: a.phone,
          street: a.street,
          village: a.village,
          district: a.district,
          regency: a.regency,
          isDefault: Boolean(a.is_default !== undefined ? a.is_default : a.isDefault)
        };
      });
    }

    // Tabs
    $('[data-tab-target]').on('click', function () {
      switchTab($(this).attr('data-tab-target'));
    });

    $(document).on('click', '#link-fill-address', function (e) {
      e.preventDefault();
      switchTab('alamat');
    });

    $('#btn-goto-add-address').on('click', function () {
      switchTab('alamat');
      openAddAddressModal();
    });

    $('#btn-add-address').on('click', openAddAddressModal);
    $(document).on('click', '#btn-add-address-empty', openAddAddressModal);

    $(document).on('click', '[data-edit-addr]', function () {
      openEditAddressModal($(this).attr('data-edit-addr'));
    });

    $(document).on('click', '[data-del-addr]', function () {
      const addrId = $(this).attr('data-del-addr');
      if (!confirm('Yakin ingin menghapus alamat ini?')) return;

      $.ajax({
        url: state.routes.deleteAddressBase + '/' + encodeURIComponent(addrId),
        type: 'DELETE'
      }).done(function (res) {
        if (res && res.ok) {
          addresses = normalizeAddresses(res.addresses);
          renderAddressList();
          updateMainProfileAddress();
        }
      });
    });

    $('#address-form').on('submit', function (e) {
      e.preventDefault();
      const payload = {
        id: $('#form-address-id').val() || undefined,
        label: String($('#form-address-label').val() || '').trim() || 'Alamat',
        recipientName: String($('#form-address-recipient').val() || '').trim(),
        phone: String($('#form-address-phone').val() || '').trim(),
        street: String($('#form-address-street').val() || '').trim(),
        village: String($('#form-address-village').val() || '').trim(),
        district: String($('#form-address-district').val() || '').trim(),
        regency: String($('#form-address-regency').val() || '').trim() || 'Kabupaten Kuningan',
        isDefault: $('#form-address-default').prop('checked') ? 1 : 0
      };

      if (!payload.recipientName || !payload.phone || !payload.street || !payload.village) {
        alert('Mohon lengkapi seluruh kolom alamat.');
        return;
      }

      $.post(state.routes.saveAddress, payload)
        .done(function (res) {
          if (res && res.ok) {
            addresses = normalizeAddresses(res.addresses);
            if (addressModal) addressModal.hide();
            renderAddressList();
            updateMainProfileAddress();
          }
        })
        .fail(function (xhr) {
          const resp = xhr.responseJSON || {};
          alert(resp.error || 'Gagal menyimpan alamat.');
        });
    });

    // Profile modal
    $('#btn-edit-profile').on('click', function () {
      $('#form-profile-name').val(user.name || '');
      $('#form-profile-email').val(user.email || '');
      $('#form-profile-phone').val(user.phone || '');
      $('#profile-form-error').prop('hidden', true).text('');
      if (profileModal) profileModal.show();
    });

    $('#profile-form').on('submit', function (e) {
      e.preventDefault();
      const updatedName = String($('#form-profile-name').val() || '').trim();
      const updatedEmail = String($('#form-profile-email').val() || '').trim();
      const updatedPhone = String($('#form-profile-phone').val() || '').trim();

      if (!updatedName || !updatedEmail) {
        $('#profile-form-error').text('Nama dan email wajib diisi.').prop('hidden', false);
        return;
      }

      $.ajax({
        url: state.routes.updateProfile,
        type: 'PATCH',
        data: {
          name: updatedName,
          email: updatedEmail,
          phone: updatedPhone
        }
      })
        .done(function (res) {
          if (res && res.ok) {
            user = res.user;
            if (profileModal) profileModal.hide();
            refreshProfileUI();
            const firstName = (user.name || 'Akun').split(' ')[0];
            $('#user-menu-btn span').first().text(firstName);
            $('.user-dropdown-name').text(user.name);
            $('.user-dropdown-email').text(user.email);
          }
        })
        .fail(function (xhr) {
          const resp = xhr.responseJSON || {};
          $('#profile-form-error')
            .text(resp.error || 'Gagal memperbarui profil.')
            .prop('hidden', false);
        });
    });

    // Change password
    function showPasswordFeedback(message, type) {
      $('#password-alert')
        .prop('hidden', false)
        .attr('class', type === 'success' ? 'notice notice--ok' : 'notice notice--warn')
        .text(message);
    }

    $('#change-password-form').on('submit', function (e) {
      e.preventDefault();
      const oldPass = String($('#old-password').val() || '');
      const newPass = String($('#new-password').val() || '');
      const confirmPass = String($('#confirm-password').val() || '');

      if (newPass.length < 6) {
        showPasswordFeedback('Password baru minimal 6 karakter.', 'error');
        return;
      }
      if (newPass !== confirmPass) {
        showPasswordFeedback('Konfirmasi password tidak cocok.', 'error');
        return;
      }

      $.post(state.routes.changePassword, {
        old_password: oldPass,
        new_password: newPass
      })
        .done(function (res) {
          if (res && res.ok) {
            showPasswordFeedback(
              'Password berhasil diperbarui! Gunakan password baru saat login berikutnya.',
              'success'
            );
            $('#change-password-form')[0].reset();
          }
        })
        .fail(function (xhr) {
          const resp = xhr.responseJSON || {};
          showPasswordFeedback(resp.error || 'Gagal mengubah password.', 'error');
        });
    });

    // Initial hash tab
    const initialHash = String(globalWindow.location.hash || '').replace('#', '').toLowerCase();
    if (initialHash === 'alamat' || initialHash === 'section-alamat') {
      switchTab('alamat');
    } else if (initialHash === 'password' || initialHash === 'section-keamanan') {
      switchTab('password');
    } else {
      switchTab('profil');
    }

    renderAddressList();
  });
})(window, jQuery);
