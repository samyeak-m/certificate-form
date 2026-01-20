let data = [];
let filteredData = [];
let currentPage = 1;
let itemsPerPage = 20;
let documentCounter = 0;

const columnConfig = [
  {
    header: "SN",
    renderCell: (item, cellValue, idx, globalIdx) => globalIdx + 1,
    resizable: false,
    sortable: false,
  },
  { header: "Email", dataKey: "email", resizable: true, sortable: true },
  {
    header: "Type",
    dataKey: "certificate_type",
    resizable: true,
    sortable: true,
    renderCell: (item, cellValue) =>
      cellValue === "individual" ? "Individual" : "Institutional",
  },
  {
    header: "Class",
    dataKey: "certificate_class",
    resizable: true,
    sortable: true,
    renderCell: (item, cellValue) => (cellValue ? `Class ${cellValue}` : "N/A"),
  },
  {
    header: "Expiry Date",
    dataKey: "expiry_date",
    resizable: true,
    sortable: true,
    renderCell: (item, cellValue) => formatDate(cellValue),
  },
  {
    header: "Status",
    dataKey: "expiry_date",
    resizable: true,
    sortable: true,
    renderCell: (item, cellValue) => {
      const status = getExpiryStatus(cellValue);
      return `<span class="status-badge status-${status.class}">${status.label}</span>`;
    },
  },
  {
    header: "Documents",
    dataKey: "documents_json",
    renderCell: (item, cellValue) => {
      if (!cellValue) return "No documents";
      const docs = JSON.parse(cellValue);
      return `${docs.length} document(s)`;
    },
  },
{ header: "Company", dataKey: "company", resizable: true, sortable: true },
 
  {
    header: "Added",
    dataKey: "created_at",
    resizable: true,
    sortable: true,
    renderCell: (item, cellValue) => formatDate(cellValue),
  },
  {
    header: "Actions",
    renderCell: (item) => `
            <button class="btn btn-primary btn-sm" onclick="viewCertificate(${item.id})" title="View">👁️</button>
            <button class="btn btn-warning btn-sm" onclick="editCertificate(${item.id})" title="Edit">✏️</button>
            <button class="btn btn-danger btn-sm" onclick="deleteCertificate(${item.id})" title="Delete">🗑️</button>
            <button class="btn btn-success btn-sm" onclick="downloadDocuments(${item.id})" title="Download">📥</button>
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
    const response = await ApiService.list("oldcertificate");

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

function addDocumentUpload() {
  documentCounter++;
  const container = document.getElementById("document-uploads");
  const div = document.createElement("div");
  div.className = "document-upload-item";
  div.id = `doc-item-${documentCounter}`;
  div.innerHTML = `
        <div class="form-group">
            <label>Document File</label>
            <input type="file" name="documents[file][${documentCounter}]" accept="image/*,application/pdf" required>
        </div>
        <div class="form-group">
            <label>Description</label>
            <input type="text" name="documents[description][${documentCounter}]" placeholder="e.g., Certificate Copy" required>
        </div>
        <button type="button" class="btn btn-danger btn-sm" onclick="removeDocumentUpload(${documentCounter})">Remove</button>
    `;
  container.appendChild(div);
}

function removeDocumentUpload(id) {
  const item = document.getElementById(`doc-item-${id}`);
  if (item) item.remove();
}

async function saveCertificate() {
  const form = document.getElementById("oldCertificateForm");
  const formData = new FormData(form);


  if (!form.checkValidity()) {
    form.reportValidity();
    return;
  }


  const docItems = document.querySelectorAll(".document-upload-item");
  if (docItems.length === 0) {
    showNotification({
      type: "error",
      message: "Please add at least one document",
    });
    return;
  }

  try {
    const response = await ApiService.create("oldcertificate", formData);
    showNotification({
      type: "success",
      message: "Certificate added successfully",
    });
    resetForm();
    loadData();
  } catch (error) {
    showNotification({
      type: "error",
      message: "Failed to save: " + error.message,
    });
  }
}

function resetForm() {
  document.getElementById("oldCertificateForm").reset();
  document.getElementById("document-uploads").innerHTML = "";
  documentCounter = 0;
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

function getExpiryStatus(expiryDate) {
  if (!expiryDate) return { class: "pending", label: "UNKNOWN" };

  const today = new Date();
  const expiry = new Date(expiryDate);
  const diffDays = Math.ceil((expiry - today) / (1000 * 60 * 60 * 24));

  if (diffDays < 0) {
    return { class: "failed", label: "EXPIRED" };
  } else if (diffDays <= 30) {
    return { class: "pending", label: "EXPIRING SOON" };
  } else {
    return { class: "paid", label: "ACTIVE" };
  }
}

function filterData() {
  const email =
    document.getElementById("filterEmail")?.value.toLowerCase() || "";
  const type = document.getElementById("filterType")?.value || "";
  const status = document.getElementById("filterStatus")?.value || "";

  filteredData = data.filter((row) => {
    const matchesEmail = !email || row.email.toLowerCase().includes(email);
    const matchesType = !type || row.certificate_type === type;

    let matchesStatus = true;
    if (status) {
      const certStatus = getExpiryStatus(row.expiry_date);
      if (status === "expired") matchesStatus = certStatus.label === "EXPIRED";
      else if (status === "expiring")
        matchesStatus = certStatus.label === "EXPIRING SOON";
      else if (status === "active")
        matchesStatus = certStatus.label === "ACTIVE";
    }

    return matchesEmail && matchesType && matchesStatus;
  });

  currentPage = 1;
  renderTableWithPagination();
}

function resetFilter() {
  document.getElementById("filterEmail").value = "";
  document.getElementById("filterType").value = "";
  document.getElementById("filterStatus").value = "";
  filteredData = [...data];
  currentPage = 1;
  renderTableWithPagination();
}

function viewCertificate(id) {
    window.location.href = `/viewoldcertificate?id=${id}`;
}

function editCertificate(id) {
    window.location.href = `/editoldcertificate?id=${id}`;
}

async function deleteCertificate(id) {
  if (!confirm("Are you sure you want to delete this certificate record?"))
    return;

  try {
    await ApiService.remove("oldcertificate", id);
    showNotification({ type: "success", message: "Certificate deleted" });
    loadData();
  } catch (error) {
    showNotification({
      type: "error",
      message: "Failed to delete: " + error.message,
    });
  }
}

function downloadDocuments(id) {
  const cert = data.find((c) => c.id === id);
  if (!cert || !cert.documents_json) {
    showNotification({ type: "error", message: "No documents found" });
    return;
  }

  const docs = JSON.parse(cert.documents_json);
  docs.forEach((doc) => {
    const link = document.createElement("a");
    link.href = doc.file;
    link.download = doc.description || "document";
    link.target = "_blank";
    link.click();
  });
}

function showLoading(show) {
  const tbody = document.getElementById("dynamic-table-body");
  if (!tbody) return;

  if (show) {
    tbody.innerHTML =
      '<tr><td colspan="9" style="text-align:center; padding: 20px;">Loading...</td></tr>';
  }
}

function showEmptyState(message = "No certificates found") {
  if (!window.DynamicTableRenderer) {
    console.error("DynamicTableRenderer not loaded");
    return;
  }
  window.DynamicTableRenderer.render([], columnConfig, { pagination: false });
  const tbody = document.getElementById("dynamic-table-body");
  if (tbody) {
    tbody.innerHTML = `<tr><td colspan="9" style="text-align:center; padding: 20px;">${message}</td></tr>`;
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
