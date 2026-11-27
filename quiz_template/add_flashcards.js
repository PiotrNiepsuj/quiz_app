function addFlashcard() {
    let questionsDiv = document.getElementById("questions");
    let cardCount = questionsDiv.querySelectorAll(".question-container").length + 1;
    
    let cardHtml = `
        <div class="question-container">
            <div class="question-block">
                <label for="question_${cardCount}">Fiszka ${cardCount} - Pytanie:</label>
                <input type="text" maxlength="120" id="question_${cardCount}" name="question[]" placeholder="Wpisz pytanie..." required>
            </div>
            <div class="answers-block">
                <div class="answer-row">
                    <label style="margin-right: 1vw;">Odpowiedź:</label>
                    <input type="text" maxlength="120" class="question-input" name="answear[]" placeholder="Wpisz odpowiedź..." required style="flex-grow: 1;">
                </div>
            </div>
            <button type="button" class="remove-question" onclick="removeFlashcard(this)">Usuń kartę</button>
        </div>
    `;

    // Wstawia przed przyciskiem "Dodaj kartę"
    let existingButton = document.querySelector(".add-question-button");
    if (existingButton) {
        existingButton.insertAdjacentHTML('beforebegin', cardHtml);
    } else {
        questionsDiv.insertAdjacentHTML("beforeend", cardHtml);
    }
    
    renumberCards();
    updateAddButton();
}

function removeFlashcard(button) {
    let container = button.closest(".question-container");
    if (container) {
        container.remove();
        renumberCards();
        updateAddButton();
    }
}

function renumberCards() {
    let containers = document.querySelectorAll("#questions .question-container");
    containers.forEach((container, index) => {
        let number = index + 1;
        let label = container.querySelector(".question-block label");
        let input = container.querySelector(".question-block input");
        label.textContent = `Fiszka ${number} - Pytanie:`;
        input.id = `question_${number}`;
    });
}

function updateAddButton() {
    let existingButton = document.querySelector(".add-question-button");
    if (existingButton) existingButton.remove();
    
    let questionsDiv = document.getElementById("questions");
    let buttonHtml = '<button type="button" class="add-question-button" onclick="addFlashcard()">Dodaj kartę</button>';
    questionsDiv.insertAdjacentHTML("beforeend", buttonHtml);
}

// Startuj z jedną fiszką
document.addEventListener("DOMContentLoaded", updateAddButton);
document.addEventListener("DOMContentLoaded", addFlashcard);