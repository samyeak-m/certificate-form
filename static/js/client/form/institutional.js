
function getUrlParameters() {
  const params = new URLSearchParams(window.location.search);
  return {
    action: params.get("action"),
    id: params.get("id"),
    renew: params.get("renew") === "true",
    renewFromOld: params.get("renew_from_old"),
  };
}


async function fetchAndPopulateOldCertificateData(oldCertId) {
  try {
    await waitForFunctions();

    console.log("Fetching old certificate data for ID:", oldCertId);
    const response = await ApiService.get("oldcertificate", oldCertId);

    if (response.status === "success" && response.data) {
      await waitForFormRender();
      populateFormWithOldCertificateData(response.data);
    } else {
      throw new Error(
        response.message || "Failed to fetch old certificate data"
      );
    }
  } catch (error) {
    console.error("Error fetching old certificate:", error);
    window.showNotification({
      type: "error",
      message: "Failed to load old certificate data: " + error.message,
    });
  }
}


function populateFormWithOldCertificateData(oldCert) {
  console.log(
    "Populating institutional form with old certificate data:",
    oldCert
  );

  const fieldMap = {
    email: oldCert.email || "",
    certificateClass: oldCert.certificate_class || "",
    certificateType: oldCert.certificate_type || "institutional",
  };


  for (const [fieldName, value] of Object.entries(fieldMap)) {
    const input = document.querySelector(`[name="${fieldName}"]`);
    if (input && value) {
      input.value = value;
    }
  }


  const typesSelect = document.querySelector(`[name="types"]`);
  if (typesSelect && oldCert.certificate_type) {
    const typeValue =
      oldCert.certificate_type === "institutional"
        ? "BOTH"
        : oldCert.certificate_type === "individual"
        ? "SIGNATURE"
        : "BOTH";
    typesSelect.value = typeValue;
  }


  const validitySelect = document.querySelector(`[name="validity"]`);
  if (validitySelect && oldCert.expiry_date) {

    validitySelect.value = "YEAR1";
  }


  const titleEl = document.querySelector(".form-container h2");
  if (titleEl) {
    titleEl.textContent = "🔄 Renew Old Institutional Certificate";
  }


  setTimeout(() => {
    const form = document.getElementById("institutional-form");
    if (form) {
      let oldCertField = form.querySelector('input[name="oldCertificateId"]');
      if (!oldCertField) {
        oldCertField = document.createElement("input");
        oldCertField.type = "hidden";
        oldCertField.name = "oldCertificateId";
        oldCertField.value = oldCert.id;
        form.appendChild(oldCertField);
        console.log(
          "Added oldCertificateId hidden field to institutional form"
        );
      }
    }
  }, 1000);

  console.log("✓ Institutional form populated with old certificate data");
}


function isViewMode() {
  const params = getUrlParameters();
return params.action === "view";
}


function isEditMode() {
  const params = getUrlParameters();
  return params.action === "edit";
}


function isRenewMode() {
  const params = getUrlParameters();
  return params.action === "renew";
}


window.isViewMode = isViewMode;
window.isEditMode = isEditMode;
window.isRenewMode = isRenewMode;


function getCertificateId() {
  const params = getUrlParameters();
  return params.id;
}


function initializeViewMode(config) {
  const params = getUrlParameters();

  if (params.action === "view") {

    config.readOnly = true;
    config.hideSubmit = true;
    config.title = "View Institutional Certificate Application";
  } else if (params.action === "edit") {

    config.readOnly = false;
    config.hideSubmit = false;
    config.isEdit = true;
    config.recordId = params.id;
config.op = "update";
    config.title = "Edit Institutional Certificate Application";
  } else if (params.action === "renew") {

    config.readOnly = false;
    config.hideSubmit = false;
    config.isRenew = true;
config.renewFromId = params.id;
    config.title = "Renew Institutional Certificate Application";

    config.submitText = "Submit Renewal Application";
  }

  return config;
}


function waitForFormRender() {
  return new Promise((resolve) => {
    let attempts = 0;
    const checkForm = () => {
      const form = document.getElementById("institutional-form");
      const attachmentsContainer = document.getElementById(
        "attachments-container"
      );

      if (form) {
        resolve();
      } else {
        console.warn("waitForFormRender: form not found, continuing anyway");

        resolve();
      }
    };
    checkForm();
  });
}


