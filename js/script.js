const form = document.querySelector("#issue-form");
const roomSelect = document.querySelector("#room-id");
const prioritySelect = document.querySelector("#priority");
const anonymousCheckbox = document.querySelector("#anonymous");
const nameField = document.querySelector("#name-field");
const reporterNameInput = document.querySelector("#reporter-name");
const sortSelect = document.querySelector("#sort-priority");
const feedback = document.querySelector("#room-status");
const submitButton = document.querySelector("#submit-report");
const cancelEdit = document.querySelector("#cancel-edit");
const reportList = document.querySelector("#report-list");
const noReports = document.querySelector("#no-reports");

const statusLabels = new Map([
  ["reviewing", "Reviewing"],
  ["commencing_work", "Commencing Work"],
  ["repaired", "Repaired"]
]);
const priorityLabels = new Map([
  ["high", "High"],
  ["medium", "Medium"],
  ["low", "Low"]
]);
const priorityOrder = { high: 0, medium: 1, low: 2 };
const rooms = new Map(
  Array.from(
    roomSelect.querySelectorAll("optgroup option"),
    option => [option.value, option.label]
  )
);
const reports = [];
let editingReport = null;
let nextReportId = 1;

function updateAnonymousField() {
  nameField.hidden = anonymousCheckbox.checked;
  reporterNameInput.disabled = anonymousCheckbox.checked;

  if (anonymousCheckbox.checked) {
    reporterNameInput.value = "";
  }
}

function renderReports() {
  const ordered = [...reports];

  if (sortSelect.value === "high-first") {
    ordered.sort((a, b) =>
      priorityOrder[a.priority] - priorityOrder[b.priority] ||
      b.id - a.id
    );
  } else if (sortSelect.value === "low-first") {
    ordered.sort((a, b) =>
      priorityOrder[b.priority] - priorityOrder[a.priority] ||
      b.id - a.id
    );
  } else {
    ordered.sort((a, b) => b.id - a.id);
  }

  reportList.replaceChildren(...ordered.map(report => report.item));
  noReports.hidden = reports.length > 0;
}

function setReportSummary(report) {
  const roomLabel = rooms.get(report.roomId);
  report.summary.textContent =
    `${roomLabel} — ${priorityLabels.get(report.priority)} priority — ` +
    `${statusLabels.get(report.status)} — ${report.reporter}`;
  report.changeButton.setAttribute(
    "aria-label",
    `Change room for report in ${roomLabel}`
  );
}

function updateRepairEvidence(report) {
  report.evidence.replaceChildren();

  if (report.status === "repaired" && report.photo) {
    const heading = document.createElement("strong");
    heading.textContent = "Repair evidence";

    const image = document.createElement("img");
    image.src = report.photo;
    image.alt = "Photo showing completed repair";
    image.className = "repair-photo";

    report.evidence.append(heading, image);
  } else if (report.status === "repaired") {
    report.evidence.textContent = "No repair photo has been uploaded.";
  }

  report.evidence.hidden = report.status !== "repaired";
}

function finishRoomEdit() {
  const changeButton = editingReport.changeButton;
  editingReport = null;

  form.reset();
  updateAnonymousField();

  submitButton.textContent = "Submit report";
  cancelEdit.hidden = true;
  prioritySelect.disabled = false;
  anonymousCheckbox.disabled = false;

  changeButton.focus();
}

anonymousCheckbox.addEventListener("change", updateAnonymousField);
sortSelect.addEventListener("change", renderReports);

cancelEdit.addEventListener("click", () => {
  if (!editingReport) return;

  finishRoomEdit();
  feedback.textContent = "Room change cancelled.";
});

roomSelect.addEventListener("change", () => {
  const label = rooms.get(roomSelect.value);
  feedback.textContent = label ? `Selected room: ${label}` : "";
});

