  </div>
</main>

<footer class="footer">
  <div class="container footer-grid">
    <div>
      <div class="brand-wordmark" style="margin-bottom:8px; font-size:17px;">
        <span class="brand-badge" style="width:26px; height:26px; font-size:10.5px;">D10</span>
        <span>DESIL10</span>
      </div>
      <div style="font-size:12.5px; margin-bottom:10px;">
        [Platform penjualan, pembelian, dan pemesanan Pre-Order (PO) yang aman.]
      </div>
      <div style="font-size:12px;">[Copyright &copy; <?= date('Y') ?> DESIL10]</div>
    </div>

    <div>
      <div class="footer-heading">Marketplace</div>
      <ul class="footer-links">
        <li><a href="<?= e(route_url('barang_list')) ?>">Katalog Barang</a></li>
        <li><a href="<?= e(route_url('checkout')) ?>">Checkout &amp; PO</a></li>
        <li><a href="<?= e(route_url('pembayaran')) ?>">Pembayaran</a></li>
        <li><a href="<?= e(route_url('riwayat')) ?>">Riwayat &amp; Nota</a></li>
      </ul>
    </div>

    <div>
      <div class="footer-heading">Akun &amp; Master</div>
      <ul class="footer-links">
        <li><a href="<?= e(route_url('profil')) ?>">Profil Saya</a></li>
        <li><a href="<?= e(route_url('login')) ?>">Masuk</a></li>
        <li><a href="<?= e(route_url('register')) ?>">Daftar Akun</a></li>
        <li><a href="<?= e(route_url('forgot_password')) ?>">Lupa Password</a></li>
      </ul>
    </div>

    <div>
      <div class="footer-heading">Keamanan</div>
      <ul class="footer-links">
        <li>[Standar OWASP Top 10]</li>
        <li>[Escape Output &amp; CSRF Token]</li>
        <li>[Validasi Upload JPG/PNG/WEBP]</li>
        <li>[Audit Log Aktivitas Sensitif]</li>
      </ul>
    </div>
  </div>
</footer>

<?php if (!($hideNavbar ?? false)): ?>
  </div><!-- /.app-main -->
</div><!-- /.app-shell -->
<?php endif; ?>

<script src="<?= e(asset_url('js/app.js')) ?>" defer></script>
</body>
</html>