async function waitForFunctions() {
  let attempts = 0;
  while (!window.showNotification && attempts < 50) {
    await new Promise((resolve) => setTimeout(resolve, 100));
    attempts++;
  }
  if (!window.showNotification) {
    throw new Error("Required functions failed to load");
  }
}


async function fetchAndPopulateForm(recordId) {
  try {
    await waitForFunctions();

    const response = await ApiService.get("institutional", recordId);

    if (response.status === "success" && response.data) {
      populateFormFields(response.data);
    } else {
      window.showNotification({
        type: "error",
        message: "Failed to load certificate data",
      });
    }
  } catch (error) {
    console.error("Error fetching certificate data:", error);
    window.showNotification({
      type: "error",
      message: "Error loading certificate: " + error.message,
    });
  }
}


function populateFormFields(data) {
  const fieldMappings = {
    organization: "organization",
    org_type: "orgType",
    org_type_other: "orgTypeOther",
    phone_number: "phoneNumber",
    email: "email",
    website: "website",
    post_box: "postBox",
    pan_vat_no: "panVatNo",
    tax_clearance: "taxClearance",
    province: "province",
    district: "district",
    vdc_municipality: "vdcMunicipality",
    city: "city",
    ward_no: "wardNo",
    issuing_office: "issuingOffice",
    issuing_date: "issuingDate",
    certificate_class: "certificateClass",
    types: "types",
    validity: "validity",
    applicant_name: "applicantName",
    applicant_email: "applicantEmail",
    applicant_phone: "applicantPhone",
    designation: "designation",

  };


  Object.keys(fieldMappings).forEach((dbField) => {
    const formField = fieldMappings[dbField];
    if (data[dbField] !== undefined && data[dbField] !== null) {
      const element = document.querySelector(`[name="${formField}"]`);
      if (element) {
        if (element.type === "select-one") {

          Array.from(element.options).forEach((option) => {
            if (option.value === data[dbField]) {
              option.selected = true;
            }
          });
        } else {
          element.value = data[dbField];
        }


        if (isViewMode() && !isEditMode()) {
          element.disabled = true;
        }


        if (element.type === "select-one") {
          element.dispatchEvent(new Event("change"));
        }
      }
    }
  });

  const companySelect = document.querySelector('select[name="company"]');
    if (companySelect && data.company) {
        companySelect.value = data.company;
    }


  const orgTypeSelect = document.querySelector('select[name="orgType"]');
  if (orgTypeSelect && orgTypeSelect.value === "OTHERS") {
    const orgTypeOtherField = document.querySelector(
      'input[name="orgTypeOther"]'
    );
    if (orgTypeOtherField) {
      orgTypeOtherField.closest(".form-group").style.display = "block";
      orgTypeOtherField.required = true;
    }
  }


  if (data.attachments_json) {
    try {
      const attachments = JSON.parse(data.attachments_json);
      populateAttachmentFields(attachments);
    } catch (error) {
      console.error("Error parsing attachments JSON:", error);
    }
  }


  if (data.certificate_status) {
    updateFormButtons(data.certificate_status);
  }
}


