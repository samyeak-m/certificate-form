document.addEventListener("DOMContentLoaded", function () {
  const container = document.querySelector(".form-container");
  container.innerHTML = "";

  let formSubmitted = false;


  function renderForm() {
    container.innerHTML = "";
    const config = Array.isArray(window.configs) ? window.configs[0] : null;
    if (!config) {
      console.warn('Form configuration not available yet.');
      return;
    }
    const form = document.createElement("form");
    form.method = config.method || "post";
    form.id = config.id;
    form.enctype = "multipart/form-data";

    form.setAttribute('novalidate', 'true');
    

    if (config.recordId) {
      const idInput = document.createElement('input');
      idInput.type = 'hidden';
      idInput.name = 'record_id';
      idInput.value = config.recordId;
      form.appendChild(idInput);
    }

    if (config.title) {
      form.insertAdjacentHTML("beforeend", `<h2>${config.title}</h2>`);
    }

    Object.keys(config).forEach((key) => {
      if (key.startsWith("sections")) {
        config[key].forEach((section, sectionIdx) => {
          if (section.title)
            form.insertAdjacentHTML("beforeend", `<h3>${section.title}</h3>`);
          let sectionHtml = `<div class="form-section">`;
          section.fields.forEach((field, idx) => {
            sectionHtml += renderField(field, key.replace("sections", "") + "_" + sectionIdx, idx);
          });
          sectionHtml += `</div>`;
          form.insertAdjacentHTML("beforeend", sectionHtml);
        });
      }
      if (key.startsWith("table")) {
        config[key].forEach((tableConfig, tableIdx) => {
          let tableHtml = `<h3>${tableConfig.title}</h3><div class="form-section">
                    <table class="table-form" id="table_form_${key}_${tableIdx}">
                        <thead>
                            <tr>`;
          tableConfig.row.forEach((field) => {
            if (field.type !== "button") {
              tableHtml += `<th>${field.label}</th>`;
            }
          });
          tableHtml += `<th>Action</th></tr>
                        </thead>
                        <tbody id="table_body_${key}_${tableIdx}">
                        </tbody>
                    </table>
                    </div>`;

          form.insertAdjacentHTML("beforeend", tableHtml);

          let addRowBtnHtml = "";
          if (tableConfig.tablebuttons && tableConfig.tablebuttons.length) {
            tableConfig.tablebuttons.forEach((btn, btnIdx) => {
              addRowBtnHtml += `<button type="button" class="${btn.class}" id="add_table_row_${key}_${tableIdx}">${btn.label}</button>`;
            });
          }
          form.insertAdjacentHTML("beforeend", addRowBtnHtml);

          setTimeout(() => addTableRow(tableConfig, `${key}_${tableIdx}`), 0);

          document.body.addEventListener("click", function (e) {
            tableConfig.tablebuttons.forEach((btn, btnIdx) => {
              if (e.target.id === `add_table_row_${key}_${tableIdx}`) {
                addTableRow(tableConfig, `${key}_${tableIdx}`);
              }
            });
          });
        });
      }
      if (key === "buttons") {
        let btnHtml = `<div class="form-actions">`;
        config.buttons.forEach((btn) => {
          btnHtml += `<button type="${btn.type}" class="${btn.class}" ${
            btn.onclick ? `onclick="${btn.onclick}"` : ""
          }>${btn.label}</button>`;
        });
        btnHtml += `</div>`;
        form.insertAdjacentHTML("beforeend", btnHtml);
      }
    });

    container.appendChild(form);
    try { window.dispatchEvent(new Event('form-rendered')); } catch (_) {}


    let attachmentIndex = 0;
    function addAttachmentRow() {
      attachmentIndex++;
      const attachmentsContainer = document.getElementById(
        "attachments-container"
      );
      if (!attachmentsContainer) return;
      const newRow = document.createElement("div");
      newRow.className = "attachment-row";
      newRow.setAttribute("data-index", attachmentIndex);


      const isInViewMode = isViewMode();
      

      if (isInViewMode) {


        newRow.innerHTML = `
          <div class="attachment-preview">
            <div style="padding: 20px; text-align: center; color: #666; background-color: #f9f9f9; border-radius: 8px; border: 1px solid #ddd;">
              Loading attachment preview...
            </div>
          </div>
        `;
      } else {

        newRow.innerHTML = `
                  <div class="form-group">
                      <label>File Upload</label>
                      <div class="drop-zone">
                          <span class="drop-zone__prompt">Drag & drop file here, or click to select</span>
                          <input type="file" name="attachments[file][${attachmentIndex}]" class="drop-zone__input" accept="image/*,application/pdf" required>
                      </div>
                  </div>
                  <div class="form-buttons">
                  <div class="form-group">
                      <label for="desc_${attachmentIndex}">File Description <span class="required-star">*</span></label>
                      <input type="text" id="desc_${attachmentIndex}" name="attachments[description][${attachmentIndex}]" class="form-control" placeholder="e.g., Citizenship (Front Side)" required>
                  </div>
                  <button type="button" class="btn btn-delete remove-attachment-btn" style="align-self: end; margin-bottom: 0.8rem;">Remove</button>
                  </div>
              `;
        const newDropZone = newRow.querySelector(".drop-zone");
        if (newDropZone) {
          initializeDropZone(newDropZone);
        }
      }
      
      attachmentsContainer.appendChild(newRow);
    }


    setTimeout(() => {
      if (document.getElementById("attachments-container")) addAttachmentRow();
    }, 0);



    if (typeof window.populateAttachmentRow !== 'function') {
      window.populateAttachmentRow = function(row, attachment) {

        console.log('populateAttachmentRow called (default):', row, attachment);
      };
    }


    if (typeof window.populateAttachmentFields !== 'function') {
      window.populateAttachmentFields = function(attachments) {

        console.log('populateAttachmentFields called (default):', attachments);
      };
    }

    document.body.addEventListener("click", function (e) {
      if (e.target.id === "add-attachment-btn") addAttachmentRow();
      if (e.target.classList.contains("remove-attachment-btn")) {
        const row = e.target.closest(".attachment-row");
        if (row && row.parentNode.children.length > 1) row.remove();
        else {
          showNotification({ type: "warning", message: "You must have at least one attachment row." });
        }
      }
    });

    document.querySelectorAll('.input-date-wrapper').forEach(wrapper => {
        wrapper.addEventListener('click', () => {
            const input = wrapper.querySelector('input[type="date"]');
            if (input) {
                try { input.showPicker(); } catch { input.focus(); }
            }
        });
    });

    if (typeof togglePassportFields === 'function') {
      togglePassportFields();
    }
  }

  function renderField(field, sectionIdx, idx) {
    let id = field.name + "_" + sectionIdx + "_" + idx;
    let required = field.required ? "required" : "";
    let requiredStar = field.required ? ' <span class="required-star">*</span>' : "";
    let hidden = field.hidden ? ' style="display: none;"' : '';


    if (field.type === "attachments") {

      const isInViewMode = isViewMode();
      const addButtonHtml = isInViewMode ? '' : `<button type="button" id="${field.addBtn.id}" class="${field.addBtn.class}">${field.addBtn.text}</button>`;
      
      return `
            <div id="${field.id}" class="${field.class || ""}">
                <p class="description">${field.description || ""}</p>
                <div id="attachments-container"></div>
                ${addButtonHtml}
            </div>`;
    } else if (field.type === "select") {
      let html = `<div class="form-group"${hidden}>
                <label for="${id}">${field.label}${requiredStar}</label>
                <select id="${id}" name="${field.name}" ${required}>`;
      field.options.forEach((opt) => {
        html += `<option value="${opt.value}"${
          opt.disabled ? " disabled" : ""
        }${opt.selected ? " selected" : ""}>${opt.text}</option>`;
      });
      html += `</select>
            </div>`;
      return html;
    } else if (field.type === "radio") {
      let html = `<div class="form-group"${hidden}>
      <label>${field.label}${requiredStar}</label>
      <div style="display: flex; gap: 1.5rem; align-items: center;">`;
      field.options.forEach((opt, i) => {
        html += `<label style="display: flex; align-items: center; gap: 0.5rem; font-weight: normal;">
                   <input type="radio" name="${field.name}" value="${opt.value}" ${required} ${
          opt.selected ? "checked" : ""
        }>
                   ${opt.text}
                 </label>`;
      });
      html += `</div></div>`;
      return html;
    } else if (field.type === "checkbox") {
      return `
            <div class="form-group"${hidden}>
                <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: normal;">
                    <input type="checkbox" id="${id}" name="${field.name}" ${required}>
                    ${field.label}
                </label>
            </div>`;
    } else if (field.type === "date") {
      return `
            <div class="form-group"${hidden}>
                <label for="${id}">${field.label}${requiredStar}</label>
                <div class="input-date-wrapper">
                    <input type="date" id="${id}" name="${field.name}" ${required} 
                           placeholder="${field.placeholder || ''}" 
                           value="${field.value || ''}" 
                           ${field.readonly ? 'readonly' : ''}>
                </div>
            </div>`;
    } else {
      let inputType = field.type;
      let inputMode = field.inputmode ? `inputmode="${field.inputmode}"` : "";
      let pattern = field.pattern ? `pattern="${field.pattern}"` : "";
      let title = field.title ? `title="${field.title}"` : "";
      let maxlength = field.maxlength ? `maxlength="${field.maxlength}"` : "";
      let dataMask = field.dataMask ? `data-mask="${field.dataMask}"` : "";
      let readonly = field.readonly ? "readonly" : "";
      let value = field.value ? `value="${field.value}"` : "";

      let additionalAttrs = "";
      if (field.type === "number") {
        additionalAttrs += ' step="1"';
        
        if (field.name === 'phoneNumber' || field.name === 'applicantPhone' || field.name === 'Phonenumber' || field.name === 'alternatePhoneNumber') {
          pattern = 'pattern="[0-9]{10}"';
          title = 'title="Please enter exactly 10 digits"';
          maxlength = 'maxlength="10"';
          inputMode = 'inputmode="numeric"';
        }
        
        if (field.name === 'postBox' || field.name === 'wardNo' || field.name === 'permanentWardNo' || field.name === 'secondaryWardNo') {
          additionalAttrs += ' min="1"';
        }
        if (field.name === 'maxTxnThreshold') {
          additionalAttrs += ' min="0" step="0.01"';
        }
      }

      return `
            <div class="form-group"${hidden}>
                <label for="${id}">${field.label}${requiredStar}</label>
                <input type="${inputType}" id="${id}" name="${field.name}" ${required} 
                       placeholder="${field.placeholder || ''}" 
                       ${inputMode} ${pattern} ${title} ${maxlength} ${dataMask} ${readonly} ${value} ${additionalAttrs}>
            </div>`;
    }
  }

  function addTableRow(tableConfig, tableKey) {
    const tbody = document.getElementById(`table_body_${tableKey}`);
    const rowCount = tbody ? tbody.children.length : 0;
    const rowId = `table_row_${tableKey}_${rowCount}`;
    let rowHtml = `<tr id="${rowId}">`;
    tableConfig.row.forEach((field, fieldIdx) => {
      if (field.type !== "button") {
        rowHtml += `<td>
                  <input type="text" name="${
                    field.name
                  }[${rowCount}]" placeholder="${
          field.placeholder || ""
        }" class="table-input">
              </td>`;
      }
    });
    rowHtml += `<td>
          <button type="button" class="btn btn-delete remove-table-row" data-tablekey="${tableKey}" data-rowid="${rowId}">${
      tableConfig.row.find((f) => f.type === "button").label
    }</button>
      </td></tr>`;
    tbody.insertAdjacentHTML("beforeend", rowHtml);
  }


  function initializeDropZone(dropZone) {
    const input = dropZone.querySelector(".drop-zone__input");
    const prompt = dropZone.querySelector(".drop-zone__prompt");

    dropZone.addEventListener("click", () => {
      input.click();
    });

    input.addEventListener("change", () => {
      if (input.files.length) {
        updateDropZoneThumbnail(dropZone, input.files[0]);
      }
    });

    dropZone.addEventListener("dragover", (e) => {
      e.preventDefault();
      dropZone.classList.add("drop-zone--over");
    });

    ["dragleave", "dragend"].forEach((type) => {
      dropZone.addEventListener(type, () => {
        dropZone.classList.remove("drop-zone--over");
      });
    });

    dropZone.addEventListener("drop", (e) => {
      e.preventDefault();
      if (e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        updateDropZoneThumbnail(dropZone, e.dataTransfer.files[0]);
      }
      dropZone.classList.remove("drop-zone--over");
    });
  }

  function updateDropZoneThumbnail(dropZone, file) {
    let thumbnailElement = dropZone.querySelector(".drop-zone__thumb");

    const promptElement = dropZone.querySelector(".drop-zone__prompt");
    if (promptElement) {
      promptElement.style.display = "none";
    }

    if (!thumbnailElement) {
      thumbnailElement = document.createElement("div");
      thumbnailElement.classList.add("drop-zone__thumb");
      dropZone.appendChild(thumbnailElement);
    }

    thumbnailElement.dataset.label = file.name;

    if (file.type.startsWith("image/")) {
      const reader = new FileReader();
      reader.readAsDataURL(file);
      reader.onload = () => {
        thumbnailElement.style.backgroundImage = `url('${reader.result}')`;
      };
    } else {
      thumbnailElement.style.backgroundImage = "none";
    }
  }


  window.initializeDropZone = initializeDropZone;

  document.body.addEventListener("click", function (e) {
    if (e.target.classList.contains("remove-table-row")) {
      const tableKey = e.target.getAttribute("data-tablekey");
      const rowId = e.target.getAttribute("data-rowid");
      const tbody = document.getElementById(`table_body_${tableKey}`);
      if (tbody.children.length > 1) {
        document.getElementById(rowId).remove();
      } else {
        const inputs = document.querySelectorAll(`#${rowId} input`);
        inputs.forEach((input) => (input.value = ""));
      }
    }
  });


  function waitForConfigs() {
    if (Array.isArray(window.configs) && window.configs[0]) {
      renderForm();
    } else {
      setTimeout(waitForConfigs, 100);
    }
  }

  window.addEventListener('configs-ready', function() {
    renderForm();
  });
  waitForConfigs();

  document.addEventListener('change', function(e) {
    if (e.target.name === 'orgType') {
      const orgTypeOtherFields = document.querySelectorAll('input[name="orgTypeOther"]');
      
      if (e.target.value === 'OTHERS') {
        orgTypeOtherFields.forEach(field => {
          field.closest('.form-group').style.display = 'block';
          field.required = true;
        });
      } else {
        orgTypeOtherFields.forEach(field => {
          field.closest('.form-group').style.display = 'none';
          field.required = false;
          field.value = '';
          field.classList.remove('invalid');
          field.removeAttribute('aria-invalid');
          const errorMsg = field.closest('.form-group').querySelector('.error-message');
          if (errorMsg) errorMsg.remove();
        });
      }
    }

    if (e.target.name === 'citizenshipType') {
      const passportFields = document.querySelectorAll('input[name="dateOfIssue"], input[name="durationOfValidity"]');
      
      if (e.target.value === 'passport') {
        console.log('Showing passport fields');
        passportFields.forEach(field => {
          console.log('Making field required:', field.name);

          field.closest('.form-group').style.display = 'block';
          field.required = true;
        });
      } else {
        passportFields.forEach(field => {
          field.closest('.form-group').style.display = 'none';
          field.required = false;
          field.value = '';
          field.classList.remove('invalid');
          field.removeAttribute('aria-invalid');
          const errorMsg = field.closest('.form-group').querySelector('.error-message');
          if (errorMsg) errorMsg.remove();
        });
      }
    }

    if (e.target.name === 'copyPermanentToSecondary') {
        const isChecked = e.target.checked;
        
        const fieldMappings = {
            'permanentProvince': 'secondaryProvince',
            'permanentDistrict': 'secondaryDistrict',
            'permanentVdcMunicipality': 'secondaryVdcMunicipality',
            'permanentCity': 'secondaryCity',
            'permanentWardNo': 'secondaryWardNo',
            'permanentPostBoxNo': 'secondaryPostBoxNo',
            'permanentContactNumber': 'secondaryContactNumber'
        };
        
        if (isChecked) {

            Object.keys(fieldMappings).forEach(permField => {
                const secField = fieldMappings[permField];
                const permInput = document.querySelector(`[name="${permField}"]`);
                const secInput = document.querySelector(`[name="${secField}"]`);
                
                if (permInput && secInput) {
                    secInput.value = permInput.value;
                    secInput.disabled = true;

                    secInput.removeAttribute('required');
                }
            });
        } else {

            Object.values(fieldMappings).forEach(secField => {
                const secInput = document.querySelector(`[name="${secField}"]`);
                if (secInput) {
                    secInput.disabled = false;
                    secInput.value = '';
                }
            });
        }
    }

    const permanentFields = ['permanentProvince', 'permanentDistrict', 'permanentVdcMunicipality', 'permanentCity', 'permanentWardNo', 'permanentPostBoxNo', 'permanentContactNumber'];
    if (permanentFields.includes(e.target.name)) {
      const copyCheckbox = document.querySelector('input[name="copyPermanentToSecondary"]');
      if (copyCheckbox && copyCheckbox.checked) {
        const fieldMappings = {
          'permanentProvince': 'secondaryProvince',
          'permanentDistrict': 'secondaryDistrict',
          'permanentVdcMunicipality': 'secondaryVdcMunicipality',
          'permanentCity': 'secondaryCity',
          'permanentWardNo': 'secondaryWardNo',
          'permanentPostBoxNo': 'secondaryPostBoxNo',
          'permanentContactNumber': 'secondaryContactNumber'
        };
        
        const secFieldName = fieldMappings[e.target.name];
        if (secFieldName) {
          const secInput = document.querySelector(`[name="${secFieldName}"]`);
          if (secInput) {
            secInput.value = e.target.value;
          }
        }
      }
    }
  });

  document.addEventListener('input', function(e) {
    if (['firstName', 'middleName', 'lastName'].includes(e.target.name)) {
      const firstName = document.querySelector('input[name="firstName"]')?.value || '';
      const middleName = document.querySelector('input[name="middleName"]')?.value || '';
      const lastName = document.querySelector('input[name="lastName"]')?.value || '';
      
      const fullName = [firstName, middleName, lastName].filter(name => name.trim()).join(' ');
      const applicantNameField = document.querySelector('input[name="applicantName"]');
      if (applicantNameField) {
        applicantNameField.value = fullName;
      }
    }
  });

  function clearValidation(form) {
    form.querySelectorAll('.error-message').forEach(el => el.remove());
    form.querySelectorAll('.invalid').forEach(el => el.classList.remove('invalid'));
    form.querySelectorAll('[aria-invalid="true"]').forEach(el => el.removeAttribute('aria-invalid'));
  }

  function showFieldError(input, msg) {
    if (!formSubmitted) return;
    
    input.classList.add('invalid');
    input.setAttribute('aria-invalid', 'true');

    if (input.type === 'file') {
      const dz = input.closest('.drop-zone');
      if (dz) dz.classList.add('invalid');
    }

    const dateWrap = input.closest('.input-date-wrapper');
    if (dateWrap) dateWrap.classList.add('invalid');

    let wrapper = input.closest('.form-group') || input.parentElement || input;
    let msgEl = wrapper.querySelector('.error-message');
    if (!msgEl) {
      msgEl = document.createElement('div');
      msgEl.className = 'error-message';
      wrapper.appendChild(msgEl);
    }
    msgEl.textContent = msg || 'Invalid value';
  }

  function validateForm(form) {
    clearValidation(form);
    const fields = Array.from(form.querySelectorAll('input, select, textarea'));

    let firstInvalid = null;
    for (const el of fields) {

      const formGroup = el.closest('.form-group');
      if (!formGroup || formGroup.style.display === 'none' || el.disabled) {
        continue;
      }

      let isValid = true;
      let customMessage = '';

      if ((el.name === 'phoneNumber' || el.name === 'applicantPhone' || el.name === 'Phonenumber' || el.name === 'alternatePhoneNumber') && el.value.trim()) {
        const phoneRegex = /^[0-9]{10}$/;
        if (!phoneRegex.test(el.value.trim())) {
          isValid = false;
          customMessage = 'Phone number must be exactly 10 digits';
        }
      }

      if (isValid && !el.checkValidity()) {
        isValid = false;
        customMessage = el.validationMessage;
      }

      if (isValid) {
        if (el.type === 'number' && el.value.trim()) {
          const numValue = parseFloat(el.value.trim());
          if (isNaN(numValue)) {
            isValid = false;
            customMessage = 'Please enter a valid number';
          }
        }

        if (el.type === 'email' && el.value.trim()) {
          const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
          if (!emailRegex.test(el.value.trim())) {
            isValid = false;
            customMessage = 'Please enter a valid email address';
          }
        }

        if (el.type === 'date' && el.value) {
          const inputDate = new Date(el.value);
          const today = new Date();
          today.setHours(0, 0, 0, 0);

          if (el.name === 'issuingDate' && inputDate > today) {
            isValid = false;
            customMessage = 'Issuing date must be today or earlier';
          } else if (el.name === 'taxClearance' && inputDate < today) {
            isValid = false;
            customMessage = 'Tax clearance date must be in the future';
          }
        }

        const orgTypeSelect = form.querySelector('select[name="orgType"]');
        if (el.name === 'orgTypeOther' && orgTypeSelect && orgTypeSelect.value === 'OTHERS') {
          if (!el.value.trim()) {
            isValid = false;
            customMessage = 'Please specify the organization type';
          }
        }
      }

      if (!isValid) {
        if (!firstInvalid) firstInvalid = el;
        showFieldError(el, customMessage || 'Invalid value');
      }
    }

    if (firstInvalid) {
      showNotification({ type: 'error', message: 'Please fix the highlighted fields.' });
      try { firstInvalid.focus({ preventScroll: true }); } catch {}
      firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return false;
    }
    return true;
  }

  window.insertData = async function () {
    formSubmitted = true;
    
    const config = configs[0];
    const form = document.getElementById(config.id);
    if (!form) {
        showNotification({ type: 'error', message: 'Form not found' });
        return;
    }

    const saveBtn = document.querySelector(".btn-save");
    if (!validateForm(form)) {
        return;
    }


    if (saveBtn) {
        saveBtn.disabled = true;
        saveBtn.textContent = 'Submitting...';
    }

    try {
        const formData = new FormData(form);


        const copyCheckbox = form.querySelector('input[name="copyPermanentToSecondary"]');
        if (copyCheckbox && copyCheckbox.checked) {
            const fieldMappings = {
                'permanentProvince': 'secondaryProvince',
                'permanentDistrict': 'secondaryDistrict',
                'permanentVdcMunicipality': 'secondaryVdcMunicipality',
                'permanentCity': 'secondaryCity',
                'permanentWardNo': 'secondaryWardNo',
                'permanentPostBoxNo': 'secondaryPostBoxNo',
                'permanentContactNumber': 'secondaryContactNumber'
            };

            Object.keys(fieldMappings).forEach(permField => {
                const secField = fieldMappings[permField];
                const permInput = form.querySelector(`[name="${permField}"]`);
                const secInput = form.querySelector(`[name="${secField}"]`);
                
                if (permInput && secInput) {
                    secInput.value = permInput.value;
                    secInput.disabled = true;

                    secInput.removeAttribute('required');
                }
            });
        }

        Array.from(formData.keys()).forEach((k) => {
            const v = formData.get(k);
            if (v instanceof File) {
                if (!v.name) formData.delete(k);
            } else if (String(v).trim() === "") {
                formData.delete(k);
            }
        });

        const idType = (form.querySelector('input[name="citizenshipType"]:checked')?.value || 'citizenship').toLowerCase();
        if (idType !== 'passport') {
            formData.delete('dateOfIssueAD');
            formData.delete('passportValidity');
        }


        const resource = config.resource || 'individual';
        const op = (config.op || 'create').toLowerCase();
        const id = config.recordId || null;

        let response;
        if (op === 'create') {
            response = await ApiService.create(resource, formData);
        } else if (op === 'update') {
            response = await ApiService.update(resource, id, formData);
        }

        if (response.status === 'success') {
            showNotification({ type: 'success', message: 'Application submitted successfully!' });

            window.location.href = '/';
        } else {
            showNotification({ type: 'error', message: response.message || 'Submission failed' });

            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.textContent = 'Submit Application';
            }
        }
    } catch (e) {
        console.error('Submission error:', e);
        showNotification({ type: 'error', message: 'An error occurred during submission' });

        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Submit Application';
        }
    }
  };


  async function ensureApiService() {
    let attempts = 0;
    while (!window.ApiService && attempts < 50) {
      await new Promise(resolve => setTimeout(resolve, 100));
      attempts++;
    }
    if (!window.ApiService) {
      throw new Error("API service failed to load");
    }
  }


  window.ensureApiService = ensureApiService;
});
