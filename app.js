(function () {
    function debounce(fn, wait) {
        var timeout;
        return function () {
            var args = arguments;
            clearTimeout(timeout);
            timeout = setTimeout(function () {
                fn.apply(null, args);
            }, wait);
        };
    }

    function setFeedback(element, message, mode) {
        if (!element) {
            return;
        }

        element.textContent = message;
        element.classList.remove('is-good', 'is-bad');
        if (mode) {
            element.classList.add(mode);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-confirm]').forEach(function (button) {
            button.addEventListener('click', function (event) {
                if (!window.confirm(button.getAttribute('data-confirm'))) {
                    event.preventDefault();
                }
            });
        });

        var rollInput = document.querySelector('[data-roll-check]');
        var rollFeedback = document.getElementById('roll-feedback');
        if (rollInput && rollFeedback) {
            rollInput.addEventListener('input', debounce(function () {
                var rollNumber = rollInput.value.trim();
                var excludeId = rollInput.getAttribute('data-exclude-id') || '0';

                if (!rollNumber) {
                    setFeedback(rollFeedback, '', null);
                    rollInput.classList.remove('is-invalid', 'is-valid');
                    return;
                }

                fetch('api/check_roll.php?roll_number=' + encodeURIComponent(rollNumber) + '&exclude_id=' + encodeURIComponent(excludeId))
                    .then(function (response) {
                        return response.json();
                    })
                    .then(function (data) {
                        if (data.exists) {
                            rollInput.classList.add('is-invalid');
                            rollInput.classList.remove('is-valid');
                            setFeedback(rollFeedback, 'Roll number already exists.', 'is-bad');
                        } else {
                            rollInput.classList.add('is-valid');
                            rollInput.classList.remove('is-invalid');
                            setFeedback(rollFeedback, 'Roll number is available.', 'is-good');
                        }
                    })
                    .catch(function () {
                        setFeedback(rollFeedback, 'Roll check is unavailable right now.', 'is-bad');
                    });
            }, 250));
        }

        var subjectSelect = document.querySelector('[data-subject-select]');
        var markInput = document.querySelector('[data-mark-input]');
        var markFeedback = document.getElementById('mark-feedback');

        function validateMark() {
            if (!subjectSelect || !markInput) {
                return;
            }

            var option = subjectSelect.options[subjectSelect.selectedIndex];
            var max = option ? parseFloat(option.getAttribute('data-max')) : NaN;
            var mark = parseFloat(markInput.value);

            markInput.removeAttribute('max');

            if (!Number.isNaN(max)) {
                markInput.setAttribute('max', String(max));
            }

            if (markInput.value === '') {
                setFeedback(markFeedback, 'Marks must be numeric and within maximum marks.', null);
                markInput.classList.remove('is-valid', 'is-invalid');
                return;
            }

            if (Number.isNaN(mark) || mark < 0) {
                markInput.classList.add('is-invalid');
                markInput.classList.remove('is-valid');
                setFeedback(markFeedback, 'Marks should be numeric and cannot be negative.', 'is-bad');
                return;
            }

            if (!Number.isNaN(max) && mark > max) {
                markInput.classList.add('is-invalid');
                markInput.classList.remove('is-valid');
                setFeedback(markFeedback, 'Marks cannot be greater than ' + max + '.', 'is-bad');
                return;
            }

            markInput.classList.add('is-valid');
            markInput.classList.remove('is-invalid');
            setFeedback(markFeedback, 'Marks are within the allowed range.', 'is-good');
        }

        if (subjectSelect && markInput) {
            subjectSelect.addEventListener('change', validateMark);
            markInput.addEventListener('input', validateMark);
            validateMark();
        }

        document.querySelectorAll('[data-print-result]').forEach(function (button) {
            button.addEventListener('click', function () {
                window.print();
            });
        });
    });
})();
