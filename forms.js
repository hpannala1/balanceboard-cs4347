document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
        if (!window.confirm(form.dataset.confirm || "Continue?")) {
            event.preventDefault();
        }
    });
});

const projectSelect = document.querySelector("[data-member-project-select]");
if (projectSelect) {
    const memberLabels = Array.from(document.querySelectorAll("[data-project-member]"));
    const noMembers = document.querySelector("[data-no-members]");

    function showEligibleMembers() {
        let shown = 0;
        memberLabels.forEach(function (label) {
            const eligible = label.dataset.projectMember === projectSelect.value;
            label.hidden = !eligible;
            if (!eligible) {
                label.querySelector("input").checked = false;
            } else {
                shown += 1;
            }
        });
        if (noMembers) {
            noMembers.hidden = shown !== 0;
        }
    }

    projectSelect.addEventListener("change", showEligibleMembers);
    showEligibleMembers();
}

document.querySelectorAll("form").forEach(function (form) {
    form.addEventListener("submit", function (event) {
        if (event.defaultPrevented) {
            return;
        }
        const submitter = form.querySelector('button[type="submit"]');
        if (submitter && form.checkValidity()) {
            submitter.disabled = true;
            submitter.textContent = "Working...";
        }
    });
});
