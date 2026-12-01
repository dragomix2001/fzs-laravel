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

function gradeFromPoints(points) {
    if (points === 0) return 0;
    if (points <= 50) return 5;
    if (points <= 60) return 6;
    if (points <= 70) return 7;
    if (points <= 80) return 8;
    if (points <= 90) return 9;
    if (points <= 100) return 10;
    return 0;
}

function initializeCandidateForm() {
    document.getElementById('JMBG')?.addEventListener('focusout', (event) => {
        const jmbg = event.currentTarget.value;
        if (jmbg.length < 7) return;

        const millennium = jmbg[4] === '0' ? '2' : '1';
        const birthDate = document.getElementById('DatumRodjenja');
        if (birthDate) {
            birthDate.value = `${jmbg.slice(0, 2)}.${jmbg.slice(2, 4)}.${millennium}${jmbg.slice(4, 7)}.`;
        }
    });

    const gradeInputIds = ['SrednjaOcena1', 'SrednjaOcena2', 'SrednjaOcena3', 'SrednjaOcena4'];
    const gradeSelectIds = ['prviRazred', 'drugiRazred', 'treciRazred', 'cetvrtiRazred'];
    if (!document.getElementById(gradeInputIds[0])) return;

    const updateTotalScore = () => {
        const total = getNumericValue('BrojBodovaSkola') + getNumericValue('BrojBodovaTest');
        const totalInput = document.getElementById('ukupniBrojBodova');
        if (totalInput) totalInput.value = total.toFixed(2);
    };

    const updateSchoolGrades = () => {
        const gradeTotal = gradeInputIds.reduce((total, id) => total + getNumericValue(id), 0);
        const average = gradeTotal / gradeInputIds.length;
        const averageInput = document.getElementById('SrednjaOcenaSrednjaSkola');
        const schoolPoints = document.getElementById('BrojBodovaSkola');
        const successSelect = document.getElementById('OpstiUspehSrednjaSkola');

        if (averageInput) averageInput.value = average.toFixed(2);
        if (schoolPoints) schoolPoints.value = (gradeTotal * 3).toFixed(2);
        if (successSelect) successSelect.value = gradeCategory(average);
        updateTotalScore();
    };

    gradeInputIds.forEach((id, index) => {
        document.getElementById(id)?.addEventListener('change', (event) => {
            const gradeSelect = document.getElementById(gradeSelectIds[index]);
            if (gradeSelect) {
                gradeSelect.value = gradeCategory(Number.parseFloat(event.currentTarget.value) || 0);
            }
            updateSchoolGrades();
        });
    });

    document.getElementById('SrednjaOcenaSrednjaSkola')?.addEventListener('change', (event) => {
        const successSelect = document.getElementById('OpstiUspehSrednjaSkola');
        if (successSelect) {
            successSelect.value = gradeCategory(Number.parseFloat(event.currentTarget.value) || 0);
        }
    });

    ['BrojBodovaSkola', 'BrojBodovaTest'].forEach((id) => {
        document.getElementById(id)?.addEventListener('change', updateTotalScore);
    });
}

function initializeIndividualExamRegistration() {
    const lookupButton = document.getElementById('asdasd');
    if (!lookupButton) return;

    lookupButton.addEventListener('click', async (event) => {
        event.preventDefault();
        try {
            const result = await window.request('/prijava/vratiKandidataPrijava', {
                method: 'POST',
                data: { id: document.getElementById('brojIndeksa').value },
            });
            document.getElementById('kandidat_id').value = result.student.id;
            document.getElementById('jmbg').value = result.student.jmbg;
            document.getElementById('imeKandidata').value = result.student.imeKandidata;
            document.getElementById('prezimeKandidata').value = result.student.prezimeKandidata;
            document.getElementById('studijskiProgram_id').value = result.student.studijskiProgram_id;

            if (!window.location.pathname.includes('/prijava/predmet/')) {
                document.getElementById('predmet_id').innerHTML = result.predmeti;
            }
        } catch (error) {
            alert(error.message);
        }
    });

    document.getElementById('predmet_id')?.addEventListener('change', async (event) => {
        try {
            const result = await window.request('/prijava/vratiPredmetPrijava', {
                method: 'POST',
                data: {
                    id: event.currentTarget.value,
                    kandidat: document.getElementById('kandidat_id').value,
                },
            });
            document.getElementById('tipPredmeta_id').value = result.tipPredmeta;
            document.getElementById('godinaStudija_id').value = result.godinaStudija;
            document.getElementById('tipStudija_id').value = result.tipStudija;
            document.getElementById('profesor_id').innerHTML = result.profesori;
        } catch (error) {
            alert(error.message);
        }
    });
}

