<?php

require_once '../wc_admin_config.php';
require_once '../wc_admin_api.php';
require_once '../wc_admin_helpers.php';

/*
|--------------------------------------------------------------------------
| Read Filters
|--------------------------------------------------------------------------
*/

// The active tab must be sent with every AJAX request so searches stay
// inside the correct parent product category.
$current_tab = isset($_POST['product_group'])
    ? (string) $_POST['product_group']
    : 'slab-products';

if (!in_array($current_tab, ['slab-products', 'bath-plumbing'], true)) {
    $current_tab = 'slab-products';
}

$parent_slug = ($current_tab === 'bath-plumbing')
    ? 'bath-plumbing'
    : 'slab-products';

// Build the allowed category ID list: parent category + all descendants.
$categories = get_categories();
if (!is_array($categories)) {
    $categories = [];
}

$parent_category_id = 0;

foreach ($categories as $category_item) {
    if (
        isset($category_item['id'], $category_item['slug']) &&
        $category_item['slug'] === $parent_slug
    ) {
        $parent_category_id = (int) $category_item['id'];
        break;
    }
}

$allowed_category_ids = [];

if ($parent_category_id > 0) {
    $allowed_category_ids[] = $parent_category_id;

    $found_new_category = true;

    while ($found_new_category) {
        $found_new_category = false;

        foreach ($categories as $category_item) {
            if (!isset($category_item['id'], $category_item['parent'])) {
                continue;
            }

            $category_id = (int) $category_item['id'];
            $category_parent_id = (int) $category_item['parent'];

            if (
                in_array($category_parent_id, $allowed_category_ids, true) &&
                !in_array($category_id, $allowed_category_ids, true)
            ) {
                $allowed_category_ids[] = $category_id;
                $found_new_category = true;
            }
        }
    }
}

// Never run an unrestricted product query if the parent category is missing.
$filters = [
    'search'       => $_POST['search'] ?? '',
    'category'     => '',
    'stock_status' => $_POST['stock_status'] ?? '',
    'min_price'    => $_POST['min_price'] ?? '',
    'max_price'    => $_POST['max_price'] ?? '',
];

if (!empty($allowed_category_ids)) {
    $selected_category = isset($_POST['category'])
        ? (int) $_POST['category']
        : 0;

    // A selected category is accepted only when it belongs to the active tab.
    if (
        $selected_category > 0 &&
        in_array($selected_category, $allowed_category_ids, true)
    ) {
        $filters['category'] = (string) $selected_category;
    } else {
        // No category selected (or an invalid/out-of-tab category):
        // restrict the query to this tab's parent and descendants.
        $filters['category'] = implode(',', $allowed_category_ids);
    }

    $products = get_products($filters);
} else {
    // Fail closed: do not show products from unrelated categories.
    $products = [];
}

/*
|--------------------------------------------------------------------------
| Get Products
|--------------------------------------------------------------------------
*/

// Product query is performed above after applying the active tab scope.


/*
|--------------------------------------------------------------------------
| Price Filter (We'll implement later)
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| Output Table Rows
|--------------------------------------------------------------------------
*/

$totalRecords = count($products);

echo '<input type="hidden" id="totalRecords" value="' . $totalRecords . '">';

if (!empty($products)) {

    foreach ($products as $product) {

        include '../includes/product-row.php';

    }

} else {

    echo '<tr>';
    echo '<td colspan="20" style="text-align:center;">No products found.</td>';
    echo '</tr>';

}

