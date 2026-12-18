<?php
$flashes = \App\Core\Session::flashes();
$dismiss = '<button type="button" class="flash-close" data-dismiss="flash" aria-label="Dismiss">&times;</button>';
?>
<?php if (!empty($flashes['success'])): ?>
    <div class="flash flash-success" role="status"><span><?= e($flashes['success']) ?></span><?= $dismiss ?></div>
<?php endif; ?>
<?php if (!empty($flashes['info'])): ?>
    <div class="flash flash-info" role="status"><span><?= e($flashes['info']) ?></span><?= $dismiss ?></div>
<?php endif; ?>
<?php if (!empty($flashes['warning'])): ?>
    <div class="flash flash-warning" role="alert"><span><?= e($flashes['warning']) ?></span><?= $dismiss ?></div>
<?php endif; ?>
<?php if (!empty($flashes['error'])): ?>
    <div class="flash flash-error" role="alert"><span><?= e($flashes['error']) ?></span><?= $dismiss ?></div>
<?php endif; ?>
<?php if (!empty($flashes['errors']) && is_array($flashes['errors'])): ?>
    <div class="flash flash-error" role="alert">
        <span>
            <strong>Please fix the following:</strong>
            <ul class="flash-list">
                <?php foreach ($flashes['errors'] as $field => $message): ?>
                    <li><?= e(is_string($message) ? $message : (string) $field) ?></li>
                <?php endforeach; ?>
            </ul>
        </span>
        <?= $dismiss ?>
    </div>
<?php endif; ?>
