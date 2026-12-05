export function initToast(container = document) {
    container.querySelectorAll('#toast .toast').forEach(el => {
        bootstrap.Toast.getOrCreateInstance(el).show();
    });
}
