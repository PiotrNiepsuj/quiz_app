// General:
const csrfToken = document.body.getAttribute('data-csrf-token');
const communicateElement = document.getElementById('students-teachers-oprations-communicate');

function showCommunicate(result, successCommunicate) {
    communicateElement.classList.remove('teacher-success', 'teacher-error');
    if (result.success) {
        communicateElement.textContent = successCommunicate
        communicateElement.classList.add('teacher-success')
    } else {
        communicateElement.textContent = result.error
        communicateElement.classList.add('teacher-error')
    }
}


// For students
const teacherUsernameElement = document.getElementById('teacher-username');
const assignTeacherElement = document.getElementById('assign');
const teachersListElement = document.getElementById('teachers-list');
const deleteTeacherButtonsList = document.querySelectorAll('.delete-teacher')
let noTeachersElement = document.getElementById('no-teachers');

if (assignTeacherElement)
    assignTeacherElement.addEventListener('click', async () => {
        const teacherUsername = teacherUsernameElement.value
        if (teacherUsername !== '') {
            const teachers = getTeachersList()

            if (!teachers.includes(teacherUsername)) {
                try {
                    assignTeacherElement.disabled = true
                    const result = await tryToAssignTeacher()

                    showCommunicate(result, 'Przypisano pomyślnie, oczekiwanie na potwierdzenie przez nauczyciela')

                    if (result.success) {
                        if (noTeachersElement) {
                            noTeachersElement.remove()
                            noTeachersElement = null
                        }
                        addTeacherElement(teacherUsername)
                        teacherUsernameElement.value = ''
                    }
                } catch (error) {
                    showCommunicate({
                        success: false,
                        error: 'Wystąpił błąd komunikacji z serwerem.'
                    })
                } finally {
                    assignTeacherElement.disabled = false
                }

            } else {
                showCommunicate({
                    success: false,
                    error: "Już przypisałeś tego nauczyciela"
                })
            }
        }
    })

if (deleteTeacherButtonsList)
    deleteTeacherButtonsList.forEach(button => buttonTeachersDeleteAddEventListner(button))

function getTeachersList() {
    return Array.from(teachersListElement.children).map(child => child.getAttribute('data-teacher'))
}

async function tryToAssignTeacher() {
    const formToSend = new FormData()
    formToSend.append('teacherUsername', teacherUsernameElement.value)
    formToSend.append('csrfToken', csrfToken);

    const response = await fetch('actions/assign_student_to_teacher.php', {
        method: 'POST',
        body: formToSend
    })

    if (response.ok) {
        return await response.json()
        // console.error(await response.text())
        // throw Error('Coś poszło nie tak')
    } else {
        console.error(await response.text())
        throw Error('Coś poszło nie tak')
    }
}

function addTeacherElement(teacherUsername) {
    const li = document.createElement('li')
    li.setAttribute('data-teacher', teacherUsername)

    const span = document.createElement('span')
    span.textContent = `${teacherUsername} - oczekuje`

    const button = document.createElement('button')
    button.className = 'delete-teacher'
    button.setAttribute('data-teacher-username', teacherUsername)
    button.textContent = 'Usuń nauczyciela'
    buttonTeachersDeleteAddEventListner(button)

    li.append(span)
    li.append(button)
    teachersListElement.appendChild(li)
}

function buttonTeachersDeleteAddEventListner(button) {
    button.addEventListener('click', async () => {
        try {
            button.disabled = true
            const teacherUsername = button.getAttribute('data-teacher-username')
            const result = await tryToDeleteTeacher(teacherUsername)

            showCommunicate(result, 'Usunięto nauczyciela!')

            if (result.success) {
                button.parentElement.remove()
                if (teachersListElement.children.length === 0) {
                    noTeachersElement = document.createElement('p')
                    noTeachersElement.id = 'no-teachers'
                    noTeachersElement.textContent = 'Brak przypisanych nauczycieli'
                    teachersListElement.append(noTeachersElement)
                }
            }
        } catch (error) {
            showCommunicate({
                success: false,
                error: 'Wystąpił błąd podczas usuwania'
            })
        } finally {
            button.disabled = false
        }
    })
}

async function tryToDeleteTeacher(teacherUsername) {
    const formToSend = new FormData();
    formToSend.append('teacherUsername', teacherUsername);
    formToSend.append('csrfToken', csrfToken);

    return await tryToDelete(formToSend)
}


// For teachers
const studentsListElement = document.getElementById('students-list');
const deleteStudentButtonsList = document.querySelectorAll('.delete-student')
let noStudentsElement = document.getElementById('no-students')

if (deleteStudentButtonsList)
    deleteStudentButtonsList.forEach(button => buttonStudentsDeleteAddEventListner(button))

function buttonStudentsDeleteAddEventListner(button) {
    button.addEventListener('click', async () => {
        try {
            button.disabled = true
            const studentUsername = button.getAttribute('data-student-username')
            const result = await tryToDeleteStudent(studentUsername)

            showCommunicate(result, 'Usunięto ucznia!')

            if (result.success) {
                button.parentElement.remove()
                if (studentsListElement.children.length === 0) {
                    noStudentsElement = document.createElement('p')
                    noStudentsElement.id = 'no-students'
                    noStudentsElement.textContent = 'Brak przypisanych uczniów'
                    studentsListElement.append(noStudentsElement)
                }
            }
        } catch (error) {
            showCommunicate({
                success: false,
                error: 'Wystąpił błąd podczas usuwania'
            })
        } finally {
            button.disabled = false
        }
    })
}

async function tryToDeleteStudent(studentUsername) {
    const formToSend = new FormData();
    formToSend.append('studentUsername', studentUsername);
    formToSend.append('csrfToken', csrfToken);

    return await tryToDelete(formToSend)
}

async function tryToDelete(formToSend){
    const response = await fetch('actions/delete_student_teacher.php', {
        method: 'POST',
        body: formToSend
    })

    if (response.ok) {
        // console.error(await response.text())
        // throw Error('Coś poszło nie tak')
        return await response.json()
    } else {
        console.error(await response.text())
        throw Error('Coś poszło nie tak')
    }
}