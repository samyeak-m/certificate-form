let data = [];
let filteredData = [];


function getExpiryDate(item) {
  return item.expiry_date || null;
}

const columnConfig = [
  {
    header: "SN",
    renderCell: (item, cellValue, idx) => idx + 1,
    resizable: false,
    sortable: false,
  },
  {
    header: "Date",
    dataKey: "created_at",
    resizable: true,
    sortable: true,
    renderCell: (item, cellValue) => formatDate(cellValue),
  },
  {
    header: "Type",
    dataKey: "source",
    resizable: true,
    sortable: true,
    renderCell: (item, cellValue) => {
      if (cellValue === "individual") {
        return '<span class="type-badge type-individual">Individual</span>';
      } else if (cellValue === "institutional") {
        return '<span class="type-badge type-institutional">Institutional</span>';
      } else if (cellValue === "old_certificate") {
        return '<span class="type-badge type-old">Old Certificate</span>';
      }
      return cellValue;
    },
  },
  {
    header: "Name/Organization",
    dataKey: "name",
    resizable: true,
    sortable: true,
    renderCell: (item) => {
      if (item.source === "individual") {
        return (
          `${item.first_name || ""} ${item.middle_name || ""} ${
            item.last_name || ""
          }`.trim() || "-"
        );
      } else if (item.source === "old_certificate") {
        return item.email || "-";
      }
      return item.name || item.organization || item.email || "-";
    },
  },
  { header: "Email", dataKey: "email", resizable: true, sortable: true },
  {
    header: "Certificate Class",
    dataKey: "certificate_class",
    resizable: true,
    sortable: true,
    renderCell: (item, cellValue) => (cellValue ? `Class ${cellValue}` : "N/A"),
  },
  {
    header: "Expiry Date",
    dataKey: "calculated_expiry",
    resizable: true,
    sortable: true,
    renderCell: (item) => {
      const expiryDate = getExpiryDate(item);
      return expiryDate ? formatDate(expiryDate) : "Not Set";
    },
  },
  {
    header: "Status",
    dataKey: "expiry_status",
    resizable: true,
    sortable: true,
    renderCell: (item, cellValue) => {
      const status = cellValue || getExpiryStatusFromDate(getExpiryDate(item));
      const statusLabels = {
        expired: "Expired",
        critical: "Critical (< 7 days)",
        warning: "Expiring Soon",
        normal: "Valid",
      };
      const statusClasses = {
        expired: "status-failed",
        critical: "status-failed",
        warning: "status-pending",
        normal: "status-paid",
      };
      return `<span class="status-badge ${
        statusClasses[status] || "status-pending"
      }">${statusLabels[status] || status}</span>`;
    },
  },
  {
    header: "Actions",
    renderCell: (item) => {
      let buttons = "";


      if (item.source === "old_certificate") {
        buttons += `<button class="btn btn-primary btn-sm" onclick="viewOldCertificate(${item.id})" title="View">👁️ View</button>`;
      } else {
        buttons += `<button class="btn btn-primary btn-sm" onclick="viewRecord('${item.source}', ${item.id})" title="View">👁️ View</button>`;
      }


      buttons += ` <button class="btn btn-success btn-sm" onclick="renewRecord('${item.source}', ${item.id})" title="Renew">🔄 Renew</button>`;
      return buttons;
    },
  },
];

function getExpiryStatusFromDate(expiryDate) {
  if (!expiryDate) return "normal";

  const today = new Date();
  today.setHours(0, 0, 0, 0);
  const expiry = new Date(expiryDate);
  expiry.setHours(0, 0, 0, 0);

  const diffTime = expiry - today;
  const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

  if (diffDays < 0) return "expired";
  if (diffDays <= 7) return "critical";
  if (diffDays <= 30) return "warning";
  return "normal";
}


function needsRenewal(expiryDate) {
  if (!expiryDate) return false;

  const today = new Date();
  today.setHours(0, 0, 0, 0);
  const expiry = new Date(expiryDate);
  expiry.setHours(0, 0, 0, 0);

  const diffTime = expiry - today;
  const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

  return diffDays <= 30;
}

async function loadData() {
  try {
    if (!window.ApiService) {
      console.error("ApiService not loaded");
      return;
    }

    showLoading(true);


    const [individualResponse, institutionalResponse, oldCertResponse] =
      await Promise.all([
        ApiService.list("individual"),
        ApiService.list("institutional"),
        ApiService.list("oldcertificate"),
      ]);

    const individuals = (
      individualResponse.status === "success" ? individualResponse.data : []
    ).map((item) => ({
      ...item,
      source: "individual",
    }));

    const institutionals = (
      institutionalResponse.status === "success"
        ? institutionalResponse.data
        : []
    ).map((item) => ({
      ...item,
      source: "institutional",
    }));

    const oldCerts = (
      oldCertResponse.status === "success" ? oldCertResponse.data : []
    ).map((item) => ({
      ...item,
      source: "old_certificate",

      payment_status: null,
      certificate_status: null,
    }));


    const allCerts = [...individuals, ...institutionals, ...oldCerts];


    data = allCerts.filter((item) => needsRenewal(getExpiryDate(item)));


    data.sort((a, b) => {
      const aExpiry = getExpiryDate(a);
      const bExpiry = getExpiryDate(b);
      if (!aExpiry && !bExpiry) return 0;
      if (!aExpiry) return 1;
      if (!bExpiry) return -1;
      return new Date(aExpiry) - new Date(bExpiry);
    });

    filteredData = [...data];


    updateStats();


    renderTable(filteredData);
  } catch (error) {
    console.error("Error loading data:", error);
    showEmptyState("Error loading certificates. Please try again.");
  } finally {
    showLoading(false);
  }
}

