let calendarDate = new Date();

function renderCalendar() {
    const year = calendarDate.getFullYear();
    const month = calendarDate.getMonth();

    document.getElementById("calendarMonth").textContent =
        calendarDate.toLocaleString("default", {
            month: "long",
            year: "numeric"
        });

    const grid = document.getElementById("calendarGrid");
    grid.innerHTML = "";

    const firstDay = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();

    // Convert Sunday-first to Monday-first
    const startingDay = (firstDay + 6) % 7;

    for (let i = 0; i < startingDay; i++) {
        grid.appendChild(document.createElement("div"));
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const cell = document.createElement("div");
        cell.className = "calendar-day";

        const heading = document.createElement("strong");
        heading.textContent = day;
        cell.appendChild(heading);

        reports.forEach(report => {
            if (!report.scheduledDate) return;

            const date = new Date(report.scheduledDate + "T00:00:00");

            if (
                date.getFullYear() === year &&
                date.getMonth() === month &&
                date.getDate() === day
            ) {
                const job = document.createElement("div");
                job.className = "calendar-job";
                job.textContent = report.title;
                cell.appendChild(job);
            }
        });

        grid.appendChild(cell);
    }
}

function changeMonth(amount) {
    calendarDate.setMonth(calendarDate.getMonth() + amount);
    renderCalendar();
}