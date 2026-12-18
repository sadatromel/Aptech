// Script for app/Views/commercial/quotations/create.twig

// The next index for lines[n][...]; the page starts with lines[0]
let lineCount = parseInt(document.getElementById('lines-container').dataset.nextIndex || '1', 10);

/** Adds an empty line, a copy of the first one with the next index and a Remove button */
function addLine() {
    const container = document.getElementById('lines-container');
    const first = container.querySelector('.line-item');
    if (!first) return;

    const line = first.cloneNode(true);
    const index = lineCount++;
    line.querySelectorAll('input').forEach(input => {
        input.name = input.name.replace(/^lines\[\d+\]/, `lines[${index}]`);
        input.value = '';
    });
    line.querySelector('.remove-line-col')?.remove();

    const col = document.createElement('div');
    col.className = 'col-md-2 remove-line-col';
    col.innerHTML = '<button type="button" class="btn btn-outline-danger btn-sm" title="Remove line"><i class="fas fa-times"></i> Remove</button>';
    col.querySelector('button').addEventListener('click', () => line.remove());
    line.appendChild(col);

    container.appendChild(line);
    line.querySelector('input')?.focus();
}
