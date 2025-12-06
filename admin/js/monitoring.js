// DOM Elements
const studentDetailsSection = document.getElementById('studentDetails');
const studentItems = document.querySelectorAll('.student-item');
const studentSearch = document.getElementById('studentSearch');
// Section data (would normally come from API)
const sectionsData = {
    "BSIT 4A": ["Juan Dela Cruz", "Maria Santos", "Pedro Bautista", "Anna Reyes", "Carlos Lim"],
    "BSIT 4B": ["Student 4B-1", "Student 4B-2", "Student 4B-3"],
    "BSIT 4C": ["Student 4C-1", "Student 4C-2"],
    "BSCS 4D": ["Student 4D-1", "Student 4D-2", "Student 4D-3"],
    "BSCS 4E": ["Student 4E-1", "Student 4E-2"]
};

// Current active section
let currentSection = "BSIT 4A";

// Change section function
function changeSection(sectionName) {
    currentSection = sectionName;
    document.querySelector('.dropdown-toggle').innerHTML = 
        `${sectionName} <i class="bi bi-chevron-down"></i>`;
    renderStudentList(sectionName);
    
    // Clear details when changing sections
    document.getElementById('studentDetails').innerHTML = `
        <div class="default-message">
            <div class="empty-state">
                <i class="bi bi-person-lines-fill"></i>
                <h3>Select a Student</h3>
                <p>Click on a student name from the list to view their OJT progress.</p>
            </div>
        </div>
    `;
}

// Render student list for a section
function renderStudentList(sectionName) {
    const students = sectionsData[sectionName] || [];
    const studentList = document.querySelector('.student-list');
    
    studentList.innerHTML = students.map(student => {
        const initials = getInitials(student);
        const progress = Math.floor(Math.random() * 100); // Random progress for demo
        
        return `
            <div class="student-item" onclick="showStudentDetails('${student}')">
                <div class="student-avatar">${initials}</div>
                <div class="student-info">
                    <div class="student-name">${student}</div>
                    <div class="student-progress">
                        <div class="progress-bar" style="width: ${progress}%;"></div>
                        <span>${progress}/100%</span>
                    </div>
                </div>
                <i class="bi bi-chevron-right"></i>
            </div>
        `;
    }).join('');
}

// Helper to get initials
function getInitials(name) {
    return name.split(' ').map(part => part[0]).join('').toUpperCase();
}

