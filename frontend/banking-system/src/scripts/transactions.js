// This file contains functions for handling transactions, including transferring funds and viewing transaction history.

function transferFunds(senderAccount, receiverAccount, amount) {
    if (amount <= 0) {
        console.error("Transfer amount must be greater than zero.");
        return;
    }
    // Logic to transfer funds from senderAccount to receiverAccount
    console.log(`Transferring ${amount} from ${senderAccount} to ${receiverAccount}.`);
    // Add API call or transaction logic here
}

function viewTransactionHistory(account) {
    // Logic to retrieve and display transaction history for the given account
    console.log(`Fetching transaction history for account: ${account}`);
    // Add API call or data retrieval logic here
}

// Example usage
// transferFunds('123456', '654321', 100);
// viewTransactionHistory('123456');