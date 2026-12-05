document.querySelectorAll('#toast .toast').forEach(el => {
    bootstrap.Toast.getOrCreateInstance(el).show();
});
