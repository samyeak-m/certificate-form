
function getUrlParameters() {
    const params = new URLSearchParams(window.location.search);
    return {
        action: params.get('action'),
        id: params.get('id'),
        renew: params.get('renew') === 'true',
        renewFromOld: params.get('renew_from_old')
    };
}


async function fetchAndPopulateOldCertificateData(oldCertId) {
    try {
        if (!await waitForFunctions()) {
            throw new Error('Required functions not available');
        }

        console.log('Fetching old certificate data for ID:', oldCertId);
        const response = await ApiService.get('oldcertificate', oldCertId);

        if (response.status === 'success' && response.data) {
            await waitForFormRender();
            populateFormWithOldCertificateData(response.data);
        } else {
            throw new Error(response.message || 'Failed to fetch old certificate data');
        }
    } catch (error) {
        console.error('Error fetching old certificate:', error);
        window.showNotification({
            type: 'error',
            message: 'Failed to load old certificate data: ' + error.message
        });
    }
}


function populateFormWithOldCertificateData(oldCert) {
    console.log('Populating form with old certificate data:', oldCert);
    
    const fieldMap = {
        'email': oldCert.email || '',
        'certificateClass': oldCert.certificate_class || '',
        'certificateType': oldCert.certificate_type || 'individual',
    };
    

    for (const [fieldName, value] of Object.entries(fieldMap)) {
        const input = document.querySelector(`[name="${fieldName}"]`);
        if (input && value) {
            input.value = value;
        }
    }
    

    const typesSelect = document.querySelector(`[name="types"]`);
    if (typesSelect && oldCert.certificate_type) {
        const typeValue = oldCert.certificate_type === 'individual' ? 'SIGNATURE' : 
                          oldCert.certificate_type === 'institutional' ? 'BOTH' : 'SIGNATURE';
        typesSelect.value = typeValue;
    }
    

    const validitySelect = document.querySelector(`[name="validity"]`);
    if (validitySelect && oldCert.expiry_date) {

        validitySelect.value = 'YEAR1';
    }
    

    const titleEl = document.querySelector('.form-container h2');
    if (titleEl) {
        titleEl.textContent = '🔄 Renew Old Individual Certificate';
    }
    

    setTimeout(() => {
        const form = document.getElementById('individual-form');
        if (form) {
            let oldCertField = form.querySelector('input[name="oldCertificateId"]');
            if (!oldCertField) {
                oldCertField = document.createElement('input');
                oldCertField.type = 'hidden';
                oldCertField.name = 'oldCertificateId';
                oldCertField.value = oldCert.id;
                form.appendChild(oldCertField);
                console.log('Added oldCertificateId hidden field to form');
            }
        }
    }, 1000);
    
    console.log('✓ Form populated with old certificate data');
}


function isViewMode() {
    const params = getUrlParameters();
return params.action === 'view';
}


function isEditMode() {
    const params = getUrlParameters();
    return params.action === 'edit';
}


function isRenewMode() {
    const params = getUrlParameters();
    return params.action === 'renew';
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

    if (params.action === 'view') {

        config.readOnly = true;
        config.hideSubmit = true;
        config.title = 'View Individual Certificate Application';
    } else if (params.action === 'edit') {

        config.readOnly = false;
        config.hideSubmit = false;
        config.isEdit = true;
        config.recordId = params.id;
config.op = 'update';
        config.title = 'Edit Individual Certificate Application';
    } else if (params.action === 'renew') {

        config.readOnly = false;
        config.hideSubmit = false;
        config.isRenew = true;
config.renewFromId = params.id;
        config.title = 'Renew Individual Certificate Application';

        config.submitText = 'Submit Renewal Application';
    }

    return config;
}


function waitForFormRender() {
    return new Promise((resolve) => {
        const checkForm = setInterval(() => {
            const form = document.querySelector('form');
            if (form && form.children.length > 0) {
                clearInterval(checkForm);
                resolve(true);
            }
        }, 100);
        
        setTimeout(() => {
            clearInterval(checkForm);
            resolve(false);
        }, 10000);
    });
}




async function waitForFunctions() {
    let attempts = 0;
    while ((!window.ensureApiService || !window.showNotification) && attempts < 50) {
        await new Promise(resolve => setTimeout(resolve, 100));
        attempts++;
    }
    
    if (!window.ensureApiService || !window.showNotification) {
        console.error('Required functions not available');
        return false;
    }
    
    return true;
}



