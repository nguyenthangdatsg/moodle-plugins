define(['jquery'], function ($) {
    return {
        init: function () {
            require(['local_course_templates/bs_stepper'], function () {
                $(document).ready(function () {
                    // Initialize Stepper
                    stepper = new Stepper(document.querySelector('#step_createcourse'));

                   
                });
            });
        }
    };
});
