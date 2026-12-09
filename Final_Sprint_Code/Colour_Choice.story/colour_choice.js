function openSettings() {
    document.getElementById("settingsMenu").style.display = "block";
}

function closeSettings() {
    document.getElementById("settingsMenu").style.display = "none";
}

function saveColours() {
    const colours = {
        reviewing: document.getElementById("reviewingColour").value,
        working: document.getElementById("workingColour").value,
        repaired: document.getElementById("repairedColour").value
    };

    localStorage.setItem("statusColours", JSON.stringify(colours));

    applyStatusColours(colours);
}

function applyStatusColours(colours) {
    document.documentElement.style.setProperty(
        "--reviewing-colour", colours.reviewing
    );

    document.documentElement.style.setProperty(
        "--working-colour", colours.working
    );

    document.documentElement.style.setProperty(
        "--repaired-colour", colours.repaired
    );
}

function loadColours() {
    const saved = localStorage.getItem("statusColours");

    if (saved) {
        const colours = JSON.parse(saved);

        document.getElementById("reviewingColour").value = colours.reviewing;
        document.getElementById("workingColour").value = colours.working;
        document.getElementById("repairedColour").value = colours.repaired;

        applyStatusColours(colours);
    }
}

loadColours();