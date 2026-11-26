const statusClassMap = {
    active: "status-select-active",
    pending: "status-select-pending",
    banned: "status-select-banned",
    expired: "status-select-expired"
};

const statusClassList = [
    "status-select-active",
    "status-select-pending",
    "status-select-banned",
    "status-select-expired",
    "status-select-default"
];

function paintStatusSelect(selectEl) {
    const selectedOption = selectEl.options[selectEl.selectedIndex];
    const statusName = selectedOption?.dataset?.statusName || "";
    const nextClass = statusClassMap[statusName] || "status-select-default";

    selectEl.classList.remove(...statusClassList);
    selectEl.classList.add(nextClass);
}

document.querySelectorAll("select[name='status_id']").forEach((selectEl) => {
    paintStatusSelect(selectEl);
    selectEl.addEventListener("change", () => paintStatusSelect(selectEl));
});