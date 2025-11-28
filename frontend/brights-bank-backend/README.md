### Step 1: Set Up Your Environment

1. **Install Node.js**: Make sure you have Node.js installed on your machine.
2. **Create a new directory for your project**:
   ```bash
   mkdir bright-bank-backend
   cd bright-bank-backend
   ```
3. **Initialize a new Node.js project**:
   ```bash
   npm init -y
   ```
4. **Install required packages**:
   ```bash
   npm install express mongoose bcryptjs jsonwebtoken cors dotenv
   ```

### Step 2: Create the Project Structure

Create the following folder structure:

```
bright-bank-backend/
├── config/
│   └── db.js
├── controllers/
│   ├── authController.js
│   ├── accountController.js
│   └── transferController.js
├── models/
│   ├── User.js
│   ├── Account.js
│   └── Transfer.js
├── routes/
│   ├── authRoutes.js
│   ├── accountRoutes.js
│   └── transferRoutes.js
├── .env
├── server.js
└── package.json
```

### Step 3: Create the Database Connection

**config/db.js**:
```javascript
const mongoose = require('mongoose');
const dotenv = require('dotenv');

dotenv.config();

const connectDB = async () => {
  try {
    await mongoose.connect(process.env.MONGO_URI, {
      useNewUrlParser: true,
      useUnifiedTopology: true,
    });
    console.log('MongoDB connected');
  } catch (error) {
    console.error('MongoDB connection error:', error);
    process.exit(1);
  }
};

module.exports = connectDB;
```

### Step 4: Create Models

**models/User.js**:
```javascript
const mongoose = require('mongoose');

const userSchema = new mongoose.Schema({
  name: { type: String, required: true },
  email: { type: String, required: true, unique: true },
  passwordHash: { type: String, required: true },
  isAdmin: { type: Boolean, default: false },
});

module.exports = mongoose.model('User', userSchema);
```

**models/Account.js**:
```javascript
const mongoose = require('mongoose');

const accountSchema = new mongoose.Schema({
  userId: { type: mongoose.Schema.Types.ObjectId, ref: 'User', required: true },
  name: { type: String, required: true },
  type: { type: String, enum: ['checking', 'savings'], required: true },
  balance: { type: Number, default: 0 },
});

module.exports = mongoose.model('Account', accountSchema);
```

**models/Transfer.js**:
```javascript
const mongoose = require('mongoose');

const transferSchema = new mongoose.Schema({
  userId: { type: mongoose.Schema.Types.ObjectId, ref: 'User', required: true },
  fromId: { type: mongoose.Schema.Types.ObjectId, ref: 'Account', required: true },
  toId: { type: mongoose.Schema.Types.ObjectId, ref: 'Account', required: true },
  amount: { type: Number, required: true },
  note: { type: String },
  ts: { type: Date, default: Date.now },
});

module.exports = mongoose.model('Transfer', transferSchema);
```

### Step 5: Create Controllers

**controllers/authController.js**:
```javascript
const User = require('../models/User');
const bcrypt = require('bcryptjs');
const jwt = require('jsonwebtoken');

exports.register = async (req, res) => {
  const { name, email, password } = req.body;
  const passwordHash = await bcrypt.hash(password, 10);
  const user = new User({ name, email, passwordHash });
  await user.save();
  res.status(201).json({ message: 'User registered successfully' });
};

exports.login = async (req, res) => {
  const { email, password } = req.body;
  const user = await User.findOne({ email });
  if (!user || !(await bcrypt.compare(password, user.passwordHash))) {
    return res.status(401).json({ message: 'Invalid credentials' });
  }
  const token = jwt.sign({ userId: user._id, isAdmin: user.isAdmin }, process.env.JWT_SECRET, { expiresIn: '1h' });
  res.json({ token });
};
```

**controllers/accountController.js**:
```javascript
const Account = require('../models/Account');

exports.createAccount = async (req, res) => {
  const { name, type, initialDeposit } = req.body;
  const account = new Account({ userId: req.user.userId, name, type, balance: initialDeposit });
  await account.save();
  res.status(201).json(account);
};

exports.getAccounts = async (req, res) => {
  const accounts = await Account.find({ userId: req.user.userId });
  res.json(accounts);
};
```

