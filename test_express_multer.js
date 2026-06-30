const express = require('express');
const multer = require('multer');
const app = express();
const upload = multer({ dest: 'uploads/' });

app.use(express.json());
app.use(express.urlencoded({ extended: true }));

app.all('/test', upload.single('pdf'), (req, res) => {
  res.json({ body: req.body, file: req.file });
});

app.listen(3003, () => {
  setTimeout(async () => {
    const form = new FormData();
    form.append('id', 'b-test');
    form.append('title', 'Test Book');
    const res = await fetch('http://localhost:3003/test', {
      method: 'POST',
      body: form
    });
    const json = await res.text();
    console.log(json);
    process.exit(0);
  }, 1000);
});
