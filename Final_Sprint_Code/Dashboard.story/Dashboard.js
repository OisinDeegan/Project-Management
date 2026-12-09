function updateDashboard() {
    const pending = reports.filter(
        report => report.status === "reviewing"
    ).length;

    const ongoing = reports.filter(
        report => report.status === "commencing_work"
    ).length;

    const completed = reports.filter(
        report => report.status === "repaired"
    ).length;

    document.getElementById("pendingCount").textContent = pending;
    document.getElementById("ongoingCount").textContent = ongoing;
    document.getElementById("completedCount").textContent = completed;
}