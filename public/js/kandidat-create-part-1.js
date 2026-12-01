document.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') {
        event.preventDefault();
    }
});

document.getElementById('JMBG')?.addEventListener('focusout', (event) => {
    const jmbg = event.currentTarget.value;
    if (jmbg.length < 7) {
        return;
    }

    const millennium = jmbg[4] === '0' ? '2' : '1';
    document.getElementById('DatumRodjenja').value =
        `${jmbg.slice(0, 2)}.${jmbg.slice(2, 4)}.${millennium}${jmbg.slice(4, 7)}.`;
});
