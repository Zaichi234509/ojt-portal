document.addEventListener('DOMContentLoaded', function() {
    // SECTION COMPLETION CHART (Your existing code)
    const sectionCtx = document.getElementById('sectionChart').getContext('2d');
    
    // Example Data: Number of students who completed and not completed requirements per section
    const sections = ['BSS', 'EDUC', 'BSIS', 'BSBA', 'BSIT' ,'HRM'];
    const completed = [45, 50, 40, 55, 48, 23]; // Students who completed
    const notCompleted = [5, 10, 15, 8, 12, 34]; // Students who haven't completed

    // Create Bar Chart for section completion
    const sectionChart = new Chart(sectionCtx, {
        type: 'bar',
        data: {
            labels: sections, // Sections in 4th Year
            datasets: [
                {
                    label: 'Completed Requirements',
                    data: completed,
                    backgroundColor: '#2ecc71', // Green for completed
                    borderColor: '#27ae60',
                    borderWidth: 1
                },
                {
                    label: 'Not Completed',
                    data: notCompleted,
                    backgroundColor: '#e74c3c', // Red for not completed
                    borderColor: '#c0392b',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Students'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Programs'
                    }
                }
            }
        }
    });

    // STUDENT GENDER CHART (New)
    const studentsCtx = document.getElementById('studentsChart').getContext('2d');
    const studentsChart = new Chart(studentsCtx, {
        type: 'bar',
        data: {
            labels: ['Male', 'Female'],
            datasets: [{
                label: 'Number of Students',
                data: [620, 625],
                backgroundColor: [
                    'rgba(54, 162, 235, 0.7)',
                    'rgba(255, 99, 132, 0.7)'
                ],
                borderColor: [
                    'rgba(54, 162, 235, 1)',
                    'rgba(255, 99, 132, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
});