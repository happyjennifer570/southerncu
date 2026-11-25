
<?php
// Shared customer footer
?>

<!-- Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Google Translate -->
<div class="gtranslate_wrapper"></div>

<script>
window.gtranslateSettings = {
    "default_language": "en",
    "wrapper_selector": ".gtranslate_wrapper",
    "float_switcher_open_direction": "bottom",
    "alt_flags": {
        "en": "usa"
    }
};
</script>

<script src="https://cdn.gtranslate.net/widgets/latest/float.js" defer></script>

<!-- Customer inactivity protection -->
<script>
(function () {

    const inactivityLimit = 15 * 60 * 1000;
    let inactivityTimer;

    function resetInactivityTimer() {
        clearTimeout(inactivityTimer);

        inactivityTimer = setTimeout(function () {
            window.location.href = 'logout.php?timeout=1';
        }, inactivityLimit);
    }

    const activityEvents = [
        'mousedown',
        'mousemove',
        'keydown',
        'scroll',
        'touchstart',
        'click'
    ];

    activityEvents.forEach(function (eventName) {
        document.addEventListener(eventName, resetInactivityTimer, {
            passive: true
        });
    });

    resetInactivityTimer();

})();
</script>

</body>
</html>
