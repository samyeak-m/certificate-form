(function () {
    const dynamicTableHead = document.getElementById("dynamic-table-head");
    const dynamicTableBody = document.getElementById("dynamic-table-body");

    let originalData = [];
    let currentData = [];
    let currentSort = { col: null, order: 'default' };
    let paginationConfig = null;

    let isResizing = false;

    function renderDynamicTable(dataArray, columnConfig, options = {}) {
        if (!dynamicTableHead || !dynamicTableBody) {
            console.error("Dynamic table head or body not found!");
            return;
        }

        if (!columnConfig || columnConfig.length === 0) {
            console.error("No column configuration provided.");
            dynamicTableBody.innerHTML = `<tr><td colspan="1" style="text-align:center; padding: 20px;">Table configuration error.</td></tr>`;
            return;
        }


        paginationConfig = options.pagination ? options : null;

        originalData = dataArray.map((item, idx) => ({ item, idx }));
        currentData = [...originalData];

        dynamicTableHead.innerHTML = "";
        dynamicTableBody.innerHTML = "";

        const headerRow = document.createElement("tr");
        columnConfig.forEach((col, index) => {
            const th = document.createElement("th");
            th.style.position = 'relative';

            if (col.sortable) {
                th.classList.add('sortable');
                th.innerHTML = `${col.header} <span class="sort-indicator">⇄</span>`;
            } else {
                th.textContent = col.header;
            }

            if (col.resizable) {
                const resizer = document.createElement("span");
                resizer.classList.add("resize-handle");
                resizer.title = "Resize column";
                resizer.innerHTML = "⋮";
                th.appendChild(resizer);
            }

            headerRow.appendChild(th);
        });
        dynamicTableHead.appendChild(headerRow);

        if (dataArray.length === 0) {
            dynamicTableBody.innerHTML = `<tr><td colspan="${columnConfig.length}" style="text-align:center; padding: 20px;">No data available.</td></tr>`;
        } else {
            dataArray.forEach((item, idx) => {
                const row = document.createElement("tr");
                columnConfig.forEach((col) => {
                    const td = document.createElement("td");
                    const cellValue = col.dataKey ? item[col.dataKey] : null;

                    if (col.renderCell) {

                        const globalIdx = paginationConfig ? (paginationConfig.startIndex || 0) + idx : idx;
                        td.innerHTML = col.renderCell(item, cellValue, idx, globalIdx);
                    } else {
                        td.textContent = cellValue || "-";
                    }
                    row.appendChild(td);
                });
                dynamicTableBody.appendChild(row);
            });
        }

        attachSorting(columnConfig);
        attachResizing(columnConfig);
    }

    function attachSorting(columnConfig) {
        const headers = dynamicTableHead.querySelectorAll('th');

        headers.forEach((th, idx) => {
            if (columnConfig[idx].sortable) {
                th.addEventListener('click', (e) => {
                    if (e.target.classList.contains('resize-handle') || isResizing) {
                        return;
                    }


                    if (paginationConfig) {

                        const sortEvent = new CustomEvent('tableSortRequested', {
                            detail: {
                                columnIndex: idx,
                                columnConfig: columnConfig[idx],
                                currentSort: currentSort
                            }
                        });
                        document.dispatchEvent(sortEvent);
                        return;
                    }


                    if (currentSort.col === idx && currentSort.order === 'asc') {
currentSort = { col: null, order: 'default' };
                        renderBody(originalData.map(o => o.item), columnConfig);
                    } else {
                        currentSort = { col: idx, order: 'asc' };
                        sortTable(idx, columnConfig);
                    }
                    updateSortIndicators();
                });
            }
        });
    }

    function attachResizing(columnConfig) {
        const headers = dynamicTableHead.querySelectorAll('th');
        let startX, startWidth, resizingTh, resizingIndex;

        headers.forEach((th, index) => {
            if (columnConfig[index].resizable) {
                const resizer = th.querySelector('.resize-handle');
                if (resizer) {
                    resizer.addEventListener('mousedown', (e) => {
                        e.stopPropagation();
                        isResizing = false;
                        resizingTh = th;
                        resizingIndex = index;
                        startX = e.pageX;
                        startWidth = th.offsetWidth;
                        document.body.style.cursor = 'col-resize';
                        document.addEventListener('mousemove', resize);
                        document.addEventListener('mouseup', stopResize);
                    });
                }
            }
        });

        function resize(e) {
            if (resizingTh) {
                isResizing = true;
                const diff = e.pageX - startX;
                const newWidth = Math.max(50, startWidth + diff);
                resizingTh.style.width = newWidth + 'px';

                dynamicTableBody.querySelectorAll('tr').forEach(row => {
                    const cells = row.querySelectorAll('td');
                    if (cells[resizingIndex]) cells[resizingIndex].style.width = newWidth + 'px';
                });
            }
        }

        function stopResize() {
            document.body.style.cursor = '';
            document.removeEventListener('mousemove', resize);
            document.removeEventListener('mouseup', stopResize);
            setTimeout(() => { isResizing = false; }, 0);
            resizingTh = null;
        }
    }

    function sortTable(colIdx, columnConfig) {
        const key = columnConfig[colIdx].dataKey;

        currentData.sort((aObj, bObj) => {
            let A = aObj.item[key] || '';
            let B = bObj.item[key] || '';

            let dateA = Date.parse(A);
            let dateB = Date.parse(B);
            if (!isNaN(dateA) && !isNaN(dateB)) {
                return dateA - dateB || aObj.idx - bObj.idx;
            }

            let numA = parseFloat(A.replace(/[^\d.-]/g, ''));
            let numB = parseFloat(B.replace(/[^\d.-]/g, ''));
            if (!isNaN(numA) && !isNaN(numB)) {
                return numA - numB || aObj.idx - bObj.idx;
            }

            let comp = A.localeCompare(B);
            return comp !== 0 ? comp : aObj.idx - bObj.idx;
        });

        renderBody(currentData.map(o => o.item), columnConfig);
    }

    function renderBody(dataArray, columnConfig) {
        dynamicTableBody.innerHTML = "";
        dataArray.forEach((item, idx) => {
            const row = document.createElement("tr");
            columnConfig.forEach((col) => {
                const td = document.createElement("td");
                const cellValue = col.dataKey ? item[col.dataKey] : null;

                if (col.renderCell) {
                    const globalIdx = paginationConfig ? (paginationConfig.startIndex || 0) + idx : idx;
                    td.innerHTML = col.renderCell(item, cellValue, idx, globalIdx);
                } else {
                    td.textContent = cellValue || "-";
                }
                row.appendChild(td);
            });
            dynamicTableBody.appendChild(row);
        });
    }

    function updateSortIndicators() {
        const headers = dynamicTableHead.querySelectorAll('th');
        headers.forEach((th, idx) => {
            const indicator = th.querySelector('.sort-indicator');
            if (indicator) {
                if (currentSort.col === idx && currentSort.order === 'asc') {
                    indicator.textContent = '▼';
                } else {
                    indicator.textContent = '⇄';
                }
            }
        });
    }


    function createPaginationConfig(options = {}) {
        return {
            enabled: options.enabled !== false,
            itemsPerPage: options.itemsPerPage || 20,
            currentPage: options.currentPage || 1,
            showInfo: options.showInfo !== false,
            showControls: options.showControls !== false,
            maxVisiblePages: options.maxVisiblePages || 5
        };
    }

    function generatePaginationHTML(currentPage, totalPages, onPageChange) {
        if (totalPages <= 1) return '';

        const maxVisible = 5;
        let startPage = Math.max(1, currentPage - Math.floor(maxVisible / 2));
        let endPage = Math.min(totalPages, startPage + maxVisible - 1);

        if (endPage - startPage + 1 < maxVisible) {
            startPage = Math.max(1, endPage - maxVisible + 1);
        }

        let html = '';


        html += `<button class="pagination-btn" onclick="${onPageChange}(${currentPage - 1})" ${currentPage <= 1 ? 'disabled' : ''}>‹ Previous</button>`;


        if (startPage > 1) {
            html += `<button class="pagination-btn" onclick="${onPageChange}(1)">1</button>`;
            if (startPage > 2) {
                html += `<span style="padding: 8px; color: #6c757d;">...</span>`;
            }
        }


        for (let i = startPage; i <= endPage; i++) {
            html += `<button class="pagination-btn ${i === currentPage ? 'active' : ''}" onclick="${onPageChange}(${i})">${i}</button>`;
        }


        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                html += `<span style="padding: 8px; color: #6c757d;">...</span>`;
            }
            html += `<button class="pagination-btn" onclick="${onPageChange}(${totalPages})">${totalPages}</button>`;
        }


        html += `<button class="pagination-btn" onclick="${onPageChange}(${currentPage + 1})" ${currentPage >= totalPages ? 'disabled' : ''}>Next ›</button>`;

        return html;
    }


    window.DynamicTableRenderer = {
        render: renderDynamicTable,
        createPaginationConfig: createPaginationConfig,
        generatePaginationHTML: generatePaginationHTML,
        updateSortIndicators: updateSortIndicators
    };


    window.PaginationRenderer = {
        render: function(containerId, currentPage, totalPages, totalItems, itemsPerPage, onPageChange) {
            const container = document.getElementById(containerId);
            if (!container) return;

            const startItem = (currentPage - 1) * itemsPerPage + 1;
            const endItem = Math.min(currentPage * itemsPerPage, totalItems);

            container.innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div style="color: #666; font-size: 14px;">
                        Showing ${startItem} - ${endItem} of ${totalItems} entries
                    </div>
                    <div style="display: flex; gap: 5px;">
                        ${generatePaginationHTML(currentPage, totalPages, onPageChange)}
                    </div>
                </div>
            `;
        }
    };
})();