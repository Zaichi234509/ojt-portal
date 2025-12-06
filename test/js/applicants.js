// Sample applicant data
const applicants = {
    1: {
        id: "2023001",
        name: "Tite1, Juan",
        program: "BS Information Technology",
        email: "juan.tite1@plsp.edu.ph",
        phone: "09123456789",
        company: "ABC Tech Solutions",
        documents: [
            "Resume.pdf",
            "Application_Form.pdf",
            "Parent_Consent.pdf"
        ],
        status: "pending"
    },
    2: {
        id: "2023002",
        name: "Tite2, Maria",
        program: "BS Computer Science",
        email: "maria.tite2@plsp.edu.ph",
        phone: "09198765432",
        company: "XYZ Software Inc.",
        documents: [
            "Resume.pdf",
            "Application_Form.pdf",
            "Parent_Consent.pdf",
            "Medical_Certificate.pdf"
        ],
        status: "pending"
    }
};

// View applicant details
function viewApplicant(id) {
    const applicant = applicants[id];
    if (!applicant) return;
    
    document.getElementById('applicantName').textContent = applicant.name;
    document.getElementById('detailId').textContent = applicant.id;
    document.getElementById('detailProgram').textContent = applicant.program;
    document.getElementById('detailEmail').textContent = applicant.email;
    document.getElementById('detailPhone').textContent = applicant.phone;
    document.getElementById('detailCompany').textContent = applicant.company;
    
    // Populate documents
    const documentsContainer = document.getElementById('detailDocuments');
    documentsContainer.innerHTML = '';
    applicant.documents.forEach(doc => {
        const link = document.createElement('a');
        link.href = `#${doc}`;
        link.textContent = doc;
        link.target = "_blank";
        documentsContainer.appendChild(link);
    });
    
    // Store current applicant ID in modal
    document.getElementById('applicantModal').dataset.applicantId = id;
    
    // Show modal
    document.getElementById('applicantModal').style.display = 'block';
}

// Close modal
function closeModal() {
    document.getElementById('applicantModal').style.display = 'none';
}

// Approve from table row
function approveApplication(id) {
    if (confirm(`Are you sure you want to approve applicant ${id}?`)) {
        applicants[id].status = "approved";
        updateApplicantRow(id);
        alert(`Applicant ${id} has been approved!`);
        // API call would go here
    }
}

// Approve from modal
function approveApplicationModal() {
    const modal = document.getElementById('applicantModal');
    const id = modal.dataset.applicantId;
    approveApplication(id);
    closeModal();
}

// Show reject reason modal from table
function showRejectReason(id) {
    document.getElementById('rejectModal').dataset.applicantId = id;
    document.getElementById('rejectModal').style.display = 'block';
}

// Show reject reason modal from details modal
function showRejectReasonModal() {
    const modal = document.getElementById('applicantModal');
    const id = modal.dataset.applicantId;
    showRejectReason(id);
    closeModal();
}

// Close reject modal
function closeRejectModal() {
    document.getElementById('rejectModal').style.display = 'none';
    document.getElementById('rejectReason').value = '';
}

// Reject application
function rejectApplication() {
    const reason = document.getElementById('rejectReason').value.trim();
    if (!reason) {
        alert('Please provide a reason for rejection');
        return;
    }
    
    const modal = document.getElementById('rejectModal');
    const id = modal.dataset.applicantId;
    
    if (id && applicants[id]) {
        applicants[id].status = "rejected";
        updateApplicantRow(id);
        alert(`Application ${id} has been rejected. Reason: ${reason}`);
        closeRejectModal();
        // API call would go here
    }
}

// Update table row after status change
function updateApplicantRow(id) {
    const row = document.querySelector(`tr[data-applicant-id="${id}"]`);
    if (!row) return;
    
    const statusCell = row.querySelector('.status-badge');
    if (applicants[id].status === "approved") {
        statusCell.className = 'status-badge status-approved';
        statusCell.textContent = 'Approved';
    } else if (applicants[id].status === "rejected") {
        statusCell.className = 'status-badge status-rejected';
        statusCell.textContent = 'Rejected';
    }
}

// Close modals when clicking outside
window.onclick = function(event) {
    const applicantModal = document.getElementById('applicantModal');
    const rejectModal = document.getElementById('rejectModal');
    
    if (event.target == applicantModal) {
        closeModal();
    }
    if (event.target == rejectModal) {
        closeRejectModal();
    }
};

// Initialize the page
document.addEventListener('DOMContentLoaded', function() {
    // Any initialization code can go here
});