// Initialize with default section
document.addEventListener('DOMContentLoaded', function() {
    renderStudentList(currentSection);
});
// Sample student data with pre-requirements, post-requirements, and progress data
const studentsData = {
    "Juan Dela Cruz": {
        program: "BSIT 4A",
        hours: "120/400 hours completed",
        email: "jun.educruz@pigo.edu.pb",
        id: "OP123456789",
        company: "ABC Tech Solutions",
        progress: 30,
        preRequirements: [
            { name: "Registration", status: "Approved", date: "May 15, 2023", action: "View" },
            { name: "Monitoring", status: "Pending", date: "-", action: "Remote" },
            { name: "Recommendation", status: "Missing", date: "-", action: "" },
            { name: "Acceptance", status: "Approved", date: "May 20, 2023", action: "View" },
            { name: "Training Plan", status: "Pending", date: "-", action: "Remote" },
            { name: "Viewer", status: "Approved", date: "May 18, 2023", action: "View" },
            { name: "MCA", status: "Missing", date: "-", action: "" }
        ],
        postRequirements: [
            { name: "Completion Cert", status: "Pending", date: "-", action: "Remote" },
            { name: "DTR", status: "Missing", date: "-", action: "" },
            { name: "Performance Rating", status: "Missing", date: "-", action: "" },
            { name: "Narrative Report", status: "Missing", date: "-", action: "" },
            { name: "Practicum Journal", status: "Missing", date: "-", action: "" },
            { name: "Company Profile", status: "Missing", date: "-", action: "" },
            { name: "Evaluation Form", status: "Missing", date: "-", action: "" }
        ],
        progressData: {
            hoursCompleted: 120,
            totalHours: 400,
            tasksCompleted: 5,
            totalTasks: 12,
            lastUpdate: "June 15, 2023"
        }
    },
    "Maria Reyes": {
        program: "BSIT 4A",
        hours: "200/400 hours completed",
        email: "maria.santos@pigo.edu.pb",
        id: "OP987654321",
        company: "XYZ Software",
        progress: 50,
        preRequirements: [
            { name: "Registration", status: "Approved", date: "May 10, 2023", action: "View" },
            { name: "Monitoring", status: "Approved", date: "May 18, 2023", action: "View" },
            { name: "Recommendation", status: "Approved", date: "May 12, 2023", action: "View" },
            { name: "Acceptance", status: "Approved", date: "May 15, 2023", action: "View" },
            { name: "Training Plan", status: "Approved", date: "May 20, 2023", action: "View" },
            { name: "Viewer", status: "Pending", date: "-", action: "Remote" },
            { name: "MCA", status: "Missing", date: "-", action: "" }
        ],
        postRequirements: [
            { name: "Completion Cert", status: "Approved", date: "June 1, 2023", action: "View" },
            { name: "DTR", status: "Approved", date: "June 2, 2023", action: "View" },
            { name: "Performance Rating", status: "Pending", date: "-", action: "Remote" },
            { name: "Narrative Report", status: "Pending", date: "-", action: "Remote" },
            { name: "Practicum Journal", status: "Approved", date: "May 28, 2023", action: "View" },
            { name: "Company Profile", status: "Missing", date: "-", action: "" },
            { name: "Evaluation Form", status: "Missing", date: "-", action: "" }
        ],
        progressData: {
            hoursCompleted: 200,
            totalHours: 400,
            tasksCompleted: 8,
            totalTasks: 12,
            lastUpdate: "June 10, 2023"
        }
    },
    "Pedro Bautista": {
        program: "BSIT 4A",
        hours: "80/400 hours completed",
        email: "pedro.bautista@pigo.edu.pb",
        id: "OP456789123",
        company: "Tech Innovators Inc.",
        progress: 20,
        preRequirements: [
            { name: "Registration", status: "Pending", date: "-", action: "Remote" },
            { name: "Monitoring", status: "Missing", date: "-", action: "" },
            { name: "Recommendation", status: "Missing", date: "-", action: "" },
            { name: "Acceptance", status: "Pending", date: "-", action: "Remote" },
            { name: "Training Plan", status: "Missing", date: "-", action: "" },
            { name: "Viewer", status: "Missing", date: "-", action: "" },
            { name: "MCA", status: "Missing", date: "-", action: "" }
        ],
        postRequirements: [
            { name: "Completion Cert", status: "Missing", date: "-", action: "" },
            { name: "DTR", status: "Missing", date: "-", action: "" },
            { name: "Performance Rating", status: "Missing", date: "-", action: "" },
            { name: "Narrative Report", status: "Missing", date: "-", action: "" },
            { name: "Practicum Journal", status: "Missing", date: "-", action: "" },
            { name: "Company Profile", status: "Missing", date: "-", action: "" },
            { name: "Evaluation Form", status: "Missing", date: "-", action: "" }
        ],
        progressData: {
            hoursCompleted: 80,
            totalHours: 400,
            tasksCompleted: 2,
            totalTasks: 12,
            lastUpdate: "May 30, 2023"
        }
    }
};

// Initialize the page
document.addEventListener('DOMContentLoaded', function() {
    // Set first student as active by default
    if (studentItems.length > 0) {
        studentItems[0].click();
    }
    
    // Add event listeners
    studentSearch.addEventListener('input', searchStudents);
});

// Show student details when clicked
function showStudentDetails(studentName) {
    const student = studentsData[studentName];
    
    if (student) {
        // Update active state in student list
        updateActiveStudent(studentName);
        
        // Generate initial view (Pre-Requirements by default)
        renderStudentDetails(studentName, 'pre');
    }
}

// Update active student in the list
function updateActiveStudent(studentName) {
    studentItems.forEach(item => {
        item.classList.remove('active');
        if (item.querySelector('.student-name').textContent === studentName) {
            item.classList.add('active');
        }
    });
}

