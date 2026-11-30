<!-- Scripts communs : masque le spinner une fois la page chargée -->
<script>
  window.addEventListener('load', function () {
    var s = document.getElementById('spinner');
    if (s) s.classList.add('cache');
  });
</script>
<?php if (!empty($extraScripts)): ?>
  <?= $extraScripts ?>
<?php endif; ?>
