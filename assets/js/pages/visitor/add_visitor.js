// Script for app/Views/visitor/add_visitor.twig

$(document).ready(function() {
    // Live Preview Logic
    function updatePreview(input, target, defaultText = '--') {
        $(input).on('input change', function() {
            $(target).text($(this).val() || defaultText);
        });
    }

    updatePreview('#inputName', '#previewName', 'Visitor Name');
    updatePreview('#inputCompany', '#previewCompany', 'Company Name');
    updatePreview('#inputMeetPerson', '#previewMeet');
    updatePreview('#inputDepartment', '#previewDept');
    updatePreview('#inputPurpose', '#previewPurpose');
    updatePreview('#inputPhone', '#previewPhone');

    // Photo Preview
    $('#inputPhoto').change(function() {
        if (this.files && this.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('#previewImage').attr('src', e.target.result).removeClass('d-none');
                $('#previewIcon').addClass('d-none');
            }
            reader.readAsDataURL(this.files[0]);
        }
    });
});
