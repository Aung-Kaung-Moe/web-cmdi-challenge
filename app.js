const form = document.getElementById("cmdForm");
const input = document.getElementById("cmdInput");
const out = document.getElementById("output");
const statusEl = document.getElementById("status");

function setStatus(s) {
  statusEl.innerHTML = `status: <b>${s}</b>`;
}

form.addEventListener("submit", async (e) => {
  e.preventDefault();
  const cmd = input.value ?? "";

  setStatus("running…");

  try {
    const res = await fetch("run.php", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: new URLSearchParams({ cmd }),
    });

    const data = await res.json();
    out.textContent = data.output ?? "";

    if (data.status === "blocked") out.classList.add("blocked");
    else out.classList.remove("blocked");

    setStatus(data.status ?? "unknown");
  } catch {
    out.textContent = "Error: failed to reach server.\n";
    out.classList.remove("blocked");
    setStatus("error");
  }

  input.focus();
  input.select();
});

input.focus();


// i don't want user to run commands: cat, tac, tail, head, nano, less. User can't use space, $(but if user uses $${IFS} instead of space, ok). User can't do any hex or url encoding to command. User can't also do command like "'c' . 'a' . 't' for cat command". User can't combine .. with /. He can't do ..././ or ....// or any url or hex encoding to those to bypass ../. Intended solution to get flag is cd$${IFS}..;cd$${IFS}..;cd$${IFS}..;cd$${IFS}..;cd$${IFS}..;ls to see flag.txt and cd$${IFS}..;cd$${IFS}..;cd$${IFS}..;cd$${IFS}..;cd$${IFS}..;nl$${IFS}flag.txt to see flag

// Other commands except cat, tac, tail, head, nano, less allow to execute.
// Give me all source code files