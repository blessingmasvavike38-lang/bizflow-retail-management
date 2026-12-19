// Open the mobile sidebar
function toggleSidebar(){
    document.body.classList.toggle("sidebar-open");
}

// Open the mobile sidebar
function closeSidebar(){
    document.body.classList.remove("sidebar-open");
}

// Keep inventory search results in view after searching
document.addEventListener("DOMContentLoaded", function () {

    const params = new URLSearchParams(window.location.search);

    if (params.has("search")) {
        const results = document.getElementById("inventory-results");

        if (results) {
            results.scrollIntoView({
                behavior: "smooth",
                block: "start"
            });
        }
    }

});