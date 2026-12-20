// Open the mobile sidebar
function toggleSidebar(){
    document.body.classList.toggle("sidebar-open");
}

// Open the mobile sidebar
function closeSidebar(){
    document.body.classList.remove("sidebar-open");
}

// BizFlow live inventory search and filtering

document.addEventListener("DOMContentLoaded", function () {

    const filterForm = document.getElementById("inventory-filter-form");

    // Only run this code on the inventory page
    if (!filterForm) {
        return;
    }

    const searchInput = document.getElementById("inventory-search");
    const categorySelect = document.getElementById("inventory-category");
    const stockSelect = document.getElementById("inventory-stock");
    const clearButton = document.getElementById("clear-inventory-filters");

    let searchTimer;

    // Fetch updated products without reloading the page
    async function updateInventoryResults() {

        const params = new URLSearchParams(new FormData(filterForm));

        const requestUrl = new URL(filterForm.action, window.location.href);
        requestUrl.search = params.toString();
        requestUrl.hash = "";

        try {

            const response = await fetch(requestUrl, {
                headers: {
                    "X-Requested-With": "XMLHttpRequest"
                },
                cache: "no-store"
            });

            if (!response.ok) {
                throw new Error("Unable to load inventory results.");
            }

            const html = await response.text();

            // Convert the returned page into a document
            const parser = new DOMParser();
            const newDocument = parser.parseFromString(html, "text/html");

            // Find the updated products table
            const newResults = newDocument.getElementById("products-table");
            const currentResults = document.getElementById("products-table");

            if (!newResults || !currentResults) {
                throw new Error("Inventory results could not be found.");
            }

            // Replace only the products section
            currentResults.replaceWith(newResults);

            // Update the URL without reloading the page
            history.replaceState({}, "", requestUrl);

        } catch (error) {

            console.error("BizFlow inventory error:", error);

        }
    }

    // Live search as the user types
    searchInput.addEventListener("input", function () {

        clearTimeout(searchTimer);

        searchTimer = setTimeout(function () {
            updateInventoryResults();
        }, 300);

    });

    // Update immediately when category changes
    categorySelect.addEventListener("change", function () {
        updateInventoryResults();
    });

    // Update immediately when stock status changes
    stockSelect.addEventListener("change", function () {
        updateInventoryResults();
    });

    // Prevent normal form submission
    filterForm.addEventListener("submit", function (event) {

        event.preventDefault();

        clearTimeout(searchTimer);

        updateInventoryResults();

    });

    // Clear all filters
    clearButton.addEventListener("click", function () {

        clearTimeout(searchTimer);

        filterForm.reset();

        updateInventoryResults();

    });

});
