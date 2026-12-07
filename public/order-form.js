(() => {
    const form = document.getElementById('order-form');
    const container = document.getElementById('order-lines');
    const template = document.getElementById('line-template');
    const addButton = document.getElementById('add-line');
    const total = document.getElementById('order-total');
    let nextIndex = container.children.length;

    const updateTotal = () => {
        let sum = 0;
        for (const line of container.querySelectorAll('.app-line')) {
            const price = Number(line.querySelector('select').selectedOptions[0].dataset.price || 0);
            const input = line.querySelector('input');
            const quantity = Number(input.value);
            if (Number.isInteger(quantity) && quantity >= 1 && quantity <= Number(input.max)) {
                sum += price * quantity;
            }
        }
        total.textContent = String(sum).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' Ar';
    };

    const showRemoveButtons = () => {
        for (const button of container.querySelectorAll('.app-line-remove')) {
            button.hidden = false;
        }
    };

    addButton.addEventListener('click', () => {
        container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__index__', nextIndex++));
        showRemoveButtons();
    });

    container.addEventListener('click', (event) => {
        const button = event.target.closest('.app-line-remove');
        if (button) {
            button.closest('.app-line').remove();
            updateTotal();
        }
    });

    form.addEventListener('input', updateTotal);
    addButton.hidden = false;
    showRemoveButtons();
    updateTotal();
})();
