// Script for app/Views/inventory/gate_passes/create.twig

$(document).ready(function() {
    // Initialize Select2 for main form
    $('.select2').select2({
        theme: 'bootstrap-5'
    });

    // Toggle Return Date field
    $('#returnableSwitch').change(function() {
        if($(this).is(':checked')) {
            $('#returnDateBlock').slideDown();
            $('input[name="exp_return_date"]').attr('required', true);
        } else {
            $('#returnDateBlock').slideUp();
            $('input[name="exp_return_date"]').attr('required', false).val('');
        }
    });

    let rowIndex = 0;

    function addRow() {
        let template = $('#rowTemplate').html();
        template = template.replace(/\{idx\}/g, rowIndex);
        $('#itemsContainer').append(template);

        // Re-initialize select2 for the new elements
        $('#itemsContainer tr:last').find('.row-select2').select2({
            theme: 'bootstrap-5',
            width: '100%'
        });

        updateSlNos();
        rowIndex++;
    }

    function updateSlNos() {
        $('.item-row').each(function(index) {
            $(this).find('.sl-no').text(index + 1);
        });
    }

    function calculateTotal() {
        let total = 0;
        $('.qty-input').each(function() {
            let val = parseFloat($(this).val()) || 0;
            total += val;
        });
        $('#totalQty').text(total.toFixed(2));
    }

    // Add Initial Row
    addRow();

    // Event delegation for dynamically added elements
    $('#addRowBtn').click(addRow);

    $(document).on('click', '.remove-row', function() {
        if ($('.item-row').length > 1) {
            $(this).closest('tr').remove();
            updateSlNos();
            calculateTotal();
        } else {
            alert('You must have at least one line item.');
        }
    });

    $(document).on('input', '.qty-input', calculateTotal);
});
