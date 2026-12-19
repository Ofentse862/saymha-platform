document.querySelectorAll('textarea[data-limit]').forEach(field => {
    const count = document.getElementById(field.id + '-count');
    function update() {
        const words = (field.value.match(/\S+/gu) || []).length;
        const excess = words - Number(field.dataset.limit);
        count.textContent = words + ' / ' + field.dataset.limit + ' words';
        field.setCustomValidity(excess > 0 ? 'Remove ' + excess + ' words to continue.' : '');
    }
    field.addEventListener('input', update);
    update();
});
