<?php
/**
 * Manajemen Master User (Administrator Only)
 *
 * Expected optional variables:
 * - array  $userList     Rows from pengguna (+ optional is_active, status_login / last_login)
 * - array  $filters      ['q' => '', 'role' => '', 'status' => '']
 * - string $saveAction   POST URL to update user data / role
 * - string $toggleAction POST URL to activate / deactivate user account
 */
$pageTitle = 'Manajemen Master User - NiagaSec';
$activeMenu = 'users';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$userList = $userList ?? [];
$filters = $filters ?? [];
$q = (string)($filters['q'] ?? ($_GET['q'] ?? ''));
$roleFilter = (string)($filters['role'] ?? ($_GET['role'] ?? ''));
$saveAction = $saveAction ?? route_url('users_save');
$toggleAction = $toggleAction ?? route_url('users_toggle');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Manajemen Master User</h1>
    <p class="page-subtitle">[Pantau akun pengguna, status login, ubah data &amp; role, serta aktifkan atau nonaktifkan akun.]</p>
  </div>
</div>

<form method="GET" action="<?= e(route_url('users')) ?>" class="filter-bar">
  <div class="filter-item" style="flex: 2 1 240px;">
    <label class="form-label" for="user-q">Cari Pengguna</label>
    <input
      type="text"
      id="user-q"
      name="q"
      class="form-control"
      value="<?= e($q) ?>"
      placeholder="Nama, username, atau email..."
    >
  </div>

  <div class="filter-item">
    <label class="form-label" for="user-role">Filter Role</label>
    <select id="user-role" name="role" class="form-select">
      <option value="">Semua Role</option>
      <option value="administrator" <?= $roleFilter === 'administrator' ? 'selected' : '' ?>>Administrator</option>
      <option value="pegawai" <?= $roleFilter === 'pegawai' ? 'selected' : '' ?>>Pegawai (Penjual)</option>
      <option value="customer" <?= $roleFilter === 'customer' ? 'selected' : '' ?>>Customer (Pembeli)</option>
    </select>
  </div>

  <div class="actions-row">
    <button type="submit" class="btn btn-primary">Filter</button>
    <a href="<?= e(route_url('users')) ?>" class="btn btn-outline">Reset</a>
  </div>
</form>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Daftar Akun Pengguna</h2>
    <span class="badge badge-neutral tabular"><?= count($userList) ?> akun</span>
  </div>
  <div class="table-wrap">
    <?php if (empty($userList)): ?>
      <div class="empty-state">
        <h3>Tidak ada data pengguna</h3>
        <p>[Belum ada akun pengguna yang sesuai dengan filter.]</p>
      </div>
    <?php else: ?>
      <table class="table">
        <thead>
          <tr>
            <th>Pengguna</th>
            <th>Kontak</th>
            <th>Role</th>
            <th>Saldo</th>
            <th>Status Login</th>
            <th>Status Akun</th>
            <th style="text-align:right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($userList as $u): ?>
            <?php
              $uRole = strtolower((string)($u['role'] ?? 'customer'));
              $roleBadge = ($uRole === 'administrator' || $uRole === 'admin')
                ? 'badge-danger'
                : ($uRole === 'pegawai' ? 'badge-info' : 'badge-neutral');
              $isActive = !isset($u['is_active']) || (int)$u['is_active'] === 1;
              $isOnline = !empty($u['is_online']) || strtolower((string)($u['status_login'] ?? '')) === 'online';
              $loginText = (string)($u['status_login'] ?? ($isOnline ? 'Online' : 'Offline'));
            ?>
            <tr>
              <td>
                <div style="font-weight:700;"><?= e($u['nama'] ?? '-') ?></div>
                <div style="font-size:12px; color:var(--text-subtle);">@<?= e($u['username'] ?? '-') ?></div>
              </td>
              <td>
                <div><?= e($u['email'] ?? '-') ?></div>
                <div style="font-size:12px; color:var(--text-subtle);" class="tabular"><?= e($u['no_telp'] ?? '-') ?></div>
              </td>
              <td><span class="badge <?= e($roleBadge) ?>"><?= e(ucfirst($uRole)) ?></span></td>
              <td class="tabular"><?= e(format_rupiah($u['saldo'] ?? 0)) ?></td>
              <td>
                <span class="badge <?= $isOnline ? 'badge-success' : 'badge-neutral' ?>">
                  <?= e($loginText) ?>
                </span>
              </td>
              <td>
                <span class="badge <?= $isActive ? 'badge-success' : 'badge-danger' ?>">
                  <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                </span>
              </td>
              <td style="text-align:right; white-space:nowrap;">
                <button
                  type="button"
                  class="btn btn-outline btn-sm"
                  data-modal-open="modal-edit-user"
                  data-fill-id="<?= e($u['id'] ?? 0) ?>"
                  data-fill-nama="<?= e($u['nama'] ?? '') ?>"
                  data-fill-email="<?= e($u['email'] ?? '') ?>"
                  data-fill-no_telp="<?= e($u['no_telp'] ?? '') ?>"
                  data-fill-role="<?= e($uRole) ?>"
                  data-fill-saldo="<?= e((int)($u['saldo'] ?? 0)) ?>"
                >Ubah Data / Role</button>

                <form
                  method="POST"
                  action="<?= e($toggleAction) ?>"
                  style="display:inline-block; margin:0;"
                  data-confirm="<?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?> akun @<?= e($u['username'] ?? '') ?>?"
                >
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= e($u['id'] ?? 0) ?>">
                  <input type="hidden" name="is_active" value="<?= $isActive ? '0' : '1' ?>">
                  <button type="submit" class="btn <?= $isActive ? 'btn-danger' : 'btn-success' ?> btn-sm">
                    <?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<!-- Modal Edit User & Role -->
<div id="modal-edit-user" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modal-user-title">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 id="modal-user-title" class="modal-title">Ubah Data &amp; Role Pengguna</h3>
      <button type="button" class="btn btn-ghost btn-sm" data-modal-close aria-label="Tutup">&times;</button>
    </div>
    <form method="POST" action="<?= e($saveAction) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label" for="edit-u-nama">Nama Lengkap <span class="required">*</span></label>
          <input type="text" id="edit-u-nama" name="nama" class="form-control" maxlength="45" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="edit-u-email">Email <span class="required">*</span></label>
            <input type="email" id="edit-u-email" name="email" class="form-control" maxlength="45" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="edit-u-telp">No. Telepon <span class="required">*</span></label>
            <input type="text" id="edit-u-telp" name="no_telp" class="form-control" maxlength="45" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="edit-u-role">Role Pengguna <span class="required">*</span></label>
            <select id="edit-u-role" name="role" class="form-select" required>
              <option value="customer">Customer (Pembeli)</option>
              <option value="pegawai">Pegawai (Penjual)</option>
              <option value="administrator">Administrator</option>
            </select>
            <div class="form-hint">[Perubahan role dicatat di Audit Log.]</div>
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="edit-u-saldo">Saldo (Rp)</label>
            <input type="number" id="edit-u-saldo" name="saldo" class="form-control tabular" min="0" step="1">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
