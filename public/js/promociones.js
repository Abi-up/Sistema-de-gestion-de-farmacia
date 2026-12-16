document.querySelectorAll('form:has([name="tipo_beneficio"])').forEach((form) => {
    const type = form.querySelector('[name="tipo_beneficio"]');
    const value = form.querySelector('[name="valor_beneficio"]');
    const quantity = form.querySelector('[name="cantidad_minima"]');
    const medications = form.querySelector('[name="medicamento_ids[]"]');
    const start = form.querySelector('[name="desde"]');
    const end = form.querySelector('[name="hasta"]');
    const today = start.min;
    const refresh = () => {
        const automatic = !!type.value;
        value.required = quantity.required = medications.required = automatic;
        value.max = type.value === 'PORCENTAJE' ? '100' : '999999.99';
        end.min = start.value > today ? start.value : today;
    };
    form.addEventListener('change', refresh);
    refresh();
});
