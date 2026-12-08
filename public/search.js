(() => {
    for (const input of document.querySelectorAll('input[data-debounce]')) {
        const form = input.form;
        const initial = input.value.trim();
        let timer;

        const send = () => {
            if (input.value.trim() === initial) {
                return;
            }
            const params = new URLSearchParams(new FormData(form));
            for (const [name, value] of [...params]) {
                if (value === '') {
                    params.delete(name);
                }
            }
            if (!params.has(input.name)) {
                params.set(input.name, '');
            }
            window.location.replace(form.getAttribute('action') + '?' + params);
        };

        input.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(send, Number(input.dataset.debounce));
        });
        form.addEventListener('submit', () => clearTimeout(timer));

        if (new URLSearchParams(window.location.search).has(input.name)) {
            input.focus();
            input.setSelectionRange(input.value.length, input.value.length);
        }
    }
})();
