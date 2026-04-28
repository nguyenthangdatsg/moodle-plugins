window.onload = function () {
    require(
        ['jquery', 'core/notification'], function ($, Notification) {
            $(document).ready(function () {
                stepper = new Stepper(document.querySelector('.bs-stepper'));
            });
        }
    )
}
