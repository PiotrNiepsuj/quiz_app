const mainElement = document.querySelector("main");
const messageElement = document.getElementById("quiz-action-message");

if (mainElement) {
    const csrfToken = mainElement.getAttribute("data-csrf-token");

    document.querySelectorAll(".ban-quiz-btn").forEach((button) => {
        button.addEventListener("click", async () => {
            const quizId = parseInt(button.getAttribute("data-quiz-id"), 10);
            const action = button.getAttribute("data-action");

            if (!quizId || (action !== "ban" && action !== "unban")) {
                showMessage("Nieprawidlowe dane akcji.", true);
                return;
            }

            try {
                button.disabled = true;

                const response = await fetch("actions/ban_quiz.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify({
                        quiz_id: quizId,
                        action: action,
                        csrf_token: csrfToken
                    })
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || "Nie udalo sie zaktualizowac quizu.");
                }

                updateCardState(quizId, data.is_banned === 1);
                showMessage(data.message || "Status quizu zostal zmieniony.", false);
            } catch (error) {
                showMessage(error.message || "Wystapil blad.", true);
            } finally {
                button.disabled = false;
            }
        });
    });
}

function updateCardState(quizId, isBanned) {
    const card = document.getElementById(`quiz-card-${quizId}`);
    if (!card) return;

    const button = card.querySelector(".ban-quiz-btn");
    if (!button) return;

    button.setAttribute("data-action", isBanned ? "unban" : "ban");
    button.textContent = isBanned ? "Odbanuj" : "Zbanuj";

    let openLink = card.querySelector(".quiz_button");
    let bannedText = card.querySelector(".quiz-banned-text");

    if (isBanned) {
        if (openLink) openLink.style.display = "none";

        if (!bannedText) {
            bannedText = document.createElement("p");
            bannedText.className = "quiz-banned-text";
            bannedText.textContent = "Quiz jest zbanowany";
            card.insertBefore(bannedText, button);
        }
    } else {
        if (bannedText) bannedText.remove();

        if (openLink) {
            openLink.style.display = "inline-flex";
        } else {
            openLink = document.createElement("a");
            openLink.className = "quiz_button";
            openLink.href = `prawdziwe_quiz_template/settings.html?quiz_id=${quizId}`;
            openLink.textContent = "Rozpocznij";
            card.insertBefore(openLink, button);
        }
    }
}

function showMessage(message, isError) {
    if (!messageElement) {
        return;
    }

    messageElement.textContent = message;
    messageElement.style.display = "block";
    messageElement.style.color = isError ? "#c62828" : "#2e7d32";
}
