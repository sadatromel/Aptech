// Script for app/Views/hr/employee_info/salary_info.twig

function populateSalaryFields(select) {
    let option = select.options[select.selectedIndex];
    let basic = parseFloat(option.getAttribute('data-basic')) || 0;
    if (basic > 0) {
        document.getElementById('basic_salary').value = basic.toFixed(2);
        document.getElementById('house_rent').value = (basic * 0.5).toFixed(2);
        document.getElementById('medical_allowance').value = (1500.00).toFixed(2);
        document.getElementById('transport_allowance').value = (450.00).toFixed(2);
        document.getElementById('food_allowance').value = (1250.00).toFixed(2);
    }
}
