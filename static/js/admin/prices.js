let data = [];
let filteredData = [];
let currentPage = 1;
let itemsPerPage = 20;

const columnConfig = [
  {
    header: "SN",
    renderCell: (item, cellValue, idx, globalIdx) => globalIdx + 1,
    resizable: false,
    sortable: false,
  },
  { header: "Class", dataKey: "class", resizable: true, sortable: true },
  { header: "Type", dataKey: "type", resizable: true, sortable: true },
  { header: "Validity", dataKey: "validity", resizable: true, sortable: true },
  { 
    header: "Company", 
    dataKey: "company", 
    resizable: true, 
    sortable: true,
    renderCell: (item, cellValue) => cellValue ? cellValue : '-'
  },
  {
    header: "Price (NPR)",
    dataKey: "price",
    resizable: true,
    sortable: true,
    renderCell: (item, cellValue) => `<span class="price-cell">Rs. ${parseFloat(cellValue).toFixed(2)}</span>`
  },
  {
    header: "Actions",
    renderCell: (item) => `
            <button class="btn btn-primary btn-sm" onclick="editPrice(${item.pid})" title="Edit">✏️</button>
            <button class="btn btn-danger btn-sm" onclick="deletePrice(${item.pid})" title="Delete">🗑️</button>
        `,
  },
];

async function loadData() {
  try {
    if (!window.ApiService) {
      console.error("ApiService not available");
      return;
    }

    showLoading(true);
    const response = await ApiService.list("price");

    if (response.status === "success") {
      data = response.data;
      filteredData = [...data];
      renderTableWithPagination();
    } else {
      console.error("Failed to load data:", response.message);
      showEmptyState("Failed to load data");
    }
  } catch (error) {
    console.error("Error loading data:", error);
    showEmptyState("Error loading data");
  } finally {
    showLoading(false);
  }
}

function filterData() {
  const filterClass = document.getElementById("filterClass")?.value || "";
  const filterType = document.getElementById("filterType")?.value || "";
  const filterValidity = document.getElementById("filterValidity")?.value || "";
  const filterPriceMin = document.getElementById("filterPriceMin")?.value || "";
  const filterPriceMax = document.getElementById("filterPriceMax")?.value || "";

  filteredData = data.filter((row) => {
    const matchesClass = !filterClass || row.class === filterClass;
    const matchesType = !filterType || row.type === filterType;
    const matchesValidity = !filterValidity || row.validity === filterValidity;
    
    let matchesPrice = true;
    if (filterPriceMin) {
      matchesPrice = matchesPrice && parseFloat(row.price) >= parseFloat(filterPriceMin);
    }
    if (filterPriceMax) {
      matchesPrice = matchesPrice && parseFloat(row.price) <= parseFloat(filterPriceMax);
    }

    return matchesClass && matchesType && matchesValidity && matchesPrice;
  });

  currentPage = 1;
  renderTableWithPagination();
}

function resetFilter() {
  document.getElementById("filterClass").value = "";
  document.getElementById("filterType").value = "";
  document.getElementById("filterValidity").value = "";
  document.getElementById("filterPriceMin").value = "";
  document.getElementById("filterPriceMax").value = "";
  filteredData = [...data];
  currentPage = 1;
  renderTableWithPagination();
}

function editPrice(id) {
  window.location.href = `/editprice?id=${id}`;
}

async function deletePrice(id) {
  if (!confirm("Are you sure you want to delete this price? This action cannot be undone.")) {
    return;
  }

  try {
    await ApiService.remove("price", id);
    showNotification({ type: "success", message: "Price deleted successfully" });
    loadData();
  } catch (error) {
    showNotification({
      type: "error",
      message: "Failed to delete: " + error.message
    });
  }
}

function formatDate(dateString) {
  if (!dateString) return "-";
  try {
    const date = new Date(dateString);
    return date.toLocaleDateString("en-US", {
      year: "numeric",
      month: "2-digit",
      day: "2-digit",
    });
  } catch (e) {
    return dateString;
  }
}

function showLoading(show) {
  const tbody = document.getElementById("dynamic-table-body");
  if (!tbody) return;

  if (show) {
    tbody.innerHTML =
      '<tr><td colspan="7" style="text-align:center; padding: 20px;">Loading...</td></tr>';
  }
}

