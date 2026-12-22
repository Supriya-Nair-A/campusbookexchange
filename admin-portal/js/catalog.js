let currentOptionFilter = 'all';

function switchCatalogOption(optionType, buttonElement) {
    currentOptionFilter = optionType || 'all';

    document.querySelectorAll('.option-pill-btn').forEach(btn => {
        btn.classList.remove('active');
    });

    if (buttonElement) {
        buttonElement.classList.add('active');
    } else {
        const targetBtn = document.getElementById(
            optionType === 'sell' ? 'tabOptSell' : (optionType === 'request' ? 'tabOptReq' : 'tabOptAll')
        );
        if (targetBtn) targetBtn.classList.add('active');
    }

    applyCatalogFilters();
}

function applyCatalogFilters() {
    const deptSelect = document.getElementById('deptFilterSelect');
    const selectedDept = deptSelect ? deptSelect.value.trim().toLowerCase() : 'all';

    const searchInput = document.getElementById('tableSearchInput');
    const query = searchInput ? searchInput.value.trim().toLowerCase() : '';

    const resetBtn = document.getElementById('btnResetFilter');
    if (resetBtn) {
        resetBtn.style.display = (selectedDept !== 'all' || query !== '' || currentOptionFilter !== 'all') ? 'inline-block' : 'none';
    }

    const rows = document.querySelectorAll('#booksTable tbody tr.ledger-row');
    let visibleCount = 0;
    let optionTotal = 0;

    rows.forEach(row => {
        const rowDept = (row.getAttribute('data-dept') || '').toLowerCase();
        const rowType = (row.getAttribute('data-type') || '').toLowerCase();
        const rowText = row.innerText.toLowerCase();

        let matchesOption = false;
        if (currentOptionFilter === 'all') {
            matchesOption = true;
            optionTotal++;
        } else if (currentOptionFilter === rowType) {
            matchesOption = true;
            optionTotal++;
        }

        let matchesDept = false;
        if (selectedDept === 'all' || selectedDept === '') {
            matchesDept = true;
        } else if (selectedDept === 'computer science' || selectedDept === 'cs') {
            matchesDept = (rowDept === 'computer science' || rowDept === 'cs');
        } else if (selectedDept === 'electronics' || selectedDept === 'ec') {
            matchesDept = (rowDept === 'electronics' || rowDept === 'ec');
        } else if (selectedDept === 'mechanical' || selectedDept === 'me') {
            matchesDept = (rowDept === 'mechanical' || rowDept === 'me');
        } else if (selectedDept === 'civil' || selectedDept === 'ce') {
            matchesDept = (rowDept === 'civil' || rowDept === 'ce');
        } else {
            matchesDept = rowDept.includes(selectedDept);
        }

        const matchesQuery = (query === '' || rowText.includes(query));

        if (matchesOption && matchesDept && matchesQuery) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    const counterBadge = document.getElementById('searchCountBadge');
    if (counterBadge) {
        let labelSuffix = "";
        if (currentOptionFilter === 'sell') labelSuffix = " (For Sale)";
        else if (currentOptionFilter === 'request') labelSuffix = " (Requested)";

        if (selectedDept === 'all' && query === '') {
            counterBadge.textContent = visibleCount + " listings" + labelSuffix;
        } else {
            counterBadge.textContent = visibleCount + " of " + optionTotal + " listings" + labelSuffix;
        }
    }

    let emptyRow = document.getElementById('noResultsRow');
    if (!emptyRow && visibleCount === 0 && rows.length > 0) {
        const tbody = document.querySelector('#booksTable tbody');
        if (tbody) {
            emptyRow = document.createElement('tr');
            emptyRow.id = 'noResultsRow';
            emptyRow.innerHTML = `
                <td colspan="7" style="text-align: center; color: var(--slate-400); padding: 48px 20px;">
                    <div style="font-weight: 700; color: var(--slate-700); font-size: 15px;">No matching listings found</div>
                    <div style="font-size: 13px; margin-top: 4px;">Try selecting another option, department, or clearing search keywords.</div>
                </td>
            `;
            tbody.appendChild(emptyRow);
        }
    } else if (emptyRow) {
        emptyRow.style.display = visibleCount === 0 ? '' : 'none';
    }
}

function resetFilters() {
    const deptSelect = document.getElementById('deptFilterSelect');
    if (deptSelect) deptSelect.value = 'ALL';

    const searchInput = document.getElementById('tableSearchInput');
    if (searchInput) searchInput.value = '';

    currentOptionFilter = 'all';
    document.querySelectorAll('.option-pill-btn').forEach(btn => btn.classList.remove('active'));
    const tabAll = document.getElementById('tabOptAll');
    if (tabAll) tabAll.classList.add('active');

    applyCatalogFilters();
}

function copyContact(phoneNumber, buttonElement) {
    if (!phoneNumber) return;

    const performFeedback = () => {
        if (buttonElement) {
            const labelSpan = buttonElement.querySelector('.btn-copy-label');
            const originalText = labelSpan ? labelSpan.textContent : 'Copy';
            if (labelSpan) labelSpan.textContent = '✓ Copied';
            buttonElement.style.borderColor = '#10b981';
            buttonElement.style.color = '#059669';

            setTimeout(() => {
                if (labelSpan) labelSpan.textContent = originalText;
                buttonElement.style.borderColor = '';
                buttonElement.style.color = '';
            }, 2000);
        }
        showToast("Phone number (" + phoneNumber + ") copied to clipboard!");
    };

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(phoneNumber).then(performFeedback).catch(() => {
            fallbackCopy(phoneNumber);
            performFeedback();
        });
    } else {
        fallbackCopy(phoneNumber);
        performFeedback();
    }
}

function fallbackCopy(text) {
    const tempInput = document.createElement('input');
    tempInput.value = text;
    document.body.appendChild(tempInput);
    tempInput.select();
    document.execCommand('copy');
    document.body.removeChild(tempInput);
}

function showToast(message) {
    let toast = document.getElementById('catalogToast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'catalogToast';
        toast.style.cssText = `
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: #0f172a;
            color: #ffffff;
            padding: 12px 20px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            box-shadow: 0 10px 25px rgba(0,0,0,0.25);
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 10px;
            opacity: 0;
            transform: translateY(10px);
            transition: all 0.25s ease;
            pointer-events: none;
        `;
        document.body.appendChild(toast);
    }

    toast.innerHTML = `
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#10b981" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
        </svg>
        <span>` + message + `</span>
    `;
    toast.style.opacity = '1';
    toast.style.transform = 'translateY(0)';

    clearTimeout(toast._timeout);
    toast._timeout = setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(10px)';
    }, 2800);
}