async function fetchAndPopulateForm(recordId) {
    try {
        if (!await waitForFunctions()) {
            throw new Error('Required functions not available');
        }

        const response = await ApiService.get('individual', recordId);

        if (response.status === 'success' && response.data) {
            await waitForFormRender();
            populateFormFields(response.data);
        } else {
            throw new Error(response.message || 'Failed to fetch data');
        }
    } catch (error) {
        console.error('Error fetching certificate:', error);
        window.showNotification({
            type: 'error',
            message: 'Failed to load certificate: ' + error.message
        });
    }
}


function populateFormFields(data) {
    const fieldMap = {
        'firstName': data.first_name,
        'middleName': data.middle_name,
        'lastName': data.last_name,
        'email': data.email,
        'phonenumber': data.phone_number,
        'alternatePhoneNumber': data.alternate_phone_number,
        'dobAD': data.dob_ad,
        'dobBS': data.dob_bs,
        'sex': data.gender,
        'citizenshipPassportNo': data.citizenship_passport_no,
        'issuingOffice': data.issuing_office,
        'dateOfIssue': data.date_of_issue,
        'durationOfValidity': data.duration_of_validity,
        'permanentProvince': data.perm_province,
        'permanentDistrict': data.perm_district,
        'permanentVdcMunicipality': data.perm_vdc_municipality,
        'permanentCity': data.perm_city,
        'permanentWardNo': data.perm_ward_no,
        'permanentPostBoxNo': data.perm_post_box_no,
        'permanentContactNumber': data.perm_contact_number,
        'secondaryProvince': data.sec_province,
        'secondaryDistrict': data.sec_district,
        'secondaryVdcMunicipality': data.sec_vdc_municipality,
        'secondaryCity': data.sec_city,
        'secondaryWardNo': data.sec_ward_no,
        'secondaryPostBoxNo': data.sec_post_box_no,
        'secondaryContactNumber': data.sec_contact_number,
        'certificateClass': data.certificate_class,
        'types': data.certificate_types,
        'validity': data.certificate_validity,
        'maxTxnThreshold': data.max_txn_threshold,
        'applicantName': data.applicant_name,
    };
    
    for (const [fieldName, value] of Object.entries(fieldMap)) {
        const input = document.querySelector(`[name="${fieldName}"]`);
        if (input && value !== null && value !== undefined) {
            input.value = value;

            if (isViewMode() && !isEditMode()) {
                input.disabled = true;
            }
        }
    }
    
    const citizenshipType = document.querySelector(`input[name="citizenshipType"][value="${data.citizenship_type || 'citizenship'}"]`);
    if (citizenshipType) {
        citizenshipType.checked = true;

        if (isViewMode() && !isEditMode()) {
            citizenshipType.disabled = true;
        }
    }


    const passportFields = document.querySelectorAll('input[name="dateOfIssue"], input[name="durationOfValidity"]');
    if (data.citizenship_type === 'passport') {
        passportFields.forEach(field => {
            field.closest('.form-group').style.display = 'block';
            field.required = true;

            if (isViewMode() && !isEditMode()) {
                field.disabled = true;
            }
        });
    } else {
        passportFields.forEach(field => {
            field.closest('.form-group').style.display = 'none';
            field.required = false;
            field.value = '';
        });
    }


    const setSexField = () => {
        const genderValue = (data.gender || '').toLowerCase();
        const sexRadios = document.querySelectorAll(`input[name="sex"]`);

        if (sexRadios.length > 0) {
            const matchingRadio = Array.from(sexRadios).find(radio => radio.value.toLowerCase() === genderValue);
            if (matchingRadio) {
                matchingRadio.checked = true;

                if (isViewMode() && !isEditMode()) {
                    matchingRadio.disabled = true;
                }
                return;
            } else {
                console.log('No matching radio found for value:', genderValue);
                console.log('Available values:', Array.from(sexRadios).map(r => r.value));
            }
        } else {
            console.log('Sex radios not found, retrying...');
        }
    };
    setSexField();


    if (data.certificate_status) {
        updateFormButtons(data.certificate_status);
    }
    
    if (data.attachments_json) {
        try {
            const attachments = JSON.parse(data.attachments_json);
            populateAttachmentFields(attachments);
        } catch (e) {
            console.error('Failed to parse attachments:', e);
        }
    }
}