function showEmptyState(message = "No prices found") {
  if (!window.DynamicTableRenderer) {
    console.error("DynamicTableRenderer not loaded");
    return;
  }
  window.DynamicTableRenderer.render([], columnConfig, { pagination: false });
  const tbody = document.getElementById("dynamic-table-body");
  if (tbody) {
    tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; padding: 20px;">${message}</td></tr>`;
  }
  updatePaginationInfo(0, 0, 0);
  updatePaginationControls(1, 1, 0);
}

function renderTableWithPagination() {
  if (!window.DynamicTableRenderer) {
    console.error("DynamicTableRenderer not loaded");
    return;
  }

  if (filteredData.length === 0) {
    showEmptyState("No matching records found");
    return;
  }

  const totalItems = filteredData.length;
  const totalPages = Math.ceil(totalItems / itemsPerPage);
  const startIndex = (currentPage - 1) * itemsPerPage;
  const endIndex = Math.min(startIndex + itemsPerPage, totalItems);
  const pageData = filteredData.slice(startIndex, endIndex);

  if (currentPage > totalPages && totalPages > 0) {
    currentPage = totalPages;
    renderTableWithPagination();
    return;
  }

  window.DynamicTableRenderer.render(pageData, columnConfig, {
    pagination: true,
    currentPage: currentPage,
    totalPages: totalPages,
    startIndex: startIndex,
  });

  updatePaginationControls(currentPage, totalPages, totalItems);
  updatePaginationInfo(startIndex + 1, endIndex, totalItems);
}

function updatePaginationControls(current, total, totalItems) {
  const container = document.getElementById("pagination-controls");
  if (!container) return;

  if (totalItems === 0 || total <= 1) {
    container.innerHTML = "";
    return;
  }

  let html = `<button class="pagination-btn nav-btn" onclick="goToPage(${
    current - 1
  })" ${current <= 1 ? "disabled" : ""}>← Previous</button>`;

  const maxVisible = 7;
  let startPage = Math.max(1, current - Math.floor(maxVisible / 2));
  let endPage = Math.min(total, startPage + maxVisible - 1);

  if (endPage - startPage + 1 < maxVisible) {
    startPage = Math.max(1, endPage - maxVisible + 1);
  }

  if (startPage > 1) {
    html += `<button class="pagination-btn" onclick="goToPage(1)">1</button>`;
    if (startPage > 2) html += '<span class="pagination-ellipsis">...</span>';
  }

  for (let i = startPage; i <= endPage; i++) {
    html += `<button class="pagination-btn ${
      i === current ? "active" : ""
    }" onclick="goToPage(${i})">${i}</button>`;
  }

  if (endPage < total) {
    if (endPage < total - 1)
      html += '<span class="pagination-ellipsis">...</span>';
    html += `<button class="pagination-btn" onclick="goToPage(${total})">${total}</button>`;
  }

  html += `<button class="pagination-btn nav-btn" onclick="goToPage(${
    current + 1
  })" ${current >= total ? "disabled" : ""}>Next →</button>`;

  container.innerHTML = html;
}

function updatePaginationInfo(start, end, total) {
  const info = document.getElementById("pagination-info");
  if (info) {
    info.textContent = `Showing ${start} - ${end} of ${total} entries`;
  }
}

function goToPage(page) {
  const totalPages = Math.ceil(filteredData.length / itemsPerPage);
  if (page < 1 || page > totalPages) return;
  currentPage = page;
  renderTableWithPagination();
}

function changeItemsPerPage() {
  const select = document.getElementById("itemsPerPage");
  itemsPerPage = parseInt(select.value);
  currentPage = 1;
  renderTableWithPagination();
}


document.addEventListener("DOMContentLoaded", async () => {
  let attempts = 0;
  while (!window.ApiService && attempts < 50) {
    await new Promise((resolve) => setTimeout(resolve, 100));
    attempts++;
  }

  if (!window.ApiService) {
    console.error("ApiService failed to load");
    showEmptyState("API service not available");
    return;
  }

  await loadData();
});

