function showTab(tabName) {
    // Hide all tables
    document.getElementById('primary').style.display = 'none';
    document.getElementById('updates').style.display = 'none';
    document.getElementById('request').style.display = 'none';

    // Remove active class from all tabs
    document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));

    // Show selected tab content
    document.getElementById(tabName).style.display = 'block';

    // Add active class to selected tab
    document.querySelector(`.tab[onclick="showTab('${tabName}')"]`).classList.add('active');
}
