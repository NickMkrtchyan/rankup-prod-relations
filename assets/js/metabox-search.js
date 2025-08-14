jQuery(document).ready(function($) {
    var searchInput = $('#rankup-product-relations-search');
    var clearSearchButton = $('#rankup-product-relations-clear-search');
    var categoryFilter = $('#rankup-product-relations-category-filter');
    var applyFiltersButton = $('#rankup-product-relations-apply-filters');
    var clearFiltersButton = $('#rankup-product-relations-clear-filters');
    var selectAllVisibleButton = $('#rankup-product-relations-select-all-visible');
    var deselectAllVisibleButton = $('#rankup-product-relations-deselect-all-visible');
    var prevPageButton = $('#rankup-product-relations-prev-page');
    var nextPageButton = $('#rankup-product-relations-next-page');
    var pageInfoSpan = $('#rankup-product-relations-page-info');
    var loadingOverlay = $('.rankup-product-relations-loading-overlay');
    var selectedIdsInput = $('#rankup-product-relations-selected-ids-input');


    var listWrapper = $('.rankup-product-relations-list-wrapper');

    // Global state variables
    // selectedProductIds stores all selected product IDs (across all pages)
    var selectedProductIds = {}; // Object for faster lookups {productId: true, ...}
    
    // Initialize selectedProductIds from hidden data attribute on load
    // Explicitly parse JSON and provide a robust fallback to an empty array.
    var initialSelectedIdsString = listWrapper.attr('data-selected-product-ids');
    var initialSelectedIds = [];
    try {
        if (initialSelectedIdsString) {
            initialSelectedIds = JSON.parse(initialSelectedIdsString);
        }
    } catch (e) {
        console.error("Error parsing initial selected product IDs:", e);
        initialSelectedIds = [];
    }

    if (!Array.isArray(initialSelectedIds)) { // Double-check if parsing failed or resulted in non-array
        initialSelectedIds = [];
    }

    initialSelectedIds.forEach(function(id) {
        selectedProductIds[id] = true;
    });
    // Update the hidden input field immediately
    updateHiddenSelectedIdsInput();

    var currentPage = 1;
    var totalPages = 1;
    var currentSortColumn = null; // 'name' or 'category_names'
    var currentSortDirection = 'asc'; // 'asc' or 'desc'

    /**
     * Debounce function to limit the rate at which a function can fire.
     * @param {function} func The function to debounce.
     * @param {number} wait The number of milliseconds to wait.
     * @param {boolean} immediate If true, fire the function on the leading edge of the timeout.
     */
    function debounce(func, wait, immediate) {
        var timeout;
        return function() {
            var context = this, args = arguments;
            var later = function() {
                timeout = null;
                if (!immediate) func.apply(context, args);
            };
            var callNow = immediate && !timeout;
            clearTimeout(timeout);
            if (callNow) func.apply(context, args);
        };
    }

    /**
     * Fetches and renders products via AJAX based on current filters and pagination.
     */
    function fetchAndRenderProducts() {
        loadingOverlay.addClass('active'); // Show loading spinner

        var searchTerm = searchInput.val();
        var categoryId = categoryFilter.val();

        var data = {
            action: 'rankup_product_relations_search_products',
            security: RankupProductRelations.nonce,
            s: searchTerm,
            category_id: categoryId,
            products_per_page: RankupProductRelations.productsPerPage,
            paged: currentPage,
            sort_column: currentSortColumn,
            sort_direction: currentSortDirection,
            main_product_id: RankupProductRelations.mainProductId
        };

        $.ajax({
            url: RankupProductRelations.ajaxurl,
            type: 'POST',
            data: data,
            success: function(response) {
                loadingOverlay.removeClass('active'); // Hide loading spinner
                if (response.success) {
                    renderProductsTable(response.data.products);
                    totalPages = response.data.total_pages;
                    currentPage = response.data.current_page;
                    updatePaginationInfo();
                } else {
                    alert('Error loading products: ' + (response.data && response.data.message ? response.data.message : 'Unknown error.'));
                    listWrapper.find('tbody').html('<tr><td colspan="6">' + RankupProductRelations.i18n.noProductsFound + '</td></tr>');
                    totalPages = 1;
                    currentPage = 1;
                    updatePaginationInfo();
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                loadingOverlay.removeClass('active'); // Hide loading spinner
                console.error('AJAX Error:', textStatus, errorThrown, jqXHR);
                alert('AJAX error: ' + textStatus + '. Check console for details.');
                listWrapper.find('tbody').html('<tr><td colspan="6">' + RankupProductRelations.i18n.noProductsFound + '</td></tr>');
                totalPages = 1;
                currentPage = 1;
                updatePaginationInfo();
            }
        });
    }

    /**
     * Renders the product table rows based on fetched data.
     * @param {Array} products Array of product objects.
     */
    function renderProductsTable(products) {
        var tableBody = listWrapper.find('tbody');
        tableBody.empty(); // Clear existing rows

        if (products.length === 0) {
            tableBody.html('<tr><td colspan="6">' + RankupProductRelations.i18n.noProductsFound + '</td></tr>');
            return;
        }

        products.forEach(function(product) {
            var isSelectedClass = selectedProductIds[product.id] ? 'is-selected' : '';
            var rowHtml = '<tr class="rankup-product-relations-table-row ' + isSelectedClass + '" ' +
                          'data-product-id="' + product.id + '">' + // No need for other data attributes as we have `selectedProductIds` and don't re-filter on client side
                          '<td><label class="rankup-product-relations-table-checkbox-label">' +
                          '<input type="checkbox" name="rankup_product_relations_field[]" value="' + product.id + '" ' + (selectedProductIds[product.id] ? 'checked' : '') + ' />' +
                          '</label></td>' +
                          '<td>' + (product.thumbnail ? '<img src="' + product.thumbnail + '" alt="' + product.name + '" class="product-thumbnail" />' : '') + '</td>' +
                          '<td class="product-name">' + product.name + '</td>' +
                          '<td class="product-category">' + product.display_categories + '</td>' +
                          '<td class="product-sku">' + product.sku + '</td>' +
                          '<td class="product-price">' + product.price + '</td>' +
                          '</tr>';
            tableBody.append(rowHtml);
        });
    }

    /**
     * Updates pagination info and button states.
     */
    function updatePaginationInfo() {
        // Example: "Page 1 of 5"
        var pageInfoText = RankupProductRelations.i18n.pageOf
                            .replace('%1$s', currentPage)
                            .replace('%2$s', totalPages);
        pageInfoSpan.text(pageInfoText);
        
        prevPageButton.prop('disabled', currentPage <= 1);
        nextPageButton.prop('disabled', currentPage >= totalPages);
    }

    /**
     * Updates the hidden input field with all selected product IDs.
     */
    function updateHiddenSelectedIdsInput() {
        var ids = Object.keys(selectedProductIds).filter(function(id) {
            return selectedProductIds[id]; // Only include IDs that are true (selected)
        });
        // Clear existing hidden inputs and add new ones
        selectedIdsInput.empty();
        ids.forEach(function(id) {
            selectedIdsInput.append('<input type="hidden" name="rankup_product_relations_field[]" value="' + id + '">');
        });
    }


    // Debounced version of fetchAndRenderProducts for search input
    var debouncedFetchAndRender = debounce(function() {
        currentPage = 1; // Reset to first page on new search/filter
        fetchAndRenderProducts();
    }, 300);

    // Event listeners for search and filters
    searchInput.on('keyup', debouncedFetchAndRender);
    clearSearchButton.on('click', function() {
        searchInput.val('');
        debouncedFetchAndRender(); // Calls debounced version
    });

    applyFiltersButton.on('click', function() {
        currentPage = 1; // Reset to first page on apply filters
        fetchAndRenderProducts();
    });
    categoryFilter.on('change', function() {
        currentPage = 1; // Reset to first page on category change
        fetchAndRenderProducts();
    });

    clearFiltersButton.on('click', function() {
        categoryFilter.val('');
        searchInput.val(''); // Also clear search input on clear filters
        currentPage = 1; // Reset to first page
        fetchAndRenderProducts();
    });

    // Pagination buttons
    prevPageButton.on('click', function() {
        if (currentPage > 1) {
            currentPage--;
            fetchAndRenderProducts();
        }
    });

    nextPageButton.on('click', function() {
        if (currentPage < totalPages) {
            currentPage++;
            fetchAndRenderProducts();
        }
    });


    // Bulk operations
    selectAllVisibleButton.on('click', function() {
        listWrapper.find('.rankup-product-relations-table-row:visible').each(function() {
            var $checkbox = $(this).find('input[type="checkbox"]');
            var productId = $checkbox.val();
            if (!$checkbox.prop('checked')) {
                $checkbox.prop('checked', true);
                selectedProductIds[productId] = true;
            }
        });
        updateHiddenSelectedIdsInput(); // Update hidden input after bulk action
    });

    deselectAllVisibleButton.on('click', function() {
        listWrapper.find('.rankup-product-relations-table-row:visible').each(function() {
            var $checkbox = $(this).find('input[type="checkbox"]');
            var productId = $checkbox.val();
            if ($checkbox.prop('checked')) {
                $checkbox.prop('checked', false);
                delete selectedProductIds[productId];
            }
        });
        updateHiddenSelectedIdsInput(); // Update hidden input after bulk action
    });


    // Toggle 'is-selected' class and checkbox state when the row is clicked
    listWrapper.on('click', '.rankup-product-relations-table-row', function(e) {
        var $target = $(e.target);
        // Prevent action if click is directly on the checkbox or its immediate parent label
        if ($target.is('input[type="checkbox"]') || $target.is('.rankup-product-relations-table-checkbox-label')) {
            return;
        }

        var $checkbox = $(this).find('input[type="checkbox"]');
        var productId = $checkbox.val();

        // Toggle checkbox state
        var isChecked = !$checkbox.prop('checked');
        $checkbox.prop('checked', isChecked);

        // Update local selectedProductIds object
        if (isChecked) {
            selectedProductIds[productId] = true;
        } else {
            delete selectedProductIds[productId];
        }
        $(this).toggleClass('is-selected', isChecked); // Toggle class on the row
        updateHiddenSelectedIdsInput(); // Update hidden input
    });

    // Handle direct checkbox clicks (and also updates selectedProductIds)
    listWrapper.on('change', 'input[type="checkbox"]', function() {
        var $checkbox = $(this);
        var productId = $checkbox.val();
        var isChecked = $checkbox.prop('checked');
        var $parentRow = $checkbox.closest('.rankup-product-relations-table-row');

        if (isChecked) {
            selectedProductIds[productId] = true;
            $parentRow.addClass('is-selected');
        } else {
            delete selectedProductIds[productId];
            $parentRow.removeClass('is-selected');
        }
        updateHiddenSelectedIdsInput(); // Update hidden input
    });

    // Sorting functionality
    listWrapper.on('click', '.rankup-product-relations-table th.sortable', function() {
        var $this = $(this);
        var sortColumn = $this.data('sort');

        // Reset sort indicators on all headers
        listWrapper.find('.rankup-product-relations-table th.sortable').removeClass('asc desc');

        if (currentSortColumn === sortColumn) {
            // Toggle direction if same column
            currentSortDirection = (currentSortDirection === 'asc') ? 'desc' : 'asc';
        } else {
            // New column, default to ascending
            currentSortColumn = sortColumn;
            currentSortDirection = 'asc';
        }

        // Add class to current sorted column
        $this.addClass(currentSortDirection);

        currentPage = 1; // Reset to first page on sort change
        fetchAndRenderProducts(); // Re-fetch with new sort order
    });


    // Initial fetch and render when the document is ready
    fetchAndRenderProducts();
});