window.populateAttachmentRow = function (row, attachment) {
  const filePath = attachment.file || "";
  const fileName = attachment.original_name || filePath.split("/").pop();
  const isImage = /\.(jpg|jpeg|png|gif)$/i.test(fileName);


  row.innerHTML = "";


  const previewDiv = document.createElement("div");
  previewDiv.className = "attachment-preview";
  previewDiv.style.cssText =
    "margin-top: 10px; padding: 15px; background: #f8f9fa; border-radius: 8px; border: 1px solid #dee2e6; width: 100%;";

  if (isImage) {
    previewDiv.innerHTML = `
            <div style="display: flex; align-items: center; gap: 15px;">
                <img src="${filePath}" 
                     alt="${fileName}" 
                     style="max-width: 150px; max-height: 150px; object-fit: cover; border-radius: 6px; border: 2px solid #dee2e6;"
                     onerror="console.error('Image failed to load:', '${filePath}'); this.style.display='none'; this.nextElementSibling.style.display='block';">
                <div style="display: none; padding: 20px; background: #fff3cd; border-radius: 6px;">
                    <strong>⚠️ Image not found</strong><br>
                    <small style="color: #856404;">${filePath}</small>
                </div>
                <div style="flex: 1;">
                    <div style="font-weight: 600; color: #495057; margin-bottom: 5px;">${fileName}</div>
                    <div style="font-size: 0.85rem; color: #6c757d;">
                        <strong>Uploaded:</strong> ${
                          attachment.uploaded_at || "N/A"
                        }<br>
                        <strong>Description:</strong> ${
                          attachment.description || "N/A"
                        }
                    </div>
                    <a href="${filePath}" 
                       target="_blank" 
                       style="display: inline-block; margin-top: 8px; padding: 6px 12px; background: #007bff; color: white; text-decoration: none; border-radius: 6px; font-size: 0.85rem;">
                        📥 View/Download
                    </a>
                </div>
            </div>
        `;
  } else {
    previewDiv.innerHTML = `
            <div style="display: flex; align-items: center; gap: 15px;">
                <div style="width: 100px; height: 100px; display: flex; align-items: center; justify-content: center; background: #e9ecef; border-radius: 6px; border: 2px solid #dee2e6;">
                    <span style="font-size: 2.5rem;">📄</span>
                </div>
                <div style="flex: 1;">
                    <div style="font-weight: 600; color: #495057; margin-bottom: 5px;">${fileName}</div>
                    <div style="font-size: 0.85rem; color: #6c757d;">
                        <strong>Uploaded:</strong> ${
                          attachment.uploaded_at || "N/A"
                        }<br>
                        <strong>Description:</strong> ${
                          attachment.description || "N/A"
                        }
                    </div>
                    <a href="${filePath}" 
                       target="_blank" 
                       style="display: inline-block; margin-top: 8px; padding: 6px 12px; background: #007bff; color: white; text-decoration: none; border-radius: 6px; font-size: 0.85rem;">
                        📥 View/Download
                    </a>
                </div>
            </div>
        `;
  }

  row.appendChild(previewDiv);
};


window.populateAttachmentFields = function (attachments) {
  if (!attachments || attachments.length === 0) {
    console.log("⚠️ No attachments to populate");
    return;
  }

  const populateNow = () => {
    const container = document.getElementById("attachments-container");
    if (!container) {
      return false;
    }


    container.innerHTML = "";


    attachments.forEach((attachment, index) => {
      const row = document.createElement("div");
      row.className = "attachment-row";
      row.setAttribute("data-index", index);

      populateAttachmentRow(row, attachment);
      container.appendChild(row);
    });

    console.log(`✅ Populated ${attachments.length} attachments`);
    return true;
  };


  if (populateNow()) return;


  let attempts = 0;
  const interval = setInterval(() => {
    if (populateNow() || attempts++ > 50) {
      if (attempts > 50) {
        console.error("❌ Attachments container not found after waiting");
      }
      clearInterval(interval);
    }
  }, 100);
};