// Render student details based on active tab
function renderStudentDetails(studentName, tabType) {
    const student = studentsData[studentName];
    let content = '';
    
    if (tabType === 'pre') {
        content = generateRequirementsContent(student.preRequirements, 'Pre-Requirements');
    } else if (tabType === 'post') {
        content = generateRequirementsContent(student.postRequirements, 'Post-Requirements');
    } else if (tabType === 'progress') {
        content = generateProgressContent(student);
    }
    
    studentDetailsSection.innerHTML = `
        <div class="student-header">
            <h2>${studentName}</h2>
            <div class="student-program">${student.program}</div>
        </div>

        <div class="student-info-container">
            <div class="student-info-item">
                <input type="checkbox" ${student.hours.includes('completed') ? 'checked' : ''} disabled>
                <span>${student.hours}</span>
            </div>
            <div class="student-info-item">
                <input type="checkbox" ${student.email ? 'checked' : ''} disabled>
                <span>${student.email}</span>
            </div>
            <div class="student-info-item">
                <input type="checkbox" ${student.id ? 'checked' : ''} disabled>
                <span>${student.id}</span>
            </div>
            <div class="student-info-item">
                <input type="checkbox" ${student.company ? 'checked' : ''} disabled>
                <span>${student.company}</span>
            </div>
        </div>

        <div class="requirements-tabs">
            <div class="tab ${tabType === 'pre' ? 'active' : ''}" data-tab="pre">Pre-Requirements</div>
            <div class="tab ${tabType === 'post' ? 'active' : ''}" data-tab="post">Post-Requirements</div>
            <div class="tab ${tabType === 'progress' ? 'active' : ''}" data-tab="progress">Progress</div>
        </div>

        ${content}

        <div class="buttons-container">
            <button class="btn btn-reminder"><i class="bi bi-envelope"></i> Send Reminder</button>
            <button class="btn btn-report"><i class="bi bi-printer"></i> Print Report</button>
        </div>
    `;
    
    // Add event listeners to tabs
    setupTabListeners(studentName);
    
    // Add event listeners to buttons
    setupButtonListeners(studentName);
}

// Generate requirements table content
function generateRequirementsContent(requirements, title) {
    let rows = '';
    requirements.forEach(req => {
        const statusClass = `status-${req.status.toLowerCase()}`;
        rows += `
            <tr>
                <td>${req.name}</td>
                <td><span class="${statusClass}">${req.status}</span></td>
                <td>${req.date}</td>
                <td>${req.action ? `<a href="#" class="action-button" data-doc="${req.name}">${req.action}</a>` : '-'}</td>
            </tr>
        `;
    });
    
    return `
        <h3 class="requirements-title">${title}</h3>
        <table class="requirements-table">
            <thead>
                <tr>
                    <th>Document</th>
                    <th>Status</th>
                    <th>Date Submitted</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                ${rows}
            </tbody>
        </table>
    `;
}

// Generate progress content
function generateProgressContent(student) {
    const progressPercent = Math.round((student.progressData.hoursCompleted / student.progressData.totalHours) * 100);
    const tasksPercent = Math.round((student.progressData.tasksCompleted / student.progressData.totalTasks) * 100);
    
    return `
        <div class="progress-container">
            <h3>Internship Progress</h3>
            
            <div class="progress-item">
                <div class="progress-header">
                    <span>Hours Completed</span>
                    <span>${student.progressData.hoursCompleted}/${student.progressData.totalHours} (${progressPercent}%)</span>
                </div>
                <div class="progress-bar-container">
                    <div class="progress-bar-fill" style="width: ${progressPercent}%"></div>
                </div>
            </div>
            
            <div class="progress-item">
                <div class="progress-header">
                    <span>Tasks Completed</span>
                    <span>${student.progressData.tasksCompleted}/${student.progressData.totalTasks} (${tasksPercent}%)</span>
                </div>
                <div class="progress-bar-container">
                    <div class="progress-bar-fill" style="width: ${tasksPercent}%"></div>
                </div>
            </div>
            
            <div class="progress-update">
                <i class="bi bi-clock-history"></i>
                Last updated: ${student.progressData.lastUpdate}
            </div>
        </div>
    `;
}

// Set up tab event listeners
function setupTabListeners(studentName) {
    const tabs = document.querySelectorAll('.tab');
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            renderStudentDetails(studentName, this.dataset.tab);
        });
    });
}

// Set up button event listeners
function setupButtonListeners(studentName) {
    // Reminder button
    const reminderBtn = document.querySelector('.btn-reminder');
    if (reminderBtn) {
        reminderBtn.addEventListener('click', function() {
            sendReminder(studentName);
        });
    }
    
    // Report button
    const reportBtn = document.querySelector('.btn-report');
    if (reportBtn) {
        reportBtn.addEventListener('click', function() {
            printReport(studentName);
        });
    }
    
    // Action buttons in tables
    const actionButtons = document.querySelectorAll('.action-button');
    actionButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const docName = this.dataset.doc;
            handleDocumentAction(studentName, docName);
        });
    });
}

