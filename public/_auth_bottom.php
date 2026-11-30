<?php
/** @var array $stub  file => label */
?>
  </div>
  <hr class="pt-perf">
  <div class="pt-label-stub">
    <?php foreach ($stub as $file => $label): ?>
      <a href="<?= e(BASE_URL . '/' . $file) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <div class="pt-barcode" aria-hidden="true"></div>
  </div>
</main>
</body>
</html>