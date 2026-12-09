function viewReportDetails(reportId) {
    const report = reports.find(
        item => item.id === reportId
    );

    if (!report) return;

    document.getElementById("detailTitle").textContent =
        "Title: " + report.title;

    document.getElementById("detailRoom").textContent =
        "Room: " + report.room;

    document.getElementById("detailDescription").textContent =
        "Description: " + report.description;

    document.getElementById("detailPriority").textContent =
        "Priority: " + report.priority;

    document.getElementById("detailStatus").textContent =
        "Status: " + report.status;

    document.getElementById("reportDetails").style.display = "block";
}

function closeReportDetails() {
    document.getElementById("reportDetails").style.display = "none";
}