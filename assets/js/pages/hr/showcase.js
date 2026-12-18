// Script for app/Views/hr/showcase.twig

function filterTable() {
    const input = document.getElementById("searchInput");
    const filter = input.value.toLowerCase();
    const table = document.getElementById("showcaseTable");
    const tr = table.getElementsByClassName("table-row");

    for (let i = 0; i < tr.length; i++) {
        let rowText = tr[i].textContent.toLowerCase();
        if (rowText.indexOf(filter) > -1) {
            tr[i].style.display = "";
        } else {
            tr[i].style.display = "none";
        }
    }
}

function filterStatus(status) {
    const table = document.getElementById("showcaseTable");
    const tr = table.getElementsByClassName("table-row");

    for (let i = 0; i < tr.length; i++) {
        if (status === "") {
            tr[i].style.display = "";
            continue;
        }
        let rowText = tr[i].textContent;
        if (rowText.includes(status)) {
            tr[i].style.display = "";
        } else {
            tr[i].style.display = "none";
        }
    }
}

function deleteRow(btn) {
    const row = btn.closest('tr');
    const id = row.getAttribute('data-id');
    if (!id) {
        row.remove();
        return;
    }

    if(confirm('Are you sure you want to delete this record from the database?')) {
        fetch(window.BASE_URL + '/hr/showcase/' + id, {
            method: 'DELETE',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                row.remove();
                Swal.fire({
                    icon: 'success',
                    title: 'Deleted',
                    text: 'Record deleted from database.',
                    timer: 1500,
                    showConfirmButton: false
                });
            } else {
                alert('Failed to delete record.');
            }
        })
        .catch(err => {
            console.error(err);
            alert('Connection error occurred.');
        });
    }
}

function exportData() {
    alert("Preparing document download...\nSuccessfully exported simulated data sheet for Audit submission.");
}

function submitForm(event) {
    event.preventDefault();
    const form = document.getElementById('addRecordForm');
    const formData = new FormData(form);

    // Send AJAX POST request to backend
    fetch(window.BASE_URL + '/hr/showcase/' + pageData.section + '/' + pageData.pageCode, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Add to table
            const newRow = document.createElement('tr');
            newRow.className = 'table-row text-value';
            newRow.setAttribute('data-id', data.id);

            const headersCount = pageData.headersCount;
            for(let i = 0; i < headersCount; i++) {
                const val = formData.get('field_' + i);
                const td = document.createElement('td');

                if (val === 'Active' || val === 'Approved' || val === 'Selected' || val === 'Yes' || val === 'Published') {
                    td.innerHTML = '<span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 px-2.5 py-1">' + val + '</span>';
                } else if (val === 'Pending Approval' || val === 'Pending' || val === 'Interviewing' || val === 'Under Review' || val === 'Special Approval' || val === 'Draft') {
                    td.innerHTML = '<span class="badge bg-warning bg-opacity-25 text-warning border border-warning border-opacity-50 px-2.5 py-1">' + val + '</span>';
                } else if (val === 'Rejected' || val === 'Hold' || val === 'Closed') {
                    td.innerHTML = '<span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-50 px-2.5 py-1">' + val + '</span>';
                } else {
                    td.textContent = val;
                }
                newRow.appendChild(td);
            }

            // Actions cell
            const actionTd = document.createElement('td');
            actionTd.className = 'text-end';
            actionTd.innerHTML = `
                <button class="btn btn-sm btn-outline-info rounded-circle me-1" onclick="alert('Viewing details for this record.')" title="View details"><i class="fas fa-eye"></i></button>
                <button class="btn btn-sm btn-outline-danger rounded-circle" onclick="deleteRow(this)" title="Delete"><i class="fas fa-trash"></i></button>
            `;
            newRow.appendChild(actionTd);

            document.getElementById('tableBody').appendChild(newRow);

            // Hide modal
            const modalEl = document.getElementById('addRecordModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            modal.hide();

            form.reset();

            Swal.fire({
                icon: 'success',
                title: 'Record Added',
                text: 'The entry has been saved to the database successfully.',
                timer: 2000,
                showConfirmButton: false
            });
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(err => {
        console.error(err);
        alert('Failed to insert record.');
    });
}
