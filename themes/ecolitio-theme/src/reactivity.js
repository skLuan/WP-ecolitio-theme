export default function() {
    const form = document.querySelector('.sabway-form');
    if (!form) return;

    const attributeMap = {
        'voltage': 'Voltios',
        'amperage': 'Amperios',
        'ubicacion-de-bateria': 'Ubicación de batería',
        'tipo-de-conector': 'Tipo de conector'
    };

    const handler = function(event) {
        const target = event.target;
        if ((target.tagName !== 'INPUT' && target.tagName !== 'SELECT') || !attributeMap[target.name]) return;

        let value;
        if (target.type === 'checkbox') {
            value = target.checked ? 'Checked' : 'Unchecked';
        } else if (target.type === 'radio') {
            if (!target.checked) return;
            value = target.value;
        } else if (target.tagName === 'SELECT') {
            value = target.options[target.selectedIndex].text;
        } else {
            value = target.value;
        }

        const attributeName = attributeMap[target.name];
        const sanitizedId = attributeName.replace(/\s+/g, '-').toLowerCase();
        const element = document.querySelector(`#final-check-${sanitizedId} .ec-form-value`);
        if (element) {
            element.textContent = value;
        }
    };

    form.addEventListener('input', handler);
    form.addEventListener('change', handler);
}