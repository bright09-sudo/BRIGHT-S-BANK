function fetchAPI(url, method = 'GET', data = null) {
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
        },
    };

    if (data) {
        options.body = JSON.stringify(data);
    }

    return fetch(url, options)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok ' + response.statusText);
            }
            return response.json();
        })
        .catch(error => {
            console.error('There has been a problem with your fetch operation:', error);
        });
}

function getAccounts() {
    return fetchAPI('/api/accounts');
}

function createAccount(accountData) {
    return fetchAPI('/api/accounts', 'POST', accountData);
}

function getTransactions(accountId) {
    return fetchAPI(`/api/accounts/${accountId}/transactions`);
}

function transferFunds(transferData) {
    return fetchAPI('/api/transfer', 'POST', transferData);
}

function depositFunds(depositData) {
    return fetchAPI('/api/deposit', 'POST', depositData);
}

function withdrawFunds(withdrawData) {
    return fetchAPI('/api/withdraw', 'POST', withdrawData);
}