form.addEventListener("submit", event => {
  event.preventDefault();

  const roomId = roomSelect.value;
  const label = rooms.get(roomId);

  if (!label) {
    feedback.textContent = "Choose a room from the list.";
    roomSelect.focus();
    return;
  }

  if (editingReport) {
    editingReport.roomId = roomId;
    setReportSummary(editingReport);
    finishRoomEdit();
    feedback.textContent = `Report room updated to ${label}.`;
    return;
  }

  const priority = prioritySelect.value;

  if (!priorityLabels.has(priority)) {
    feedback.textContent = "Choose a priority.";
    prioritySelect.focus();
    return;
  }

  const reporter = anonymousCheckbox.checked
    ? "Anonymous"
    : (reporterNameInput.value.trim() || "Name not provided");

  const summary = document.createElement("span");
  const changeButton = document.createElement("button");
  const item = document.createElement("li");
  const report = {
    id: nextReportId++,
    roomId,
    priority,
    reporter,
    status: "reviewing",
    photo: null,
    summary,
    changeButton,
    item
  };

  changeButton.type = "button";
  changeButton.textContent = "Change room";

  changeButton.addEventListener("click", () => {
    editingReport = report;
    roomSelect.value = report.roomId;
    prioritySelect.value = report.priority;
    prioritySelect.disabled = true;

    anonymousCheckbox.checked = report.reporter === "Anonymous";
    anonymousCheckbox.disabled = true;
    updateAnonymousField();

    reporterNameInput.disabled = true;

    if (!anonymousCheckbox.checked) {
      reporterNameInput.value = report.reporter;
    }

    submitButton.textContent = "Save room change";
    cancelEdit.hidden = false;
    feedback.textContent =
      `Choose a new room for the report in ${rooms.get(report.roomId)}.`;

    roomSelect.focus();
  });

  const staffControls = document.createElement("div");
  staffControls.className = "staff-controls";

  const statusLabel = document.createElement("label");
  statusLabel.textContent = "Update task status: ";

  const statusSelect = document.createElement("select");
  statusLabels.forEach((label, value) => {
    const option = document.createElement("option");
    option.value = value;
    option.textContent = label;
    statusSelect.append(option);
  });
  statusSelect.value = report.status;

  statusSelect.addEventListener("change", () => {
    report.status = statusSelect.value;
    setReportSummary(report);
    updateRepairEvidence(report);
  });

  statusLabel.append(statusSelect);

  const photoLabel = document.createElement("label");
  photoLabel.textContent = "Upload repair photo: ";
  photoLabel.style.display = "block";
  photoLabel.style.marginTop = ".8rem";

  const photoInput = document.createElement("input");
  photoInput.type = "file";
  photoInput.accept = "image/*";

  const photoPreview = document.createElement("img");
  photoPreview.className = "photo-preview";
  photoPreview.alt = "Preview of uploaded repair photo";
  photoPreview.hidden = true;

  const photoMessage = document.createElement("p");
  photoMessage.setAttribute("role", "status");

  photoInput.addEventListener("change", () => {
    const file = photoInput.files[0];

    if (!file) return;

    if (!file.type.startsWith("image/")) {
      photoMessage.textContent = "Please select an image file.";
      photoInput.value = "";
      return;
    }

    if (file.size > 5 * 1024 * 1024) {
      photoMessage.textContent = "Image must be smaller than 5 MB.";
      photoInput.value = "";
      return;
    }

    const reader = new FileReader();

    reader.onload = () => {
      report.photo = reader.result;
      photoPreview.src = report.photo;
      photoPreview.hidden = false;
      photoMessage.textContent = "Photo uploaded successfully.";
      updateRepairEvidence(report);
    };

    reader.onerror = () => {
      photoMessage.textContent = "Unable to read the selected photo.";
    };

    reader.readAsDataURL(file);
  });

  photoLabel.append(photoInput);

  const evidence = document.createElement("div");
  evidence.className = "repair-evidence";
  evidence.hidden = true;
  report.evidence = evidence;

  staffControls.append(
    statusLabel,
    photoLabel,
    photoPreview,
    photoMessage,
    evidence
  );

  setReportSummary(report);
  item.append(summary, " ", changeButton, staffControls);

  reports.push(report);
  renderReports();

  form.reset();
  updateAnonymousField();

  feedback.textContent =
    `Report submitted for ${label}. Status: Reviewing.`;
});

updateAnonymousField();
