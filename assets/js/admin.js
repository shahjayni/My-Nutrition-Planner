(function () {
  function nextIndex(body) {
    const rows = body.querySelectorAll("tr").length;
    return `${Date.now()}_${rows}`;
  }

  function addTemplateRow(button) {
    const table = document.getElementById(button.dataset.target);
    const template = document.getElementById(button.dataset.template);

    if (!table || !template) return;

    const body = table.querySelector("tbody");
    if (!body) return;

    const index = nextIndex(body);
    const html = template.innerHTML.replaceAll("__INDEX__", index);
    body.insertAdjacentHTML("beforeend", html);
  }

  document.addEventListener("click", function (event) {
    const addButton = event.target.closest(".mcf-add-row");
    if (addButton) {
      addTemplateRow(addButton);
      return;
    }

    const removeButton = event.target.closest(".mcf-remove-row");
    if (removeButton) {
      const row = removeButton.closest("tr");
      if (row) row.remove();
    }
  });
})();
