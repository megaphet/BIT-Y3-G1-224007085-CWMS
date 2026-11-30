<?php $sortPromptOptions = $searchSortConfig['sort_prompt_options'] ?? []; ?>
<form method="get" action="" class="admin-search-sort search-sort-form" data-live-search>
    <div class="search-sort-field">
        <label for="<?php echo e($searchSortConfig['search_id']); ?>"><?php echo e($searchSortConfig['search_label']); ?></label>
        <input
            id="<?php echo e($searchSortConfig['search_id']); ?>"
            type="search"
            name="search"
            value="<?php echo e($search); ?>"
            minlength="1"
            maxlength="254"
            autocomplete="off"
        >
    </div>
    <?php foreach ($searchSortConfig['filters'] ?? [] as $filter): ?>
        <div class="search-sort-field">
            <label for="<?php echo e($filter['id']); ?>"><?php echo e($filter['label']); ?></label>
            <select id="<?php echo e($filter['id']); ?>" name="<?php echo e($filter['name']); ?>">
                <?php foreach ($filter['options'] as $value => $label): ?>
                    <option value="<?php echo e($value); ?>" <?php echo (string) $filter['value'] === (string) $value ? 'selected' : ''; ?>>
                        <?php echo e($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endforeach; ?>
    <div class="search-sort-field">
        <label for="<?php echo e($searchSortConfig['sort_id']); ?>">
            <?php echo e($searchSortConfig['sort_label'] ?? 'Sort by'); ?>
        </label>
        <select id="<?php echo e($searchSortConfig['sort_id']); ?>" name="sort"
            <?php if ($sortPromptOptions): ?>
                data-sort-prompt-target="<?php echo e($searchSortConfig['sort_prompt_target']); ?>"
                data-current-sort="<?php echo e($sort); ?>"
            <?php endif; ?>>
            <?php foreach ($searchSortConfig['sort_options'] as $value => $label): ?>
                <option value="<?php echo e($value); ?>"
                    <?php if (isset($sortPromptOptions[$value])): ?>
                        data-prompt-label="<?php echo e($sortPromptOptions[$value]['label']); ?>"
                        data-prompt-placeholder="<?php echo e($sortPromptOptions[$value]['placeholder']); ?>"
                    <?php endif; ?>
                    <?php echo $sort === (string) $value ? 'selected' : ''; ?>>
                    <?php echo e($label); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if ($sortPromptOptions): ?>
        <input type="hidden" name="filter_by" value="<?php echo e($filterBy); ?>">
        <input type="hidden" name="filter_value" value="<?php echo e($filterValue); ?>">
    <?php endif; ?>
    <button class="button" type="button" data-reset-filters>Reset filters</button>
</form>
