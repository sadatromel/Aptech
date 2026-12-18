// Script for app/Views/hr/employee_info/details_info.twig

function filterEmpList() {
    let query = document.getElementById('empSearchInput').value.toLowerCase();
    let items = document.querySelectorAll('.emp-list-item');
    items.forEach(item => {
        let text = item.textContent || item.innerText;
        if (text.toLowerCase().indexOf(query) > -1) {
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
    });
}