window.configs = [
  {
    title: "Institutional Form (Schedule 5)",
    method: "POST",
    id: "institutional-form",
    submitAPI: "/organization/submit-organization",
    resource: "institutional",
    op: "create",
    sections0: [
      {
        title: "Organization Info",
        fields: [
          {
            type: "text",
            label: "Organization",
            name: "organization",
            required: true,
            placeholder: "Enter organization",
          },
          {
            type: "select",
            label: "Organization Type",
            name: "orgType",
            required: true,
            options: [
              {
                value: "",
                text: "Select type",
                disabled: true,
                selected: true,
              },
              { value: "PROPRIETORSHIP", text: "PROPRIETORSHIP" },
              { value: "PARTNERSHIP", text: "PARTNERSHIP" },
              { value: "PRIVATE", text: "PRIVATE" },
              { value: "PUBLIC", text: "PUBLIC" },
              { value: "NGO_INGO", text: "NGO/INGO" },
              { value: "GOVERNMENT", text: "GOVERNMENT" },
              { value: "OTHERS", text: "OTHERS" },
            ],
          },
          {
            type: "text",
            label: "Specify Organization Type",
            name: "orgTypeOther",
            required: false,
            placeholder: "Enter organization type",
            class: "org-type-other",
            hidden: true,
          },
          {
            type: "number",
            label: "Phone Number",
            name: "phoneNumber",
            required: true,
            placeholder: "Enter phone number",
          },
          {
            type: "email",
            label: "E-mail",
            name: "email",
            required: true,
            placeholder: "Enter email",
          },
          {
            type: "url",
            label: "Website(URL)",
            name: "website",
            required: false,
            placeholder: "Enter website URL",
          },
          {
            type: "number",
            label: "Post. Box No",
            name: "postBox",
            required: false,
            placeholder: "Enter post box number",
          },
          {
            type: "text",
            label: "PAN/VAT NO.",
            name: "panVatNo",
            required: true,
            placeholder: "Enter PAN/VAT number",
          },
          {
            type: "date",
            label: "Tax Clearance Up To",
            name: "taxClearance",
            required: true,
          },
        ],
      },
      {
        title: "Address",
        fields: [
          {
            type: "select",
            label: "Province",
            name: "province",
            required: true,
            options: [
              {
                value: "",
                text: "Select province",
                disabled: true,
                selected: true,
              },
              { value: "PROVINCENO1", text: "Province 1" },
              { value: "MADHESHPROVINCE", text: "Madhesh Province" },
              { value: "BAGMATIPROVINCE", text: "Bagmati Province" },
              { value: "GANDAKIPROVINCE", text: "Gandaki Province" },
              { value: "LUMBANIPROVINCE", text: "Lumbini Province" },
              { value: "KARNALIPROVINCE", text: "Karnali Province" },
              {
                value: "SUDURPASHCHIMPROVINCE",
                text: "Sudurpashchim Province",
              },
            ],
          },
          {
            type: "text",
            label: "District",
            name: "district",
            required: true,
            placeholder: "Enter district",
          },
          {
            type: "text",
            label: "VDC/Municipality",
            name: "vdcMunicipality",
            required: true,
            placeholder: "Enter VDC/Municipality",
          },
          {
            type: "text",
            label: "City",
            name: "city",
            required: true,
            placeholder: "Enter city",
          },
          {
            type: "number",
            label: "Ward No",
            name: "wardNo",
            required: true,
            placeholder: "Enter ward number",
          },
          {
            type: "text",
            label: "Issuing Office",
            name: "issuingOffice",
            required: false,
            placeholder: "Office of Company Register",
            value: "Office of Company Register",
          },
          {
            type: "date",
            label: "Issuing Date",
            name: "issuingDate",
            required: true,
            placeholder: "Select issuing date",
          },
        ],
      },
      {
        title: "Certificate Details",
        fields: [
          {
            type: "select",
            label: "Class",
            name: "certificateClass",
            required: true,
            options: [
              {
                value: "",
                text: "Select Class",
                disabled: true,
                selected: true,
              },
              { value: "2", text: "Class 2" },
              { value: "3", text: "Class 3" },
            ],
          },
          {
            type: "select",
            label: "Type",
            name: "types",
            required: true,
            options: [
              {
                value: "",
                text: "Select Type",
                disabled: true,
                selected: true,
              },
              { value: "SIGNATURE", text: "SIGNATURE" },
              { value: "ENCRYPTION", text: "ENCRYPTION" },
              { value: "BOTH", text: "BOTH" },
            ],
          },
          {
            type: "select",
            label: "Validity",
            name: "validity",
            required: true,
            options: [
              {
                value: "",
                text: "Select Validity",
                disabled: true,
                selected: true,
              },
              { value: "YEAR1", text: "1 Year" },
              { value: "YEAR2", text: "2 Years" },
            ],
          },

          {
            name: "company",
            label: "Company",
            type: "select",
            required: true,
            options: [
              {
                value: "",
                text: "Select Company",
                disabled: true,
                selected: true,
              },
              { value: "EBPS (Municipality)", text: "EBPS (Municipality)" },
              {
                value: "ECHS (Indian Embassy)",
                text: "ECHS (Indian Embassy)",
              },
              { value: "Ncell Vendor", text: "Ncell Vendor" },
              { value: "GIOMS (Government)", text: "GIOMS (Government)" },
            ],
          },

          {
            type: "text",
            label: "Applicant Name",
            name: "applicantName",
            required: true,
            placeholder: "Enter applicant name",
          },
          {
            type: "email",
            label: "E-mail",
            name: "applicantEmail",
            required: true,
            placeholder: "Enter email",
          },
          {
            type: "number",
            label: "Phone",
            name: "applicantPhone",
            required: true,
            placeholder: "Enter phone number",
          },
          {
            type: "text",
            label: "Designation",
            name: "designation",
            required: true,
            placeholder: "Enter designation",
          },
        ],
      },
      {
        title: "Attach Documents",
        fields: [
          {
            type: "attachments",
            label: "Attach Documents",
            id: "attachments-section",
            class: "form-section attachments-section",
            description:
              "Upload required documents. You can add multiple files. upto 5MB each.",
            addBtn: {
              text: "+ Add File",
              class: "btn btn-secondary",
              id: "add-attachment-btn",
            },
          },
        ],
      },
    ],
    buttons: [
      {
        type: "button",
        label: "Cancel",
        class: "btn btn-delete",
        onclick: "window.location='/'",
      },
      {
        type: "button",
        label: "Save",
        class: "btn btn-save",
        onclick: "insertData()",
      },
    ],
  },
];

