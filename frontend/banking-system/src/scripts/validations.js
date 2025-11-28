function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(String(email).toLowerCase());
}

function validatePassword(password) {
    return password.length >= 8; // Password must be at least 8 characters long
}

function validateAccountNumber(accountNumber) {
    const re = /^\d{10}$/; // Assuming account number is 10 digits
    return re.test(String(accountNumber));
}

function validateTransferAmount(amount) {
    return amount > 0; // Amount must be greater than 0
}

function validateForm(form) {
    let isValid = true;
    const errors = {};

    if (!validateEmail(form.email)) {
        isValid = false;
        errors.email = "Invalid email format.";
    }

    if (!validatePassword(form.password)) {
        isValid = false;
        errors.password = "Password must be at least 8 characters long.";
    }

    if (form.accountNumber && !validateAccountNumber(form.accountNumber)) {
        isValid = false;
        errors.accountNumber = "Account number must be 10 digits.";
    }

    if (form.transferAmount && !validateTransferAmount(form.transferAmount)) {
        isValid = false;
        errors.transferAmount = "Transfer amount must be greater than 0.";
    }

    return { isValid, errors };
}