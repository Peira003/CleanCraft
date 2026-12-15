<?php $error = \App\Flash::pull(); ?>
<?php if ($error): ?>
    <p class="form-error"><?=htmlspecialchars($error) ?></p>
<?php endif; ?>