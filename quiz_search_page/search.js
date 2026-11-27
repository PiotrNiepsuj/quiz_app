const karty = document.querySelectorAll(".karta");

karty.forEach((karta) => {
    karta.addEventListener("click", function () {
        const id = this.getAttribute("data-id");

        karty.forEach((el) => el.classList.remove("active"));
        this.classList.add("active");

        setTimeout(() => {
            if (tryb === "fiszki") {
                window.location.href = "../flashcards_list.php?category_id=" + encodeURIComponent(id);
            } else if (tryb === "quiz") {
                window.location.href = "../quizzes_list.php?category_id=" + encodeURIComponent(id);
            }
        }, 120);
    });
});