window.populateAttachmentRow = function(row, attachment) {
    
    const filePath = attachment.file || '';
    const fileName = attachment.original_name || filePath.split('/').pop();
    const isImage = /\.(jpg|jpeg|png|gif)$/i.test(fileName);
    

    row.innerHTML = '';
    

    const previewDiv = document.createElement('div');
    previewDiv.className = 'attachment-preview';
    previewDiv.style.cssText = 'margin-top: 10px; padding: 15px; background: #f8f9fa; border-radius: 8px; border: 1px solid #dee2e6; width: 100%;';
    
    if (isImage) {
        previewDiv.innerHTML = `
            <div style="display: flex; align-items: center; gap: 15px;">
                <img src="${filePath}"
                     alt="${fileName}"
                     style="max-width: 150px; max-height: 150px; object-fit: cover; border-radius: 6px; border: 2px solid #dee2e6;"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                <div style="display: none; padding: 20px; background: #fff3cd; border-radius: 6px;">
                    <strong>⚠️ Image not found</strong><br>
                    <small style="color: #856404;">${filePath}</small>
                </div>
                <div style="flex: 1;">
                    <div style="font-weight: 600; color: #495057; margin-bottom: 5px;">${fileName}</div>
                    <div style="font-size: 0.85rem; color: #6c757d;">
                        <strong>Uploaded:</strong> ${attachment.uploaded_at || 'N/A'}<br>
                        <strong>Description:</strong> ${attachment.description || 'N/A'}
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
                        <strong>Uploaded:</strong> ${attachment.uploaded_at || 'N/A'}<br>
                        <strong>Description:</strong> ${attachment.description || 'N/A'}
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
}


window.populateAttachmentFields = function(attachments) {
    
    if (!attachments || attachments.length === 0) {
        console.log('⚠️ No attachments to populate');
        return;
    }
    
    const container = document.getElementById('attachments-container');
    if (!container) {
        console.error('❌ Attachments container not found');
        return;
    }
    

    container.innerHTML = '';
    

    attachments.forEach((attachment, index) => {
        
        const row = document.createElement('div');
        row.className = 'attachment-row';
        row.setAttribute('data-index', index);
        
        populateAttachmentRow(row, attachment);
        container.appendChild(row);
    });
    
}



async function updateData() {
    try {
        if (!await waitForFunctions()) {
            throw new Error('Required functions not available');
        }

        const formData = new FormData(document.getElementById('individual-form'));


        const updateBtn = document.querySelector('.btn-save');
        if (updateBtn) {
            updateBtn.disabled = true;
            updateBtn.textContent = 'Updating...';
        }

        const recordId = getCertificateId();
        const response = await ApiService.update('individual', recordId, formData);
        
        if (response.status === 'success') {
            showNotification({ type: 'success', message: 'Certificate updated successfully!' });

            window.location.href = '/';
        } else {
            showNotification({ type: 'error', message: response.message || 'Update failed' });

            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.textContent = 'Submit Application';
            }
        }
    } catch (error) {
        console.error('Update error:', error);
        showNotification({ type: 'error', message: 'An error occurred during update' });

        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Submit Application';
        }
    } finally {

        const updateBtn = document.querySelector('.btn-save');
        if (updateBtn) {
            updateBtn.disabled = false;
            updateBtn.textContent = 'Update';
        }
    }
}


window.updateData = updateData;


document.addEventListener('DOMContentLoaded', async () => {
    const params = getUrlParameters();
    

    await waitForFunctions();
    

    if (params.renewFromOld) {
        console.log('renewFromOld detected:', params.renewFromOld);
        await fetchAndPopulateOldCertificateData(params.renewFromOld);
return;
    }
    

    if (params.action && params.id) {

        if (params.action === 'edit' && window.configs && window.configs[0]) {
            window.configs[0].recordId = params.id;
window.configs[0].op = 'update';
            console.log('Edit mode detected - setting op to update');
        }

        await fetchAndPopulateForm(params.id);


        if (params.action === 'renew') {
            console.log('isRenew: true - Renew mode detected');

            if (window.configs && window.configs[0]) {
window.configs[0].recordId = params.id;
window.configs[0].op = 'update';
                window.configs[0].isRenew = true;
                window.configs[0].renewFromId = params.id;


                if (window.configs[0].buttons) {
                    window.configs[0].buttons.forEach(btn => {
                        if (btn.label === 'Save') {
                            btn.label = 'Submit Renewal';
                        }
                    });
                }
            }


            const paymentStatusField = document.querySelector('[name="paymentStatus"]');
            const certStatusField = document.querySelector('[name="certificateStatus"]');

            if (paymentStatusField) {
                paymentStatusField.value = 'pending';
            }
            if (certStatusField) {
                certStatusField.value = 'pending';
            }


            const titleEl = document.querySelector('.form-container h2');
            if (titleEl) {
                titleEl.textContent = '🔄 Renew Individual Certificate Application';
            }


            setTimeout(() => {
                const form = document.getElementById('individual-form');
                if (form) {
                    let isRenewField = form.querySelector('input[name="isRenew"]');
                    if (!isRenewField) {
                        isRenewField = document.createElement('input');
                        isRenewField.type = 'hidden';
                        isRenewField.name = 'isRenew';
                        isRenewField.value = 'true';
                        form.appendChild(isRenewField);
                        console.log('Added isRenew hidden field to form');
                    }
                }
            }, 1000);
        } else {
            console.log('isRenew: false - Not in renew mode');
        }
    }
});
window.configs = [
  {
    title: "Individual Form (Schedule 5)",
    method: "POST",
    id: "individual-form",
    submitAPI: "/individual/submit-individual",
    resource: "individual",
    op: "create",
    sections0: [
      {
        title: "Personal Info",
        fields: [
          {
            type: "text",
            label: "First Name",
            name: "firstName",
            required: true,
            placeholder: "Enter first name",
          },
          {
            type: "text",
            label: "Middle Name",
            name: "middleName",
            required: false,
            placeholder: "Enter middle name",
          },
          {
            type: "text",
            label: "Last Name",
            name: "lastName",
            required: true,
            placeholder: "Enter last name",
          },
          {
            type: "email",
            label: "Email",
            name: "email",
            required: true,
            placeholder: "Enter email",
          },
          {
            type: "radio",
            label: "Sex",
            name: "sex",
            required: true,
            options: [
              { value: "male", text: "Male" },
              { value: "female", text: "Female" },
              { value: "other", text: "Other" },
            ],
          },
          {
            type: "date",
            label: "Date of Birth (AD)",
            name: "dobAD",
            required: true,
          },
          {
            type: "text",
            label: "Date of Birth (BS)",
            name: "dobBS",
            required: true,
            placeholder: "DD/MM/YYYY",
            inputmode: "numeric",
            dataMask: "date-slash",
            pattern: "^(0[1-9]|[12][0-9]|3[01])/((0[1-9])|(1[0-2]))/\\d{4}$",
            title:
              "Format: DD/MM/YYYY. Day: 01-31, Month: 01-12, Year: 4 digits",
            maxlength: 10,
          },
          {
            type: "text",
            label: "Applicant Name",
            name: "applicantName",
            required: true,
            placeholder: "Auto-filled from names",
            readonly: true,
          },
          {
            type: "number",
            label: "Phone number",
            name: "phonenumber",
            required: true,
            placeholder: "Enter phone number",
          },
          {
            type: "number",
            label: "Alternate Phone number",
            name: "alternatePhoneNumber",
            required: false,
            placeholder: "Enter alternate phone number",
          },
          {
            type: "text",
            label: "Issuing Office",
            name: "issuingOffice",
            required: true,
            placeholder: "Office of Company Register",
            value: "Office of Company Register",
          },
        ],
      },
      {
        title: "Document Info",
        fields: [
          {
            type: "radio",
            label: "ID Type",
            name: "citizenshipType",
            required: true,
            options: [
              { value: "citizenship", text: "Citizenship", selected: true },
              { value: "passport", text: "Passport" }
            ]
          },
          {
            type: "number",
            label: "Citizenship/Passport No",
            name: "citizenshipPassportNo",
            required: true,
            placeholder: "Enter citizenship/passport no",
          },
          {
            type: "date",
            label: "Date of Issue (AD)",
            name: "dateOfIssue",
            required: false,
            class: "passport-only",
            hidden: true,
          },
          {
            type: "text",
            label: "Duration of Validity",
            name: "durationOfValidity",
            required: false,
            placeholder: "e.g., 5 years",
            class: "passport-only",
            hidden: true,
          },
        ],
      },
      {
        title: "Permanent Address",
        fields: [
          {
            type: "select",
            label: "Province",
            name: "permanentProvince",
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
            name: "permanentDistrict",
            required: true,
            placeholder: "Enter district",
          },
          {
            type: "text",
            label: "VDC/Municipality",
            name: "permanentVdcMunicipality",
            required: true,
            placeholder: "Enter VDC/Municipality",
          },
          {
            type: "text",
            label: "City",
            name: "permanentCity",
            required: true,
            placeholder: "Enter city",
          },
          {
            type: "number",
            label: "Ward No",
            name: "permanentWardNo",
            required: true,
            placeholder: "Enter ward number",
          },
          {
            type: "text",
            label: "Post Box No",
            name: "permanentPostBoxNo",
            required: false,
            placeholder: "Enter post box number",
          },
          {
            type: "text",
            label: "Contact Number",
            name: "permanentContactNumber",
            required: false,
            placeholder: "Enter contact number",
          },
        ],
      },
      {
        title: "",
        fields: [
          {
            type: "checkbox",
            label: "Same as Permanent Address",
            name: "copyPermanentToSecondary",
            required: false,
          },
        ],
      },
      {
        title: "Secondary Address",
        fields: [
          {
            type: "select",
            label: "Province",
            name: "secondaryProvince",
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
            name: "secondaryDistrict",
            required: true,
            placeholder: "Enter district",
          },
          {
            type: "text",
            label: "VDC/Municipality",
            name: "secondaryVdcMunicipality",
            required: true,
            placeholder: "Enter VDC/Municipality",
          },
          {
            type: "text",
            label: "City",
            name: "secondaryCity",
            required: true,
            placeholder: "Enter city",
          },
          {
            type: "text",
            label: "Ward No",
            name: "secondaryWardNo",
            required: true,
            placeholder: "Enter ward number",
          },
          {
            type: "text",
            label: "Post Box No",
            name: "secondaryPostBoxNo",
            required: false,
            placeholder: "Enter post box number",
          },
          {
            type: "text",
            label: "Contact Number",
            name: "secondaryContactNumber",
            required: false,
            placeholder: "Enter contact number",
          },
        ],
      },
      {
        title: "Documents",
        fields: [
          {
            type: "attachments",
            label: "Attach Documents",
            id: "attachments-section",
            class: "form-section attachments-section",
            description:
              "Upload required documents. You can add multiple files. Up to 5MB each.",
            addBtn: {
              text: "+ Add File",
              class: "btn btn-secondary",
              id: "add-attachment-btn",
            },
          },
        ],
      },
      {
        title: "Certificate Details",
        fields: [
          {
            type: "select",
            label: "Certificate Class",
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
            label: "Types",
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
        ],
      },
      {
        title: "Maximum Threshold",
        fields: [
          {
            type: "number",
            label: "Maximum threshold of each transaction (NPR)",
            name: "maxTxnThreshold",
            required: false,
            placeholder: "e.g., 100000",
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


try { window.dispatchEvent(new Event('configs-ready')); } catch (e) { }


if (typeof window.configs !== 'undefined' && window.configs.length > 0) {
  initializeViewMode(window.configs[0]);
}


function updateFormButtons(status) {
  const config = window.configs && window.configs[0];
  if (!config) return;


  const canEdit = status === 'pending' || status === 'approved';

  if (config.buttons) {
    config.buttons.forEach(btn => {
      if (btn.label === 'Save' || btn.label === 'Update') {

        btn.style = canEdit ? '' : 'display: none;';
      }
    });
  }


  if (!canEdit && isViewMode()) {

    const form = document.getElementById(config.id);
    if (form) {
      const inputs = form.querySelectorAll('input, select, textarea');
      inputs.forEach(input => {
if (input.name !== 'certificateStatus') {
          input.disabled = true;
        }
      });
    }
  }
}
