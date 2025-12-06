// Sample student data for each company
const companyStudents = {
    'Tech Innovations Inc.': [
        { id: 1, firstName: 'John', lastName: 'Doe', program: 'Computer Science', year: '3rd Year' },
        { id: 2, firstName: 'Maria', lastName: 'Garcia', program: 'Information Technology', year: '4th Year' },
        { id: 3, firstName: 'David', lastName: 'Kim', program: 'Computer Engineering', year: '2nd Year' }
    ],
    'Green Earth Solutions': [
        { id: 4, firstName: 'Sarah', lastName: 'Johnson', program: 'Environmental Science', year: '4th Year' },
        { id: 5, firstName: 'Michael', lastName: 'Chen', program: 'Biology', year: '3rd Year' }
    ],
    'Global Finance Partners': [
        { id: 6, firstName: 'Emily', lastName: 'Wilson', program: 'Business Administration', year: '3rd Year' },
        { id: 7, firstName: 'Robert', lastName: 'Brown', program: 'Accounting', year: '4th Year' }
    ],
    'HealthCare Plus': [
        { id: 8, firstName: 'Jessica', lastName: 'Martinez', program: 'Nursing', year: '3rd Year' },
        { id: 9, firstName: 'Daniel', lastName: 'Taylor', program: 'Medical Technology', year: '4th Year' }
    ],
    'Creative Minds Agency': [
        { id: 10, firstName: 'Olivia', lastName: 'Anderson', program: 'Marketing', year: '3rd Year' }
    ],
    'Data Systems Corp': [
        { id: 11, firstName: 'William', lastName: 'Thomas', program: 'Data Science', year: '4th Year' },
        { id: 12, firstName: 'Sophia', lastName: 'Lee', program: 'Computer Science', year: '3rd Year' }
    ]
};

// Student details data
const studentDetails = {
    1: {
        email: 'john.doe@university.edu',
        phone: '+1 (555) 123-4567',
        startDate: 'June 1, 2023',
        endDate: 'August 31, 2023',
        supervisor: 'Jane Smith',
        evaluation: 'John has shown excellent progress in his internship, particularly in software development projects. He has demonstrated strong problem-solving skills and has contributed to two major projects during his time with us.'
    },
    2: {
        email: 'maria.garcia@university.edu',
        phone: '+1 (555) 234-5678',
        startDate: 'May 15, 2023',
        endDate: 'August 15, 2023',
        supervisor: 'Mark Johnson',
        evaluation: 'Maria has excelled in her work with our IT support team, showing exceptional customer service skills and technical knowledge.'
    },
    3: {
        email: 'david.kim@university.edu',
        phone: '+1 (555) 345-6789',
        startDate: 'June 5, 2023',
        endDate: 'September 5, 2023',
        supervisor: 'Lisa Wong',
        evaluation: 'David has made significant contributions to our hardware testing team, demonstrating strong analytical skills and attention to detail.'
    }
};

// Open company modal
function openCompanyModal(name, industry, description) {
    document.getElementById('modalCompanyName').textContent = name;
    document.getElementById('modalCompanyIndustry').textContent = industry;
    document.getElementById('modalCompanyDescription').textContent = description;
    
    // Populate students
    const studentList = document.getElementById('studentList');
    studentList.innerHTML = '';
    
    companyStudents[name].forEach(student => {
        const studentCard = document.createElement('div');
        studentCard.className = 'student-card';
        studentCard.innerHTML = `
            <div class="student-name">${student.firstName} ${student.lastName}</div>
            <div class="student-program">${student.program} - ${student.year}</div>
        `;
        studentCard.onclick = (e) => {
            e.stopPropagation();
            openStudentModal(student);
        };
        studentList.appendChild(studentCard);
    });
    
    document.getElementById('companyModal').classList.add('active');
}

// Open student modal
function openStudentModal(student) {
    const details = studentDetails[student.id] || {
        email: `${student.firstName.toLowerCase()}.${student.lastName.toLowerCase()}@university.edu`,
        phone: '+1 (555) 000-0000',
        startDate: 'Not specified',
        endDate: 'Not specified',
        supervisor: 'Not assigned',
        evaluation: 'No evaluation available yet.'
    };
    
    document.getElementById('studentFullName').textContent = `${student.firstName} ${student.lastName}`;
    document.getElementById('studentProgram').textContent = student.program;
    document.getElementById('studentYear').textContent = student.year;
    document.getElementById('studentEmail').textContent = details.email;
    document.getElementById('studentPhone').textContent = details.phone;
    document.getElementById('studentStart').textContent = details.startDate;
    document.getElementById('studentEnd').textContent = details.endDate;
    document.getElementById('studentSupervisor').textContent = details.supervisor;
    document.getElementById('studentEvaluation').textContent = details.evaluation;
    document.getElementById('studentAvatar').textContent = `${student.firstName.charAt(0)}${student.lastName.charAt(0)}`;
    
    document.getElementById('studentModal').classList.add('active');
}

// Close modal
function closeModal() {
    document.getElementById('companyModal').classList.remove('active');
    document.getElementById('studentModal').classList.remove('active');
}

// Close modal when clicking outside content
window.onclick = function(event) {
    if (event.target.classList.contains('modal-overlay')) {
        closeModal();
    }
}