function initializeBulkSubjectRegistration() {
    const studentSearch = document.getElementById('studentSearch');
    const dataElement = document.getElementById('student-search-data');
    if (!studentSearch || !dataElement) return;

    const students = JSON.parse(dataElement.textContent);
    const studentId = document.getElementById('addStudentList');
    const studentOptions = document.getElementById('studentSearchOptions');

    students.forEach((student) => {
        const option = document.createElement('option');
        option.value = student.label;
        studentOptions.append(option);
    });

    studentSearch.addEventListener('input', () => {
        const selectedStudent = students.find((student) => student.label === studentSearch.value);
        studentId.value = selectedStudent?.value ?? '';
    });

    const addButton = document.getElementById('addStudentButton');
    const addStudentToList = async (event) => {
        event.preventDefault();
        if (!studentId.value) {
            alert('Молимо изаберите студента из листе!');
            return;
        }

        try {
            const html = await window.request('/prijava/vratiKandidataPoBroju', {
                method: 'POST',
                data: { id: studentId.value },
                responseType: 'text',
            });
            document.getElementById('addStudentTableBody').insertAdjacentHTML('beforeend', html);
            studentSearch.value = '';
            studentId.value = '';
        } catch (error) {
            alert(error.message);
        }
    };

    addButton?.addEventListener('click', addStudentToList);
    studentSearch.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && studentId.value) addStudentToList(event);
    });
}

function initializeExamRecordCreation() {
    const rokSelect = document.getElementById('rok_id');
    const predmetSelect = document.getElementById('predmet_id');
    const profesorSelect = document.getElementById('profesor_id');
    const studentsBody = document.querySelector('#tabela tbody');
    if (!rokSelect || !studentsBody) return;

    document.getElementById('addStudentLink')?.addEventListener('click', (event) => {
        event.preventDefault();
        window.location.href = `/prijava/zaPredmet/${encodeURIComponent(predmetSelect.value)}`;
    });

    rokSelect.addEventListener('change', async () => {
        try {
            const result = await window.request('/zapisnik/vratiZapisnikPredmet', {
                data: { rokId: rokSelect.value },
            });
            predmetSelect.replaceChildren(...result.predmeti.map(({ id, naziv }) => new Option(naziv, id)));
            profesorSelect.replaceChildren(...result.profesori.map(({ id, ime, prezime }) => new Option(`${ime} ${prezime}`, id)));
        } catch (error) {
            console.error('Greška pri učitavanju predmeta i profesora:', error);
            alert(error.message);
        }
    });

    document.getElementById('ajaxSubmitPrijava')?.addEventListener('click', async (event) => {
        event.preventDefault();
        try {
            const result = await window.request('/zapisnik/vratiZapisnikStudenti', {
                data: {
                    rok_id: rokSelect.value,
                    predmet_id: predmetSelect.value,
                    profesor_id: profesorSelect.value,
                },
            });

            const messageContainer = document.getElementById('messageEmpty');
            messageContainer.replaceChildren();
            if (result.message) {
                const message = document.createElement('div');
                message.className = 'rounded-lg bg-cyan-50 border border-cyan-200 p-4 mb-4 text-cyan-800';
                message.setAttribute('role', 'status');
                message.textContent = result.message;
                messageContainer.append(message);
            }

            studentsBody.replaceChildren();
            for (const student of result.kandidati) {
                const row = studentsBody.insertRow();
                const checkboxCell = row.insertCell();
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.name = `odabir[${student.id}]`;
                checkbox.value = student.id;
                checkbox.checked = true;
                checkboxCell.append(checkbox);
                row.insertCell().textContent = student.brojIndeksa;
                row.insertCell().textContent = `${student.imeKandidata} ${student.prezimeKandidata}`;
            }
            document.getElementById('prijavaIspita_id').value = result.prijavaId;
        } catch (error) {
            console.error('Greška pri učitavanju studenata:', error);
            alert(error.message);
        }
    });
}

function initializeExamRecordReview() {
    const studentsBody = document.getElementById('addStudentTableBody');
    const studentSelect = document.getElementById('addStudentList');
    if (!studentsBody || !studentSelect) return;

    const gradeForScore = (score) => {
        if (score === 0) return 0;
        if (score <= 50) return 5;
        if (score <= 60) return 6;
        if (score <= 70) return 7;
        if (score <= 80) return 8;
        if (score <= 90) return 9;
        if (score <= 100) return 10;
        return 0;
    };

    studentsBody.addEventListener('input', (event) => {
        const scoreInput = event.target.closest('.brojBodova[data-index]');
        if (!scoreInput) return;

        const index = scoreInput.dataset.index;
        const grade = gradeForScore(Number(scoreInput.value));
        studentsBody.querySelectorAll('.konacnaOcena, .konacnaOcenaSlovima').forEach((field) => {
            if (field.dataset.index === index) field.value = grade;
        });
        studentsBody.querySelectorAll('.statusIspita').forEach((field) => {
            if (field.dataset.index === index) field.value = grade > 5 ? 1 : 2;
        });
    });

    studentsBody.addEventListener('change', (event) => {
        const gradeInput = event.target.closest('.konacnaOcena[data-index]');
        if (!gradeInput) return;

        studentsBody.querySelectorAll('.konacnaOcenaSlovima').forEach((field) => {
            if (field.dataset.index === gradeInput.dataset.index) field.value = gradeInput.value;
        });
    });

    const addStudentToList = async (event) => {
        event?.preventDefault();
        const id = Number(studentSelect.value);
        if (!Number.isInteger(id) || id < 1) {
            alert('Молимо изаберите студента из листе!');
            return;
        }

        try {
            const html = await window.request('/prijava/vratiKandidataPoBroju', {
                method: 'POST',
                data: { id },
                responseType: 'text',
            });
            studentsBody.insertAdjacentHTML('beforeend', html);
            studentSelect.value = '0';
        } catch (error) {
            alert(error.message);
        }
    };

    document.getElementById('addStudentButton')?.addEventListener('click', addStudentToList);
    studentSelect.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') addStudentToList(event);
    });
}