let sortDirections = {};
function sortTable(columnIndex, type) {
    const table = document.getElementById("booksTable");
    if (!table) return;
    const tbody = table.querySelector("tbody");
    const rows = Array.from(tbody.querySelectorAll("tr.ledger-row"));
    if (rows.length === 0) return;

    const currentDir = sortDirections[columnIndex] || 'asc';
    const newDir = currentDir === 'asc' ? 'desc' : 'asc';
    sortDirections[columnIndex] = newDir;

    document.querySelectorAll(".sort-icon").forEach(icon => icon.innerHTML = "&#8645;");
    const activeIcon = document.getElementById("sort-" + columnIndex);
    if (activeIcon) {
        activeIcon.innerHTML = newDir === 'asc' ? '&#9650;' : '&#9660;';
    }

    rows.sort((a, b) => {
        let valA = a.children[columnIndex].innerText.trim();
        let valB = b.children[columnIndex].innerText.trim();

        if (type === 'num') {
            valA = parseFloat(valA.replace(/[^0-9.-]+/g, "")) || 0;
            valB = parseFloat(valB.replace(/[^0-9.-]+/g, "")) || 0;
            return newDir === 'asc' ? valA - valB : valB - valA;
        } else {
            return newDir === 'asc'
                ? valA.localeCompare(valB, undefined, { numeric: true, sensitivity: 'base' })
                : valB.localeCompare(valA, undefined, { numeric: true, sensitivity: 'base' });
        }
    });

    rows.forEach(row => tbody.appendChild(row));
}

function openPasscodeModal(bookId, title, targetStatus) {
    const idInput = document.getElementById('passcodeBookId');
    const titleEl = document.getElementById('passcodeBookTitle');
    const statusInput = document.getElementById('passcodeActionStatus');
    const topHeading = document.getElementById('modalTopHeading');
    const submitBtn = document.getElementById('modalSubmitBtn');
    const pinInput = document.getElementById('inputPasscode');
    const modal = document.getElementById('passcodeModal');

    if (idInput) idInput.value = bookId;
    if (titleEl) titleEl.textContent = title;
    if (statusInput) statusInput.value = targetStatus || 'SOLD';
    if (pinInput) pinInput.value = '';

    if (targetStatus === 'RECEIVED') {
        if (topHeading) topHeading.textContent = "Confirm Book Received";
        if (submitBtn) {
            submitBtn.textContent = "✓ Verify & Mark Received";
            submitBtn.style.background = "#059669";
        }
    } else {
        if (topHeading) topHeading.textContent = "Verify Seller Passcode";
        if (submitBtn) {
            submitBtn.textContent = "Verify & Mark Sold";
            submitBtn.style.background = "#10b981";
        }
    }

    if (modal) {
        modal.style.display = 'flex';
        if (pinInput) {
            setTimeout(() => pinInput.focus(), 80);
        }
    }
}

function closePasscodeModal() {
    const modal = document.getElementById('passcodeModal');
    if (modal) modal.style.display = 'none';
}

function handlePasscodeBackdropClick(event) {
    if (event.target.id === 'passcodeModal') {
        closePasscodeModal();
    }
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePasscodeModal();
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const deptParam = urlParams.get('dept');
    const searchParam = urlParams.get('search');
    const viewParam = (urlParams.get('view') || urlParams.get('type') || '').toLowerCase();

    if (viewParam === 'requests' || viewParam === 'request') {
        switchCatalogOption('request', document.getElementById('tabOptReq'));
    } else if (viewParam === 'sell' || viewParam === 'sale') {
        switchCatalogOption('sell', document.getElementById('tabOptSell'));
    }

    if (deptParam) {
        const deptSelect = document.getElementById('deptFilterSelect');
        if (deptSelect) {
            for (let opt of deptSelect.options) {
                if (opt.value.toLowerCase() === deptParam.toLowerCase()) {
                    deptSelect.value = opt.value;
                    break;
                }
            }
        }
    }

    if (searchParam) {
        const searchInput = document.getElementById('tableSearchInput');
        if (searchInput) {
            searchInput.value = searchParam;
        }
    }

    applyCatalogFilters();
});
