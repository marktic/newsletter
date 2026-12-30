<?php
/**
 * @var array<int|string, string> $options   value => label
 * @var string[]                  $values    the checked values
 * @var string                    $optionsId unique prefix for the ids
 * @var callable                  $escape
 */
?>
<div class="mb-2 overflow-auto" style="max-height: 320px;">
    <?php foreach (array_keys($options) as $index => $value): ?>
        <div class="form-check">
            <input type="checkbox" class="form-check-input" name="values[]"
                   id="<?= $escape($optionsId . '-' . $index) ?>" value="<?= $escape($value) ?>"
                <?= in_array((string)$value, $values, true) ? 'checked' : '' ?>/>
            <label class="form-check-label" for="<?= $escape($optionsId . '-' . $index) ?>"><?= $escape($options[$value]) ?></label>
        </div>
    <?php endforeach; ?>
</div>
