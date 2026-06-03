<?php
/**
 * footer.php — shared site footer, identical on every page.
 *
 * The five "Navigasi Cepat" links adapt to context:
 *   - A logged-in page sets   $footer_auth = true;   BEFORE including this
 *     file, so the links point to the "2" pages (Landing-Page2.php,
 *     Flora2.php, Fauna2.php, ...).
 *   - A public page just includes it and gets the public links.
 *   - detail.php passes its own login state:  $footer_auth = $is_logged_in;
 *
 * Edit the footer in THIS one file and every page updates automatically.
 */
$__auth    = !empty($footer_auth);
$__home    = $__auth ? 'Landing-Page2.php' : 'index.php';
$__flora   = $__auth ? 'Flora2.php'        : 'Flora.php';
$__fauna   = $__auth ? 'Fauna2.php'        : 'Fauna.php';
$__tentang = $__auth ? 'Tentang2.php'      : 'Tentang.php';
$__bantuan = $__auth ? 'Bantuan2.php'      : 'Bantuan.php';
?>
  <footer class="main-footer">
    <div class="footer-container">

      <div class="footer-column about-us">
        <h3>Alam Nusantara</h3>
        <p>
          ALNU (Alam Nusantara) berdedikasi untuk mendokumentasikan
          keanekaragaman flora dan fauna hayati yang
          berada di wilayah Nusantara.
        </p>
        <p class="copyright">&copy; 2025 ALNU Alam Nusantara. Hak Cipta Dilindungi.</p>
      </div>

      <div class="footer-column quick-links">
        <h3>Navigasi Cepat</h3>
        <ul>
          <li><a href="<?= $__home ?>">Beranda</a></li>
          <li><a href="<?= $__flora ?>">Flora</a></li>
          <li><a href="<?= $__fauna ?>">Fauna</a></li>
          <li><a href="<?= $__tentang ?>">Tentang Kami</a></li>
          <li><a href="<?= $__bantuan ?>">Bantuan</a></li>
        </ul>
      </div>

      <div class="footer-column contact-social">
        <h3>Hubungi Kami</h3>
        <div class="contact-info">
          <p>Email: Ajaarpan2@gmail.com</p>
        </div>

        <div class="social-links">
          <p class="text-sm font-semibold mb-2">Ikuti Kami:</p>
          <div class="flex space-x-4 items-center">
            <a href="https://www.instagram.com/arfanypkzt/" target="_blank" aria-label="Instagram" class="text-gray-300 hover:text-primary-teal transition duration-300">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-instagram-icon lucide-instagram"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/></svg>
            </a>
            <a href="https://www.instagram.com/ester/" target="_blank" aria-label="Instagram" class="text-gray-300 hover:text-primary-teal transition duration-300">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-instagram-icon lucide-instagram"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/></svg>
            </a>
            <a href="https://www.facebook.com" target="_blank" aria-label="Facebook" class="text-gray-300 hover:text-primary-teal transition duration-300">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-facebook"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
            </a>
          </div>
        </div>
      </div>
    </div>
  </footer>
