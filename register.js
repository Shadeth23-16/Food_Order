document.addEventListener("DOMContentLoaded", () => {
  const registerForm = document.getElementById("registerForm");
  const registerMsg = document.getElementById("registerMsg");

  registerForm.addEventListener("submit", function(e) {
    e.preventDefault();

    const formData = new FormData(registerForm);

    fetch("backend/api/register.php", {
      method: "POST",
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      if (data.status === "success") {
        registerMsg.innerHTML = `
          Registration successful!<br>
          Name: ${data.user.name}<br>
          Email: ${data.user.email}
        `;
        registerMsg.style.color = "green";
        setTimeout(() => window.location.href = "login.html", 2000);
      } else {
        registerMsg.textContent = data.message;
        registerMsg.style.color = "red";
      }
    })
    .catch(error => {
      console.error("Error:", error);
      registerMsg.textContent = "Server error. Please try again.";
      registerMsg.style.color = "red";
    });
  });
});