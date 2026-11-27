// Author: Ignacy Aleksander Setlak

const accountElement = document.getElementById("account")

accountElement.addEventListener("click", checkIfLoggedIn)


const basePath = getBasePath()

function checkIfLoggedIn() {
    fetch(`${basePath}/actions/check_if_logged_in.php`, {
        method: "POST",
    })
        .then((res) => {
            if (!res.ok) {
                throw new Error("Nie udało się sprawdzić statusu logowania.")
            }
            return res.text()
        })
        .then((res) => {
            if (res.trim() === "yes") {
                createOptionsElement()
            } else {
                window.location.href = `${basePath}/login.php`
            }
        })
        .catch((err) => {
            console.error(err)
        })
}

function createOptionsElement() {
    const popupId = "account-options-popup"
    const existingPopup = document.getElementById(popupId)

    if (existingPopup) {
        existingPopup.remove()
        return
    }

    const rect = accountElement.getBoundingClientRect()

    const popup = document.createElement("div")
    popup.className = 'profile-options-popup'
    popup.id = popupId

    // Object.assign(popup.style, {
    //     top: `${rect.bottom + 8}px`,
    //     left: `${Math.max(8, rect.right - 160)}px`,
    // })

    const profileBtn = document.createElement("button")
    profileBtn.type = "button"
    profileBtn.textContent = "Profil"

    const logoutBtn = document.createElement("button")
    logoutBtn.type = "button"
    logoutBtn.textContent = "Wyloguj";

    [profileBtn, logoutBtn].forEach((btn) => {
        btn.className = 'profile-options-button'
        btn.addEventListener("mouseenter", () => (btn.style.background = "#e6eef3"))
        btn.addEventListener("mouseleave", () => (btn.style.background = "#f3f6f8"))
    })

    profileBtn.addEventListener("click", () => {
        closePopup()
        showProfile()
    })

    logoutBtn.addEventListener("click", async () => {
        logoutBtn.disabled = true
        const oldText = logoutBtn.textContent
        logoutBtn.textContent = "Wylogowywanie..."

        try {
            await logout()
            closePopup()
            showToast('Wylogowano pomyślnie')
            setTimeout(() => {
                window.location.href = `${basePath}/index.php`
            }, 900)
        } catch (err) {
            console.error(err)
            showToast("Nie udało się wylogować.", 'error', 1800)
        } finally {
            logoutBtn.disabled = false
            logoutBtn.textContent = oldText
        }
    })

    popup.appendChild(profileBtn)
    popup.appendChild(logoutBtn)
    accountElement.appendChild(popup)

    function closePopup() {
        document.removeEventListener("click", onOutsideClick, true)
        document.removeEventListener("keydown", onEsc)
        popup.remove()
    }

    function onOutsideClick(e) {
        if (!popup.contains(e.target) && !accountElement.contains(e.target)) {
            closePopup()
        }
    }

    function onEsc(e) {
        if (e.key === "Escape") {
            closePopup()
        }
    }

    // Timeout, not to let the opening click close the popup
    setTimeout(() => document.addEventListener("click", onOutsideClick, true), 0)
    document.addEventListener("keydown", onEsc)
}

async function logout() {
    const res = await fetch(`${basePath}/actions/log_out.php`, {
        method: "POST"
    })

    if (!res.ok) {
        throw new Error("Nie udało się wylogować.")
    }
}

function showToast(message, type = "success", duration = 1200) {
    const toast = document.createElement("div")
    toast.textContent = message
    toast.className = `toast ${type}-toast`

    document.body.appendChild(toast)

    requestAnimationFrame(() => {
        toast.classList.add("toast-visible")
    })

    setTimeout(() => {
        toast.classList.remove("toast-visible")
        setTimeout(() => toast.remove(), 220)
    }, duration)
}


function showProfile() {
    location.href = getBasePath() + "/account.php"
}

function getBasePath() {
    const script = document.currentScript || document.querySelector('script[src*="assets/js/profile_button.js"]')

    if (script && script.src) {
        try {
            const path = new URL(script.src, window.location.origin).pathname
            const base = path.replace(/\/assets\/js\/profile_button\.js$/, '')

            return base === '/' ? '' : base
        } catch (err) {
            console.warn('Nie udało się ustalić basePath ze src skryptu.', err)
        }
    }

    return ''
}
