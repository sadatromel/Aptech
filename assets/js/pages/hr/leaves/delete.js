// Script for app/Views/hr/leaves/delete.twig

document.addEventListener('DOMContentLoaded', function () {
    const baseUrl = window.BASE_URL;

    // Auto-populate employee name and details on Code or ID selection
    const empCodeInput = document.getElementById('filter_emp_code');
    const empIdSelect = document.getElementById('filter_emp_id');
    const empNameInput = document.getElementById('filter_emp_name');
    const departmentSelect = document.getElementById('filter_department');
    const sectionSelect = document.getElementById('filter_section');
    const positionSelect = document.getElementById('filter_position');

    function fetchEmpDetails(code, id) {
        if (!code && !id) {
            empNameInput.value = '';
            return;
        }

        let url = `${baseUrl}/api/hr/employee-details?`;
        if (code) url += `code=${encodeURIComponent(code)}`;
        else if (id) url += `id=${encodeURIComponent(id)}`;

        fetch(url)
            .then(res => res.json())
            .then(data => {
                if (data.success && data.employee) {
                    empNameInput.value = data.employee.name;
                    if (data.employee.code && !empCodeInput.value) {
                        empCodeInput.value = data.employee.code;
                    }
                    if (data.employee.id && (!empIdSelect.value || empIdSelect.value != data.employee.id)) {
                        empIdSelect.value = data.employee.id;
                    }
                    if (data.employee.department_id && !departmentSelect.value) {
                        departmentSelect.value = data.employee.department_id;
                    }
                    if (data.employee.section_id && !sectionSelect.value) {
                        sectionSelect.value = data.employee.section_id;
                    }
                    if (data.employee.position_id && !positionSelect.value) {
                        positionSelect.value = data.employee.position_id;
                    }
                }
            })
            .catch(err => console.error("Error fetching employee info:", err));
    }

    if (empCodeInput) {
        empCodeInput.addEventListener('change', function () {
            fetchEmpDetails(this.value.trim(), '');
        });
    }

    if (empIdSelect) {
        empIdSelect.addEventListener('change', function () {
            fetchEmpDetails('', this.value);
        });
    }

    // Auto trigger check on load if filter was active
    if (empCodeInput && empCodeInput.value) {
        fetchEmpDetails(empCodeInput.value.trim(), '');
    } else if (empIdSelect && empIdSelect.value) {
        fetchEmpDetails('', empIdSelect.value);
    }

    // Checkbox select all logic
    const checkAll = document.getElementById('checkAllLeaves');
    const checkboxes = document.querySelectorAll('.leave-checkbox');
    const btnBulkDelete = document.getElementById('btnBulkDelete');
    const selectedCountSpan = document.getElementById('selectedCount');

    function updateBulkButton() {
        const checked = document.querySelectorAll('.leave-checkbox:checked');
        const count = checked.length;
        selectedCountSpan.textContent = count;
        btnBulkDelete.disabled = count === 0;
    }

    if (checkAll) {
        checkAll.addEventListener('change', function () {
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateBulkButton();
        });
    }

    checkboxes.forEach(cb => {
        cb.addEventListener('change', function () {
            if (!this.checked && checkAll) checkAll.checked = false;
            updateBulkButton();
        });
    });

    // Single Delete Modal handling
    const singleDeleteModal = new bootstrap.Modal(document.getElementById('singleDeleteModal'));
    document.querySelectorAll('.btn-single-delete').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('singleDeleteLeaveId').value = this.dataset.id;
            document.getElementById('modalEmpCode').textContent = this.dataset.code;
            document.getElementById('modalEmpName').textContent = this.dataset.name;
            document.getElementById('modalLeaveType').textContent = this.dataset.type;
            singleDeleteModal.show();
        });
    });

    // Bulk Delete Modal handling
    const bulkDeleteModal = new bootstrap.Modal(document.getElementById('bulkDeleteModal'));
    if (btnBulkDelete) {
        btnBulkDelete.addEventListener('click', function () {
            const count = document.querySelectorAll('.leave-checkbox:checked').length;
            if (count > 0) {
                document.getElementById('bulkModalCount').textContent = count;
                bulkDeleteModal.show();
            }
        });
    }

    const btnConfirmBulkDelete = document.getElementById('btnConfirmBulkDelete');
    if (btnConfirmBulkDelete) {
        btnConfirmBulkDelete.addEventListener('click', function () {
            const formRemarks = document.getElementById('form_remarks');
            const hiddenRemarks = document.getElementById('bulk_remarks_hidden');
            if (formRemarks && hiddenRemarks) {
                hiddenRemarks.value = formRemarks.value;
            }
            document.getElementById('bulkDeleteForm').submit();
        });
    }
});
