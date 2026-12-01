<?php
/**
 * Shared Single Left-Side Frosted Navbar & Main Container Opener (DESIL10).
 * Adapts links dynamically by role: administrator | pegawai | customer | guest.
 */

$role = strtolower((string)($currentUser['role'] ?? 'guest'));
$isLoggedIn = !empty($currentUser);
$isAdmin = ($role === 'administrator' || $role === 'admin');
$isPegawai = ($role === 'pegawai' || $role === 'penjual');
$isCustomer = ($role === 'customer' || $role === 'pembeli');
$cartCount = (int)($cartCount ?? 0);
$hideNavbar = $hideNavbar ?? false;

$userName = (string)($currentUser['nama'] ?? 'Tamu');
$initials = strtoupper(substr(trim($userName), 0, 2) ?: 'U');
$fotoProfil = (string)($currentUser['foto_profil'] ?? '');
$globalQuery = (string)($_GET['q'] ?? '');
?>
<?php if (!$hideNavbar): ?>
<div class="app-shell">
  <div class="sidebar-overlay" data-sidebar-overlay></div>

  <button
    type="button"
    class="mobile-nav-trigger"
    data-nav-toggle
    aria-expanded="false"
    aria-label="Buka menu navigasi"
  >&#9776; Menu</button>

  <aside class="sidebar" data-sidebar aria-label="Navigasi utama">
    <a href="<?= e(route_url($isLoggedIn ? 'dashboard' : 'barang_list')) ?>" class="brand-wordmark">
      <span class="brand-badge">D10</span>
      <span>DESIL10</span>
    </a>

    <form method="GET" action="<?= e(route_url('barang_list')) ?>" class="sidebar-search" role="search">
      <input
        type="search"
        name="q"
        class="sidebar-search-input"
        value="<?= e($globalQuery) ?>"
        placeholder="Cari barang..."
        aria-label="Cari barang"
      >
      <button type="submit" class="sidebar-search-btn">Cari</button>
    </form>

    <nav class="sidebar-nav" aria-label="Menu utama">
      <div class="sidebar-section-label">Menu Utama</div>

      <?php if ($isLoggedIn): ?>
        <a href="<?= e(route_url('dashboard')) ?>" class="nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
          <span>Dashboard</span>
        </a>
      <?php endif; ?>

      <a href="<?= e(route_url('barang_list')) ?>" class="nav-link <?= $activeMenu === 'barang' ? 'active' : '' ?>">
        <span><?= ($isAdmin || $isPegawai) ? 'Master Barang' : 'Katalog Barang' ?></span>
      </a>

      <?php if ($isAdmin || $isPegawai): ?>
        <a href="<?= e(route_url('kategori')) ?>" class="nav-link <?= $activeMenu === 'kategori' ? 'active' : '' ?>">
          <span>Kategori</span>
        </a>
      <?php endif; ?>

      <div class="sidebar-section-label">Transaksi</div>

      <?php if ($isCustomer || !$isLoggedIn): ?>
        <a href="<?= e(route_url('checkout')) ?>" class="nav-link <?= $activeMenu === 'checkout' ? 'active' : '' ?>">
          <span>Checkout &amp; PO</span>
          <?php if ($cartCount > 0): ?>
            <span class="nav-count tabular"><?= e($cartCount) ?></span>
          <?php endif; ?>
        </a>
      <?php else: ?>
        <a href="<?= e(route_url('checkout')) ?>" class="nav-link <?= $activeMenu === 'checkout' ? 'active' : '' ?>">
          <span>Penjualan / PO</span>
        </a>
      <?php endif; ?>

      <?php if ($isLoggedIn): ?>
        <a href="<?= e(route_url('pembayaran')) ?>" class="nav-link <?= $activeMenu === 'pembayaran' ? 'active' : '' ?>">
          <span><?= ($isAdmin || $isPegawai) ? 'Verifikasi Bayar' : 'Pembayaran' ?></span>
        </a>
        <a href="<?= e(route_url('riwayat')) ?>" class="nav-link <?= $activeMenu === 'riwayat' ? 'active' : '' ?>">
          <span><?= ($isAdmin || $isPegawai) ? 'Laporan Penjualan' : 'Riwayat & Nota' ?></span>
        </a>
      <?php endif; ?>

      <?php if ($isAdmin): ?>
        <div class="sidebar-section-label">Administrasi</div>
        <a href="<?= e(route_url('users')) ?>" class="nav-link <?= $activeMenu === 'users' ? 'active' : '' ?>">
          <span>Master User</span>
        </a>
        <a href="<?= e(route_url('audit_log')) ?>" class="nav-link <?= $activeMenu === 'audit' ? 'active' : '' ?>">
          <span>Audit Log</span>
        </a>
      <?php endif; ?>

      <?php if ($isLoggedIn): ?>
        <div class="sidebar-section-label">Akun</div>
        <a href="<?= e(route_url('profil')) ?>" class="nav-link <?= $activeMenu === 'profil' ? 'active' : '' ?>">
          <span>Profil Saya</span>
        </a>
      <?php endif; ?>
    </nav>

    <div class="sidebar-account">
      <?php if ($isLoggedIn): ?>
        <a href="<?= e(route_url('profil')) ?>" class="sidebar-user-row" title="Profil Saya">
          <span class="avatar-sm">
            <?php if ($fotoProfil !== ''): ?>
              <img src="<?= e($fotoProfil) ?>" alt="Foto Profil">
            <?php else: ?>
              <?= e($initials) ?>
            <?php endif; ?>
          </span>
          <div style="min-width:0; flex:1;">
            <div style="font-weight:700; font-size:13px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
              <?= e($userName) ?>
            </div>
            <span class="badge badge-primary"><?= e(ucfirst($role)) ?></span>
          </div>
        </a>

        <?php if ($isCustomer): ?>
          <div class="saldo-chip tabular">
            <span>Saldo</span>
            <span><?= e(format_rupiah($currentUser['saldo'] ?? 0)) ?></span>
          </div>
        <?php endif; ?>

        <form method="POST" action="<?= e(route_url('logout')) ?>" style="margin:0;">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-outline btn-sm btn-block">Keluar</button>
        </form>
      <?php else: ?>
        <div style="font-size:12px; color:var(--text-subtle);">
          [Masuk atau daftar untuk mulai bertransaksi di DESIL10.]
        </div>
        <div style="display:flex; gap:8px;">
          <a href="<?= e(route_url('login')) ?>" class="btn btn-outline btn-sm" style="flex:1;">Masuk</a>
          <a href="<?= e(route_url('register')) ?>" class="btn btn-primary btn-sm" style="flex:1;">Daftar</a>
        </div>
      <?php endif; ?>
    </div>
  </aside>

  <div class="app-main">
<?php endif; ?>

<main class="main-content">
  <div class="container">
    <?php if (!empty($flash) && is_array($flash) && !empty($flash['message'])): ?>
      <?php
        $flashType = in_array($flash['type'] ?? 'info', ['success', 'danger', 'warning', 'info'], true)
          ? $flash['type']
          : 'info';
      ?>
      <div class="alert alert-<?= e($flashType) ?>" role="alert">
        <div><?= e($flash['message']) ?></div>
        <button type="button" class="alert-close" data-alert-close aria-label="Tutup notifikasi">&times;</button>
      </div>
    <?php endif; ?>
