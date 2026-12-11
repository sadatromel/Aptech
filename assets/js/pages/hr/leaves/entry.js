// Script for app/Views/hr/leaves/entry.twig

document.addEventListener('DOMContentLoaded', function () {
    const baseUrl = window.BASE_URL;

    const empCodeInput = document.getElementById('entry_emp_code');
    const empIdSelect = document.getElementById('entry_emp_id');
    const empNameInput = document.getElementById('entry_emp_name');
    const departmentSelect = document.getElementById('entry_department');
    const sectionSelect = document.getElementById('entry_section');
    const positionSelect = document.getElementById('entry_position');

    const startDateInput = document.getElementById('entry_start_date');
    const endDateInput = document.getElementById('entry_end_date');
    const daysPartSelect = document.getElementById('entry_days_part');
    const daysCountInput = document.getElementById('entry_days_count');

    // Auto-calculate total days
    function calculateDays() {
        if (daysPartSelect.value === '1st Half' || daysPartSelect.value === '2nd Half') {
            daysCountInput.value = '0.5';
            return;
        }

        if (startDateInput.value && endDateInput.value) {
            const d1 = new Date(startDateInput.value);
            const d2 = new Date(endDateInput.value);
            if (d2 >= d1) {
                const diffTime = Math.abs(d2 - d1);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
                daysCountInput.value = diffDays.toString();
            } else {
                daysCountInput.value = '1';
            }
        }
    }

    if (startDateInput) startDateInput.addEventListener('change', calculateDays);
    if (endDateInput) endDateInput.addEventListener('change', calculateDays);
    if (daysPartSelect) daysPartSelect.addEventListener('change', calculateDays);

    const balanceBadge = document.getElementById('balance_emp_badge');

    // Instantly update employee info fields & badge from select data attributes
    function updateFieldsFromSelectOption(opt) {
        if (!opt || !opt.value) {
            empNameInput.value = '';
            if (balanceBadge) {
                balanceBadge.textContent = 'Select an Employee';
                balanceBadge.className = 'badge bg-primary-subtle text-primary border ms-2 fs-7 fw-semibold';
            }
            return;
        }

        const name = opt.dataset.name || '';
        const code = opt.dataset.code || '';
        const dept = opt.dataset.dept || '';
        const sec = opt.dataset.sec || '';
        const pos = opt.dataset.pos || '';

        if (name) empNameInput.value = name;
        if (code && !empCodeInput.value) empCodeInput.value = code;
        if (dept && departmentSelect) departmentSelect.value = dept;
        if (sec && sectionSelect) sectionSelect.value = sec;
        if (pos && positionSelect) positionSelect.value = pos;

        if (balanceBadge) {
            balanceBadge.textContent = `Balance for: ${name} (${code || '#' + opt.value})`;
            balanceBadge.className = 'badge bg-success-subtle text-success border ms-2 fs-7 fw-semibold';
        }
    }

    // Fetch Employee info & Live Leave Balance Grid
    function loadEmployeeAndBalance(code, id) {
        if (!code && !id) {
            updateFieldsFromSelectOption(null);
            return;
        }

        let empUrl = `${baseUrl}/api/hr/employee-details?`;
        if (code) empUrl += `code=${encodeURIComponent(code)}`;
        else if (id) empUrl += `id=${encodeURIComponent(id)}`;

        fetch(empUrl)
            .then(res => res.json())
            .then(data => {
                if (data.success && data.employee) {
                    const emp = data.employee;
                    empNameInput.value = emp.name;
                    if (emp.code) empCodeInput.value = emp.code;
                    if (emp.id && (!empIdSelect.value || empIdSelect.value != emp.id)) empIdSelect.value = emp.id;
                    if (emp.department_id && departmentSelect) departmentSelect.value = emp.department_id;
                    if (emp.section_id && sectionSelect) sectionSelect.value = emp.section_id;
                    if (emp.position_id && positionSelect) positionSelect.value = emp.position_id;

                    if (balanceBadge) {
                        balanceBadge.textContent = `Balance for: ${emp.name} (${emp.code || '#' + emp.id})`;
                        balanceBadge.className = 'badge bg-success-subtle text-success border ms-2 fs-7 fw-semibold';
                    }

                    // Fetch Leave Balance Grid for this employee
                    fetchLeaveBalance(emp.id);
                }
            })
            .catch(err => console.error("Error fetching employee details:", err));
    }

    function fetchLeaveBalance(employeeId) {
        if (!employeeId) return;

        fetch(`${baseUrl}/api/hr/leave-balance?employee_id=${employeeId}`)
            .then(res => res.json())
            .then(data => {
                if (data.success && data.grid) {
                    const grid = data.grid;
                    const codes = ['CL', 'SL', 'LWP', 'RL', 'SPL', 'EL', 'EDL'];
                    codes.forEach(code => {
                        if (grid[code]) {
                            const info = grid[code];
                            document.getElementById(`cell_ent_${code}`).textContent = info.entitlement.toFixed(1);
                            document.getElementById(`cell_taken_${code}`).textContent = info.taken.toFixed(1);
                            document.getElementById(`cell_bal_${code}`).textContent = info.balance.toFixed(1);
                            document.getElementById(`cell_app_${code}`).textContent = info.applied.toFixed(1);
                            document.getElementById(`cell_aft_${code}`).textContent = info.balance_after.toFixed(1);
                        }
                    });
                }
            })
            .catch(err => console.error("Error fetching leave balance grid:", err));
    }

    // Attach listeners for Employee selection
    if (empIdSelect) {
        ['change', 'input'].forEach(evt => {
            empIdSelect.addEventListener(evt, function () {
                const opt = this.options[this.selectedIndex];
                updateFieldsFromSelectOption(opt);
                if (this.value) {
                    fetchLeaveBalance(this.value);
                }
            });
        });
    }

    if (empCodeInput) {
        ['change', 'input'].forEach(evt => {
            empCodeInput.addEventListener(evt, function () {
                const codeVal = this.value.trim();
                if (codeVal.length >= 2) {
                    // Search in select options first
                    let foundOpt = null;
                    if (empIdSelect) {
                        for (let i = 0; i < empIdSelect.options.length; i++) {
                            const opt = empIdSelect.options[i];
                            if (opt.dataset.code && opt.dataset.code.toLowerCase() === codeVal.toLowerCase()) {
                                foundOpt = opt;
                                break;
                            }
                        }
                    }
                    if (foundOpt) {
                        empIdSelect.value = foundOpt.value;
                        updateFieldsFromSelectOption(foundOpt);
                        fetchLeaveBalance(foundOpt.value);
                    } else {
                        loadEmployeeAndBalance(codeVal, '');
                    }
                }
            });
        });
    }

    // Department, Section, Position filter handler
    [departmentSelect, sectionSelect, positionSelect].forEach(sel => {
        if (sel) {
            sel.addEventListener('change', function () {
                const deptId = departmentSelect ? departmentSelect.value : '';
                const secId = sectionSelect ? sectionSelect.value : '';
                const posId = positionSelect ? positionSelect.value : '';

                if (empIdSelect) {
                    let firstMatchingValue = null;
                    for (let i = 0; i < empIdSelect.options.length; i++) {
                        const opt = empIdSelect.options[i];
                        if (!opt.value) continue;

                        let match = true;
                        if (deptId && opt.dataset.dept != deptId) match = false;
                        if (secId && opt.dataset.sec != secId) match = false;
                        if (posId && opt.dataset.pos != posId) match = false;

                        opt.hidden = !match;
                        if (match && !firstMatchingValue) {
                            firstMatchingValue = opt.value;
                        }
                    }

                    // Auto-select first matching employee if current selection doesn't match filter
                    const currentOpt = empIdSelect.options[empIdSelect.selectedIndex];
                    if (currentOpt && currentOpt.hidden && firstMatchingValue) {
                        empIdSelect.value = firstMatchingValue;
                        const newOpt = empIdSelect.options[empIdSelect.selectedIndex];
                        updateFieldsFromSelectOption(newOpt);
                        fetchLeaveBalance(firstMatchingValue);
                    }
                }
            });
        }
    });

    // Auto-trigger load if employee is pre-selected on load
    if (empIdSelect && empIdSelect.value) {
        const opt = empIdSelect.options[empIdSelect.selectedIndex];
        updateFieldsFromSelectOption(opt);
        fetchLeaveBalance(empIdSelect.value);
    } else if (empCodeInput && empCodeInput.value) {
        loadEmployeeAndBalance(empCodeInput.value.trim(), '');
    }
});
