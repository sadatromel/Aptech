// Script for app/Views/hr/employee_processes/increment_entry.twig

function updatePreviousGross(select) {
    const opt = select.options[select.selectedIndex];
    const gross = opt ? opt.getAttribute('data-gross') : '0.00';
    document.getElementById('previous_gross').value = gross || '0.00';
    calculateNewSalary();
}

function calculateNewSalary() {
    const prev = parseFloat(document.getElementById('previous_gross').value) || 0;
    const inc = parseFloat(document.getElementById('increment_amount').value) || 0;
    const total = prev + inc;
    document.getElementById('new_salary_display').innerText = '৳ ' + total.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}
