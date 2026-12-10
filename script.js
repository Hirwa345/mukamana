
"use strict";

/* =====================================================
   ONLINE PRODUCT MANAGEMENT SYSTEM
   PROFESSIONAL JAVASCRIPT
===================================================== */


/* =====================================================
   1. RUN WHEN PAGE IS READY
===================================================== */

document.addEventListener("DOMContentLoaded", function () {

    initializePasswordToggle();
    initializeDeleteConfirmation();
    initializeImagePreview();
    initializeFormValidation();
    initializeAlertDismissal();
    initializeSearch();
    initializeQuantityValidation();
    initializeBackToTop();
    initializeCurrentYear();

});


/* =====================================================
   2. SHOW AND HIDE PASSWORD
===================================================== */

function initializePasswordToggle() {

    const toggleButtons = document.querySelectorAll(
        "[data-toggle-password]"
    );

    toggleButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            const targetId = button.getAttribute(
                "data-toggle-password"
            );

            const passwordInput = document.getElementById(targetId);

            if (!passwordInput) return;

            const isPassword =
                passwordInput.type === "password";

            passwordInput.type = isPassword ? "text" : "password";

            button.textContent = isPassword ? "Hide" : "Show";

            button.setAttribute(
                "aria-label",
                isPassword ? "Hide password" : "Show password"
            );

        });

    });

}


/* =====================================================
   3. CONFIRM BEFORE DELETING A PRODUCT
===================================================== */

function initializeDeleteConfirmation() {

    const deleteButtons = document.querySelectorAll(
        ".delete-confirm"
    );

    deleteButtons.forEach(function (button) {

        button.addEventListener("click", function (event) {

            const productName =
                button.dataset.productName || "this product";

            const confirmed = confirm(
                "Are you sure you want to delete " +
                productName +
                "?\n\nThis action cannot be undone."
            );

            if (!confirmed) {
                event.preventDefault();
            }

        });

    });

}


/* =====================================================
   4. IMAGE PREVIEW BEFORE UPLOAD
===================================================== */

function initializeImagePreview() {

    const imageInputs = document.querySelectorAll(
        "[data-image-preview]"
    );

    imageInputs.forEach(function (input) {

        input.addEventListener("change", function () {

            const previewId = input.getAttribute(
                "data-image-preview"
            );

            const preview = document.getElementById(previewId);

            if (!preview || !input.files.length) return;

            const file = input.files[0];

            const allowedTypes = [
                "image/jpeg",
                "image/png",
                "image/webp"
            ];

            const maxSize = 5 * 1024 * 1024;

            if (!allowedTypes.includes(file.type)) {

                alert(
                    "Please select a JPG, PNG or WEBP image."
                );

                input.value = "";
                preview.removeAttribute("src");
                preview.style.display = "none";

                return;
            }

            if (file.size > maxSize) {

                alert("Image size must not exceed 5MB.");

                input.value = "";
                preview.removeAttribute("src");
                preview.style.display = "none";

                return;
            }

            const reader = new FileReader();

            reader.onload = function (event) {

                preview.src = event.target.result;
                preview.style.display = "block";

            };

            reader.readAsDataURL(file);

        });

    });

}


/* =====================================================
   5. FORM VALIDATION
===================================================== */

function initializeFormValidation() {

    const forms = document.querySelectorAll(
        "form[data-validate]"
    );

    forms.forEach(function (form) {

        form.addEventListener("submit", function (event) {

            if (!form.checkValidity()) {

                event.preventDefault();
                event.stopPropagation();

            }

            form.classList.add("was-validated");

        });

    });

}


/* =====================================================
   6. AUTOMATIC ALERT DISMISSAL
===================================================== */

function initializeAlertDismissal() {

    const alerts = document.querySelectorAll(
        ".alert[data-auto-dismiss]"
    );

    alerts.forEach(function (alertBox) {

        const delay = Number(
            alertBox.dataset.autoDismiss
        ) || 5000;

        window.setTimeout(function () {

            if (typeof bootstrap !== "undefined") {

                const alertInstance =
                    bootstrap.Alert.getOrCreateInstance(alertBox);

                alertInstance.close();

            } else {

                alertBox.remove();

            }

        }, delay);

    });

}


/* =====================================================
   7. PRODUCT SEARCH
===================================================== */

function initializeSearch() {

    const searchInput = document.querySelector(
        "[data-product-search]"
    );

    const productItems = document.querySelectorAll(
        "[data-product-item]"
    );

    if (!searchInput || productItems.length === 0) return;

    searchInput.addEventListener("input", function () {

        const searchTerm = searchInput.value
            .trim()
            .toLowerCase();

        productItems.forEach(function (item) {

            const searchableText = item.textContent.toLowerCase();

            item.style.display =
                searchableText.includes(searchTerm) ? "" : "none";

        });

    });

}


/* =====================================================
   8. QUANTITY VALIDATION
===================================================== */

function initializeQuantityValidation() {

    const quantityInputs = document.querySelectorAll(
        'input[name="quantity"]'
    );

    quantityInputs.forEach(function (input) {

        input.addEventListener("input", function () {

            let value = input.value;

            value = value.replace(/[^0-9]/g, "");

            input.value = value;

            if (value !== "") {

                input.setCustomValidity(
                    Number(value) >= 0
                        ? ""
                        : "Quantity cannot be negative."
                );

            }

        });

    });

}


/* =====================================================
   9. PRICE VALIDATION
===================================================== */

const priceInputs = document.querySelectorAll(
    'input[name="price"]'
);

priceInputs.forEach(function (input) {

    input.addEventListener("input", function () {

        const value = Number(input.value);

        if (input.value !== "" && (!Number.isFinite(value) || value < 0)) {

            input.setCustomValidity(
                "Enter a valid positive price."
            );

        } else {

            input.setCustomValidity("");

        }

    });

});


/* =====================================================
   10. BACK TO TOP BUTTON
===================================================== */

function initializeBackToTop() {

    const button = document.getElementById("backToTop");

    if (!button) return;

    window.addEventListener("scroll", function () {

        button.style.display =
            window.scrollY > 300 ? "block" : "none";

    });

    button.addEventListener("click", function () {

        window.scrollTo({
            top: 0,
            behavior: "smooth"
        });

    });

}


/* =====================================================
   11. AUTOMATIC CURRENT YEAR
===================================================== */

function initializeCurrentYear() {

    const yearElements = document.querySelectorAll(
        "[data-current-year]"
    );

    yearElements.forEach(function (element) {

        element.textContent = new Date().getFullYear();

    });

}


/* =====================================================
   12. PREVENT DOUBLE FORM SUBMISSION
===================================================== */

document.querySelectorAll("form[data-prevent-double-submit]")
    .forEach(function (form) {

        form.addEventListener("submit", function () {

            if (!form.checkValidity()) return;

            const submitButton = form.querySelector(
                'button[type="submit"], input[type="submit"]'
            );

            if (!submitButton) return;

            submitButton.disabled = true;

            if (submitButton.tagName === "BUTTON") {
                submitButton.textContent = "Please wait...";
            }

        });

    });
