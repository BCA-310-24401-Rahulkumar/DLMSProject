async function run() {
  const form = new FormData();
  form.append('id', 'b-test');
  form.append('title', 'Test Book');
  form.append('author', 'Author Name');

  const res = await fetch('http://localhost:3000/api.php?action=add_book', {
    method: 'POST',
    body: form
  });

  const text = await res.text();
  console.log(res.status, text);
}

run();
