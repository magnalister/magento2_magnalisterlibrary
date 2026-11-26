(function($) {
    $(document).ready(function() {
        $('.magnalisterForm').on('change', '.ml-selectwithtextoption select', function(event, isInitial) {
            var eContainer = $(this).parents('.ml-selectwithtextoption');
            var eInput = eContainer.find("input[type='text']");
            var aShowInputValues = eContainer.attr('data-selectwithtextoption').split(' ');
            if ($.inArray($(this).val(), aShowInputValues) !== -1) {
                // Show input: instant on initial load, animated on user interaction
                if (isInitial === true) {
                    eInput.show();
                } else {
                    eInput.show('slide');
                }
            } else {
                // Hide input: instant on initial load, animated on user interaction
                if (isInitial === true) {
                    eInput.hide();
                } else {
                    eInput.hide('slide');
                }
            }
        });
        // Trigger initial change without animation by passing 'true' flag
        $('.magnalisterForm .ml-selectwithtextoption select').trigger('change', [true]);
    });
})(jqml);