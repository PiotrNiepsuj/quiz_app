let deck_number = window.location.search.split("deck_id=")[1];

document.getElementById("save_button").addEventListener("click", () => {
    fetch(`flashcards_template.php?action=save&deck_number=${encodeURIComponent(deck_number)}`)
        .then(response => response.json())
        .then(data => {
            if (data) {
                document.getElementById("err_box").style.display = "flex";
                document.getElementById("save_err").textContent = "Talia została już zapisana!";
            } else {
                fetch(`flashcards_template.php?action=save_deck&deck_number=${encodeURIComponent(deck_number)}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data) {
                            document.getElementById("err_box").style.display = "flex";
                            document.getElementById("save_err").textContent = "Pomyślnie zapisano!";
                        } else {
                            document.getElementById("err_box").style.display = "flex";
                            document.getElementById("save_err").textContent = "Błąd! Nie udało się zapisać.";
                        }
                    })
                    .catch(err => console.log(err))
            }
        })
        .catch(err => console.log(err))
})
document.getElementById("x").addEventListener("click", () => {
    document.getElementById("err_box").style.display = "none";
})
// Pobranie danych z backendu (flashcards)
fetch(`flashcards_template.php?action=test&deck_number=${encodeURIComponent(deck_number)}`)
    .then(async (response) => {
        const raw = await response.text();
        console.log("RAW TEST RESPONSE:", raw); // <- dosłowna odpowiedź z PHP
        return JSON.parse(raw);
    })
    .then(data => {
        let flashcards_numerated, flashcards;
        [flashcards_numerated, flashcards] = data;
        let card_number = 0;  
        let flipped = false;   
        let iffirst = true;   
        let voted = false;     
        let known = false;
        let unknown = [];
        let unknown_numerated = [];
        document.querySelector(".card_container").textContent = flashcards_numerated[0];
        document.getElementById("max").textContent = flashcards_numerated.length;
        document.getElementById("info_box").textContent = "";
        document.getElementById("current").textContent = card_number + 1;


        document.querySelector(".card_container").addEventListener("click", () => {
            if (known === true) {

                document.querySelector(".card_container").innerHTML = "Wszystko już wiesz 🥳!!!"
                return;
            }
            voted = false;
            document.getElementById("optionBox").innerText = "";


            if (!voted) {
                flipped = check_current_flashcard_state(
                    flashcards_numerated,
                    flashcards,
                    card_number,
                    flipped
                );
            }

            if (flipped) {
                document.getElementById("incorrect").style.display = "flex";
                document.getElementById("correct").style.display = "flex";
            } else {
                document.getElementById("incorrect").style.display = "none";
                document.getElementById("correct").style.display = "none";
            }

            return [flipped, card_number];
        });

        document.getElementById("incorrect").addEventListener("click", () => {

            // Dodanie karty do powtórki
            if (!voted && flipped) {
                unknown_numerated[unknown_numerated.length] = flashcards_numerated[card_number];
                unknown[flashcards_numerated[card_number]] =
                    flashcards[flashcards_numerated[card_number]];

                voted = true;
                document.getElementById("optionBox").innerText = "Nie wiem";
                document.getElementById("loading_box").innerText = "Trwa wczytywanie następnej karty"
                setTimeout(() => {
                    card_number++;
                    if (card_number === flashcards_numerated.length) {
                        newCards();
                    }

                    flipped = check_current_flashcard_state(
                        flashcards_numerated,
                        flashcards,
                        card_number,
                        flipped
                    );
                    voted = false;
                    flipped = false
                    if (card_number != flashcards_numerated.length) {
                        document.getElementById("current").innerText = card_number + 1;
                    }
                    reset();
                }, 2000)

            }

        });

        document.getElementById("correct").addEventListener("click", () => {
            if (flipped && !voted) {

                voted = true;
                document.getElementById("optionBox").innerText = "To już wiem";
                document.getElementById("loading_box").innerText = "Trwa wczytywanie następnej karty"
                setTimeout(() => {
                    card_number++;
                    if (card_number === flashcards_numerated.length) {
                        newCards();
                    }

                    flipped = check_current_flashcard_state(
                        flashcards_numerated,
                        flashcards,
                        card_number,
                        flipped
                    );
                    voted = false;
                    if (card_number != flashcards_numerated.length) {
                        document.getElementById("current").innerText = card_number + 1;
                    }
                    reset();
                }, 2000)

            }
        });

        function newCards() {
            document.getElementById("info_box").innerText = "Karty się skończyły";
            if (unknown_numerated.length === 0) {
                known = true
                document.querySelector(".card_container").innerHTML = "Wszystko już wiesz 🥳!!!"
                return;
            }
            flashcards_numerated = unknown_numerated;
            flashcards = unknown;
            document.getElementById("max").innerText = flashcards_numerated.length;
            unknown = [];
            unknown_numerated = [];
            iffirst = false
            card_number = 0;
            voted = false;
            check_current_flashcard_state(
                flashcards_numerated,
                flashcards,
                card_number,
                flipped
            );
            return;
        }
    })
    .catch(err => console.error(err));
function check_current_flashcard_state(flashcards_numerated, flashcards, card_number, flipped) {
    const card_container = document.querySelector(".card_container")
    if (card_number >= flashcards_numerated.length) {
        card_container.textContent = "Wszystko już wiesz 🥳!!!"
        return false;
    }

    if (flipped) {
        // Pokazuje przód karty
        card_container.textContent = flashcards_numerated[card_number];
        return false;
    } else {
        // Pokazuje tył
        card_container.textContent = flashcards[flashcards_numerated[card_number]];
        return true;
    }
}

function reset() {
    document.getElementById("incorrect").style.display = "none";
    document.getElementById("correct").style.display = "none";
    document.getElementById("optionBox").textContent = "";
    document.getElementById("loading_box").textContent = "";
}