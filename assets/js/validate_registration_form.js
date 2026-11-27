// Author: Ignacy Aleksander Setlak

let message = document.getElementById('message')

let messages = []

function updateMessageDisplay(){
    if (!message) return
    message.innerHTML = messages.join('<br>')
}
function error(object, text)
{
    if (!object) return
    object.setCustomValidity('Invalid')

    if (!messages.includes(text)){
        messages.push(text)
        updateMessageDisplay()
    }
}

function clearError(object, text)
{
    if (!object) return
    object.setCustomValidity('')
    const index = messages.indexOf(text)
    if (index > -1) {
        messages.splice(index, 1)
        updateMessageDisplay()
    }
}

// Checking if password and confirm password are the same
let password = document.getElementById('password')
let confirmPassword = document.getElementById('confirm_password')

function validatePassword()
{
    if (!password || !confirmPassword) return

    if (password.value === confirmPassword.value){
        clearError(confirmPassword, "Hasła nie są identyczne!")
    }
    else{
        error(confirmPassword, "Hasła nie są identyczne!")
    }
}

if (password) password.addEventListener('change', validatePassword)
if (confirmPassword) confirmPassword.addEventListener('change', validatePassword)


// Checking if an email is already used
let email = document.getElementById('email')

function isEmailAlreadyUsed()
{
    if (!email) return

    const form = new FormData()

    form.append('email', email.value)

    fetch('actions/check_email.php',{
        method: 'POST',
        body: form
    })
        .then(response => response.text())
        .then(result => {
            result = result.trim()
            if (result === 'yes'){
                error(email,'Ten email został już wykorzystany, użyj innego.')
            }
            else if (result === 'no'){
                clearError(email, "Ten email został już wykorzystany, użyj innego.")
            } else {
                error(email, `Błąd w komunikacji z bazą danych: ${result}`)
            }
            console.log(result)
        })
}

if (email) email.addEventListener('change', isEmailAlreadyUsed)


// Checking if the username already exists
let username = document.getElementById('username')

function doesUsernameAlreadyExist()
{
    if (!username) return

    const form = new FormData()

    form.append('username', username.value)

    fetch('actions/check_username.php', {
        method: 'POST',
        body: form
    })
    .then(response => response.text())
    .then(result => {
        if (result.trim() === 'yes'){
            error(username,'Ta nazwa użytkownika już istnieje. Użyj innej!')
        }
        else{
            clearError(username, 'Ta nazwa użytkownika już istnieje. Użyj innej!')
        }
    })
}

if (username) username.addEventListener('change', doesUsernameAlreadyExist)
