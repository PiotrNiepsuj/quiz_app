const whereToAdd = document.querySelector("main")
const avatar = document.querySelector("#avatar")
const changeAvatarElement = document.getElementById("change-avatar")
const fileInput = document.createElement("input")
fileInput.type = "file"
fileInput.accept = "image/*"
fileInput.className = "avatar-invisible-input"
whereToAdd.append(fileInput)

changeAvatarElement.addEventListener("click", sendPhoto)

function sendPhoto()
{
    fileInput.click()
}

fileInput.addEventListener("change", async (e) => {
    const file = e.target.files?.[0]
    if (!file) return

    try {
        const formData = new FormData()
        formData.append("avatar", file)
        const csrfToken = changeAvatarElement.getAttribute('data-csrf-token')
        formData.append("csrf_token", csrfToken)

        const response = await fetch('actions/upload_avatar.php', {
            method: 'POST',
            body: formData
        })

        const data = await response.json()

        if (!response.ok || !data.success)
            throw Error(data.message || data.error || 'Upload nieudany')

        updateDisplayedAvatar(data.path)

    } catch (error) {
        console.error(error)
    } finally {
        fileInput.value = ''
    }
})

function updateDisplayedAvatar(path) {
    avatar.src = path
}