window.dispatchEvent(new Event("configs-ready"));


async function updateData() {
  try {
    if (!(await waitForFunctions())) {
      throw new Error("Required functions not available");
    }

    const formData = new FormData(
      document.getElementById("institutional-form")
    );


    const saveBtn = document.querySelector(".btn-save");


    if (saveBtn) {
      saveBtn.disabled = true;
      saveBtn.textContent = "Submitting...";
    }

    try {
      const response = await ApiService.update(
        "institutional",
        recordId,
        formData
      );

      if (response.status === "success") {
        showNotification({
          type: "success",
          message: "Certificate updated successfully!",
        });

        window.location.href = "/";
      } else {
        showNotification({
          type: "error",
          message: response.message || "Update failed",
        });

        if (saveBtn) {
          saveBtn.disabled = false;
          saveBtn.textContent = "Submit Application";
        }
      }
    } catch (error) {
      console.error("Update error:", error);
      showNotification({
        type: "error",
        message: "An error occurred during update",
      });

      if (saveBtn) {
        saveBtn.disabled = false;
        saveBtn.textContent = "Submit Application";
      }
    } finally {

      const updateBtn = document.querySelector(".btn-save");
      if (updateBtn) {
        updateBtn.disabled = false;
        updateBtn.textContent = "Update";
      }
    }
  } catch (error) {
    console.error("Update error:", error);
    showNotification({
      type: "error",
      message: "An error occurred during update",
    });
  }
}


window.updateData = updateData;


document.addEventListener("DOMContentLoaded", async () => {
  const params = getUrlParameters();


  await waitForFunctions();


  if (params.renewFromOld) {
    console.log("renewFromOld detected:", params.renewFromOld);
    await fetchAndPopulateOldCertificateData(params.renewFromOld);
return;
  }


  if (params.action && params.id) {
    await fetchAndPopulateForm(params.id);


    if (window.configs && window.configs[0]) {
      if (params.action === "edit") {
window.configs[0].op = "update";
        window.configs[0].recordId = params.id;
        console.log("Edit mode: set op to update");
      } else if (params.action === "renew") {
        console.log("isRenew: true - Renew mode detected");

window.configs[0].recordId = params.id;
window.configs[0].op = "update";
        window.configs[0].isRenew = true;
        window.configs[0].renewFromId = params.id;


        if (window.configs[0].buttons) {
          window.configs[0].buttons.forEach((btn) => {
            if (btn.label === "Save") {
              btn.label = "Submit Renewal";
            }
          });
        }
      }
    }


    if (params.action === "renew") {
      const paymentStatusField = document.querySelector(
        '[name="paymentStatus"]'
      );
      const certStatusField = document.querySelector(
        '[name="certificateStatus"]'
      );

      if (paymentStatusField) {
        paymentStatusField.value = "pending";
      }
      if (certStatusField) {
        certStatusField.value = "pending";
      }


      const titleEl = document.querySelector(".form-container h2");
      if (titleEl) {
        titleEl.textContent = "🔄 Renew Institutional Certificate Application";
      }


      setTimeout(() => {
        const form = document.getElementById("institutional-form");
        if (form) {
          let isRenewField = form.querySelector('input[name="isRenew"]');
          if (!isRenewField) {
            isRenewField = document.createElement("input");
            isRenewField.type = "hidden";
            isRenewField.name = "isRenew";
            isRenewField.value = "true";
            form.appendChild(isRenewField);
            console.log("Added isRenew hidden field to institutional form");
          }
        }
      }, 1000);
    } else {
      console.log("isRenew: false - Not in renew mode");
    }
  }
});


function updateFormButtons(status) {
  const config = window.configs && window.configs[0];
  if (!config) return;


  const canEdit = status === "pending" || status === "approved";

  if (config.buttons) {
    config.buttons.forEach((btn) => {
      if (btn.label === "Save" || btn.label === "Update") {

        btn.style = canEdit ? "" : "display: none;";
      }
    });
  }


  if (!canEdit && isViewMode()) {

    const form = document.getElementById(config.id);
    if (form) {
      const inputs = form.querySelectorAll("input, select, textarea");
      inputs.forEach((input) => {
        if (input.name !== "certificateStatus") {

          input.disabled = true;
        }
      });
    }
  }
}
