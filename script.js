const filters = document.querySelectorAll(".filter");
const products = document.querySelectorAll(".product-card");
const searchInput = document.querySelector("#search-input");
const emptyState = document.querySelector("#empty-state");

function filterProducts() {
  const activeCategory = document.querySelector(".filter.active").dataset.category;
  const query = searchInput.value.trim().toLowerCase();
  let visibleProducts = 0;

  products.forEach((product) => {
    const matchesCategory = activeCategory === "Semua" || product.dataset.category === activeCategory;
    const matchesQuery = product.dataset.name.toLowerCase().includes(query);
    const isVisible = matchesCategory && matchesQuery;
    product.hidden = !isVisible;
    if (isVisible) visibleProducts += 1;
  });
  emptyState.hidden = visibleProducts > 0;
}

filters.forEach((filter) => {
  filter.addEventListener("click", () => {
    filters.forEach((item) => item.classList.remove("active"));
    filter.classList.add("active");
    filterProducts();
  });
});

searchInput.addEventListener("input", filterProducts);

document.querySelectorAll(".wishlist").forEach((button) => {
  button.addEventListener("click", () => {
    const saved = button.classList.toggle("saved");
    button.textContent = saved ? "♥" : "♡";
    button.setAttribute("aria-label", saved ? "Hapus dari simpanan" : "Simpan produk");
  });
});

const menuToggle = document.querySelector(".menu-toggle");
const mainNav = document.querySelector("#main-nav");
menuToggle.addEventListener("click", () => {
  const isOpen = mainNav.classList.toggle("open");
  menuToggle.setAttribute("aria-expanded", isOpen);
});

mainNav.querySelectorAll("a").forEach((link) => {
  link.addEventListener("click", () => {
    mainNav.classList.remove("open");
    menuToggle.setAttribute("aria-expanded", "false");
  });
});
