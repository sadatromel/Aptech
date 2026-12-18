// Script for app/Views/inventory/store_requisitions/show.twig

function printRequisition() {
    // Extract content BEFORE opening new window
    var cardBody = document.querySelector('.card-body');
    var title = document.querySelector('h2').textContent.trim();
    var cardContent = cardBody ? cardBody.innerHTML : '<p>No content found</p>';
    var printDate = new Date().toLocaleDateString('en-GB', {day:'2-digit', month:'short', year:'numeric'});

    var printWindow = window.open('', '_blank', 'width=900,height=700');

    var html = '<!DOCTYPE html>'
        + '<html lang="en"><head>'
        + '<meta charset="UTF-8">'
        + '<title>Print: ' + title + '</title>'
        + '<style>'
        + '* { box-sizing: border-box; margin: 0; padding: 0; }'
        + 'body { font-family: Arial, sans-serif; font-size: 12pt; color: #000; background: #fff; padding: 15mm; }'
        + '.print-header { border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 16px; }'
        + '.print-header h1 { font-size: 18pt; font-weight: bold; }'
        + '.print-header p { font-size: 10pt; color: #555; }'
        /* Metadata grid - Bootstrap row/col helpers */
        + '.row { display: flex; flex-wrap: wrap; width: 100%; margin: 0; }'
        + '.col-md-3, .col-sm-6 { width: 25%; padding: 4px 6px; box-sizing: border-box; }'
        + '.col-md-6 { width: 50%; padding: 4px 6px; box-sizing: border-box; }'
        + '.col-md-12, .col-12 { width: 100%; padding: 4px 6px; box-sizing: border-box; }'
        /* Suppress card styles */
        + '.card { border: none !important; box-shadow: none !important; }'
        + '.card-body { padding: 0 !important; }'
        + '.mb-3, .mb-4 { margin-bottom: 8px; }'
        + 'small, .text-muted { font-size: 8pt; color: #555; display: block; margin-bottom: 2px; }'
        + '.fw-medium { font-size: 11pt; font-weight: 600; }'
        /* Status */
        + '.badge { display: inline-block; border: 1px solid #000; padding: 2px 8px; font-weight: bold; font-size: 11pt; background: #fff !important; color: #000 !important; }'
        /* Section heading */
        + 'h5 { font-size: 13pt; margin: 14px 0 6px 0; padding-bottom: 4px; border-bottom: 1px solid #333; }'
        + '.border-bottom { border-bottom: 1px solid #ccc !important; }'
        /* Table */
        + '.table-responsive { overflow: visible; width: 100%; }'
        + 'table { width: 100%; border-collapse: collapse; font-size: 10pt; table-layout: auto; }'
        + 'thead th { background-color: #eee; border: 1px solid #999; padding: 5px 8px; font-weight: bold; text-align: left; white-space: nowrap; }'
        + 'tbody td { border: 1px solid #bbb; padding: 5px 8px; text-align: left; }'
        + '.text-center { text-align: center; }'
        + '.fw-bold { font-weight: bold; }'
        + '.align-middle td { vertical-align: middle; }'
        + '.table-striped tbody tr:nth-of-type(odd) { background-color: #f9f9f9; }'
        + '@page { size: A4 portrait; margin: 12mm 15mm; }'
        + '</style>'
        + '</head><body>'
        + '<div class="print-header">'
        + '<h1>' + title + '</h1>'
        + '<p>Printed on: ' + printDate + '</p>'
        + '</div>'
        + cardContent
        + '</body></html>';

    printWindow.document.write(html);
    printWindow.document.close();

    setTimeout(function() {
        printWindow.focus();
        printWindow.print();
    }, 500);
}
