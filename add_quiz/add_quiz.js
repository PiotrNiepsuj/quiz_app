function addQuestion() {
    let questionsDiv = document.getElementById("questions");
    let questionCount = questionsDiv.querySelectorAll(".question-container").length + 1;
    let questionHtml = `
                <div class="question-container">
                    <div class="question-block">
                        <label for="question_${questionCount}">Pytanie ${questionCount}:</label>
                        <input type="text" maxlength="80" id="question_${questionCount}" name="questions[]" required>
                    </div>
                    <div class="answers-block">
                        <h3 class="form_label">Odpowiedzi na pytanie ${questionCount}:</h3>
                        <div class="answer-row">
                            <input type="radio" maxlength="40" class="correct-answer" id="correct_answer_${questionCount}_1" name="correct_answers[${questionCount}][]" value="1" required>
                            <input type="text" maxlength="40" class="question-input" id="answer_${questionCount}_1" name="answers[]" required>
                        </div>
                        <div class="answer-row">
                            <input type="radio" maxlength="40" class="correct-answer" id="correct_answer_${questionCount}_2" name="correct_answers[${questionCount}][]" value="2">
                            <input type="text" maxlength="40" class="question-input" id="answer_${questionCount}_2" name="answers[]" required>
                        </div>
                        <div class="answer-row">
                            <input type="radio" maxlength="40" class="correct-answer" id="correct_answer_${questionCount}_3" name="correct_answers[${questionCount}][]" value="3">
                            <input type="text" maxlength="40" class="question-input" id="answer_${questionCount}_3" name="answers[]" required>
                        </div>
                        <div class="answer-row">
                            <input type="radio" maxlength="40" class="correct-answer" id="correct_answer_${questionCount}_4" name="correct_answers[${questionCount}][]" value="4">
                            <input type="text" maxlength="40" class="question-input" id="answer_${questionCount}_4" name="answers[]" required>
                        </div>
                    </div>
                    <button type="button" class="remove-question" onclick="removeQuestion(this)">Usuń pytanie</button>
                </div>
            `;

    questionsDiv.insertAdjacentHTML("beforeend", questionHtml);
    addAddButton();
}

function removeQuestion(button) {
    let container = button.closest(".question-container");
    if (!container) return;
    container.remove();
    renumberQuestions();
    addAddButton();
}

function renumberQuestions() {
    let containers = document.querySelectorAll("#questions .question-container");
    containers.forEach((container, index) => {
        let number = index + 1;
        let questionLabel = container.querySelector(".question-block label");
        let questionInput = container.querySelector(".question-block input[type='text']");
        let answerLabel = container.querySelector(".answers-block label");
        questionLabel.textContent = `Pytanie ${number}:`;
        questionInput.id = `question_${number}`;
        answerLabel.textContent = `Odpowiedzi na pytanie ${number}:`;

        let radios = container.querySelectorAll(".answers-block input[type='radio']");
        let answers = container.querySelectorAll(".answers-block input[type='text']");
        radios.forEach((radio, answerIndex) => {
            let answerNumber = answerIndex + 1;
            radio.id = `correct_answer_${number}_${answerNumber}`;
            radio.name = `correct_answers[${number}][]`;
            radio.required = answerIndex === 0;
        });
        answers.forEach((answerInput, answerIndex) => {
            let answerNumber = answerIndex + 1;
            answerInput.id = `answer_${number}_${answerNumber}`;
        });
    });
}

function addAddButton() {
    let existingButton = document.querySelector("#questions .add-question-button");
    if (existingButton) {
        existingButton.remove();
    }
    let questionsDiv = document.getElementById("questions");
    let buttonHtml = '<button type="button" class="add-question-button" onclick="addQuestion()">Dodaj pytanie</button>';
    questionsDiv.insertAdjacentHTML("beforeend", buttonHtml);
}

document.addEventListener("DOMContentLoaded", addAddButton);