**controllers/transferController.js**:
```javascript
const Account = require('../models/Account');
const Transfer = require('../models/Transfer');

exports.transferFunds = async (req, res) => {
  const { fromId, toId, amount, note } = req.body;
  const fromAccount = await Account.findById(fromId);
  const toAccount = await Account.findById(toId);

  if (!fromAccount || !toAccount || fromAccount.balance < amount) {
    return res.status(400).json({ message: 'Invalid transfer' });
  }

  fromAccount.balance -= amount;
  toAccount.balance += amount;

  await fromAccount.save();
  await toAccount.save();

  const transfer = new Transfer({ userId: req.user.userId, fromId, toId, amount, note });
  await transfer.save();

  res.status(201).json({ message: 'Transfer successful' });
};
```

### Step 6: Create Routes

**routes/authRoutes.js**:
```javascript
const express = require('express');
const { register, login } = require('../controllers/authController');
const router = express.Router();

router.post('/register', register);
router.post('/login', login);

module.exports = router;
```

**routes/accountRoutes.js**:
```javascript
const express = require('express');
const { createAccount, getAccounts } = require('../controllers/accountController');
const { authenticate } = require('../middleware/authMiddleware');
const router = express.Router();

router.post('/', authenticate, createAccount);
router.get('/', authenticate, getAccounts);

module.exports = router;
```

**routes/transferRoutes.js**:
```javascript
const express = require('express');
const { transferFunds } = require('../controllers/transferController');
const { authenticate } = require('../middleware/authMiddleware');
const router = express.Router();

router.post('/', authenticate, transferFunds);

module.exports = router;
```

### Step 7: Middleware for Authentication

**middleware/authMiddleware.js**:
```javascript
const jwt = require('jsonwebtoken');
const User = require('../models/User');

exports.authenticate = async (req, res, next) => {
  const token = req.headers['authorization']?.split(' ')[1];
  if (!token) return res.status(401).json({ message: 'Unauthorized' });

  try {
    const decoded = jwt.verify(token, process.env.JWT_SECRET);
    req.user = decoded;
    next();
  } catch (error) {
    return res.status(401).json({ message: 'Unauthorized' });
  }
};
```

### Step 8: Create the Server

**server.js**:
```javascript
const express = require('express');
const cors = require('cors');
const connectDB = require('./config/db');
const authRoutes = require('./routes/authRoutes');
const accountRoutes = require('./routes/accountRoutes');
const transferRoutes = require('./routes/transferRoutes');
const dotenv = require('dotenv');

dotenv.config();
connectDB();

const app = express();
app.use(cors());
app.use(express.json());

app.use('/api/auth', authRoutes);
app.use('/api/accounts', accountRoutes);
app.use('/api/transfers', transferRoutes);

const PORT = process.env.PORT || 5000;
app.listen(PORT, () => {
  console.log(`Server running on port ${PORT}`);
});
```

### Step 9: Create a `.env` File

Create a `.env` file in the root of your project with the following content:

```
MONGO_URI=your_mongodb_connection_string
JWT_SECRET=your_jwt_secret
```

### Step 10: Connect Frontend to Backend

In your frontend JavaScript code, you will need to update the API calls to point to your backend server. For example, when registering a user, you would do something like this:

```javascript
// Example of a registration function in your frontend
async function registerUser(name, email, password) {
  const response = await fetch('http://localhost:5000/api/auth/register', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({ name, email, password }),
  });
  const data = await response.json();
  return data;
}
```

### Step 11: Run Your Application

1. Start your MongoDB server (if using MongoDB locally).
2. Run your backend server:
   ```bash
   node server.js
   ```

### Conclusion

This is a basic implementation of a backend for a banking system. In a production environment, you would need to consider additional factors such as input validation, error handling, logging, and security measures. You can expand this implementation by adding features like transaction history, account management, and more.