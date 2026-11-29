require('dotenv').config();

const { createApp } = require('./app');

const port = Number(process.env.PORT || 3001);
const app = createApp();

app.listen(port, '0.0.0.0', () => {
  console.log(`Clinic API listening on port ${port}`);
});
