<?php
/* Teil beider Formulare ohne Konto: Dateien, Falle für Programme, Einmal-Kennung und Zeitpunkt (form_suspicious()) */
$nonce = $_POST['n'] ?? '';
$limits = [
    'count' => REQUEST_MAX_FILES,
    'photo' => PHOTO_MAX_MB << 20,
    'file' => FILE_MAX_MB << 20,
    'all' => (ini_bytes('post_max_size') ?: 1 << 30) - 65536, // etwas Platz für die Texte
];
?>
    <label class="field"><span>Dateien <span class="hint">freiwillig, bis zu <?= REQUEST_MAX_FILES ?>, zum Beispiel Fotos oder PDF</span></span>
      <input type="file" name="files[]" id="files" multiple accept=".<?= h(implode(',.', REQUEST_FILE_TYPES)) ?>">
    </label>
    <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
    <input type="hidden" name="n" value="<?= h(preg_match('/^[a-f0-9]{16}$/D', $nonce) ? $nonce : bin2hex(random_bytes(8))) ?>">
    <input type="hidden" name="t" value="<?= min(time(), (int)($_POST['t'] ?? time())) ?>">
    <script nonce="<?= h(csp_nonce()) ?>">
    (function () {
      const files = document.getElementById('files');
      const limits = <?= json_encode($limits) ?>;
      files.addEventListener('change', function () {
        const list = Array.from(files.files);
        const big = list.find(function (file) { return file.size > (/^image\/(jpeg|png|webp)$/.test(file.type) ? limits.photo : limits.file); });
        const sum = list.reduce(function (total, file) { return total + file.size; }, 0);
        files.setCustomValidity(list.length > limits.count ? 'Bitte höchstens ' + limits.count + ' Dateien auf einmal.'
          : big ? '„' + big.name + '“ ist zu groß. <?= FILE_MAX_TEXT ?>'
          : sum > limits.all ? 'Zusammen sind die Dateien zu groß, höchstens ' + Math.floor(limits.all / 1048576) + ' MB.' : '');
        files.reportValidity();
      });
      // Fotos brauchen eine Weile: zeigen, dass etwas passiert, und nicht noch einmal klicken lassen
      files.form.addEventListener('submit', function (event) {
        const send = event.target.querySelector('[type="submit"]');
        const label = send.textContent;
        send.disabled = true;
        send.textContent = 'Wird gesendet …';
        window.addEventListener('pageshow', function () { send.disabled = false; send.textContent = label; }, { once: true });
      });
    })();
    </script>