function updateStats() {
  const expiringCount = data.filter((item) => {
    const expiryDate = getExpiryDate(item);
    if (!expiryDate) return false;
    const today = new Date();
    const expiry = new Date(expiryDate);
    const diffDays = Math.ceil((expiry - today) / (1000 * 60 * 60 * 24));
    return diffDays <= 30 && diffDays > 0;
  }).length;

  const expiredCount = data.filter((item) => {
    const expiryDate = getExpiryDate(item);
    if (!expiryDate) return false;
    const today = new Date();
    const expiry = new Date(expiryDate);
    return expiry < today;
  }).length;

  const totalRenewCount = data.length;

  const expiringEl = document.getElementById("expiringCount");
  const expiredEl = document.getElementById("expiredCount");
  const totalEl = document.getElementById("totalRenewCount");

  if (expiringEl) expiringEl.textContent = expiringCount;
  if (expiredEl) expiredEl.textContent = expiredCount;
  if (totalEl) totalEl.textContent = totalRenewCount;
}

function showLoading(show) {
  const tbody = document.getElementById("dynamic-table-body");
  if (!tbody) return;

  if (show) {
    tbody.innerHTML =
      '<tr><td colspan="' +
      columnConfig.length +
      '" style="text-align:center; padding: 20px;">Loading...</td></tr>';
  }
}

function showEmptyState(message = "No certificates found") {
  if (!window.DynamicTableRenderer) {
    console.error("DynamicTableRenderer is not loaded");
    return;
  }
  window.DynamicTableRenderer.render([], columnConfig);

  const tbody = document.getElementById("dynamic-table-body");
  if (tbody) {
    tbody.innerHTML = `<tr><td colspan="${columnConfig.length}" style="text-align:center; padding: 20px;">${message}</td></tr>`;
  }
}

function renderTable(dataToRender) {
  if (!window.DynamicTableRenderer) {
    console.error("DynamicTableRenderer is not loaded");
    return;
  }

  if (dataToRender.length === 0) {
    showEmptyState(
      "No certificates expiring soon or expired. All certificates are valid!"
    );
    return;
  }

  window.DynamicTableRenderer.render(dataToRender, columnConfig);
}

function filterData() {
  const searchTerm =
    document.getElementById("filterSearch")?.value?.toLowerCase() || "";

  filteredData = data.filter((item) => {
    const name =
      item.source === "individual"
        ? `${item.first_name || ""} ${item.middle_name || ""} ${
            item.last_name || ""
          }`.trim()
        : item.organization || item.email || "";

    return (
      name.toLowerCase().includes(searchTerm) ||
      (item.email && item.email.toLowerCase().includes(searchTerm))
    );
  });

  renderTable(filteredData);
}

function resetFilter() {
  const searchEl = document.getElementById("filterSearch");
  if (searchEl) searchEl.value = "";

  filteredData = [...data];
  renderTable(filteredData);
}

function viewRecord(source, id) {
  window.location.href = `/${source}?action=view&id=${id}`;
}

function viewOldCertificate(id) {
  const cert = data.find((c) => c.source === "old_certificate" && c.id === id);
  if (cert) {
    const expiryStatus = getExpiryStatusFromDate(getExpiryDate(cert));
    const statusLabels = {
      expired: "Expired",
      critical: "Critical (< 7 days)",
      warning: "Expiring Soon",
      normal: "Valid",
    };
    alert(
      `Old Certificate Details:\n\nEmail: ${cert.email}\nType: ${
        cert.certificate_type
      }\nClass: ${cert.certificate_class || "N/A"}\nExpiry: ${formatDate(
        cert.expiry_date
      )}\nStatus: ${
        statusLabels[expiryStatus] || expiryStatus
      }\n\nTo renew, click the Renew button.`
    );
  }
}

function renewRecord(source, id) {
  if (source === "old_certificate") {

    const cert = data.find(
      (c) => c.source === "old_certificate" && c.id === id
    );
    if (cert) {
      const certType = cert.certificate_type || "individual";
      if (
        confirm(
          `This will create a new ${certType} certificate application.\n\nYou will need to fill in all the KYC details.\n\nThe old certificate record will be kept for reference.\n\nContinue?`
        )
      ) {
        window.location.href = `/${certType}`;
      }
    }
    return;
  }


  if (
    confirm(
      "This will open the certificate form with your existing details for renewal.\n\nYou can update your information and submit a new application.\n\nContinue?"
    )
  ) {

    window.location.href = `/${source}?action=renew&id=${id}`;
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


document.addEventListener("DOMContentLoaded", async () => {
  let attempts = 0;
  while (!window.ApiService && attempts < 50) {
    await new Promise((resolve) => setTimeout(resolve, 100));
    attempts++;
  }

  if (!window.ApiService) {
    console.error("ApiService not loaded after 5 seconds");
  }

  await loadData();
});
