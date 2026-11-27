const mainElement = document.querySelector("main");
const messageElement = document.getElementById("deck-action-message");

if (mainElement) {
    const csrfToken = mainElement.getAttribute("data-csrf-token");

    document.querySelectorAll(".ban-deck-btn").forEach((button) => {
        button.addEventListener("click", async () => {
            const deckId = parseInt(button.getAttribute("data-deck-id"), 10);
            const action = button.getAttribute("data-action");

            if (!deckId || (action !== "ban" && action !== "unban")) {
                showMessage("Nieprawidlowe dane akcji.", true);
                return;
            }

            try {
                button.disabled = true;

                const response = await fetch("actions/ban_flashcard_deck.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify({
                        deck_id: deckId,
                        action: action,
                        csrf_token: csrfToken
                    })
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || "Nie udalo sie zaktualizowac talii.");
                }

                updateCardState(deckId, data.is_banned === 1);
                showMessage(data.message || "Status talii zostal zmieniony.", false);
            } catch (error) {
                showMessage(error.message || "Wystapil blad.", true);
            } finally {
                button.disabled = false;
            }
        });
    });
}

function updateCardState(deckId, isBanned) {
    const card = document.getElementById(`deck-card-${deckId}`);
    if (!card) return;

    const button = card.querySelector(".ban-deck-btn");
    if (!button) return;

    button.setAttribute("data-action", isBanned ? "unban" : "ban");
    button.textContent = isBanned ? "Odbanuj" : "Zbanuj";

    const openLink = card.querySelector(".deck_button");
    let bannedText = card.querySelector(".deck-banned-text");

    if (isBanned) {
        if (openLink) openLink.style.display = "none";

        if (!bannedText) {
            bannedText = document.createElement("p");
            bannedText.className = "deck-banned-text";
            bannedText.textContent = "Talia jest zbanowana";
            card.insertBefore(bannedText, button);
        }
    } else {
        if (openLink) {
            openLink.style.display = "inline";
        } else {
            const newLink = document.createElement("a");
            newLink.textContent = "Otwórz talię";
            newLink.className = "deck_button";
            newLink.href = `quiz_template/flashcards_template.php?deck_id=${deckId}`;
            card.insertBefore(newLink, button);
        }

        if (bannedText) bannedText.remove();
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

