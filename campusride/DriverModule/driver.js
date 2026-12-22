// Display current date

const dateElement = document.getElementById("currentDate");

if (dateElement) {
    const today = new Date();

    dateElement.textContent = today.toLocaleDateString("en-IN", {
        weekday: "short",
        day: "2-digit",
        month: "short",
        year: "numeric"
    });
}

const startButton = document.getElementById("startTrip");
const endButton = document.getElementById("endTrip");

const status = document.getElementById("tripStatus");
const message = document.getElementById("tripMessage");
const tripTime = document.getElementById("tripTime");

if (startButton && endButton) {

    startButton.addEventListener("click", function () {

        fetch("trip-controller.php", {
            method: "POST",
            headers: {"Content-Type": "application/x-www-form-urlencoded"},
            body: "action=start"
        }).then(response => response.json()).then(result => {
            if (!result.success) {
                message.textContent = result.message;
                return;
            }
            status.textContent = result.status;
            status.style.background = "#9CB687";
            message.textContent = result.message;
            tripTime.textContent = "Started at: " + result.startTime;
            startButton.disabled = true;
            endButton.disabled = false;
        }).catch(() => {
            message.textContent = "Unable to update trip status.";
        });

    });

    endButton.addEventListener("click", function () {

        fetch("trip-controller.php", {
            method: "POST",
            headers: {"Content-Type": "application/x-www-form-urlencoded"},
            body: "action=end"
        }).then(response => response.json()).then(result => {
            if (!result.success) {
                message.textContent = result.message;
                return;
            }
            status.textContent = result.status;
            message.textContent = result.message;
            tripTime.textContent += " | Ended at: " + result.endTime;
            endButton.disabled = true;
            startButton.disabled = false;
        }).catch(() => {
            message.textContent = "Unable to update trip status.";
        });

    });
}