// Handle document actions (View/Remote)
function handleDocumentAction(studentName, docName) {
    const student = studentsData[studentName];
    let doc = null;
    
    // Check pre-requirements first
    doc = student.preRequirements.find(item => item.name === docName);
    
    // If not found in pre-requirements, check post-requirements
    if (!doc) {
        doc = student.postRequirements.find(item => item.name === docName);
    }
    
    if (doc) {
        if (doc.action === "View") {
            alert(`Viewing document: ${doc.name}\nStatus: ${doc.status}\nSubmitted: ${doc.date}`);
        } else if (doc.action === "Remote") {
            alert(`Opening remote session for: ${doc.name}`);
        }
    }
}

// Send reminder function
function sendReminder(studentName) {
    alert(`Reminder sent to ${studentName}`);
    // In a real app, this would send an email or notification
}

// Print report function
function printReport(studentName) {
    alert(`Generating report for ${studentName}\nThis would open a print dialog in a real app`);
    // In a real app, this would generate a PDF or open print dialog
}

// Search students function
function searchStudents() {
    const filter = studentSearch.value.toUpperCase();
    
    studentItems.forEach(item => {
        const studentName = item.querySelector('.student-name').textContent.toUpperCase();
        if (studentName.includes(filter)) {
            item.style.display = "flex";
        } else {
            item.style.display = "none";
        }
    });

    


    // Adviser data for each section
const advisersData = {
    "BSIT 4A": {
        name: "Prof. Maria Cristina Dela Cruz",
        title: "Senior Faculty Adviser | OJT Coordinator",
        email: "mc.delacruz@plsp.edu.ph",
        phone: "(049) 123-4567",
        description: "Specializes in software engineering internships with 15 years of industry experience.",
        photo: "images/advisers/adviser-4a.jpg"
    },
    "BSIT 4B": {
        name: "Prof. Juan Santos",
        title: "Network Systems Adviser",
        email: "j.santos@plsp.edu.ph",
        phone: "(049) 234-5678",
        description: "CCIE-certified with 10 years of enterprise network architecture experience.",
        photo: "images/advisers/adviser-4b.jpg"
    },
    "BSIT 4C": {
        name: "Dr. Anna Reyes",
        title: "Data Science Lead Adviser",
        email: "a.reyes@plsp.edu.ph",
        phone: "(049) 345-6789",
        description: "PhD in Machine Learning, oversees AI/ML internship programs.",
        photo: "images/advisers/adviser-4c.jpg"
    },
    "BSCS 4D": {
        name: "Prof. Carlos Lim",
        title: "Cybersecurity Adviser",
        email: "c.lim@plsp.edu.ph",
        phone: "(049) 456-7890",
        description: "Certified Ethical Hacker, manages security-focused internships.",
        photo: "images/advisers/adviser-4d.jpg"
    },
    "BSCS 4E": {
        name: "Dr. Sofia Martinez",
        title: "Game Development Adviser",
        email: "s.martinez@plsp.edu.ph",
        phone: "(049) 567-8901",
        description: "Former game designer, leads our game dev internship track.",
        photo: "images/advisers/adviser-4e.jpg"
    }
};

// Modified changeSection function
function changeSection(sectionName) 
{
    currentSection = sectionName;
    
    // Update dropdown display
    document.querySelector('.dropdown-toggle').innerHTML = 
        `${sectionName} <i class="bi bi-chevron-down"></i>`;
    
    // Update adviser info
    updateAdviserInfo(sectionName);
    
    // Update student list
    renderStudentList(sectionName);
    
    // Clear details view
    document.getElementById('studentDetails').innerHTML = `
        <div class="default-message">
            <div class="empty-state">
                <i class="bi bi-person-lines-fill"></i>
                <h3>Select a Student</h3>
                <p>Click on a student name from the list to view their OJT progress.</p>
            </div>
        </div>
    `;
}

// New function to update adviser info
function updateAdviserInfo(sectionName) 
{
    const adviser = advisersData[sectionName];
    const adviserSection = document.querySelector('.adviser-profile');
    
    adviserSection.innerHTML = `
        <img src="${adviser.photo}" alt="Adviser Photo" class="adviser-photo">
        <div class="adviser-info">
            <div class="adviser-name">${adviser.name}</div>
            <div class="adviser-title">${adviser.title}</div>
            <div class="adviser-description">${adviser.description}</div>
            <div class="adviser-contact">
                <span><i class="bi bi-envelope"></i> ${adviser.email}</span>
                <span><i class="bi bi-telephone"></i> ${adviser.phone}</span>
            </div>
        </div>
    `;
}                                

}