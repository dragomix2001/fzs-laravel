document.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') {
        event.preventDefault();
    }
});

const gradeInputIds = ['SrednjaOcena1', 'SrednjaOcena2', 'SrednjaOcena3', 'SrednjaOcena4'];
const gradeSelectIds = ['prviRazred', 'drugiRazred', 'treciRazred', 'cetvrtiRazred'];

function getNumericValue(id) {
    const value = Number.parseFloat(document.getElementById(id)?.value ?? '');
    return Number.isFinite(value) ? value : 0;
}

function gradeCategory(grade) {
    if (grade > 4.49) return 1;
    if (grade > 3.49) return 2;
    if (grade > 2.49) return 3;
    if (grade > 2) return 4;
    return 5;
}

function updateTotalScore() {
    const total = getNumericValue('BrojBodovaSkola') + getNumericValue('BrojBodovaTest');
    document.getElementById('ukupniBrojBodova').value = total.toFixed(2);
}

function updateSchoolGrades() {
    const gradeTotal = gradeInputIds.reduce((total, id) => total + getNumericValue(id), 0);
    const average = gradeTotal / gradeInputIds.length;

    document.getElementById('SrednjaOcenaSrednjaSkola').value = average.toFixed(2);
    document.getElementById('BrojBodovaSkola').value = (gradeTotal * 3).toFixed(2);
    document.getElementById('OpstiUspehSrednjaSkola').value = gradeCategory(average);
    updateTotalScore();
}

gradeInputIds.forEach((id, index) => {
    document.getElementById(id)?.addEventListener('change', (event) => {
        document.getElementById(gradeSelectIds[index]).value =
            gradeCategory(Number.parseFloat(event.currentTarget.value) || 0);
        updateSchoolGrades();
    });
});

document.getElementById('SrednjaOcenaSrednjaSkola')?.addEventListener('change', (event) => {
    document.getElementById('OpstiUspehSrednjaSkola').value =
        gradeCategory(Number.parseFloat(event.currentTarget.value) || 0);
});

['BrojBodovaSkola', 'BrojBodovaTest'].forEach((id) => {
    document.getElementById(id)?.addEventListener('change', updateTotalScore);
});
