(function () {
    const forms = Array.from(
        document.querySelectorAll(
            'form[action="cart/add.php"], form[action="../cart/add.php"]'
        )
    );

    if (forms.length === 0) {
        return;
    }

    const submitButtons = [];
    forms.forEach(function (form) {
        form
            .querySelectorAll('button[type="submit"], input[type="submit"]')
            .forEach(function (button) {
                submitButtons.push(button);
            });
    });

    submitButtons.forEach(function (button) {
        button.disabled = true;
    });

    const nestedForm = forms.some(function (form) {
        return form.getAttribute("action").startsWith("../");
    });
    fetch(nestedForm ? "../cart/csrf-token.php" : "cart/csrf-token.php", {
        credentials: "same-origin",
        headers: { Accept: "application/json" }
    })
        .then(function (response) {
            if (!response.ok) {
                throw new Error("Unable to load a cart security token.");
            }

            return response.json();
        })
        .then(function (payload) {
            if (
                typeof payload.csrf_token !== "string" ||
                !/^[a-f0-9]{64}$/.test(payload.csrf_token)
            ) {
                throw new Error("The cart security token was invalid.");
            }

            forms.forEach(function (form) {
                const tokenInput = document.createElement("input");
                tokenInput.type = "hidden";
                tokenInput.name = "csrf_token";
                tokenInput.value = payload.csrf_token;
                form.appendChild(tokenInput);
            });

            submitButtons.forEach(function (button) {
                button.disabled = false;
            });
        })
        .catch(function () {
            forms.forEach(function (form) {
                const errorMessage = document.createElement("p");
                errorMessage.textContent =
                    "Unable to prepare a secure cart request. Please reload this page.";
                form.appendChild(errorMessage);
            });
        });
})();
