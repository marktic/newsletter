<?php

use Marktic\Newsletter\NewsletterFilters\FilterTypes\HasFilterOptions;

$textFilterTypes = array_filter($filterTypes, static fn($type) => !$type instanceof HasFilterOptions);
$optionFilterTypes = array_diff_key($filterTypes, $textFilterTypes);
?>
<h6 class="text-uppercase text-muted mb-3"><?= $escape($trans('filters.title')) ?></h6>

<?php if (empty($filters)): ?>
    <div class="card mb-3">
        <div class="card-body text-muted"><?= $escape($trans('filters.empty')) ?></div>
    </div>
<?php endif; ?>

<?php foreach ($filters as $filter): ?>
    <?php
    $filterType = $filter->getFilterType();
    $options = $filterType instanceof HasFilterOptions ? $filterType->getOptions($item) : null;
    $values = array_map('strval', (array)$filter->getValues());
    ?>
    <div class="card mb-3 mkt-newsletter-filter">
        <div class="card-body d-flex align-items-start justify-content-between">
            <div>
                <span class="badge bg-info mb-1">
                    <?= $escape($filterType ? $filterType->getLabel() : $filter->getType()) ?>
                </span>
                <?php if ($options === null): ?>
                    <div><?= $escape($filter->getDescription()) ?></div>
                <?php else: ?>
                    <div>
                        <?php foreach ($options as $value => $label): ?>
                            <?php if (in_array((string)$value, $values, true)): ?>
                                <span class="badge bg-light text-dark border text-wrap text-start"><?= $escape($label) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!empty($urls['updateFilter']) && isset($filterTypes[$filter->getType()])): ?>
                        <details class="mt-2">
                            <summary><?= $escape($trans('filters.edit')) ?></summary>
                            <form method="post" action="<?= $escape($urls['updateFilter']) ?>" class="mt-2">
                                <input type="hidden" name="filter_id" value="<?= $escape($filter->getId()) ?>"/>
                                <?php $optionsId = 'mkt-newsletter-filter-' . $filter->getId(); ?>
                                <?php require __DIR__ . '/filter-options.php'; ?>
                                <button type="submit" class="btn btn-primary btn-sm"><?= $escape($trans('filters.save')) ?></button>
                            </form>
                        </details>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <?php if (!empty($urls['deleteFilter'])): ?>
                <form method="post" action="<?= $escape($urls['deleteFilter']) ?>" class="ms-2">
                    <input type="hidden" name="filter_id" value="<?= $escape($filter->getId()) ?>"/>
                    <button type="submit" class="btn btn-sm btn-outline-danger"
                            onclick="return confirm('<?= $escape($trans('filters.delete_confirm')) ?>');">
                        <?= $escape($trans('filters.delete')) ?>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<?php if (!empty($urls['addFilter'])): ?>
    <?php foreach ($optionFilterTypes as $filterType): ?>
        <details class="card mb-3">
            <summary class="card-header"><?= $escape($trans('filters.add')) ?>: <?= $escape($filterType->getLabel()) ?></summary>
            <div class="card-body">
                <form method="post" action="<?= $escape($urls['addFilter']) ?>">
                    <input type="hidden" name="type" value="<?= $escape($filterType->getName()) ?>"/>
                    <?php
                    $options = $filterType->getOptions($item);
                    $values = [];
                    $optionsId = 'mkt-newsletter-filter-' . $filterType->getName();
                    require __DIR__ . '/filter-options.php';
                    ?>
                    <button type="submit" class="btn btn-primary btn-sm"><?= $escape($trans('filters.add')) ?></button>
                </form>
            </div>
        </details>
    <?php endforeach; ?>
<?php endif; ?>

<?php if (!empty($urls['addFilter']) && !empty($textFilterTypes)): ?>
    <div class="card mb-4">
        <div class="card-header"><h5 class="card-title mb-0"><?= $escape($trans('filters.add')) ?></h5></div>
        <div class="card-body">
            <form method="post" action="<?= $escape($urls['addFilter']) ?>">
                <div class="mb-2">
                    <label class="form-label" for="mkt-newsletter-filter-type"><?= $escape($trans('filters.type')) ?></label>
                    <select class="form-select" id="mkt-newsletter-filter-type" name="type" required>
                        <?php foreach ($textFilterTypes as $filterType): ?>
                            <option value="<?= $escape($filterType->getName()) ?>"><?= $escape($filterType->getLabel()) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label" for="mkt-newsletter-filter-values"><?= $escape($trans('filters.values')) ?></label>
                    <input type="text" class="form-control" id="mkt-newsletter-filter-values" name="values" required/>
                    <div class="form-text"><?= $escape($trans('filters.values_help')) ?></div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm"><?= $escape($trans('filters.add')) ?></button>
            </form>
        </div>
    </div>
<?php endif; ?>