function initializeTemporaryExamEntry() {
    const examSelect = document.getElementById('addIspitList');
    const examsBody = document.getElementById('addIspitTableBody');
    if (!examSelect || !examsBody) return;

    const addExam = async (event) => {
        event.preventDefault();
        if (!examSelect.value) {
            alert('Молимо изаберите испит из листе!');
            return;
        }

        try {
            const html = await window.request('/prijava/vratiIspitPoId', {
                method: 'POST',
                data: { id: examSelect.value },
                responseType: 'text',
            });
            examsBody.insertAdjacentHTML('beforeend', html);
            examSelect.value = '';
        } catch (error) {
            alert(error.message);
        }
    };

    document.getElementById('addIspitButton')?.addEventListener('click', addExam);
    examSelect.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') addExam(event);
    });

    examsBody.addEventListener('input', (event) => {
        const scoreInput = event.target.closest('.brojBodova[data-index]');
        if (!scoreInput) return;

        const index = scoreInput.dataset.index;
        const grade = gradeFromPoints(Number(scoreInput.value) || 0);
        examsBody.querySelectorAll('.konacnaOcena, .konacnaOcenaSlovima').forEach((field) => {
            if (field.dataset.index === index) field.value = grade;
        });
    });

    examsBody.addEventListener('change', (event) => {
        const gradeInput = event.target.closest('.konacnaOcena[data-index]');
        if (!gradeInput) return;

        examsBody.querySelectorAll('.konacnaOcenaSlovima').forEach((field) => {
            if (field.dataset.index === gradeInput.dataset.index) field.value = gradeInput.value;
        });
    });
}

function initializeSingleExamGradeEditors() {
    document.querySelectorAll('.brojBodova').forEach((scoreInput) => {
        const grade = document.querySelector('.konacnaOcena');
        const gradeWords = document.querySelector('.konacnaOcenaSlovima');
        if (!grade || !gradeWords) return;

        const updateGrade = () => {
            const value = Number.parseInt(scoreInput.value, 10) || 0;
            const result = gradeFromPoints(value);
            grade.value = result;
            gradeWords.value = result;
        };

        scoreInput.addEventListener('input', updateGrade);
        if (document.getElementById('polaganje_id')) updateGrade();
        grade.addEventListener('change', () => {
            gradeWords.value = grade.value;
        });
    });
}

function initializeStudentBulkActions() {
    const form = document.getElementById('formaKandidatiOdabir');
    if (!form) return;

    const actions = [
        ['masovnaUplata', '/student/masovnaUplata'],
        ['masovniUpis', '/student/masovniUpis'],
    ];
    actions.forEach(([id, action]) => {
        const button = document.getElementById(id);
        if (!button || (id === 'masovniUpis' && button.dataset.action)) return;
        button.addEventListener('click', () => {
            form.action = action;
            form.requestSubmit();
        });
    });
}

function initializeMasterBulkEnrollment() {
    const button = document.getElementById('masovniUpis');
    const form = document.getElementById('formaKandidatiOdabir');
    if (!button?.dataset.action || !form) return;

    button.addEventListener('click', () => {
        form.action = button.dataset.action;
        form.requestSubmit();
    });
}

function initializeStatusUpdateLink() {
    const yearSelect = document.getElementById('skolskaGodinaPonovnogUpisa');
    const button = document.getElementById('buttonPonovnogUpisa');
    if (!yearSelect || !button) return;

    yearSelect.addEventListener('change', () => {
        button.href = `${button.dataset.baseUrl}${encodeURIComponent(yearSelect.value)}`;
    });
}

function initializePrefilledSelects() {
    for (const [selectId, hiddenId] of [
        ['tipStudija_id', 'tipStudijaHidden'],
        ['studijskiProgram_id', 'studijskiProgramHidden'],
        ['godinaStudija_id', 'godinaStudijaHidden'],
        ['tipPredmeta_id', 'tipPredmetaHidden'],
        ['status_id', 'statusHidden'],
    ]) {
        const select = document.getElementById(selectId);
        const selectedValue = document.getElementById(hiddenId);
        if (select && selectedValue) select.value = selectedValue.value;
    }
}

export function initializePageInteractions() {
    initializeCandidateForm();
    initializeIndividualExamRegistration();
    initializeBulkSubjectRegistration();
    initializeExamRecordCreation();
    initializeExamRecordReview();
    initializeTemporaryExamEntry();
    initializeSingleExamGradeEditors();
    initializeStudentBulkActions();
    initializeMasterBulkEnrollment();
    initializeStatusUpdateLink();
    initializePrefilledSelects();
}
