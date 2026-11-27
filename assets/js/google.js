window.handleCredentialResponse = function(response) {
    fetch("login.php?action=google", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body: JSON.stringify({ token: response.credential })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            window.location.href = "index.php";
        } else {
            alert(data.message || "Błąd logowania");
        }
    })
    .catch(err => {
        console.error(err);
        window.location.href="index.php";
    });
};