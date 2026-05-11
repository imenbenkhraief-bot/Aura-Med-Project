// Auto-fermeture des alertes après 4 secondes
document.addEventListener('DOMContentLoaded', function () {
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert.close();
        }, 4000);
    });
});

// Confirmation avant suppression
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this item ?');
}