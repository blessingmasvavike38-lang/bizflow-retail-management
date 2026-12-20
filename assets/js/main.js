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


// ========================================
// BIZFLOW SALES - SHOPPING CART
// ========================================

document.addEventListener("DOMContentLoaded", function () {

    const productGrid = document.getElementById("sales-product-grid");

    // Only run on the Sales page
    if (!productGrid) {
        return;
    }

    const cartContainer = document.getElementById("sales-cart-items");
    const totalDisplay = document.getElementById("sales-total");
    const completeSaleButton = document.getElementById("complete-sale");
    const searchInput = document.getElementById("sales-product-search");

    const currency = document.querySelector(".sales-total strong")
        .textContent.trim().split(" ")[0];

    // Products currently in the cart
    let cart = [];

    // Format money
    function formatMoney(amount) {
        return currency + " " + amount.toFixed(2);
    }

    // Render the cart
    function renderCart() {

        cartContainer.innerHTML = "";

        if (cart.length === 0) {

            cartContainer.innerHTML = `
                <div class="empty-state">
                    <p>No products added yet.</p>
                </div>
            `;

            totalDisplay.textContent = formatMoney(0);
            completeSaleButton.disabled = true;

            return;
        }

        let total = 0;

        cart.forEach(function (item) {

            const subtotal = item.price * item.quantity;
            total += subtotal;

            const cartItem = document.createElement("div");
            cartItem.className = "sales-cart-item";

            cartItem.innerHTML = `
                <div class="cart-item-details">
                    <strong>${escapeHTML(item.name)}</strong>
                    <small>${formatMoney(item.price)} each</small>
                    <strong>${formatMoney(subtotal)}</strong>
                </div>

                <div class="cart-item-controls">
                    <button type="button" class="quantity-btn decrease"
                        data-id="${item.id}">−</button>

                    <span>${item.quantity}</span>

                    <button type="button" class="quantity-btn increase"
                        data-id="${item.id}">+</button>

                    <button type="button" class="remove-cart-item"
                        data-id="${item.id}">Remove</button>
                </div>
            `;

            cartContainer.appendChild(cartItem);

        });

        totalDisplay.textContent = formatMoney(total);
        completeSaleButton.disabled = false;

    }

    // Safely display product names
    function escapeHTML(value) {
        return String(value).replace(/[&<>"']/g, function (character) {
            return {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            }[character];
        });
    }

    // Add product to cart
    productGrid.addEventListener("click", function (event) {

        const button = event.target.closest(".add-to-cart");

        if (!button) return;

        const id = Number(button.dataset.productId);
        const name = button.dataset.productName;
        const price = Number(button.dataset.price);
        const stock = Number(button.dataset.stock);

        const existingItem = cart.find(item => item.id === id);

        if (existingItem) {

            if (existingItem.quantity >= stock) {
                alert("You cannot add more than the available stock.");
                return;
            }

            existingItem.quantity++;

        } else {

            cart.push({
                id: id,
                name: name,
                price: price,
                stock: stock,
                quantity: 1
            });

        }

        renderCart();

    });

    // Increase, decrease or remove cart items
    cartContainer.addEventListener("click", function (event) {

        const id = Number(event.target.dataset.id);

        if (!id) return;

        const item = cart.find(product => product.id === id);

        if (!item) return;

        if (event.target.classList.contains("increase")) {

            if (item.quantity >= item.stock) {
                alert("You cannot exceed the available stock.");
                return;
            }

            item.quantity++;

        } else if (event.target.classList.contains("decrease")) {

            item.quantity--;

            if (item.quantity <= 0) {
                cart = cart.filter(product => product.id !== id);
            }

        } else if (event.target.classList.contains("remove-cart-item")) {

            cart = cart.filter(product => product.id !== id);

        }

        renderCart();

    });

    // Search products
    searchInput.addEventListener("input", function () {

        const searchTerm = searchInput.value.toLowerCase().trim();

        const cards = productGrid.querySelectorAll(".sales-product-card");

        cards.forEach(function (card) {

            const productName = card.dataset.name;

            card.style.display = productName.includes(searchTerm)
                ? ""
                : "none";

        });

    });


    // ========================================
    // PROCESS SALE
    // ========================================

    completeSaleButton.addEventListener("click", function () {

        if (cart.length === 0) {
            alert("Please add products before completing the sale.");
            return;
        }

        const csrfToken = completeSaleButton.dataset.csrfToken;

        // Create a form for secure server submission
        const form = document.createElement("form");

        form.method = "POST";
        form.action = "actions/process_sale.php";

        // Add CSRF token
        const csrfInput = document.createElement("input");
        csrfInput.type = "hidden";
        csrfInput.name = "csrf_token";
        csrfInput.value = csrfToken;

        form.appendChild(csrfInput);

        // Send only product IDs and quantities
        const cartInput = document.createElement("input");
        cartInput.type = "hidden";
        cartInput.name = "cart";
        cartInput.value = JSON.stringify(
            cart.map(item => ({
                product_id: item.id,
                quantity: item.quantity
            }))
        );

        form.appendChild(cartInput);

        // Send payment method
        const paymentInput = document.createElement("input");
        paymentInput.type = "hidden";
        paymentInput.name = "payment_method";
        paymentInput.value = document.getElementById("sales-payment-method").value;

        form.appendChild(paymentInput);

        // Add form to page and submit
        document.body.appendChild(form);

        completeSaleButton.disabled = true;
        completeSaleButton.textContent = "Processing...";

        form.submit();

    });


    // Initial cart display
    renderCart();

});
